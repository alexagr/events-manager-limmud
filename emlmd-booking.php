<?php

class EM_Limmud_Booking {
    public static function init() {
        add_filter('the_title', array(__CLASS__, 'the_title'));
        add_filter('the_content', array(__CLASS__, 'the_content'), 10, 2);
        add_action('wp_head', array(__CLASS__, 'wp_head'));
        add_action('template_redirect', array(__CLASS__, 'template_redirect'));
    }

    public static function get_secret($EM_Booking, $seed = false) {
        $secret_text = $EM_Booking->person->user_email;
        if (!empty($seed)) {
            $secret_text .= $seed;
        }
        return md5($secret_text);
    }

    public static function get_payment_link($EM_Booking) {
        $link = '';
    	$booking_summary_page_id = get_option('dbem_booking_summary_page');
		if ($booking_summary_page_id != 0) {
			$link = get_post_permalink($booking_summary_page_id) . '&booking_id=' . $EM_Booking->booking_id . '&secret=' . self::get_secret($EM_Booking);
		}
        return $link;
    }

    public static function the_title($data, $id = null) {
        global $post;
        if (empty($post)) return $data; //fix for any other plugins calling the_title outside the loop

        $summary_page_ids = [
            get_option('dbem_booking_summary_page'),
            get_option('dbem_booking_success_page'),
            get_option('dbem_partial_payment_success_page'),
            get_option('dbem_payplus_redirect_page')
        ];

        foreach ($summary_page_ids as $page_id) {
            if (is_main_query() && ($post->ID == $page_id) && ($page_id != 0) && !empty( $_REQUEST['booking_id'])) {
                $page_title = '';
                $post_obj = get_post($page_id);
                if ($post_obj && !is_wp_error($post_obj)) {
                    $page_title = $post_obj->post_title;
                }

                if ($data == $page_title) { // without this we will change title of all menu items too
                    $EM_Booking = em_get_booking($_REQUEST['booking_id']);
                    return $EM_Booking->get_event()->event_name;
                }
            }
        }

        return $data;
    }

    public static function wp_head() {
        global $post;
        $paid_redirect_page_id = get_option('dbem_paid_redirect_page');
        // remove footer and title for paid redirect page that is displayed inside iframe
        if (($post->ID == $paid_redirect_page_id) && ($paid_redirect_page_id != 0)) {
            ?>
            <style>
                #header, #footer, .bottom-footer {
                    display: none;
                }
                #congrats {
                    background-color: honeydew;
                    padding: 20px;
                }
            </style>
            <?php
        }
    }

    public static function expand_content($EM_Booking, $content) {
        // Expand the content with additional information or formatting
        $EM_Event = $EM_Booking->get_event();
        $event_label_data = get_post_meta($EM_Event->post_id, '_event_label', true);
        if (!empty($event_label_data) && (strlen($event_label_data) > 3)) {
            $event_label = $event_label_data;
        } else {
            $event_label = "Лимуд FSU Израиль|לימוד FSU ישראל|Limmud FSU Israel";
        }
        $event_label_parts = explode('|', $event_label);
        // Ensure $event_label_parts has at least 3 elements
        for ($i = count($event_label_parts); $i < 3; $i++) {
            $event_label_parts[] = 'Limmud FSU Israel';
        }

        $content = str_replace('#_BOOKINGID', $EM_Booking->booking_id, $content);
        $content = str_replace('#_BOOKINGSUMMARYURL', self::get_payment_link($EM_Booking), $content);
        $event_year = date("Y", date("U", $EM_Event->start()->getTimestamp()));
        $content = str_replace('#_EVENTYEAR', $event_year, $content);
        $content = str_replace('#_EVENTLABELRU', $event_label_parts[0], $content);
        $content = str_replace('#_EVENTLABELHE', $event_label_parts[1], $content);
        $content = str_replace('#_EVENTLABELEN', $event_label_parts[2], $content);

        return $content;
    }

    public static function the_content($page_content) {
        global $post;
        if (empty($post) || post_password_required() || ($post->ID == 0)) {
            return $page_content;
        }

        $booking_summary_page_id = get_option('dbem_booking_summary_page');
        if ($post->ID == $booking_summary_page_id) {
            $content = apply_filters('em_content_pre', '', $page_content);
            if (empty($content)) {
                ob_start();
                self::booking_summary();
                $content = ob_get_clean();
                if (preg_match('/CONTENTS/', $page_content)) {
                    $content = str_replace('CONTENTS', $content, $page_content);
                }
            }
            return apply_filters('em_content', '<div id="em-wrapper">'.$content.'</div>');
        }

        $booking_success_page_id = get_option('dbem_booking_success_page');
        if ($post->ID == $booking_success_page_id) {
            $content = apply_filters('em_content_pre', '', $page_content);
            if (empty($content)) {
                if (preg_match('/#_BOOKINGID/', $page_content)) {
                    if (!empty( $_REQUEST['booking_id']) && !empty( $_REQUEST['secret'])) {
                        $EM_Booking = em_get_booking($_REQUEST['booking_id']);
                        if (($EM_Booking->booking_status == 1) && (self::get_secret($EM_Booking, 'payment_success') == $_REQUEST['secret'])) {
                            $content = self::expand_content($EM_Booking, $page_content);
                        }
                    }
                }
            }
            return apply_filters('em_content', '<div id="em-wrapper">'.$content.'</div>');
        }

        $partial_payment_success_page_id = get_option('dbem_partial_payment_success_page');
        if ($post->ID == $partial_payment_success_page_id) {
            $content = apply_filters('em_content_pre', '', $page_content);
            if (empty($content)) {
                if (preg_match('/#_BOOKINGID/', $page_content)) {
                    if (!empty( $_REQUEST['booking_id']) && !empty( $_REQUEST['secret'])) {
                        $EM_Booking = em_get_booking($_REQUEST['booking_id']);
                        if ((($EM_Booking->booking_status == 5) || ($EM_Booking->booking_status == 1)) && (self::get_secret($EM_Booking, 'partial_payment_success') == $_REQUEST['secret'])) {
                            $content = self::expand_content($EM_Booking, $page_content);
                        }
                    }
                }
            }
            return apply_filters('em_content', '<div id="em-wrapper">'.$content.'</div>');
        }

        $payplus_redirect_page_id = get_option('dbem_payplus_redirect_page');
        $paid_redirect_page_id = get_option('dbem_paid_redirect_page');
        if (($post->ID == $paid_redirect_page_id) || ($post->ID == $payplus_redirect_page_id)) {
            $content = apply_filters('em_content_pre', '', $page_content);
            if (empty($content)) {
                // PayPlus transaction callback
                $status = '';
                if (!empty($_REQUEST['status'])) {
                    # PayPlus
                    $status = $_REQUEST['status'];
                }
                if (!empty($_REQUEST['payme_status'])) {
                    # Paid
                    $status = $_REQUEST['payme_status'];
                }

                $amount = 0;
                if (!empty($_REQUEST['amount'])) {
                    # PayPlus
                    $amount = $_REQUEST['amount'];
                }
                if (!empty($_REQUEST['price'])) {
                    # Paid
                    $amount = (int)$_REQUEST['price'] / 100;
                }

                if (!empty($status)) {
                    if ($status == 'success') {
                        if ((preg_match('/#_BOOKINGID/', $page_content) || preg_match('/#_PAYMENTSUMMARY/', $page_content))) {
                            if (!empty($_REQUEST['booking_id']) && !empty($_REQUEST['secret'])) {
                                $EM_Booking = em_get_booking($_REQUEST['booking_id']);
                                if (self::get_secret($EM_Booking, 'payment_redirect') == $_REQUEST['secret']) {
                                    $content = self::expand_content($EM_Booking, $page_content);
                                    $content = str_replace('#_PRICE', $amount, $content);
                                    if (!empty($_REQUEST['payment_type']) && ($_REQUEST['payment_type'] == 'full')) {
                                        $content = str_replace('#_PAYMENTSUMMARY', "[:ru]Вы успешно оплатили вашу регистрацию[:he]תשלום התקבל בהצלחה.[:]", $content);
                                    }
                                    if (!empty($_REQUEST['payment_type']) && ($_REQUEST['payment_type'] == 'partial')) {
                                        $content = str_replace('#_PAYMENTSUMMARY', "[:ru]Вы успешно оплатили часть вашей регистрации.[:he]תשלום חלקי התקבל בהצלחה.[:]", $content);
                                    }
                                }
                            }
                        }
                    } else {
                        if (!empty( $_REQUEST['status_error_details'])) {
                            $content = '<p>' . $_REQUEST['status_error_details'] . '</p>';
                        } else {
                            $content = "<p>[:ru]Оплата не удалась[:he]התשלום נכשל[:]</p>";
                        }
                    }
                }
            }
            return apply_filters('em_content', '<div id="congrats">'.$content.'</div>');
        }

        return $page_content;
    }

    public static function template_redirect() {
        $event_bookings_page_id = get_option('dbem_event_bookings_page');
        if ($event_bookings_page_id != 0 && is_page($event_bookings_page_id)) {
            if (!is_user_logged_in()) {
                $current_url = home_url( add_query_arg( null, null ) );
                wp_redirect(wp_login_url($current_url));
                exit;
            }

            if (empty($_REQUEST['event_id'])) {
                echo 'Invalid event';
                exit;
            }

            $event_id = (int)$_REQUEST['event_id'];
            $EM_Event = em_get_event($event_id);
            if ($EM_Event->event_id != $event_id) {
                echo 'Invalid event';
                exit;
            }

            if (!empty($_REQUEST['export'])) {
                self::export_bookings_csv($EM_Event, sanitize_text_field($_REQUEST['export']));
                exit;
            }

            $content = "<style>
                h2 {
                    font-size: 24px;
                    font-family: Arial, sans-serif;
                    margin-bottom: 18px;
                }

                h3 {
                    font-size: 18px;
                    font-family: Arial, sans-serif;
                    margin-bottom: 12px;
                }

                .bookings-table-container {
                    width: 100%;
                    overflow-x: auto;
                    margin: 20px 0;
                }

                .bookings-table {
                    width: 100%;
                    border-collapse: collapse;
                    font-family: Arial, sans-serif;
                    font-size: 14px;
                    background-color: #fff;
                }

                .bookings-table th {
                    background-color: #f5f5f5;
                    color: #333;
                    text-align: left;
                    padding: 8px 12px;
                    border-bottom: 2px solid #ddd;
                }

                .bookings-table td {
                    padding: 8px 12px;
                    border-bottom: 1px solid #eee;
                }

                .bookings-table tr:nth-child(even) {
                    background-color: #fafafa;
                }

                .bookings-table tr:hover {
                    background-color: #f1f1f1;
                }

                .summary-table {
                    max-width: 60px;
                    border-collapse: collapse;
                    font-family: Arial, sans-serif;
                    font-size: 14px;
                    background-color: #fff;
                }

                .summary-table th {
                    background-color: #f5f5f5;
                    color: #333;
                    text-align: left;
                    padding: 8px 12px;
                    border-bottom: 2px solid #ddd;
                }

                .summary-table td {
                    padding: 8px 12px;
                    border-bottom: 1px solid #eee;
                }

                .summary-table tr:first-child th:nth-child(2) {
                    background-color: #eaeaea;
                }

                .summary-table tr:nth-child(2) th:nth-child(n+4) {
                    background-color: #eaeaea;
                }

                .summary-table td:nth-child(n+4) {
                    background-color: #f3f3f3;
                }

                .summary-table tr:nth-child(n+3):nth-child(even) td {
                    background-color: #fafafa;
                }

                .summary-table tr:nth-child(n+3):nth-child(even) td:nth-child(n+4) {
                    background-color: #efefef;
                }

                .export-menu {
                    float: right;
                    position: relative;
                    font-family: Arial, sans-serif;
                }

                .export-button {
                    background-color: #4e79a7;
                    color: #fff;
                    border: none;
                    padding: 8px 16px;
                    font-size: 14px;
                    border-radius: 4px;
                    cursor: pointer;
                }

                .export-button:hover {
                    background-color: #3f6690;
                }

                .export-dropdown {
                    display: none;
                    position: absolute;
                    right: 0;
                    top: 100%;
                    background-color: #fff;
                    border: 1px solid #ddd;
                    border-radius: 4px;
                    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
                    min-width: 220px;
                    z-index: 1000;
                }

                .export-dropdown a {
                    display: block;
                    padding: 10px 14px;
                    color: #333;
                    text-decoration: none;
                    font-size: 14px;
                }

                .export-dropdown a:hover {
                    background-color: #f1f1f1;
                }

                .export-menu.open .export-dropdown {
                    display: block;
                }

            </style>\n\n";

            $event_date = date("U", $EM_Event->start()->getTimestamp());
            $hidden_fields = array('user_email', 'dbem_phone', 'dbem_city', 'photo_use', 'personal_data', 'additional_emails');

            $export_registrations_url = esc_url(add_query_arg('export', 'registrations'));
            $export_people_url = esc_url(add_query_arg('export', 'people'));
            $content .= "<div class=\"export-menu\" id=\"emlmd-export-menu\">\n";
            $content .= "<button type=\"button\" class=\"export-button\" onclick=\"emlmdToggleExportMenu(event)\">Export &#9662;</button>\n";
            $content .= "<div class=\"export-dropdown\">\n";
            $content .= "<a href=\"" . $export_registrations_url . "\">Registrations</a>\n";
            $content .= "<a href=\"" . $export_people_url . "\">Per-person</a>\n";
            $content .= "</div>\n</div>\n";
            $content .= "<script>\nfunction emlmdToggleExportMenu(e){e.stopPropagation();document.getElementById('emlmd-export-menu').classList.toggle('open');}\ndocument.addEventListener('click',function(){var m=document.getElementById('emlmd-export-menu');if(m){m.classList.remove('open');}});\n</script>\n";

            $content .= "<h2>" . apply_filters('translate_text', $EM_Event->event_name, 'ru') . "</h2>\n";
            $content .= "<div class=\"bookings-table-container\">\n";
            $content .= "<table class=\"bookings-table\">\n<tr><th>ID</th><th>status</th><th>people</th><th>name</th><th>email</th><th>phone</th><th>city</th>";
            $EM_Form = EM_Booking_Form::get_form($EM_Event);
            $has_participation_type = array_key_exists('participation_type', $EM_Form->form_fields);
            foreach ($EM_Form->form_fields as $fieldid => $field) {
                if (in_array($fieldid, $hidden_fields)) continue;
                if ($field['type'] == 'html') { $hidden_fields[] = $fieldid; continue; }
                $content .= "<th>" . $fieldid . "</th>";
            }
            $content .= "</tr>\n";

            $bookings_total = 0;
            $adults_total = 0;
            $children_total = 0;
            $bookings_approved_total = 0;
            $adults_approved_total = 0;
            $children_approved_total = 0;

            $room_types = array();
            $children_ages = array();
            $participation_totals = array();
            $children_chart_groups = array(
                '<5' => ['approved' => 0, 'pending' => 0],
                '5-11' => ['approved' => 0, 'pending' => 0],
                '12-17' => ['approved' => 0, 'pending' => 0],
            );
            $adults_ages = array(
                '18-24' => ['approved' => 0, 'pending' => 0],
                '25-34' => ['approved' => 0, 'pending' => 0],
                '35-44' => ['approved' => 0, 'pending' => 0],
                '45-54' => ['approved' => 0, 'pending' => 0],
                '55-64' => ['approved' => 0, 'pending' => 0],
                '65-74' => ['approved' => 0, 'pending' => 0],
                '75+'   => ['approved' => 0, 'pending' => 0],
            );

            foreach ($EM_Event->get_bookings()->bookings as $EM_Booking) {
                if ($EM_Booking->booking_status == 3) {  # Canceled
                    continue;
                }
                $content .= "<tr><td>" . $EM_Booking->booking_id . "</td>";
                $content .= "<td>" . self::get_status_label($EM_Booking) . "</td>";

                $bookings_total++;
                if ($EM_Booking->booking_status == 1) {
                    $bookings_approved_total++;
                }

                $adults_num = 0;
                $children_num = 0;
                $names = array();
                $people = self::get_booking_people($EM_Booking, $event_date);
                foreach ($people as $p) {
                    $age = $p['age'];
                    if ($age >= 18) {
                        $adults_total++;
                        if ($EM_Booking->booking_status == 1) {
                            $adults_approved_total++;
                        }
                        $adults_num++;
                        if ($age >= 75) { $age_group = '75+'; }
                        elseif ($age >= 65) { $age_group = '65-74'; }
                        elseif ($age >= 55) { $age_group = '55-64'; }
                        elseif ($age >= 45) { $age_group = '45-54'; }
                        elseif ($age >= 35) { $age_group = '35-44'; }
                        elseif ($age >= 25) { $age_group = '25-34'; }
                        else { $age_group = '18-24'; }
                        if ($EM_Booking->booking_status == 1) {
                            $adults_ages[$age_group]['approved']++;
                        } else {
                            $adults_ages[$age_group]['pending']++;
                        }
                    } else {
                        $children_total++;
                        if ($EM_Booking->booking_status == 1) {
                            $children_approved_total++;
                        }
                        $children_num++;
                        if ($age < 5) { $children_group = '<5'; }
                        elseif ($age <= 11) { $children_group = '5-11'; }
                        else { $children_group = '12-17'; }
                        if ($EM_Booking->booking_status == 1) {
                            $children_chart_groups[$children_group]['approved']++;
                        } else {
                            $children_chart_groups[$children_group]['pending']++;
                        }
                        if (!array_key_exists($age, $children_ages)) {
                            $children_ages[$age] = ['approved' => 0, 'pending' => 0];
                        }
                        if ($EM_Booking->booking_status == 1) {
                            $children_ages[$age]['approved']++;
                        } else {
                            $children_ages[$age]['pending']++;
                        }
                    }
                    $names[] = self::format_person_name($p, true);
                }

                if ($children_num > 0) {
                    $content .= "<td>" . $adults_num . " + " . $children_num . "</td>";
                } else {
                    $content .= "<td>" . $adults_num . "</td>";
                }

                $room_type = $adults_num . '+' . $children_num;
                if ($EM_Booking->booking_status == 1) {
                    if (array_key_exists($room_type, $room_types)) {
                        $room_types[$room_type]['approved'] += 1;
                    } else {
                        $room_types[$room_type] = ['approved' => 1, 'pending' => 0];
                    }
                } else {
                    if (array_key_exists($room_type, $room_types)) {
                        $room_types[$room_type]['pending'] += 1;
                    } else {
                        $room_types[$room_type] = ['approved' => 0, 'pending' => 1];
                    }
                }

                if ($has_participation_type) {
                    $participation_type = 'N/A';
                    if (array_key_exists('participation_type', $EM_Booking->booking_meta['booking'])) {
                        $participation_type = $EM_Form->get_formatted_value(
                            $EM_Form->form_fields['participation_type'],
                            $EM_Booking->booking_meta['booking']['participation_type']
                        );
                        if (is_string($participation_type) && str_starts_with($participation_type, '[:')) {
                            $participation_type = apply_filters('translate_text', $participation_type, 'ru');
                        }
                    }
                    $participation_type = trim(strval($participation_type));
                    if ($participation_type === '') {
                        $participation_type = 'N/A';
                    }

                    if (!array_key_exists($participation_type, $participation_totals)) {
                        $participation_totals[$participation_type] = [
                            'bookings' => 0,
                            'adults' => 0,
                            'children' => 0,
                            'approved_bookings' => 0,
                            'approved_adults' => 0,
                            'approved_children' => 0,
                        ];
                    }

                    $participation_totals[$participation_type]['bookings']++;
                    $participation_totals[$participation_type]['adults'] += $adults_num;
                    $participation_totals[$participation_type]['children'] += $children_num;
                    if ($EM_Booking->booking_status == 1) {
                        $participation_totals[$participation_type]['approved_bookings']++;
                        $participation_totals[$participation_type]['approved_adults'] += $adults_num;
                        $participation_totals[$participation_type]['approved_children'] += $children_num;
                    }
                }

                $EM_Person = $EM_Booking->get_person();
                $content .= "<td>" . implode(', ', $names) . "</td>";
                $content .= "<td>" . implode(", ", self::get_booking_emails($EM_Booking)) . "</td>";
                $content .= "<td>" . $EM_Person->phone . "</td>";
                $content .= "<td>" . $EM_Booking->booking_meta['registration']['dbem_city'] . "</td>";
                foreach ($EM_Form->form_fields as $fieldid => $field) {
                    if (in_array($fieldid, $hidden_fields)) continue;
                    $content .= "<td>";
                    if (array_key_exists($fieldid, $EM_Booking->booking_meta['booking'])) {
                        $value = $EM_Form->get_formatted_value($field, $EM_Booking->booking_meta['booking'][$fieldid]);
                        if (is_string($value) && str_starts_with($value, '[:')) {
                            $value = apply_filters('translate_text', $value, 'ru');
                        }
                        $content .= strval($value);
                    }
                    $content .= "</td>";
                }
                $content .= "</tr>\n";
            }
            $content .= "</table>\n</div>\n";

            $content .= "<br><h3>Итого</h3>\n";
            $content .= "<table class=\"summary-table\" style=\"max-width: 60em;\">\n";
            if ($has_participation_type) {
                $content .= "<tr><th rowspan=\"2\">Тип участия</th><th colspan=\"3\">Заполнено</th><th colspan=\"3\">Оплачено</th></tr>\n";
            } else {
                $content .= "<tr><th colspan=\"3\">Заполнено</th><th colspan=\"3\">Оплачено</th></tr>\n";
            }
            $content .= "<tr><th>Регистрации</th><th>Взрослые</th><th>Дети</th><th>Регистрации</th><th>Взрослые</th><th>Дети</th></tr>\n";
            $content .= "<tr>";
            if ($has_participation_type) {
                $content .= "<td><strong>Всего</strong></td>";
            }
            $content .= "<td>" . $bookings_total . "</td><td>" . $adults_total . "</td><td>" . $children_total . "</td><td>" . $bookings_approved_total . "</td><td>" . $adults_approved_total . "</td><td>" . $children_approved_total . "</td></tr>\n";
            if ($has_participation_type && !empty($participation_totals)) {
                uksort($participation_totals, function($a, $b) {
                    $priority = function($value) {
                        if (strpos($value, 'с проживанием') !== false) return 0;
                        if (strpos($value, 'без проживания') !== false) return 1;
                        return 2;
                    };

                    $pa = $priority($a);
                    $pb = $priority($b);
                    if ($pa !== $pb) {
                        return $pa <=> $pb;
                    }
                    return strcasecmp($a, $b);
                });
                foreach ($participation_totals as $participation_type => $counts) {
                    $content .= "<tr><td>" . $participation_type . "</td><td>" . $counts['bookings'] . "</td><td>" . $counts['adults'] . "</td><td>" . $counts['children'] . "</td><td>" . $counts['approved_bookings'] . "</td><td>" . $counts['approved_adults'] . "</td><td>" . $counts['approved_children'] . "</td></tr>\n";
                }
            }
            $content .= "</table>\n<br>";

            if (!empty($room_types)) {
                ksort($room_types);
                $content .= "<h3>Конфигурации заказов</h3>\n";
                $content .= "<table class=\"summary-table\" style=\"max-width: 30em;\">\n";
                $content .= "<tr><th>Конфигурация</th><th>Заполнено</th><th>Оплачено</th></tr>\n";
                foreach ($room_types as $room_type => $counts) {
                    $content .= "<tr><td>" . $room_type . "</td><td>" . ($counts['approved'] + $counts['pending']) . "</td><td>" . $counts['approved'] . "</td></tr>\n";
                }
                $content .= "</table>\n<br>";
            }

            $room_limit = get_post_meta($EM_Event->post_id, '_room_limit', true);
            $room_limits = array();
            if (!empty($room_limit) && (strlen($room_limit) > 3)) {
                $room_limit_array = explode(",", $room_limit);
                foreach ($room_limit_array as $room_limit_str) {
                    $room_limit_data = explode("=", $room_limit_str);
                    if ((count($room_limit_data) != 2) || !is_numeric($room_limit_data[1]))
                        continue;

                    $room_limit_type = $room_limit_data[0];
                    $room_limits[$room_limit_type] = ['approved' => 0, 'pending' => 0, 'limit' => (int)$room_limit_data[1]];

                    $value = 0;
                    foreach ($room_types as $room_type => $counts) {
                        if (strpos($room_limit_type, $room_type) !== false) {
                            $room_limits[$room_limit_type]['approved'] += $counts['approved'];
                            $room_limits[$room_limit_type]['pending'] += $counts['pending'];
                        }
                    }
                }
            }

            if (!empty($room_limits)) {
                $content .= "<h3>Ограничения по комнатам</h3>\n";
                $content .= "<table class=\"summary-table\" style=\"max-width: 30em;\">\n";
                $content .= "<tr><th>Тип комнаты</th><th>Заполнено</th><th>Оплачено</th><th>Лимит</th></tr>\n";
                foreach ($room_limits as $room_type => $counts) {
                    $content .= "<tr><td>" . $room_type . "</td><td>" . ($counts['approved'] + $counts['pending']) . "</td><td>" . $counts['approved'] . "</td><td>" . $counts['limit'] . "</td></tr>\n";
                }
                $content .= "</table>\n<br>";
            }

            if (!empty($children_ages)) {
                ksort($children_ages);
                $content .= "<h3>Возраст детей</h3>\n";
                $content .= "<table class=\"summary-table\" style=\"max-width: 30em;\">\n";
                $content .= "<tr><th>Возраст</th><th>Заполнено</th><th>Оплачено</th></tr>\n";
                foreach ($children_ages as $age => $counts) {
                    $content .= "<tr><td>" . $age . "</td><td>" . ($counts['approved'] + $counts['pending']) . "</td><td>" . $counts['approved'] . "</td></tr>\n";
                }
                $content .= "</table>\n<br>";
            }

            $adults_ages_nonempty = array_filter($adults_ages, function($c) { return ($c['approved'] + $c['pending']) > 0; });
            if (!empty($adults_ages_nonempty)) {
                $content .= "<h3>Возраст взрослых</h3>\n";
                $content .= "<table class=\"summary-table\" style=\"max-width: 30em;\">\n";
                $content .= "<tr><th>Возраст</th><th>Заполнено</th><th>Оплачено</th></tr>\n";
                $chart_labels = [];
                $chart_total_data = [];
                $chart_approved_data = [];

                // prepend children age groups: <5, 5-11, 12-17
                foreach ($children_chart_groups as $grp => $counts) {
                    $chart_labels[] = $grp;
                    $chart_total_data[] = $counts['approved'] + $counts['pending'];
                    $chart_approved_data[] = $counts['approved'];
                }

                foreach ($adults_ages as $age_group => $counts) {
                    $total = $counts['approved'] + $counts['pending'];
                    $content .= "<tr><td>" . $age_group . "</td><td>" . $total . "</td><td>" . $counts['approved'] . "</td></tr>\n";
                    $chart_labels[] = $age_group;
                    $chart_total_data[] = $total;
                    $chart_approved_data[] = $counts['approved'];
                }
                $content .= "</table>\n<br>";

                $labels_json   = json_encode($chart_labels);
                $total_json    = json_encode($chart_total_data);
                $approved_json = json_encode($chart_approved_data);
                $content .= <<<HTML
<h3 style="margin: 0 0 8px 0;">Возрастное распределение</h3>
<div style="width: 600px; max-width: 100%; height: 420px; margin: 0 0 24px 0;">
    <canvas id="adults-age-chart" style="width: 100%; height: 100%;"></canvas>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2/dist/chartjs-plugin-datalabels.min.js"></script>
<script>
(function() {
    var labels   = {$labels_json};
    var total    = {$total_json};
    var approved = {$approved_json};
    var colors   = ['#9c755f','#bab0ac','#ff9da7','#4e79a7','#f28e2b','#e15759','#76b7b2','#59a14f','#edc948','#b07aa1'];
    Chart.register(ChartDataLabels);
    new Chart(document.getElementById('adults-age-chart'), {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Оплачено',
                    data: approved,
                    backgroundColor: colors.map(function(c){ return c + 'bb'; }),
                    borderColor: colors,
                    borderWidth: 1
                },
                {
                    label: 'Заполнено',
                    data: total,
                    backgroundColor: colors.map(function(c){ return c + '55'; }),
                    borderColor: colors,
                    borderWidth: 1,
                    hidden: true
                }
            ]
        },
        options: {
            maintainAspectRatio: false,
            layout: {
                padding: {
                    top: 0,
                    right: 0,
                    bottom: 0,
                    left: 0
                }
            },
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        generateLabels: function(chart) {
                            var activeDatasetIndex = 0;
                            for (var i = 0; i < chart.data.datasets.length; i++) {
                                if (chart.isDatasetVisible(i)) {
                                    activeDatasetIndex = i;
                                    break;
                                }
                            }
                            var dataset = chart.data.datasets[activeDatasetIndex] || { data: [] };
                            var data = dataset.data || [];
                            var sum = data.reduce(function(a, b) { return a + b; }, 0);

                            return chart.data.labels.map(function(label, index) {
                                var value = data[index] || 0;
                                var pct = sum > 0 ? Math.round(100 * value / sum) : 0;
                                return {
                                    text: label + ': ' + value + ' (' + pct + '%)',
                                    fillStyle: colors[index],
                                    strokeStyle: colors[index],
                                    lineWidth: 1,
                                    hidden: !chart.getDataVisibility(index),
                                    index: index
                                };
                            });
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            var sum = ctx.dataset.data.reduce(function(a,b){ return a+b; }, 0);
                            var pct = sum > 0 ? Math.round(100 * ctx.parsed / sum) : 0;
                            return ctx.label + ': ' + ctx.parsed + ' (' + pct + '%)';
                        }
                    }
                },
                datalabels: {
                    color: '#fff',
                    font: { weight: 'bold', size: 12 },
                    anchor: 'center',
                    align: 'center',
                    formatter: function(value, ctx) {
                        if (value === 0) return '';
                        var sum = ctx.dataset.data.reduce(function(a,b){ return a+b; }, 0);
                        var pct = sum > 0 ? Math.round(100 * value / sum) : 0;
                        return labels[ctx.dataIndex] + ': ' + value + ' (' + pct + '%)';
                    },
                    display: function(ctx) {
                        var value = ctx.dataset.data[ctx.dataIndex];
                        if (value === 0) return false;
                        var sum = ctx.dataset.data.reduce(function(a,b){ return a+b; }, 0);
                        return sum > 0 && (value / sum) >= 0.07;
                    }
                }
            }
        }
    });
})();
</script>
HTML;
            }

            echo $content;
            exit;
        }
    }

    // collect the full list of emails associated with a booking (primary + additional)
    private static function get_booking_emails($EM_Booking) {
        $EM_Person = $EM_Booking->get_person();
        $emails = array($EM_Person->user_email);
        if (array_key_exists('additional_emails', $EM_Booking->booking_meta['booking'])) {
            $additional_emails = preg_split('/[\s,]+/', $EM_Booking->booking_meta['booking']['additional_emails']);
            foreach ($additional_emails as $email) {
                if (!empty($email) && !in_array($email, $emails)) {
                    $emails[] = $email;
                }
            }
        }
        return $emails;
    }

    // extract registered people (first name, last name, age, role) from a booking
    private static function get_booking_people($EM_Booking, $event_date) {
        $people = array();
        $attendees_data = EM_Attendees_Form::get_booking_attendees($EM_Booking);
        foreach($EM_Booking->get_tickets_bookings()->tickets_bookings as $EM_Ticket_Booking) {
            $ticket_name = apply_filters('translate_text', $EM_Ticket_Booking->get_ticket()->ticket_name, 'ru');
            if ($ticket_name == 'Количество участников') {
                if (!empty($attendees_data[$EM_Ticket_Booking->ticket_id])) {
                    foreach($attendees_data[$EM_Ticket_Booking->ticket_id] as $attendee_title => $attendee_data) {
                        $first_name = '';
                        $last_name = '';
                        $age = 0;
                        $role = '';
                        foreach( $attendee_data as $field_label => $field_value) {
                            $label = apply_filters('translate_text', $field_label, 'ru');
                            if ($label == 'Имя (на английском)') {
                                $first_name = $field_value;
                            }
                            if ($label == 'Фамилия (на английском)') {
                                $last_name = $field_value;
                            }
                            if ($label == 'Дата рождения') {
                                $birth_date = explode('/', $field_value);
                                if (count($birth_date) == 3) {
                                    // get age from birthdate in DD/MM/YYYY format
                                    $age = (date("md", date("U", mktime(0, 0, 0, $birth_date[1], $birth_date[0], $birth_date[2]))) > date("md", $event_date)
                                        ? ((date("Y", $event_date) - $birth_date[2]) - 1)
                                        : (date("Y", $event_date) - $birth_date[2]));
                                }
                            }
                            if ($label == 'Участвует в качестве') {
                                $role = apply_filters('translate_text', $field_value, 'ru');
                            }
                        }
                        $people[] = array(
                            'first_name' => $first_name,
                            'last_name'  => $last_name,
                            'age'        => $age,
                            'role'       => $role,
                        );
                    }
                }
            }
        }
        return $people;
    }

    // format a person's display name, optionally appending the age in parentheses
    private static function format_person_name($p, $with_age) {
        $full_name = trim($p['first_name'] . ' ' . $p['last_name']);
        if ($p['role'] == 'волонтер') {
            $full_name .= ' [V]';
        } elseif ($p['role'] == 'презентер') {
            $full_name .= ' [P]';
        } elseif ($p['role'] == 'организатор') {
            $full_name .= ' [O]';
        }
        if ($with_age) {
            $full_name .= ' (' . strval($p['age']) . ')';
        }
        return $full_name;
    }

    // return the (plain) name of the first adult (18+) in a list of people, or '' if none
    private static function find_adult_name($people) {
        foreach ($people as $p) {
            if ($p['age'] >= 18) {
                $name = trim($p['first_name'] . ' ' . $p['last_name']);
                if (!empty($name)) {
                    return $name;
                }
            }
        }
        return '';
    }

    // build the human-readable status label (matching the bookings table)
    private static function get_status_label($EM_Booking) {
        if (array_key_exists($EM_Booking->booking_status, $EM_Booking->status_array)) {
            $booking_status = $EM_Booking->status_array[$EM_Booking->booking_status];
            if (($EM_Booking->booking_status == 5) || ($EM_Booking->booking_status == 7)) {
                $total_paid = (int)$EM_Booking->get_total_paid();
                $total_price = (int)$EM_Booking->get_price();
                if ($total_paid > 0) {
                    $booking_status .= " (paid " . $total_paid . " of " . $total_price . ")";
                } else {
                    $booking_status .= " (" . $total_price . ")";
                }
            }
            return $booking_status;
        }
        return strval($EM_Booking->booking_status);
    }

    private static function send_csv_headers($filename) {
        if (!headers_sent()) {
            nocache_headers();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
        }
    }

    // write a single comma-separated row; values are quoted/escaped per RFC 4180
    private static function write_csv_row($out, $row) {
        $cells = array_map(function($value) {
            $value = strval($value);
            // a field must be quoted if it contains a comma, quote, or newline
            if (preg_match('/[",\r\n]/', $value)) {
                $value = '"' . str_replace('"', '""', $value) . '"';
            }
            return $value;
        }, $row);
        fwrite($out, implode(',', $cells) . "\r\n");
    }

    // export bookings as a downloadable CSV file.
    // $type == 'people' -> one row per registered person; otherwise -> one row per registration.
    public static function export_bookings_csv($EM_Event, $type) {
        $event_date = date("U", $EM_Event->start()->getTimestamp());
        $hidden_fields = array('user_email', 'dbem_phone', 'dbem_city', 'photo_use', 'personal_data', 'additional_emails');
        $EM_Form = EM_Booking_Form::get_form($EM_Event);

        // determine the dynamic form-field columns (same logic as the bookings table)
        $form_field_ids = array();
        foreach ($EM_Form->form_fields as $fieldid => $field) {
            if (in_array($fieldid, $hidden_fields)) continue;
            if ($field['type'] == 'html') continue;
            $form_field_ids[] = $fieldid;
        }

        // collect per-booking data once (used by both export types and the parent lookup)
        $records = array();
        foreach ($EM_Event->get_bookings()->bookings as $EM_Booking) {
            if ($EM_Booking->booking_status == 3) {  // Canceled
                continue;
            }
            $EM_Person = $EM_Booking->get_person();
            $emails = self::get_booking_emails($EM_Booking);
            $emails_lc = array_map(function($e) { return strtolower(trim($e)); }, $emails);

            $field_values = array();
            foreach ($form_field_ids as $fieldid) {
                $value = '';
                if (array_key_exists($fieldid, $EM_Booking->booking_meta['booking'])) {
                    $value = $EM_Form->get_formatted_value($EM_Form->form_fields[$fieldid], $EM_Booking->booking_meta['booking'][$fieldid]);
                    if (is_string($value) && str_starts_with($value, '[:')) {
                        $value = apply_filters('translate_text', $value, 'ru');
                    }
                }
                $field_values[$fieldid] = is_array($value) ? implode(', ', $value) : strval($value);
            }

            $records[] = array(
                'booking_id' => $EM_Booking->booking_id,
                'status'     => self::get_status_label($EM_Booking),
                'people'     => self::get_booking_people($EM_Booking, $event_date),
                'emails'     => $emails,
                'emails_lc'  => $emails_lc,
                'phone'      => $EM_Person->phone,
                'city'       => isset($EM_Booking->booking_meta['registration']['dbem_city']) ? $EM_Booking->booking_meta['registration']['dbem_city'] : '',
                'fields'     => $field_values,
            );
        }

        $event_slug = sanitize_title($EM_Event->event_name);
        if (empty($event_slug)) {
            $event_slug = 'event-' . $EM_Event->event_id;
        }

        if ($type == 'people') {
            self::send_csv_headers($event_slug . '-participants.csv');
            $out = fopen('php://output', 'w');
            fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF));  // UTF-8 BOM for Excel
            self::write_csv_row($out, array_merge(
                array('booking ID', 'status', 'name', 'age', 'parent name', 'email', 'phone', 'city'),
                $form_field_ids
            ));
            foreach ($records as $rec) {
                foreach ($rec['people'] as $p) {
                    $age = strval($p['age']);
                    $parent_name = '';
                    if ($p['age'] < 18) {
                        // an adult in the same order is the parent
                        $parent_name = self::find_adult_name($rec['people']);
                        if (empty($parent_name)) {
                            // otherwise look for orders sharing an email address that contain an adult
                            foreach ($records as $other) {
                                if ($other['booking_id'] == $rec['booking_id']) continue;
                                if (array_intersect($other['emails_lc'], $rec['emails_lc'])) {
                                    $candidate = self::find_adult_name($other['people']);
                                    if (!empty($candidate)) {
                                        $parent_name = $candidate;
                                        break;
                                    }
                                }
                            }
                        }
                    }
                    $row = array(
                        $rec['booking_id'],
                        $rec['status'],
                        self::format_person_name($p, false),
                        $age,
                        $parent_name,
                        implode(', ', $rec['emails']),
                        $rec['phone'],
                        $rec['city'],
                    );
                    foreach ($form_field_ids as $fieldid) {
                        $row[] = $rec['fields'][$fieldid];
                    }
                    self::write_csv_row($out, $row);
                }
            }
            fclose($out);
        } else {
            // registrations: one row per booking (same data as the bookings table)
            self::send_csv_headers($event_slug . '-registrations.csv');
            $out = fopen('php://output', 'w');
            fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF));  // UTF-8 BOM for Excel
            self::write_csv_row($out, array_merge(
                array('ID', 'status', 'people', 'name', 'email', 'phone', 'city'),
                $form_field_ids
            ));
            foreach ($records as $rec) {
                $adults_num = 0;
                $children_num = 0;
                $names = array();
                foreach ($rec['people'] as $p) {
                    if ($p['age'] >= 18) {
                        $adults_num++;
                    } else {
                        $children_num++;
                    }
                    $names[] = self::format_person_name($p, true);
                }
                $people_str = $children_num > 0 ? ($adults_num . ' + ' . $children_num) : strval($adults_num);
                $row = array(
                    $rec['booking_id'],
                    $rec['status'],
                    $people_str,
                    implode(', ', $names),
                    implode(', ', $rec['emails']),
                    $rec['phone'],
                    $rec['city'],
                );
                foreach ($form_field_ids as $fieldid) {
                    $row[] = $rec['fields'][$fieldid];
                }
                self::write_csv_row($out, $row);
            }
            fclose($out);
        }
    }

    public static function booking_summary() {
        ?>
        <div class='em-bookings-summary'>
        <?php
        if (empty($_REQUEST['booking_id']) || empty($_REQUEST['secret'])) {
            return;
        }

        $EM_Booking = em_get_booking($_REQUEST['booking_id']);

        $admin_secret = false;
        $file = @fopen(WP_PLUGIN_DIR.'/events-manager-secrets/admin.txt', 'r');
        if ($file) {
            $admin_secret = fgets($file, 1024);
            if ($admin_secret !== false) {
                $admin_secret = str_replace("\n", '', $admin_secret);
                $admin_secret = str_replace("\r", '', $admin_secret);
            }
        }

        if (($_REQUEST['secret'] != self::get_secret($EM_Booking)) && ($_REQUEST['secret'] != $admin_secret)) {
            return;
        }

        self::update_booking($EM_Booking);

        $user_email = $EM_Booking->person->user_email;
        $attendees_data = EM_Attendees_Form::get_booking_attendees($EM_Booking);
        $names = array();
        if (array_key_exists('additional_emails', $EM_Booking->booking_meta['booking'])) {
            $additional_emails = trim($EM_Booking->booking_meta['booking']['additional_emails']);
            $additional_emails = preg_replace('/[\s,]+/', ', ', $additional_emails);
            if (!empty($additional_emails)) {
                $user_email .= ', ' . $additional_emails;
            }

            foreach($EM_Booking->get_tickets_bookings()->tickets_bookings as $EM_Ticket_Booking) {
                if (($EM_Ticket_Booking->get_price() >= 0) && ($EM_Ticket_Booking->get_price() < 1)) {
                    if (!empty($attendees_data[$EM_Ticket_Booking->ticket_id])) {
                        foreach($attendees_data[$EM_Ticket_Booking->ticket_id] as $attendee_title => $attendee_data) {
                            $first_name = '';
                            $last_name = '';
                            foreach( $attendee_data as $attendee_label => $attendee_value) {
                                $label = apply_filters('translate_text', $attendee_label, 'ru');
                                if (str_contains($label, 'Имя')) {
                                    $first_name = trim($attendee_value);
                                }
                                if (str_contains($label, 'Фамилия')) {
                                    $last_name = trim($attendee_value);
                                }
                            }
                            if (!empty($first_name) && !empty($last_name)) {
                                $names[] = $first_name . ' ' . $last_name;
                            }
                        }
                    }
                }
            }
        }

        if (empty($names)) {
            $user_name = $EM_Booking->get_person()->get_name();
        } else {
            $user_name = implode(', ', $names);
        }

        ?>
        <h3>[:en]Booking #[:ru]СТАТУС РЕГИСТРАЦИИ[:he]פרטי ההזמנה[:]</h3>
        <table id="booking-table">
        <tr><th>[:en]Name[:ru]Имя[:he]שם[:]</th><td><?php echo $user_name ?></td></tr>
        <tr><th>[:en]E-mail[:ru]E-mail[:he]דוא"ל[:]</th><td><?php echo $user_email ?></td></tr>
        <tr><th>[:en]Booking #[:ru]Номер заказа[:he]הזמנה מס'[:]</th><td><?php echo $_REQUEST['booking_id'] ?></td></tr>
        <tr id="booking-status"><th>[:en]Status[:ru]Статус[:he]סטטוס[:]</th><td><?php
        switch ($EM_Booking->booking_status) {
            case 0:
                echo '[:en]Pending[:ru]Проверяется[:he]בבדיקה[:]';
                break;
            case 1:
                echo '[:en]Approved[:ru]Оплачена[:he]שולמה[:]';
                break;
            case 5:
                $total_paid = (int)$EM_Booking->get_total_paid();
                if ($total_paid > 0) {
                    echo '[:en]Awaiting Payment Completion[:ru]Ожидает завершения оплаты[:he]מחכה להשלמת התשלום[:]';
                    echo '<br>([:ru]оплачено[:he]שולמו[:] ' . $total_paid . ' [:ru]из[:he]מתוך[:] ' . $EM_Booking->get_price() . ' &#8362;)';
                } else {
                    echo '[:en]Awaiting Payment[:ru]Ожидает оплаты[:he]מחכה לתשלום[:]';
                }
                break;
            case 6:
                echo '[:en]No Payment[:ru]Не оплачена[:he]לא שולמה[:]';
                break;
            case 7:
                echo '[:en]Not Fully Paid[:ru]Не полностью оплачена[:he]לא שולמה במלואה[:]';
                $total_paid = (int)$EM_Booking->get_total_paid();
                if ($total_paid > 0) {
                    echo '<br>([:ru]оплачено[:he]שולמו[:] ' . $total_paid . ' [:ru]из[:he]מתוך[:] ' . $EM_Booking->get_price() . ' &#8362;)';
                }
                break;
            case 8:
                echo '[:en]Waiting List[:ru]Лист ожидания[:he]רשימת המתנה[:]';
                break;
            default:
                echo '[:en]Cancelled[:ru]Отменена[:he]מבוטלת[:]';
        }
        ?></td></tr>
        <?php
        $tickets = array();
        $discounts = array();
        $i = 0;
        foreach($EM_Booking->get_tickets_bookings() as $EM_Ticket_Booking) {
            $i += 1;
            if ($EM_Ticket_Booking->get_price() >= 1) {
                $tickets[$EM_Ticket_Booking->get_price() * 1000 + $i] = $EM_Ticket_Booking;
            } else if ($EM_Ticket_Booking->get_price() < 0) {
                $discounts[-$EM_Ticket_Booking->get_price() * 1000 + $i] = $EM_Ticket_Booking;
            }
        }
        $admin_discount = floor($EM_Booking->get_price_discounts_amount('post'));
        krsort($tickets);
        krsort($discounts);

        self::calculate_participants($EM_Booking);
        if ((self::$adult_num > 0) || (self::$child_num > 0)) {
            ?>
            <tr><th colspan="2"><h4>[:en]Number of participants[:ru]Количество участников[:he]מספר משתתפים[:]</h4></th></tr>
            <tr>
                <th>[:en]Adults and teenagers (<?php echo self::$adult_min_age ?> years and older)[:ru]Взрослые и подростки (от <?php echo self::$adult_min_age ?> лет и старше)[:he]מבוגרים ובני נוער (מגיל <?php echo self::$adult_min_age ?> ומעלה)[:]</th>
                <td><?php echo strval(self::$adult_num) ?></td>
            </tr>
            <tr>
                <th>[:en]Children (from <?php echo self::$child_min_age ?> to <?php echo self::$adult_min_age - 1 ?> years)[:ru]Дети (от <?php echo self::$child_min_age ?> до <?php echo self::$adult_min_age - 1 ?> лет)[:he]ילדים (מגיל <?php echo self::$child_min_age ?> עד <?php echo self::$adult_min_age - 1 ?>)[:]</th>
                <td><?php echo strval(self::$child_num) ?></td>
            </tr>
            <?php
            if (self::$toddler_num > 0) {
                if (self::$child_min_age <= 2) {
                    $toddler_text = '[:en]Toddlers (up to ' . self::$child_min_age . ' years)[:ru]Младенцы (до ' . self::$child_min_age . ' лет)[:he]תינוקות (עד גיל ' . self::$child_min_age . ')[:]';
                } else {
                    $toddler_text = '[:en]Kids (up to ' . self::$child_min_age . ' years)[:ru]Малыши (до ' . self::$child_min_age . ' лет)[:he]קטנטנים (עד גיל ' . self::$child_min_age . ')[:]';
                }
                ?>
                <tr>
                    <th><?php echo $toddler_text ?></th>
                    <td><?php echo strval(self::$toddler_num) ?></td>
                </tr>
                <?php
            }
        }

        /*
        if (array_key_exists('room_type', $EM_Booking->booking_meta['booking'])) {
            ?>
                <tr><th colspan="2"><h4>[:en]Registration Type[:ru]Вид регистрации[:he]סוג הרשמה[:]</h4></th></tr>
            <?php
            $room_type = $EM_Booking->booking_meta['booking']['room_type'];
            if ($room_type != 'N/A') {
            ?>
                <tr>
                    <th>[:en]Registration[:ru]Регистрация[:he]הרשמה[:]</th>
                    <td>[:en]with accomodation[:ru]с проживанием[:he]עם לינה[:]</td>
                </tr>
                <tr>
                    <th>[:en]Room type[:ru]Тип номера[:he]סוג חדר[:]</th>
                    <td><?php echo $room_type; ?></td>
                </tr>
            <?php
            } else {
            ?>
                <tr>
                    <th>[:en]Registration[:ru]Регистрация[:he]הרשמה[:]</th>
                    <td>[:en]without accomodation[:ru]без проживания[:he]ללא לינה[:]</td>
                </tr>
            <?php
            }
        }
        */

        if (!empty($tickets)) {
        ?>
            <tr><th colspan="2"><h4>[:en]Participation Fee[:ru]Стоимость участия[:he]מחיר השתתפות[:]</h4></th></tr>
        <?php
            foreach ($tickets as $idx => $ticket) {
                ?>
                <tr>
                    <th><?php if (!empty($ticket->get_ticket()->ticket_description)) { echo $ticket->get_ticket()->ticket_description; } else { echo $ticket->get_ticket()->name; } ?></th>
                    <td>
                    <?php
                    $price = $ticket->get_price();
                    $price = floor($price);
                    if ($ticket->get_spaces() == 1) {
                        echo $price . ' &#8362;';
                    } else {
                        // $space_price = floor($ticket->get_ticket()->get_price_without_tax());
                        $space_price = $price / $ticket->get_spaces();
                        echo $ticket->get_spaces() . ' * ' . $space_price . ' = ' . $price . ' &#8362;';
                    }
                    ?>
                    </td>
                </tr>
                <?php
            }

            if (!empty($discounts)) {
                foreach ($discounts as $idx => $ticket) {
                    ?>
                    <tr>
                        <th><?php if (!empty($ticket->get_ticket()->ticket_description)) { echo $ticket->get_ticket()->ticket_description; } else { echo $ticket->get_ticket()->name; } ?></th>
                        <td>
                        <?php
                        $price = $ticket->get_price();
                        $price = floor($price);
                        if ($ticket->get_spaces() == 1) {
                            echo $price . ' &#8362;';
                        } else {
                            // $space_price = floor($ticket->get_ticket()->get_price_without_tax());
                            $space_price = $price / $ticket->get_spaces();
                            echo $ticket->get_spaces() . ' * ' . $space_price . ' = ' . $price . ' &#8362;';
                        }
                        ?>
                        </td>
                    </tr>
                    <?php
                }
            }

            if ($admin_discount > 0) {
            ?>
                <tr><th>[:en]Admin discount[:ru]Дополнительная скидка[:he]הנחה מיוחדת[:]</th><td> -<?php echo $admin_discount . ' &#8362;' ?></td></tr>
            <?php
            }

            $price = $EM_Booking->get_price();
            $price = floor($price);
            if ((count($tickets) > 1) || !empty($discounts)) {
            ?>
                <tr><th>[:en]Total[:ru]Итого[:he]סה&quot;כ[:]</th><td> <?php echo $price . ' &#8362;' ?></td></tr>
            <?php
            }
        }
        ?>
        </table>
        &nbsp;<br>
        </div>
        <?php

        if ($EM_Booking->booking_status == 0) {
        ?>
            <div class="info">[:ru]Ваш заказ проверяется волонтерами организационного комитета. По окончании проверки вы получите мейл с линком на страницу оплаты.[:he]הזמנתכם נבדקת על ידי מתנדבים של הוועדה המארגנת. בתום הבדיקה ישלח דוא"ל עם לינק לתשלום.[:]</div>
        <?php
        }

        if ($EM_Booking->booking_status == 1) {
        ?>
            <div class="info">[:ru]Ваша регистрация завершена. До встречи на фестивале![:he]הרשמתכם הושלמה. נתראה בקרוב בפסטיבל![:]</div>
        <?php
        }

        if ($EM_Booking->booking_status == 8) {
        ?>
            <div class="info">[:ru]В связи с большим количеством поступивших заявок, места с проживанием закончились. Ваш заказ переведён в лист ожидания. Мы свяжемся с вами, если у нас освободятся места.[:he]עקב ביקוש רב המקומות עם לינה אזלו והרשמתכם הועברה לרשימת המתנה. ניצור אתכם קשר במידה והמקומות יתפנו.[:]</div>
        <?php
        }

        if ($EM_Booking->booking_status == 5) {
        ?>
            <a id="payment-link"></a>
            <h3>[:ru]ОПЛАТА РЕГИСТРАЦИИ[:he]תשלום עבור הזמנה[:]</h3>
            <div id="payment-buttons-container">
        <?php
            if (self::$partial_payment) {
        ?>
                <p>[:ru]Для вашего удобства, имеется возможность частичной оплаты заказа. Например, каждый участник может оплатить свою часть стоимости заказа.[:he]לנוחיותכם/ן, ניתנת האפשרות לביצוע תשלום חלקי. למשל כל משתתף/ת יכול/ה לשלם את חלקו/ה בהזמנה.[:]</p>
                <p>[:ru]Для частичной оплаты заказа измените сумму оплаты, прежде чем нажать на одну из следующих кнопок. По окончании оплаты перешлите <a href="<?php echo self::get_payment_link($EM_Booking) ?>">линк на эту страницу</a> другим участникам - чтобы они оплатили свою часть заказа. Обратите внимание, что полную оплату заказа необходимо произвести в течение 48 часов.[:he]לביצוע תשלום חלקי, יש לשנות את סכום התשלום לפני לחיצה על כפתור התשלום. לאחר התשלום יש להעביר את <a href="<?php echo self::get_payment_link($EM_Booking) ?>">הקישור לדף זה</a> לשער המשתתפים/ות – על מנת שיסדירו את התשלום עבור חלקם/ן בהזמנה. שימו לב כי התשלום המלא עבור ההזמנה חייב להתבצע תוך 48 שעות.[:]</p>
        <?php
                if (get_option('dbem_payment_provider') == "paypal") {
                    EM_Limmud_Paypal::show_buttons($EM_Booking, true, !empty($_REQUEST['scroll']));
                }
                if (get_option('dbem_payment_provider') == "payplus") {
                    EM_Limmud_Payplus::show_buttons($EM_Booking, true, !empty($_REQUEST['scroll']));
                }
                /*
                if (get_option('dbem_payment_provider') == "paid") {
                    EM_Limmud_Paid::show_buttons($EM_Booking, true, !empty($_REQUEST['scroll']));
                }
                */
            } else {
        ?>
                <p>[:ru]Для оплаты регистрации нажмите на одну из следующих кнопок[:he]לתשלום עבור הזמנה לחצו על אחד מכפתורים הבאים[:]:</p>
        <?php
                if (get_option('dbem_payment_provider') == "paypal") {
                    EM_Limmud_Paypal::show_buttons($EM_Booking, false, !empty($_REQUEST['scroll']));
                }
                if (get_option('dbem_payment_provider') == "payplus") {
                    EM_Limmud_Payplus::show_buttons($EM_Booking, false, !empty($_REQUEST['scroll']));
                }
                /*
                if (get_option('dbem_payment_provider') == "paid") {
                    EM_Limmud_Paid::show_buttons($EM_Booking, false, !empty($_REQUEST['scroll']));
                }
                */
            }
        ?>
            </div>
        <?php
            if (get_option('dbem_payment_provider') == "paypal") {
        ?>
            <div id="payment-authorize-container" style="display: none">
                <p>[:ru]Авторизация платежа[:he]מקבל אסמכתא לתשלום[:]</p>
                <div id="paypal-spinner-container" class="spinner"></div>
                <style>
                    .spinner {
                      border: 12px solid #f3f3f3;
                      border-top: 12px solid #ffc133; /* #3498db */
                      border-radius: 50%;
                      width: 120px;
                      height: 120px;
                      animation: spin 2s linear infinite;
                    }

                    @keyframes spin {
                      0% { transform: rotate(0deg); }
                      100% { transform: rotate(360deg); }
                    }
                </style>
            </div>
            <div id="payment-impossible-container" class="em-booking-message-error em-booking-message" style="display: none">
                <p>[:ru]Платеж не возможен[:he]לא ניתן לבצע תשלום[:]</p>
            </div>
            <div id="payment-failed-container" class="em-booking-message-error em-booking-message" style="display: none">
                <p>[:ru]Платеж не прошел[:he]תשלום לא עבר[:]</p>
            </div>
            <div id="payment-success-container" class="em-booking-message-success em-booking-message" style="display: none">
                <p>[:ru]Платеж подтвержден[:he]תשלום בוצע[:]</p>
            </div>
        <?php
            }
        }
    }

    public static $ticket_added;
    public static $ticket_error;
    public static function add_ticket(&$EM_Booking, $ticket_id, $spaces) {
        $args = array('ticket_id'=>$ticket_id, 'ticket_booking_spaces'=> $spaces, 'booking_id'=>$EM_Booking->booking_id);
        if ($EM_Booking->get_event()->get_bookings()->ticket_exists($ticket_id)) {
            $EM_Ticket_Booking = new EM_Ticket_Booking($args);
            $EM_Ticket_Booking->booking = $EM_Booking;
            if (!$EM_Booking->tickets_bookings->add($EM_Ticket_Booking, true)) {
                $EM_Booking->add_error($EM_Booking->tickets_bookings->get_errors());
                self::$ticket_error = true;
            } else {
                self::$ticket_added = true;
            }
        }
    }

    public static $adult_num;
    public static $child_num;
    public static $toddler_num;
    public static $partial_payment;
    public static $presenter_num;
    public static $volunteer_num;
    public static $organizer_num;
    public static $vip_num;
    public static $promo_num;

    public static $child_min_age;
    public static $adult_min_age;

    // calculate number of participants
    public static function calculate_participants($EM_Booking) {
        self::$adult_num = 0;
        self::$child_num = 0;
        self::$toddler_num = 0;
        self::$partial_payment = false;
        self::$presenter_num = 0;
        self::$volunteer_num = 0;
        self::$organizer_num = 0;
        self::$vip_num = 0;
        self::$promo_num = 0;

        // calculate number of adult and child participants
        self::$child_min_age = 2;
        self::$adult_min_age = 12;
        if ($EM_Booking->event_id == 32) {
            // 2026 registration for Limmud Camp
            self::$child_min_age = 5;
            self::$adult_min_age = 18;
        }
        if ($EM_Booking->event_id == 34) {
            // 2026 registration without accomodation
            self::$child_min_age = 5;
            self::$adult_min_age = 18;
        }
        if ($EM_Booking->event_id == 35) {
            // 2026 registration for volunteers
            $participation_type = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['participation_type'], 'ru');
            if ($participation_type == 'без проживания') {
                self::$child_min_age = 5;
                self::$adult_min_age = 18;
            }
        }

        $last_name = '';
        $event_date = date("U", $EM_Booking->get_event()->start()->getTimestamp());
        $attendees_data = EM_Attendees_Form::get_booking_attendees($EM_Booking);
        foreach($EM_Booking->get_tickets_bookings()->tickets_bookings as $EM_Ticket_Booking) {
            if (($EM_Ticket_Booking->get_price() >= 0) && ($EM_Ticket_Booking->get_price() < 1)) {
                if (!empty($attendees_data[$EM_Ticket_Booking->ticket_id])) {
                    foreach($attendees_data[$EM_Ticket_Booking->ticket_id] as $attendee_title => $attendee_data) {
                        $age = 0;
                        $role = '';
                        $vip = false;
                        $promo = false;
                        foreach( $attendee_data as $attendee_label => $attendee_value) {
                            $label = apply_filters('translate_text', $attendee_label, 'ru');
                            if ($label == 'Дата рождения') {
                                $birth_date = explode('/', $attendee_value);
                                if (count($birth_date) == 3) {
                                    // get age from birthdate in DD/MM/YYYY format
                                    $age = (date("md", date("U", mktime(0, 0, 0, $birth_date[1], $birth_date[0], $birth_date[2]))) > date("md", $event_date)
                                        ? ((date("Y", $event_date) - $birth_date[2]) - 1)
                                        : (date("Y", $event_date) - $birth_date[2]));
                                }
                            }
                            if ($label == 'Участвует в качестве') {
                                $role = apply_filters('translate_text', $attendee_value, 'ru');
                            }
                            if ($label == 'Секретный код') {
                                if ($attendee_value[0] == '3') {
                                    $vip = true;
                                }
                                if ($attendee_value[0] == '5') {
                                    $promo = true;
                                }
                            }
                        }

                        if ($age == 0) {
                            continue;
                        }

                        if ($age >= self::$adult_min_age) {
                            self::$adult_num++;
                        } else {
                            if ($age >= self::$child_min_age) {
                                self::$child_num++;
                            } else {
                                self::$toddler_num++;
                            }
                        }

                        if ($vip) {
                            self::$vip_num++;
                        } elseif ($promo) {
                            self::$promo_num++;
                        } else {
                            if ($role == 'волонтер') {
                                self::$volunteer_num++;
                            }
                            if ($role == 'презентер') {
                                self::$presenter_num++;
                            }
                            if ($role == 'организатор') {
                                self::$organizer_num++;
                            }
                        }
                    }
                }
            }
        }

        // some people don't want to disclose their age and therefore are counted as "toddlers"
        if ((self::$adult_num == 0) && (self::$child_num == 0) && (self::$toddler_num > 0)) {
            self::$adult_num = self::$toddler_num;
            self::$toddler_num = 0;
        }

        if (self::$adult_num + self::$child_num > 0) {
            self::$partial_payment = true;
        } else {
            self::$partial_payment = false;
        }
    }

    // fill booking with real tickets
    public static function update_booking(&$EM_Booking) {
        // booking must be in 'Pending' status
        if ($EM_Booking->booking_status != 0) {
            return;
        }

        // booking must not have any real tickets
        foreach($EM_Booking->get_tickets_bookings()->tickets_bookings as $EM_Ticket_Booking) {
            if ($EM_Ticket_Booking->get_price() >= 1) {
                return;
            }
        }

        self::calculate_participants($EM_Booking);

        if (self::$adult_num + self::$child_num == 0) {
            return;
        }

        self::$ticket_added = false;
        self::$ticket_error = false;

        if ($EM_Booking->event_id == 33) {
            // regular 2026 registration
            if (self::$child_num == 0) {
                if (self::$adult_num == 1) {
                    $room_ticket = 378;
                } elseif (self::$adult_num == 2) {
                    $room_ticket = 378;
                } elseif (self::$adult_num == 3) {
                    $room_ticket = 379;
                } else {
                    return;
                }
            } else if (self::$adult_num == 1) {
                if (self::$child_num == 1) {
                    $room_ticket = 380;
                } elseif (self::$child_num == 2) {
                    $room_ticket = 382;
                } else {
                    return;
                }
            } else if (self::$adult_num == 2) {
                if (self::$child_num == 1) {
                    $room_ticket = 381;
                } elseif (self::$child_num == 2) {
                    $room_ticket = 383;
                } elseif (self::$child_num == 3) {
                    $room_ticket = 384;
                } else {
                    return;
                }
            } else {
                return;
            }

            self::add_ticket($EM_Booking, $room_ticket, 1);

            /*
            if (self::$toddler_num > 0) {
                $toddler_ticket = 341;
                self::add_ticket($EM_Booking, $toddler_ticket, self::$toddler_num);
            }
            */

            /*
            $bus_needed = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['bus_needed'], 'ru');
            if (($bus_needed != 'не нужна') && ($bus_needed != 'N/A')) {
                $bus_ticket = 343;
                self::add_ticket($EM_Booking, $bus_ticket, self::$adult_num + self::$child_num);
            }
            */
        }

        if ($EM_Booking->event_id == 34) {
            // no accomodation 2026 registration
            $ticket_type = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['ticket_type'], 'ru');

            if (self::$adult_num > 0) {
                if (str_contains($ticket_type, 'все дни')) {
                    self::add_ticket($EM_Booking, 386, self::$adult_num);
                } else {
                    self::add_ticket($EM_Booking, 387, self::$adult_num);
                }
            }
            if (self::$child_num > 0) {
                if (str_contains($ticket_type, 'все дни')) {
                    self::add_ticket($EM_Booking, 388, self::$child_num);
                } else {
                    self::add_ticket($EM_Booking, 389, self::$child_num);
                }
            }
            /*
            $meal_voucher = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['meal_voucher'], 'ru');
            if (preg_match('/(\d+)\s+ваучер/', $meal_voucher, $matches)) {
                $voucher_count = intval($matches[1]);
                if ($voucher_count > 0) {
                    self::add_ticket($EM_Booking, 390, $voucher_count);
                }
            }
            */
        }

        if ($EM_Booking->event_id == 35) {
            // 2026 registration for volunteers and presenters
            $discount_50_ticket = 0;  # 50% discount for volunteers and presenters
            $discount_70_ticket = 0;  # 70% discount for org committee
            $discount_100_ticket = 0; # 100% discount for VIPs

            $participation_type = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['participation_type'], 'ru');
            if ($participation_type == 'с проживанием') {
                $discount_50_ticket = 403;
                $discount_70_ticket = 405;
                $discount_100_ticket = 409;

                if (self::$child_num == 0) {
                    if (self::$adult_num <= 2) {
                        $room_ticket = 392;
                    } elseif (self::$adult_num == 3) {
                        $room_ticket = 393;
                        $discount_50_ticket = 404;
                        $discount_70_ticket = 406;
                        $discount_100_ticket = 410;
                    } else {
                        return;
                    }
                } else if (self::$adult_num == 2) {
                    if (self::$child_num == 1) {
                        $room_ticket = 395;
                    } elseif (self::$child_num == 2) {
                        $room_ticket = 397;
                    } elseif (self::$child_num == 3) {
                        $room_ticket = 398;
                    } else {
                        return;
                    }
                } else if (self::$adult_num == 1) {
                    if (self::$child_num == 1) {
                        $room_ticket = 394;
                    } elseif (self::$child_num == 2) {
                        $room_ticket = 396;
                    } else {
                        return;
                    }
                } else {
                    return;
                }

                self::add_ticket($EM_Booking, $room_ticket, 1);

                /*
                $bus_needed = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['bus_needed'], 'ru');
                if (($bus_needed != 'не нужна') && ($bus_needed != 'N/A')) {
                    $bus_ticket = 308;
                    self::add_ticket($EM_Booking, $bus_ticket, self::$adult_num + self::$child_num);
                }
                */
            } else {
                $ticket_days = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['ticket_days'], 'ru');
                # do not set $discount_50_ticket and $discount_70_ticket below as we use
                # different discounts for volunteers / presenters / organizers:
                # - volunteers and org committee can register for 3 days only - and get special ticket that includes meals
                # - presenters get 100% discount for 1 day and 50% for 3 days
                if (str_contains($ticket_days, 'три дня')) {
                    $adult_ticket = 399;
                    $child_ticket = 401;
                    $ticket_days_num = 3;
                    $ticket_with_meal = 407;  # special ticket with meal for volunteers and organizers
                    $discount_presenter_ticket = 412;
                    $discount_100_ticket = 413;
                } else {
                    $adult_ticket = 400;
                    $child_ticket = 402;
                    $ticket_days_num = 1;
                    $ticket_with_meal = 0;
                    $discount_presenter_ticket = 408;
                    $discount_100_ticket = 408;
                }

                if (self::$adult_num > 0) {
                    $adult_tickets_num = self::$adult_num;
                    if ($ticket_days_num == 3) {
                        $tickets_with_meal_num = self::$volunteer_num + self::$organizer_num;
                        if (($tickets_with_meal_num > 0) && ($ticket_with_meal > 0)) {
                            self::add_ticket($EM_Booking, $ticket_with_meal, $tickets_with_meal_num);
                            $adult_tickets_num -= $tickets_with_meal_num;
                        }
                    }
                    if ($adult_tickets_num > 0) {
                        self::add_ticket($EM_Booking, $adult_ticket, $adult_tickets_num);
                        if ((self::$presenter_num > 0) && ($discount_presenter_ticket > 0)) {
                            self::add_ticket($EM_Booking, $discount_presenter_ticket, self::$presenter_num);
                        }
                    }
                }
                if (self::$child_num > 0) {
                    self::add_ticket($EM_Booking, $child_ticket, self::$child_num);
                }
                /*
                $tickets_num = self::$adult_num + self::$child_num;
                if ($tickets_num > 0) {
                    self::add_ticket($EM_Booking, $no_accomodation_ticket, $tickets_num);
                }
                */
            }

            $discount_50_num = self::$volunteer_num + self::$presenter_num;
            if (($discount_50_num > 0) && ($discount_50_ticket > 0)) {
                self::add_ticket($EM_Booking, $discount_50_ticket, $discount_50_num);
            }
            if ((self::$organizer_num > 0) && ($discount_70_ticket > 0)) {
                self::add_ticket($EM_Booking, $discount_70_ticket, self::$organizer_num);
            }
            if ((self::$vip_num > 0) && ($discount_100_ticket > 0)) {
                self::add_ticket($EM_Booking, $discount_100_ticket, self::$vip_num);
            }
            /*
            if ((self::$promo_num > 0) && ($discount_promo_ticket > 0)) {
                self::add_ticket($EM_Booking, $discount_promo_ticket, self::$promo_num);
            }
            */

            /*
            $bus_needed = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['bus_needed'], 'ru');
            if (($bus_needed != 'не нужна') && ($bus_needed != 'N/A')) {
                $bus_ticket = 308;
                $discount_bus_ticket = 311;
                if (str_contains($bus_needed, 'Хайфа')) {
                    $bus_ticket = 266;
                    $discount_bus_ticket = 270;
                }

                self::add_ticket($EM_Booking, $bus_ticket, self::$adult_num + self::$child_num);

                $discount_num = self::$volunteer_num + self::$presenter_num + self::$organizer_num + self::$vip_num;
                if ($discount_num > 0) {
                    self::add_ticket($EM_Booking, $discount_bus_ticket, $discount_num);
                }
            }
            */
        }

        if ($EM_Booking->event_id == 25) {
            // limmud 2023 friends meetup registration
            $donation = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['donation'], 'ru');
            $donation = preg_replace('/[^0-9]+/', '', $donation);
            if (!empty($donation)) {
                self::add_ticket($EM_Booking, 323, intval($donation) / 50);
            }
        }

        if ($EM_Booking->event_id == 26) {
            // 2024 one day registration
            $tickets_num = self::$adult_num + self::$child_num;
            if ($tickets_num > 0) {
                self::add_ticket($EM_Booking, 326, $tickets_num);
            }
        }

        if ($EM_Booking->event_id == 27) {
            // 2024 registration for volunteers
            $tickets_num = self::$adult_num + self::$child_num;
            if ($tickets_num > 0) {
                self::add_ticket($EM_Booking, 328, $tickets_num);
            }

            $discount_num = self::$volunteer_num + self::$presenter_num;
            if ($discount_num > 0) {
                self::add_ticket($EM_Booking, 329, $discount_num);
            }
        }

        if ($EM_Booking->event_id == 28) {
            // 2025 registration for Limmud Camp
            $tickets_num = self::$adult_num + self::$child_num;
            if ($tickets_num > 0) {
                self::add_ticket($EM_Booking, 331, $tickets_num);

                $transport = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['transport'], 'ru');
                if ($transport == 'да, заинтересован') {
                    self::add_ticket($EM_Booking, 332, $tickets_num);
                }
            }
        }

        if ($EM_Booking->event_id == 32) {
            // 2026 registration for Limmud Camp
            $adult_ticket_id = 370;
            $child_ticket_id = 371;

            $participation_type = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['participation_type'], 'ru');
            if ($participation_type == 'с проживанием') {
                // we have "early bird" pricing before 2026-05-16
                if (date("U") <= strtotime("2026-05-16")) {
                    $adult_ticket_id = 368;
                    $child_ticket_id = 369;
                }
            } else {
                $adult_ticket_id = 372;
                $child_ticket_id = 373;
            }

            $discount_ticket_id = 374;
            $discount_ticket_num = 0;
            $full_discount_ticket_id = 375;
            $full_discount_ticket_num = 0;
            $comment = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['comment'], 'ru');
            # if comment contains #discount, add discount ticket(s)
            if (str_contains($comment, '#discount')) {
                if ($adult_ticket_id == 370) {
                    # use early bird tickets for "last minute" volunteers
                    $adult_ticket_id = 368;
                    $child_ticket_id = 369;
                }
                if ($adult_ticket_id == 368) {
                    $discount_ticket_num = 1;
                    if (preg_match('/#discount-(\d+)/', $comment, $matches)) {
                        $discount_num = intval($matches[1]);
                        if ($discount_num > 0) {
                            $discount_ticket_num = min($discount_num, self::$adult_num);
                        }
                    }
                }
            }
            # if comment contains #presenter, add full discount ticket(s)
            if (str_contains($comment, '#presenter')) {
                if ($adult_ticket_id == 370) {
                    # use early bird tickets for "last minute" presenters
                    $adult_ticket_id = 368;
                    $child_ticket_id = 369;
                }
                if ($adult_ticket_id == 368) {
                    # with accomodation - presenters gets full discount, family members pay full price
                    $full_discount_ticket_num = 1;
                } elseif ($adult_ticket_id == 372) {
                    # without accomodation - presenter + 1 family member get full discount
                    $full_discount_ticket_id = 376;
                    $full_discount_ticket_num = min(2, self::$adult_num);
                }
            }

            if (self::$adult_num > 0) {
                self::add_ticket($EM_Booking, $adult_ticket_id, self::$adult_num);
            }
            if (self::$child_num > 0) {
                self::add_ticket($EM_Booking, $child_ticket_id, self::$child_num);
            }
            if ($discount_ticket_num > 0) {
                self::add_ticket($EM_Booking, $discount_ticket_id, $discount_ticket_num);
            }
            if ($full_discount_ticket_num > 0) {
                self::add_ticket($EM_Booking, $full_discount_ticket_id, $full_discount_ticket_num);
            }
        }

        if (self::$ticket_added && !self::$ticket_error) {
            $EM_Booking->booking_status = 5;
            $EM_Booking->add_note('Awaiting Payment');
            $EM_Booking->save(false);

            $price = $EM_Booking->get_price();
            $price = floor($price);
            if ($price == 0) {
                $tickets_found = false;
                foreach($EM_Booking->get_tickets_bookings() as $EM_Ticket_Booking) {
                    if ($EM_Ticket_Booking->get_price() >= 1) {
                        $tickets_found = true;
                    }
                }
                if ($tickets_found) {
                    $EM_Booking->booking_status = 1;
                    $EM_Booking->add_note('Approved');
                    $EM_Booking->save();
                }
            } else {
                $EM_Event = $EM_Booking->get_event();
                list($waiting_list_status, $waiting_list_limits) = EM_Limmud_Misc::check_waiting_list($EM_Event, NULL, $EM_Booking);

                $room_limit_behavior = get_post_meta($EM_Event->post_id, '_room_limit_behavior', true);
                if ($room_limit_behavior != 'decline') {
                    if (!EM_Limmud_Misc::check_room_limit($EM_Booking)) {
                        $waiting_list_status = 0;
                    }
                }

                if ($waiting_list_status == 0) {
                    $EM_Booking->booking_status = 8;
                    $EM_Booking->add_note('Waiting List');
                    $EM_Booking->save();
                } else {
                    $EM_Booking->email();
                }
            }
        } elseif (self::$ticket_error) {
            $EM_Booking->save(false);
        }
    }
}

EM_Limmud_Booking::init();
