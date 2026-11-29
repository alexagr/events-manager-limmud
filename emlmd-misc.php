<?php

class EM_Limmud_Misc {
    public static function init() {
        add_filter('manage_event_posts_columns', array(__CLASS__, 'show_edit_columns'), 11, 1);
        add_filter('em_bookings_table_cols_col_action', array(__CLASS__, 'em_bookings_table_cols_col_action'), 10, 2);
        add_action('em_booking', array(__CLASS__, 'em_booking'), 10, 2);
        add_filter('em_booking_set_status', array(__CLASS__, 'em_booking_set_status'), 10, 2);
        add_action('emlmd_hourly_hook', array(__CLASS__, 'emlmd_hourly_hook'));
        add_action('em_bookings_table',array(__CLASS__,'em_bookings_table'), 11, 1);
        add_filter('em_get_currencies', array(__CLASS__, 'em_get_currencies'), 10, 1);
        add_filter('em_booking_calculate_price', array(__CLASS__, 'em_booking_calculate_price'), 10, 2);
        add_filter('em_ticket_is_displayable', array(__CLASS__, 'em_ticket_is_displayable'), 10, 2);
        add_filter('em_booking_form_tickets_cols', array(__CLASS__, 'em_booking_form_tickets_cols'), 10, 2);
        add_filter('em_booking_get_spaces', array(__CLASS__, 'em_booking_get_spaces'), 10, 2);
        add_filter('em_booking_get_person', array(__CLASS__, 'em_booking_get_person'), 10, 2);
        add_filter('em_get_booking', array(__CLASS__, 'em_get_booking'), 10, 1);
        add_filter('em_action_booking_add', array(__CLASS__, 'em_action_booking_add'), 10, 2);
        add_action('em_events_admin_bookings_footer',array(__CLASS__, 'em_events_admin_bookings_footer'), 10, 0);
        add_action('em_event_save_meta_pre',array(__CLASS__, 'em_event_save_meta_pre'), 10, 1);
        add_action('em_booking_form_before_tickets',array(__CLASS__, 'em_booking_form_before_tickets'), 10, 1);
        add_filter('em_bookings_get_pending_spaces', array(__CLASS__, 'em_bookings_get_pending_spaces'), 2, 2);
        add_filter('em_booking_validate', array(__CLASS__, 'em_booking_validate'), 13, 2);
        add_action('em_bookings_single_metabox_footer',array(__CLASS__, 'em_bookings_single_metabox_footer'), 10, 1);
        add_action('em_bookings_single_metabox_footer',array(__CLASS__, 'admin_booking_tickets_order'), 20, 1);
        add_action('em_booking_email_after_send',array(__CLASS__, 'em_booking_email_after_send'), 10, 1);
        add_filter('em_booking_get_total_paid',array(__CLASS__, 'get_total_paid'), 11, 2);
        add_filter('em_booking_get_post', array(__CLASS__, 'record_booking_ip'), 10, 2);
        add_filter('em_bookings_table_cols_template', array(__CLASS__, 'bookings_table_ip_col'), 10, 2);
        add_filter('em_bookings_table_rows_col_booking_ip', array(__CLASS__, 'bookings_table_ip_value'), 10, 5);
    }

    // record IP address of the person submitting a new booking from the public booking form
    // (the form is submitted via admin-ajax.php, so is_admin() can't be used to tell it apart from admin edits)
    // the site is not behind a proxy/CDN, so REMOTE_ADDR is the real client address;
    // X-Forwarded-For / CF-Connecting-IP headers are set by the client and are not trusted
    public static function record_booking_ip($result, $EM_Booking) {
        if (empty($EM_Booking->booking_id) && !empty($_REQUEST['action']) && ($_REQUEST['action'] == 'booking_add')) {
            // admin manual bookings (Events Manager Pro) - verify the nonce so a visitor can't skip logging by adding the parameter
            if (!empty($_REQUEST['manual_booking']) && wp_verify_nonce($_REQUEST['manual_booking'], 'em_manual_booking_' . $EM_Booking->event_id)) {
                return $result;
            }
            $ip = isset($_SERVER['REMOTE_ADDR']) ? filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP) : false;
            $EM_Booking->booking_meta['ip'] = ($ip !== false) ? $ip : '';
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '';
            $EM_Booking->booking_meta['user_agent'] = substr($user_agent, 0, 255);
        }
        return $result;
    }

    public static function bookings_table_ip_col($cols_template, $EM_Bookings_Table) {
        $cols_template['booking_ip'] = 'IP Address';
        return $cols_template;
    }

    public static function bookings_table_ip_value($val, $EM_Booking, $EM_Bookings_Table, $format, $object) {
        $ip = isset($EM_Booking->booking_meta['ip']) ? $EM_Booking->booking_meta['ip'] : '';
        return (($format == 'html') || empty($format)) ? esc_html($ip) : $ip;
    }

    public static function show_edit_columns($columns) {
        if (get_option('dbem_show_event_details') == 'hide') {
            unset($columns['place']);
            unset($columns['description']);
            unset($columns['event_repeating']);
        }
        return $columns;
    }

    public static function em_bookings_table_cols_col_action($booking_actions, $EM_Booking) {
        if (($EM_Booking->booking_status == 6) || ($EM_Booking->booking_status == 7) || ($EM_Booking->booking_status == 8)) {
            $booking_actions = array(
                'approve' => '<a class="em-bookings-approve" href="'.em_add_get_params($url, array('action'=>'bookings_approve', 'booking_id'=>$EM_Booking->booking_id)).'">'.__('Approve','events-manager').'</a>',
                'reject' => '<a class="em-bookings-reject" href="'.em_add_get_params($url, array('action'=>'bookings_reject', 'booking_id'=>$EM_Booking->booking_id)).'">'.__('Reject','events-manager').'</a>',
                'delete' => '<span class="trash"><a class="em-bookings-delete" href="'.em_add_get_params($url, array('action'=>'bookings_delete', 'booking_id'=>$EM_Booking->booking_id)).'">'.__('Delete','events-manager').'</a></span>',
                'edit' => '<a class="em-bookings-edit" href="'.em_add_get_params($EM_Booking->get_event()->get_bookings_url(), array('booking_id'=>$EM_Booking->booking_id, 'em_ajax'=>null, 'em_obj'=>null)).'">'.__('Edit/View','events-manager').'</a>',
            );
        }
        if (get_option('dbem_admin_actions') == 'edit') {
            unset($booking_actions['approve']);
            unset($booking_actions['reject']);
            unset($booking_actions['unapprove']);
        }
        return $booking_actions;
    }

    public static function em_booking($EM_Booking, $booking_data) {
        unset($EM_Booking->status_array[4]); // remove Online Payment option
        $EM_Booking->status_array[6] = 'No Payment';
        $EM_Booking->status_array[7] = 'Partially Paid';
        $EM_Booking->status_array[8] = 'Waiting List';
    }

    public static function em_booking_set_status($result, $EM_Booking) {
        if ($EM_Booking->booking_status == 5) {
            $EM_Booking->add_note('Awaiting Payment');
        }
        if ($EM_Booking->booking_status == 1) {
            $EM_Booking->add_note('Approved');
        }
        if ($EM_Booking->booking_status == 2) {
            $EM_Booking->add_note('Rejected');
        }
        if ($EM_Booking->booking_status == 6) {
            $EM_Booking->add_note('No Payment');
        }
        if ($EM_Booking->booking_status == 7) {
            $EM_Booking->add_note('Partially Paid');
        }
        if ($EM_Booking->booking_status == 8) {
            $EM_Booking->add_note('Waiting List');
        }
        return $result;
    }

    static function em_bookings_table($EM_Bookings_Table){
        $EM_Bookings_Table->statuses['no-payment'] = array('label'=>'No Payment', 'search'=>6);
        $EM_Bookings_Table->statuses['partially-paid'] = array('label'=>'Partially Paid', 'search'=>7);
        $EM_Bookings_Table->statuses['waiting-list'] = array('label'=>'Waiting List', 'search'=>8);
        unset($EM_Bookings_Table->statuses['awaiting-online']);
        $EM_Bookings_Table->statuses['awaiting-payment'] = array('label'=>'Awaiting Payment', 'search'=>5);
        $EM_Bookings_Table->statuses['needs-attention']['search'] = array(0,5,7,8);
        $EM_Bookings_Table->status = ( !empty($_REQUEST['status']) && array_key_exists($_REQUEST['status'], $EM_Bookings_Table->statuses) ) ? $_REQUEST['status']:get_option('dbem_default_bookings_search','needs-attention');
    }

    public static function emlmd_hourly_hook() {
        // EM_Pro::log('emlmd_hourly_hook', 'general', true);
        $diffdays = intval(get_option('dbem_days_for_payment', '0'));
        if ($diffdays == 0) {
            return;
        }

        $events = EM_Events::get(array('scope'=>'future'));
        foreach ($events as $EM_Event) {
            $EM_Bookings = $EM_Event->get_bookings(true);
            foreach ($EM_Bookings->bookings as $EM_Booking) {
                if ($EM_Booking->booking_status == 5) {
                    // EM_Pro::log('#'.$EM_Booking->booking_id.' email='.$EM_Booking->get_person()->user_email, 'general', true);
                    $date_now = date_create();
                    $date_await_payment = $date_now;

                    $no_expiration = false;
                    foreach ($EM_Booking->get_notes() as $note) {
                        if ($note['note'] == 'Awaiting Payment') {
                            $date_note = date_create();
                            date_timestamp_set($date_note, $note['timestamp']);

                            if (($date_await_payment == $date_now) || ($date_note > $date_await_payment)) {
                                $date_await_payment = $date_note;
                            }
                        }
                        if ($note['note'] == 'No Expiration') {
                            $no_expiration = true;
                            break;
                        }
                    }

                    if ($no_expiration) {
                        continue;
                    }

                    $payment_reminder = false;
                    foreach ($EM_Booking->get_notes() as $note) {
                        if ($note['note'] == 'Payment Reminder') {
                            $date_note = date_create();
                            date_timestamp_set($date_note, $note['timestamp']);

                            if ($date_note > $date_await_payment) {
                                $payment_reminder = true;
                                break;
                            }
                        }
                    }

                    $diffdays = intval(get_option('dbem_days_for_payment', '0'));
                    /*
                    $weekday = intval(date_format($date_await_payment, "w"));
                    if ($weekday > (4 - $diffdays)) {
                        $diffdays += 2;
                    }
                    */
                    $diff = date_diff($date_await_payment, $date_now);

                    // EM_Pro::log('d='.$diff->d.' diffdays='.$diffdays.' payment_reminder='.$payment_reminder, 'general', true);

                    $discount = false;
                    foreach($EM_Booking->get_tickets_bookings() as $EM_Ticket_Booking) {
                        if ($EM_Ticket_Booking->get_price() < 0) {
                            $discount = true;
                        }
                    }

                    if (($diff->d >= $diffdays) && !$discount) {
                        if ((int)$EM_Booking->get_total_paid() > 0) {
                            $EM_Booking->set_status(7);
                            EM_Pro::log('move to Partially Paid #'.$EM_Booking->booking_id.' email='.$EM_Booking->get_person()->user_email, 'general', true);
                        } else {
                            $EM_Booking->set_status(6);
                            EM_Pro::log('move to No Payment #'.$EM_Booking->booking_id.' email='.$EM_Booking->get_person()->user_email, 'general', true);
                        }
                    }

                    if (($diff->d == ($diffdays - 1)) && !$payment_reminder) {
                        $msg = array( 'user'=> array('subject'=>'', 'body'=>''), 'admin'=> array('subject'=>'', 'body'=>''));
                        $msg['user']['subject'] = get_option('dbem_bookings_email_payment_reminder_subject');
                        $msg['user']['body'] = get_option('dbem_bookings_email_payment_reminder_body');

                        $output_type = get_option('dbem_smtp_html') ? 'html':'email';
                        if (!empty($msg['user']['subject'])) {
                            $msg['user']['subject'] = $EM_Booking->output($msg['user']['subject'], 'raw');
                            $msg['user']['body'] = $EM_Booking->output($msg['user']['body'], $output_type);
                            $EM_Booking->email_send( $msg['user']['subject'], $msg['user']['body'], $EM_Booking->get_person()->user_email);
                        }
                        $EM_Booking->add_note("Payment Reminder");
                        EM_Pro::log('send payment reminder #'.$EM_Booking->booking_id.' email='.$EM_Booking->get_person()->user_email, 'general', true);
                    }
                }
            }
        }
    }

    public static function em_get_currencies($currencies) {
        $currencies->names['ILS'] = 'ILS - Israeli Shekel';
        $currencies->symbols['ILS'] = '&#8362;';
        $currencies->true_symbols['ILS'] = '₪';
        return $currencies;
    }

    public static function em_booking_calculate_price($price, $booking) {
        // round the price after calculation (we use prices less that $1 for tickets that collect information about participants)
        return floor($price);
    }

    public static function em_ticket_is_displayable($result, $ticket, $ignore_guest_restrictions = false, $ignore_member_restrictions = false) {
        // display only tickets that collect information about participants (i.e. have price less than $1)
        if (($ticket->ticket_price < 0) || ($ticket->ticket_price >= 1)) {
            $result = false;
        }
        return $result;
    }

    public static function em_booking_form_tickets_cols($columns, $EM_Event) {
        // hide price - 'cause we are displaying tickets that collect information about participants
        unset($columns['price']);

        // change ticket type and spaces titles
        // $columns['type'] = "<h5>[:ru]Количество участников[:he]מספר משתתפים/ות[:]</h5>";
        // $columns['spaces'] = "<h5>#</h5>";
        $columns['type'] = "";
        $columns['spaces'] = "";
        return $columns;
    }


    public static function em_booking_get_spaces($spaces, $obj) {
        // count only tickets that collect information about participants (i.e. have price less than $1)
        if (get_option('dbem_show_admin_tickets') == 'ignore') {
            if (get_class($obj) == 'EM_Tickets') {
                $spaces = 0;
                foreach( $obj->tickets as $EM_Ticket ){
                    if (($EM_Ticket->ticket_price >= 0) && ($EM_Ticket->ticket_price < 1)) {
                        $spaces += $EM_Ticket->get_spaces();
                    }
                }
            }
            if (get_class($obj) == 'EM_Tickets_Bookings') {
                $spaces = 0;
                foreach( $obj->tickets_bookings as $EM_Ticket_Booking) {
                    if (($EM_Ticket_Booking->get_ticket()->ticket_price >= 0) && ($EM_Ticket_Booking->get_ticket()->ticket_price < 1)) {
                        $spaces += $EM_Ticket_Booking->get_spaces();
                    }
                }
            }
            if (get_class($obj) == 'EM_Booking') {
                $spaces = $obj->get_tickets_bookings()->get_spaces();
            }
        }
        return $spaces;
    }

    public static function em_booking_get_person($EM_Person, $EM_Booking) {
        if ((($EM_Person->display_name == 'Guest User') || ($EM_Person->display_name == 'Гость') || ($EM_Person->display_name == 'משתמש אורח')) && isset($EM_Booking->booking_meta['attendees'])) {
            // calculate person name from attendee details of the most expensive 'person' ticket
            $price = -1;
            foreach ($EM_Booking->get_tickets_bookings()->tickets_bookings as $EM_Ticket_Booking ) {
                if (isset($EM_Booking->booking_meta['attendees'][$EM_Ticket_Booking->ticket_id][0]) &&
                    isset($EM_Booking->booking_meta['attendees'][$EM_Ticket_Booking->ticket_id][0]['attendee_first_name'])) {
                    if (($EM_Ticket_Booking->get_ticket()->ticket_price > $price) && ($EM_Ticket_Booking->get_ticket()->ticket_price < 1))
                    {
                        $price = $EM_Ticket_Booking->get_ticket()->ticket_price;
                        $EM_Person->first_name = $EM_Booking->booking_meta['attendees'][$EM_Ticket_Booking->ticket_id][0]['attendee_first_name'];
                        $EM_Person->last_name = $EM_Booking->booking_meta['attendees'][$EM_Ticket_Booking->ticket_id][0]['attendee_last_name'];
                        $EM_Person->display_name = $EM_Person->first_name . " " . $EM_Person->last_name;
                    }
                }
            }
        }
        return $EM_Person;
    }

    public static function em_get_booking($EM_Booking) {
        // allow non-admin users to manage bookings - so that we can add notes and update them from custom hooks
        $EM_Booking->manage_override = true;
        return $EM_Booking;
    }

    public static function em_action_booking_add($return, $EM_Booking) {
        // redirect user to booking details page upon successful Booking submission
        if ($return['result'] && (get_option('dbem_automatic_payment') == 'enable')) {
            $my_booking_summary_page_id = get_option('dbem_booking_summary_page');
            if ($my_booking_summary_page_id != 0) {
                $return['redirect'] = get_post_permalink($my_booking_summary_page_id) . '&booking_id=' . $EM_Booking->booking_id . '&secret=' . md5($EM_Booking->person->user_email) . '&scroll=true';
            }
        }
        return $return;
    }

    public static function em_events_admin_bookings_footer(){
        global $EM_Event;
        $waiting_list = get_post_meta($EM_Event->post_id, '_waiting_list', true);
        $room_limit = get_post_meta($EM_Event->post_id, '_room_limit', true);
        $room_limit_behavior = get_post_meta($EM_Event->post_id, '_room_limit_behavior', true);
        $event_label = get_post_meta($EM_Event->post_id, '_event_label', true);
		?>
        <p>
            <label>Waiting List</label>
            <input type="text" name="waiting_list" size="30" value="<?php echo $waiting_list; ?>" /><br />
            <em>Defines amount of available rooms/spaces after which tickets will be moved to &quot;Waiting List&quot;. Syntax #1: comma-separated list of hotel_name=rooms_num, where hotel_name is partial &quot;hotel_name&quot; booking attribute - e.g. &quot;King Solomon=30,Club=50,Astoria=0&quot;. Syntax #2: limit number of bookings - &quot;bookings=50&quot;. Syntax #3: limit number of spaces - &quot;spaces=150&quot;. Syntax #4 (only for events with &quot;participation_type&quot; attribute): limit number of rooms / spaces without accomodation - &quot;rooms=70&quot; or &quot;no-accomodation=50&quot;. Leave blank for no limit.</em>
        </p>
        <p>
            <label>Room Limit</label>
            <input type="text" name="room_limit" size="40" value="<?php echo $room_limit; ?>" /> <select name="room_limit_behavior"><option value="decline" <?php if ($room_limit_behavior == 'decline') echo 'selected'; ?>>Decline submit</option><option value="waiting-list" <?php if ($room_limit_behavior != 'decline') echo 'selected'; ?>>Waiting list</option></select><br />
            <em>Defines limit for specific room types. Syntax: comma-separated list of &quot;configuration1|configuration2|...=limit&quot;, where each &quot;configuration&quot; is &quot;adults_num+children_num&quot;. For example: &quot;3+0|2+1=15,2+3=8&quot;. Leave blank for no limit.</em>
        </p>
        <p>
            <label>Event Label</label>
            <input type="text" name="event_label" size="80" value="<?php echo $event_label; ?>" /><br />
            <em>Event label in three languages: Russian|Hebrew|English. Do not include year.</em>
        </p>
		<?php
	}

    public static function em_event_save_meta_pre($EM_Event){
        if( !empty($EM_Event->duplicated) ) return; //if just duplicated, we ignore this and let EM carry over duplicate event data
        if( !empty($_REQUEST['waiting_list']) && (strlen($_REQUEST['waiting_list']) > 3)) {
            update_post_meta($EM_Event->post_id, '_waiting_list', $_REQUEST['waiting_list']);
        }
        else {
            update_post_meta($EM_Event->post_id, '_waiting_list', '');
        }
        if( !empty($_REQUEST['room_limit']) && (strlen($_REQUEST['room_limit']) > 3)) {
            update_post_meta($EM_Event->post_id, '_room_limit', $_REQUEST['room_limit']);
        }
        else {
            update_post_meta($EM_Event->post_id, '_room_limit', '');
        }
        if( !empty($_REQUEST['room_limit_behavior']) && (($_REQUEST['room_limit_behavior'] == 'decline') || ($_REQUEST['room_limit_behavior'] == 'waiting-list'))) {
            update_post_meta($EM_Event->post_id, '_room_limit_behavior', $_REQUEST['room_limit_behavior']);
        }
        else {
            update_post_meta($EM_Event->post_id, '_room_limit_behavior', 'decline');
        }
        if( !empty($_REQUEST['event_label']) && (strlen($_REQUEST['event_label']) > 3)) {
            update_post_meta($EM_Event->post_id, '_event_label', $_REQUEST['event_label']);
        }
        else {
            update_post_meta($EM_Event->post_id, '_event_label', '');
        }
	}

    public static function get_waiting_list_config($EM_Event) {
        // parse "waiting_list" meta-data variable into associative array of limit name => configured value
        // "waiting_list" meta-data variable supports the following syntaxes:
        //   - comma-separated list of hotel_name=rooms_available - e.g. "King Solomon=30,Club Hotel=50,Astoria=0"
        //     where:
        //       - hotel_name is unique, but possibly partial, hotel name - taken from "hotel_name" event variable
        //       - rooms_available is number of rooms available in specific hotel
        //   - limit on number of bookings - e.g. "bookings=50"
        //   - limit on number of spaces - e.g. "spaces=50"
        //   - limit on number of rooms / spaces without accomodation - e.g. "rooms=70" or "no-accomodation=50"
        $waiting_list_limits = array();
        $waiting_list = get_post_meta($EM_Event->post_id, '_waiting_list', true);
        if (empty($waiting_list) || (strlen($waiting_list) <= 3)) {
            return $waiting_list_limits;
        }

        foreach (explode(",", $waiting_list) as $waiting_list_str) {
            $waiting_list_data = explode("=", $waiting_list_str);
            if ((count($waiting_list_data) != 2) || !is_numeric($waiting_list_data[1]))
                continue;

            $waiting_list_limits[$waiting_list_data[0]] = intval($waiting_list_data[1]);
        }
        return $waiting_list_limits;
    }

    // booking statuses that are counted towards "waiting_list" and "room_limit" limits
    // (except "spaces" limit - which is calculated by Events Manager):
    // Pending, Approved, Awaiting Payment, Partially Paid
    public static $limits_counted_statuses = array(0, 1, 5, 7);

    public static function get_waiting_list_booking_counts($EM_Booking, $waiting_list_limits) {
        // return associative array of limit name => amount that booking is counted towards this limit
        // (booking status is not checked here; "spaces" limit is not handled here)
        $count = 1;
        $hotel_name = '';
        if (array_key_exists('hotel_name', $EM_Booking->booking_meta['booking'])) {
            $hotel_name = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['hotel_name'], 'ru');
        }
        $limit_name = '';
        if (array_key_exists('room_type', $EM_Booking->booking_meta['booking']) && array_key_exists('participation_type', $EM_Booking->booking_meta['booking'])) {
            $participation_type = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['participation_type'], 'ru');
            if ($participation_type == 'с проживанием') {
                $limit_name = 'rooms';
            } else {
                $limit_name = 'no-accomodation';
                $count = $EM_Booking->get_spaces();
            }
        }

        $counts = array();
        foreach ($waiting_list_limits as $key => $value) {
            if ((!empty($hotel_name) && str_contains($hotel_name, $key)) || (!empty($limit_name) && ($key == $limit_name)) || ($key == "bookings")) {
                $counts[$key] = $count;
            }
        }
        return $counts;
    }

    public static function check_waiting_list($EM_Event, $booking_hotel_name=NULL, $EM_Booking_current=NULL) {
        // check that event has enough spaces available - as per "waiting_list" meta-data variable
        // if $booking_hotel_name is not NULL - check rooms in specific hotel
        // if $EM_Booking_current is not NULL - check whether this (already submitted) booking fits within the limits,
        //   i.e. it is counted towards the limits and limit of N allows exactly N bookings/rooms/spaces;
        //   only limits that this booking is counted towards are checked (e.g. booking without accomodation is not
        //   affected by "rooms" limit) - and booking that is not counted towards any limit always fits;
        //   otherwise - check whether there is room for one more booking (in any of the limits)
        // return array(status, waiting_list_limits), where:
        //   status:
        //     0 - spaces are not available in all hotels
        //     1 - spaces are not available in $booking_hotel_name, but available in some other hotel
        //     2 - spaces are available
        //   waiting_list_limits: associative array of hotel names and remaining spaces
        //     (if "spaces" limit is defined - only it is checked, and other limits are returned as configured)

        $waiting_list_limits = self::get_waiting_list_config($EM_Event);
        if (empty($waiting_list_limits)) {
            return array(2, $waiting_list_limits);
        }

        $EM_Bookings = $EM_Event->get_bookings();

        foreach ($waiting_list_limits as $key => $value) {
            if ($key == "spaces") {
                $booked_spaces = $EM_Bookings->get_booked_spaces(true);
                if (get_option('dbem_bookings_approval_reserved')) {
                    $booked_spaces += $EM_Bookings->get_pending_spaces(true);
                }
                $waiting_list_limits[$key] = $value - $booked_spaces;
                if (!empty($EM_Booking_current)) {
                    // current booking is in "Awaiting Payment" status - so it is not counted in booked / pending spaces
                    if ($booked_spaces + $EM_Booking_current->get_spaces(true) > $value) {
                        return array(0, $waiting_list_limits);
                    }
                } elseif ($booked_spaces >= $value) {
                    return array(0, $waiting_list_limits);
                }
                return array(2, $waiting_list_limits);
            }
        }

        // collect bookings that are counted towards the limits
        // current booking (if any) is always counted - and taken from $EM_Booking_current, as event bookings may be cached
        $current_booking_id = empty($EM_Booking_current) ? 0 : intval($EM_Booking_current->booking_id);
        $counted_bookings = array();
        foreach ($EM_Bookings->bookings as $EM_Booking) {
            if (($current_booking_id != 0) && (intval($EM_Booking->booking_id) == $current_booking_id)) {
                continue;
            }
            if (in_array($EM_Booking->booking_status, self::$limits_counted_statuses)) {
                $counted_bookings[] = $EM_Booking;
            }
        }
        if (!empty($EM_Booking_current)) {
            $counted_bookings[] = $EM_Booking_current;
        }

        // limits that current booking is counted towards - may reach 0 (but not go below it)
        $current_booking_limits = array();
        foreach ($counted_bookings as $EM_Booking) {
            foreach (self::get_waiting_list_booking_counts($EM_Booking, $waiting_list_limits) as $key => $count) {
                $waiting_list_limits[$key] -= $count;
                if ($EM_Booking === $EM_Booking_current) {
                    $current_booking_limits[$key] = true;
                }
            }
        }

        if (!empty($EM_Booking_current)) {
            // submitted booking must fit within all limits that it is counted towards
            foreach ($current_booking_limits as $key => $counted) {
                if ($waiting_list_limits[$key] < 0) {
                    return array(0, $waiting_list_limits);
                }
            }
            return array(2, $waiting_list_limits);
        }

        // no current booking - some limit must have room for at least one more booking
        $rooms_available = false;
        foreach ($waiting_list_limits as $key => $value) {
            if ($value >= 1) {
                $rooms_available = true;
            }
        }
        if (!$rooms_available) {
            return array(0, $waiting_list_limits);
        }

        if (empty($booking_hotel_name)) {
            return array(2, $waiting_list_limits);
        }

        $booking_hotel_rooms_available = true;
        foreach ($waiting_list_limits as $key => $value) {
            if (str_contains($booking_hotel_name, $key) && ($value < 1)) {
                $booking_hotel_rooms_available = false;
            }
        }
        if ($booking_hotel_rooms_available) {
            return array(2, $waiting_list_limits);
        } else {
            return array(1, $waiting_list_limits);
        }
    }

    public static function get_room_limit_config($EM_Event) {
        // parse "room_limit" meta-data variable into array of array('configurations'=>array of room types, 'limit'=>N)
        // "room_limit" meta-data variable contains comma-separated list of <configurations>=<limit>, where:
        // <configurations> is <configuration1>|<configuration2>|...
        // and each <configuration> is <adult_num>+<child_num>:
        // e.g. "3+0|2+1=15,3+2=8"
        $room_limits = array();
        $room_limit = get_post_meta($EM_Event->post_id, '_room_limit', true);
        if (empty($room_limit) || (strlen($room_limit) <= 3)) {
            return $room_limits;
        }

        foreach (explode(",", $room_limit) as $room_limit_str) {
            $room_limit_data = explode("=", $room_limit_str);
            if ((count($room_limit_data) != 2) || !is_numeric($room_limit_data[1]))
                continue;

            $room_limits[] = array('configurations'=>explode("|", $room_limit_data[0]), 'limit'=>intval($room_limit_data[1]));
        }
        return $room_limits;
    }

    public static function get_booking_room_type($EM_Booking) {
        // return booking room type as "<adult_num>+<child_num>", or NULL if booking has no room (no accomodation)
        // note: overrides EM_Limmud_Booking participants numbers (as calculated for this booking)
        if (!array_key_exists('room_type', $EM_Booking->booking_meta['booking'])) {
            return NULL;
        }
        if (array_key_exists('participation_type', $EM_Booking->booking_meta['booking'])) {
            $participation_type = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['participation_type'], 'ru');
            if ($participation_type == 'без проживания') {
                return NULL;
            }
        }
        EM_Limmud_Booking::calculate_participants($EM_Booking);
        return strval(EM_Limmud_Booking::$adult_num) . '+' . strval(EM_Limmud_Booking::$child_num);
    }

    public static function check_room_limit($EM_Booking) {
        // check that event has enough rooms of specific type available - as per "room_limit" meta-data variable
        // (booking itself is not counted - so limit of N allows exactly N rooms; bookings without accomodation are not limited)
        // return status (bool)

        $EM_Event = $EM_Booking->get_event();
        $room_type = self::get_booking_room_type($EM_Booking);
        if (is_null($room_type)) {
            return true;
        }

        $result = true;
        foreach (self::get_room_limit_config($EM_Event) as $room_limit) {
            if (in_array($room_type, $room_limit['configurations'], true)) {
                $count = 0;
                foreach ($EM_Event->get_bookings()->bookings as $EM_Other_Booking) {
                    if ($EM_Other_Booking->booking_id == $EM_Booking->booking_id) {
                        continue;
                    }
                    if (!in_array($EM_Other_Booking->booking_status, self::$limits_counted_statuses)) {
                        continue;
                    }
                    $other_room_type = self::get_booking_room_type($EM_Other_Booking);
                    if (!is_null($other_room_type) && in_array($other_room_type, $room_limit['configurations'], true)) {
                        $count++;
                    }
                }
                $result = ($count < $room_limit['limit']);
                break;
            }
        }

        // restore participants numbers of the checked booking - callers use them (e.g. in error messages)
        EM_Limmud_Booking::calculate_participants($EM_Booking);
        return $result;
    }

    public static function em_booking_form_before_tickets($EM_Event) {
        list($waiting_list_status, $waiting_list_limits) = self::check_waiting_list($EM_Event);
        if ($waiting_list_status == 0) {
            ?>
            <div class="info">
                [:ru]В связи с большим количеством поступивших заявок, места с проживанием закончились. Вы можете записаться в лист ожидания и мы свяжемся с вами, если освободятся места.[:he]עקב ביקוש רב המקומות עם לינה אזלו. אתם/ן יכולים/ות להירשם לרשימת המתנה וניצור אתכם/ן קשר במידה והמקומות יתפנו.[:]
            </div>
            <?php
            return;
        }

        if (empty($waiting_list_limits)) {
            return;
        }

        /*
        // specific logic for Limmud 2022
        if (array_key_exists("King Solomon", $waiting_list_limits) && array_key_exists("Club", $waiting_list_limits) && array_key_exists("Astoria", $waiting_list_limits)) {
            if ($waiting_list_limits["King Solomon"] > 0) {
                if ($waiting_list_limits["Club"] > 0) {
                    if ($waiting_list_limits["Astoria"] > 0) {
                        ?>
                        <div id="hotels-solomon-club-astoria">
                            &nbsp;
                        </div>
                        <?php
                    } else {
                        ?>
                        <div id="hotels-solomon-club" class="info">
                            [:ru]В связи с большим количеством поступивших заявок, места в гостинице Astoria закончились. Вы можете заказать места в гостиницах King Solomon / המלך שלמה и Club Hotel.[:he]עקב ביקוש רב המקומות במלון אסטוריה אזלו. אתם יכולים להזמין מקומות במלונות המלך שלמה וקלאב הוטל.[:]
                        </div>
                        <?php
                    }
                } else {
                    if ($waiting_list_limits["Astoria"] > 0) {
                        ?>
                        <div id="hotels-solomon-astoria" class="info">
                            [:ru]В связи с большим количеством поступивших заявок, места в гостинице Club Hotel закончились. Вы можете заказать места в гостиницах King Solomon / המלך שלמה и Astoria.[:he]עקב ביקוש רב המקומות במלון קלאב הוטל אזלו. אתם יכולים להזמין מקומות במלונות המלך שלמה ואסטוריה.[:]
                        </div>
                        <?php
                    } else {
                        ?>
                        <div id="hotels-solomon" class="info">
                            [:ru]В связи с большим количеством поступивших заявок, места в гостиницах Club Hotel и Astoria закончились. Вы можете заказать места в гостинице King Solomon / המלך שלמה.[:he]עקב ביקוש רב המקומות במלונות קלאב הוטל ואסטוריה אזלו. אתם יכולים להזמין מקומות במלון המלך שלמה.[:]
                        </div>
                        <?php
                    }
                }
            } else {
                if ($waiting_list_limits["Club"] > 0) {
                    if ($waiting_list_limits["Astoria"] > 0) {
                        ?>
                        <div id="hotels-club-astoria" class="info">
                            [:ru]В связи с большим количеством поступивших заявок, места в гостинице King Solomon / המלך שלמה закончились. Вы можете заказать места в гостиницах Club Hotel и Astoria.[:he]עקב ביקוש רב המקומות במלון המלך שלמה אזלו. אתם יכולים להזמין מקומות במלונות קלאב הוטל ואסטוריה.[:]
                        </div>
                        <?php
                    } else {
                        ?>
                        <div id="hotels-club" class="info">
                            [:ru]В связи с большим количеством поступивших заявок, места в гостиницах King Solomon / המלך שלמה и Astoria закончились. Вы можете заказать места в гостинице Club Hotel.[:he]עקב ביקוש רב המקומות במלונות המלך שלמה ואסטוריה אזלו. אתם יכולים להזמין מקומות במלון קלאב הוטל.[:]
                        </div>
                        <?php
                    }
                } else {
                    if ($waiting_list_limits["Astoria"] > 0) {
                        ?>
                        <div id="hotels-astoria" class="info">
                            [:ru]В связи с большим количеством поступивших заявок, места в гостиницах King Solomon / המלך שלמה и Club Hotel закончились. Вы можете заказать места в гостинице Astoria.[:he]עקב ביקוש רב המקומות במלונות המלך שלמה וקלאב הוטל אזלו. אתם יכולים להזמין מקומות במלון אסטוריה.[:]
                        </div>
                        <?php
                    }
                }
            }
            return;
        }

        if (array_key_exists("King Solomon", $waiting_list_limits) && array_key_exists("Club", $waiting_list_limits)) {
            if ($waiting_list_limits["King Solomon"] > 0) {
                if ($waiting_list_limits["Club"] > 0) {
                    ?>
                    <div id="hotels-solomon-club">
                        &nbsp;
                    </div>
                    <?php
                } else {
                    ?>
                    <div id="hotels-solomon" class="info">
                        [:ru]В связи с большим количеством поступивших заявок, места в гостинице Club Hotel закончились. Вы можете заказать места в гостинице King Solomon / המלך שלמה.[:he]עקב ביקוש רב המקומות במלון קלאב הוטל אזלו. אתם יכולים להזמין מקומות במלון המלך שלמה.[:]
                    </div>
                    <?php
                }
            } else {
                if ($waiting_list_limits["Club"] > 0) {
                    ?>
                    <div id="hotels-club" class="info">
                        [:ru]В связи с большим количеством поступивших заявок, места в гостинице King Solomon / המלך שלמה закончились. Вы можете заказать места в гостинице Club Hotel.[:he]עקב ביקוש רב המקומות במלון המלך שלמה אזלו. אתם יכולים להזמין מקומות במלון קלאב הוטל.[:]
                    </div>
                    <?php
                }
            }
            return;
        }
        */
    }

    public static function em_booking_validate($result, $EM_Booking) {
        if (array_key_exists('additional_emails', $EM_Booking->booking_meta['booking'])) {
            $additional_emails = $EM_Booking->booking_meta['booking']['additional_emails'];
            $additional_emails = preg_replace('/[\s,]+/', ' ', $additional_emails);
            $additional_emails = trim($additional_emails);
            $additional_emails_array = explode(' ', $additional_emails);
            foreach ($additional_emails_array as $additional_email) {
                if (!empty($additional_email) && !is_email($additional_email)) {
                    $EM_Booking->add_error(__('[:ru]Неправильный дополнительный Email адрес[:he]כתובת דוא"ל נוספת לא חוקית[:]') . ' ' . $additional_email);
                    $result = false;
                }
            }
        }

        // meal vouchers for no-accomodation in 2025
        if (array_key_exists('meal_voucher', $EM_Booking->booking_meta['booking'])) {
            $meal_voucher = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['meal_voucher'], 'ru');
            $max_vouchers_per_person = 4;
            if (array_key_exists('ticket_type', $EM_Booking->booking_meta['booking'])) {
                $ticket_type = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['ticket_type'], 'ru');
                if (str_contains($ticket_type, 'все дни')) {
                    $max_vouchers_per_person = 4;
                } elseif (str_contains($ticket_type, 'пятница')) {
                    $max_vouchers_per_person = 2;
                } else {
                    $max_vouchers_per_person = 1;
                }
            }
            if (preg_match('/(\d+)\s+ваучер/', $meal_voucher, $matches)) {
                $voucher_count = intval($matches[1]);
                EM_Limmud_Booking::calculate_participants($EM_Booking);
                if ($voucher_count > $max_vouchers_per_person * (EM_Limmud_Booking::$adult_num + EM_Limmud_Booking::$child_num)) {
                    $EM_Booking->add_error(__('[:ru]Максимальное количество ваучеров на питание - ' . $max_vouchers_per_person . ' на человека[:he]מספר הארוחות המקסימלי הוא ' . $max_vouchers_per_person . ' לכל משתתף/ת[:]'));
                    $result = false;
                }
            }
        }

        if (!array_key_exists('room_type', $EM_Booking->booking_meta['booking'])) {
            return $result;
        }

        if (array_key_exists('participation_type', $EM_Booking->booking_meta['booking'])) {
            $participation_type = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['participation_type'], 'ru');
            if ($participation_type == 'без проживания') {
                return $result;
            }
        }

        if (array_key_exists('hotel_name', $EM_Booking->booking_meta['booking'])) {
            $hotel_name = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['hotel_name'], 'ru');
            if (empty($EM_Booking->booking_status)) {
                list($waiting_list_status, $waiting_list_limits) = self::check_waiting_list($EM_Booking->get_event(), $hotel_name);
                if ($waiting_list_status == 1) {
                    $EM_Booking->add_error(__('[:ru]Места в выбранной гостинице закончились - выберите другую гостиницу[:he]במלון הנבחר נגמרו מקומות - נא לבחור מלון אחר[:]'));
                    $result = false;
                }
            }
        }

        // check room limit is also done in emlmd-booking.php - and moves booking to waiting list
        $room_limit_behavior = get_post_meta($EM_Booking->get_event()->post_id, '_room_limit_behavior', true);
        if ($room_limit_behavior == 'decline') {
            if (!self::check_room_limit($EM_Booking)) {
                if (EM_Limmud_Booking::$child_num > 0) {
                    $EM_Booking->add_error(__('[:ru]Номера для ' . strval(EM_Limmud_Booking::$adult_num) . ' взрослых и ' . strval(EM_Limmud_Booking::$child_num) . ' детей закончились[:he]חדרים ל-' . strval(EM_Limmud_Booking::$adult_num) . ' מבוגרים/ות ו-' . strval(EM_Limmud_Booking::$child_num) . ' ילדים/ות נגמרו[:]'));
                } else {
                    if (EM_Limmud_Booking::$adult_num == 1) {
                        # $EM_Booking->add_error(__('[:ru]Одноместные номера закончились[:he]חדרים ליחידים נגמרו[:]'));
                        $EM_Booking->add_error(__('[:ru]Двухместные номера закончились[:he]חדרים זוגיים נגמרו[:]'));
                    } elseif (EM_Limmud_Booking::$adult_num == 2) {
                        $EM_Booking->add_error(__('[:ru]Двухместные номера закончились[:he]חדרים זוגיים נגמרו[:]'));
                    } elseif (EM_Limmud_Booking::$adult_num == 3) {
                        $EM_Booking->add_error(__('[:ru]Трехместные номера закончились[:he]חדרים לשלוש/ה מבוגרים/ות נגמרו[:]'));
                    } else {
                        $EM_Booking->add_error(__('[:ru]Номера для ' . strval(EM_Limmud_Booking::$adult_num) . ' взрослых закончились[:he]חדרים ל-' . strval(EM_Limmud_Booking::$adult_num) . ' מבוגרים/ות נגמרו[:]'));
                    }
                }
                $result = false;
            }
        }

        return $result;
    }

    public static function em_bookings_get_pending_spaces($count, $EM_Bookings) {
        $EM_Event = $EM_Bookings->get_event();
        foreach ($EM_Bookings->bookings as $EM_Booking) {
            // Awaiting Payment (booking_status == 5) bookings are appended by Events Manager Pro gateway_offline class
            if (($EM_Booking->booking_status == 7) || ($EM_Booking->booking_status == 8)) {
                $count += $EM_Booking->get_spaces();
            }
        }
		return $count;
	}

    public static function em_bookings_single_metabox_footer($EM_Booking) {
        ?>
        <div id="em-booking-link" class="postbox">
            <h3>
                <?php esc_html_e( 'Payment Link', 'events-limmud'); ?>
            </h3>
            <div class="inside">
                <a href="<?php echo EM_Limmud_Booking::get_payment_link($EM_Booking); ?>"><?php echo EM_Limmud_Booking::get_payment_link($EM_Booking); ?></a>
            </div>
        </div>
        <?php
    }

    // reorder tickets table in admin booking view: "participants" tickets (with attendee details) first,
    // then other booked tickets, then tickets with 0 spaces - which are hidden until "Modify Booking" is clicked
    public static function admin_booking_tickets_order($EM_Booking) {
        if (empty($EM_Booking->event_id)) {
            return; // e.g. multiple bookings view
        }
        $participant_ticket_ids = array();
        foreach ($EM_Booking->get_event()->get_bookings()->get_tickets()->tickets as $EM_Ticket) {
            // tickets that collect information about participants have price less than $1
            if (($EM_Ticket->ticket_price >= 0) && ($EM_Ticket->ticket_price < 1)) {
                $participant_ticket_ids[] = (int)$EM_Ticket->ticket_id;
            }
        }
        ?>
        <style>
            table.em-tickets-bookings-table:not(.emlmd-editing) tr.emlmd-zero-ticket { display: none; }
            /* EM Pro attendee-forms.js hides the row following a ticket whose spaces were set to 0, assuming it holds
               that ticket's attendee forms - for tickets without attendee forms it hides the next ticket instead */
            table.em-tickets-bookings-table.emlmd-editing tr.emlmd-ticket-row { display: table-row !important; }
        </style>
        <script type="text/javascript">
            jQuery(function($) {
                var participantIds = <?php echo wp_json_encode($participant_ticket_ids); ?>;
                var $table = $('table.em-tickets-bookings-table');
                if (!$table.length) {
                    return;
                }
                var $tbody = $table.children('tbody').first();
                $tbody.children('tr').filter(function() { return this.cells.length === 0; }).remove();

                // group each ticket row with the rows that follow it (attendee details)
                var participants = [], booked = [], empty = [], group = null;
                $tbody.children('tr').each(function() {
                    var $input = $(this).find('input.em-ticket-select');
                    if (!$input.length) {
                        if (group) {
                            group.push(this);
                        }
                        return;
                    }
                    var match = ($input.attr('name') || '').match(/^em_tickets\[(\d+)\]/);
                    var ticketId = match ? parseInt(match[1], 10) : 0;
                    $(this).addClass('emlmd-ticket-row');
                    group = [this];
                    if ((parseInt($input.val(), 10) || 0) === 0) {
                        empty.push(group);
                    } else if (participantIds.indexOf(ticketId) !== -1) {
                        participants.push(group);
                    } else {
                        booked.push(group);
                    }
                });
                $.each(participants.concat(booked, empty), function(i, rows) {
                    $tbody.append(rows);
                });
                $.each(empty, function(i, rows) {
                    $(rows).addClass('emlmd-zero-ticket');
                });

                // show tickets with 0 spaces only while editing the booking
                $('#em-booking-submit-modify').on('click', function() { $table.addClass('emlmd-editing'); });
                $('#em-booking-submit-cancel').on('click', function() { $table.removeClass('emlmd-editing'); });
            });
        </script>
        <?php
    }

    public static function em_booking_email_after_send($EM_Booking) {
        if (!array_key_exists('additional_emails', $EM_Booking->booking_meta['booking'])) {
            return;
        }

        $additional_emails = $EM_Booking->booking_meta['booking']['additional_emails'];
        $additional_emails = preg_replace('/[\s,]+/', ' ', $additional_emails);
        $additional_emails = trim($additional_emails);
        $additional_emails_array = explode(' ', $additional_emails);

        $msg = $EM_Booking->email_messages();
        if( !empty($msg['user']['subject']) ) {
            $msg['user']['subject'] = $EM_Booking->output($msg['user']['subject'], 'raw');
            $msg['user']['body'] = $EM_Booking->output($msg['user']['body'], 'email');
            $attachments = array();
            if( !empty($msg['user']['attachments']) && is_array($msg['user']['attachments']) ) {
                $attachments = $msg['user']['attachments'];
            }
            foreach ($additional_emails_array as $additional_email) {
                if (!empty($additional_email)) {
                    // ignore failures in email_send
                    $EM_Booking->email_send( $msg['user']['subject'], $msg['user']['body'], $additional_email, $attachments );
                }
            }
        }
    }

	public static function get_total_paid( $total, $EM_Booking ){
		global $wpdb;
        $total = $wpdb->get_var('SELECT SUM(transaction_total_amount) FROM '.EM_TRANSACTIONS_TABLE." WHERE booking_id={$EM_Booking->booking_id} AND (transaction_status='sale-complete' OR transaction_status='COMPLETED')");
        $reversed = $wpdb->get_var('SELECT SUM(transaction_total_amount) FROM '.EM_TRANSACTIONS_TABLE." WHERE booking_id={$EM_Booking->booking_id} AND (transaction_status='sale-chargeback' OR transaction_status='refund')");
        return strval((int)$total - (int)$reversed);
	}

    public static function email_send($EM_Booking, $user_subject, $user_body, $admin_subject, $admin_body, $amount, $total_paid) {
        $user_body = str_replace('#_AMOUNT', $EM_Booking->format_price($amount), $user_body);
        $admin_body = str_replace('#_AMOUNT', $EM_Booking->format_price($amount), $admin_body);

        $user_body = str_replace('#_BOOKINGTOTALPAID', $EM_Booking->format_price($total_paid), $user_body);
        $admin_body = str_replace('#_BOOKINGTOTALPAID', $EM_Booking->format_price($total_paid), $admin_body);

        $output_type = get_option('dbem_smtp_html') ? 'html':'email';
        if (!empty($user_subject)) {
            $user_subject = $EM_Booking->output($user_subject, 'raw');
            $user_body = $EM_Booking->output($user_body, $output_type);
            $EM_Booking->email_send( $user_subject, $user_body, $EM_Booking->get_person()->user_email);
        }
        if (!empty($admin_subject)) {
            $admin_emails = str_replace(' ','',get_option('dbem_bookings_notify_admin'));
            $admin_emails = apply_filters('em_booking_admin_emails', explode(',', $admin_emails), $EM_Booking); //supply emails as array
            $EM_Event = $EM_Booking->get_event();
            if (get_option('dbem_bookings_contact_email') == 1 && !empty($EM_Event->get_contact()->user_email)) {
                //add event owner contact email to list of admin emails
                $admin_emails[] = $EM_Event->get_contact()->user_email;
            }
            foreach($admin_emails as $key => $email){ if( !is_email($email) ) unset($admin_emails[$key]); } //remove bad emails
            if (!empty($admin_emails)) {
                $admin_subject = $EM_Booking->output($admin_subject, 'raw');
                $admin_body = $EM_Booking->output($admin_body, $output_type);
                $EM_Booking->email_send( $admin_subject, $admin_body, $admin_emails);
            }
        }
    }

    public static function payment_callback($EM_Booking, $amount) {
        $price = floor($EM_Booking->get_price());
        $total_paid = (int)$EM_Booking->get_total_paid();
        # EM_Pro::log('price=' . strval($price) . '    total_paid=' . strval($total_paid), 'payment_callback', true);

        self::email_send(
            $EM_Booking,
            get_option('dbem_bookings_email_payment_confirmation_subject'),
            get_option('dbem_bookings_email_payment_confirmation_body'),
            get_option('dbem_bookings_contact_email_payment_confirmation_subject'),
            get_option('dbem_bookings_contact_email_payment_confirmation_body'),
            $amount,
            $total_paid
        );

        if ($total_paid >= $price) {
            $result = "completed";
            $EM_Booking->approve();
        } else {
            $result = "partially completed";

            self::email_send(
                $EM_Booking,
                get_option('dbem_bookings_email_partial_payment_subject'),
                get_option('dbem_bookings_email_partial_payment_body'),
                get_option('dbem_bookings_contact_email_partial_payment_subject'),
                get_option('dbem_bookings_contact_email_partial_payment_body'),
                $amount,
                $total_paid
            );
        }
        return $result;
    }

    public static function record_transaction($booking_id, $gateway, $amount, $currency, $timestamp, $gateway_id, $status, $note) {
        if (!defined('EMP_VERSION')) {
            return false;
        }

        global $wpdb;

        // transaction_gateway_id in EM_TRANSACTIONS_TABLE is up to 30 characters
        $transaction_gateway_id = $gateway_id;
        if (strlen($transaction_gateway_id) > 30) {
            $transaction_gateway_id = substr($transaction_gateway_id, 0, 30);
        }

        $data = array();
        $data['booking_id'] = $booking_id;
        $data['transaction_gateway_id'] = $transaction_gateway_id;
        $data['transaction_timestamp'] = $timestamp;
        $data['transaction_currency'] = $currency;
        $data['transaction_status'] = $status;
        $data['transaction_total_amount'] = $amount;
        $data['transaction_note'] = $note;
        $data['transaction_gateway'] = $gateway;

        # EM_Pro::log('record_transaction ' . print_r($data, true), $gateway, true);

        if( !empty($gateway_id) ) {
            $existing = $wpdb->get_row( $wpdb->prepare( "SELECT transaction_id, transaction_status, transaction_gateway_id, transaction_total_amount FROM ".EM_TRANSACTIONS_TABLE." WHERE transaction_gateway = %s AND transaction_gateway_id = %s", 'payplus', $gateway_id ) );
        }

        if( !empty($existing->transaction_gateway_id) && ($gateway_id == $existing->transaction_gateway_id) && ($amount == $existing->transaction_total_amount) && ($status == $existing->transaction_status)) {
            // do not record duplicate transactions
            EM_Pro::log('record_transaction duplicate', $gateway, true);
            return false;
        }

        $result = $wpdb->insert( EM_TRANSACTIONS_TABLE, $data );
        if (!$result) {
            $error_message = $wpdb->last_error;
            EM_Pro::log('record_transaction failed: ' . $error_message, $gateway, true);
            return false;
        }

        return true;
    }

}

EM_Limmud_Misc::init();
