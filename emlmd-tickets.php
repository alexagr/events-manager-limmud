<?php

class EM_Limmud_Tickets {
    public static function init() {
        if (current_user_can('manage_others_bookings')) {
            add_action('em_bookings_event_footer', array(__CLASS__, 'output'), 11, 1);
            add_action('em_bookings_dashboard', array(__CLASS__, 'em_bookings_dashboard'), 11);
        }
    }

    public static function summarize(&$summary, $EM_Event) {
        $waiting_list_limits = EM_Limmud_Misc::get_waiting_list_config($EM_Event);

        $EM_Bookings = $EM_Event->get_bookings();
        foreach ($EM_Bookings->bookings as $EM_Booking) {
            $keys = array();
            if (array_key_exists('hotel_name', $EM_Booking->booking_meta['booking'])) {
                $hotel_name = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['hotel_name'], 'ru');
                array_push($keys, $hotel_name);
            }
            if (array_key_exists('room_type', $EM_Booking->booking_meta['booking'])) {
                if (array_key_exists('participation_type', $EM_Booking->booking_meta['booking'])) {
                    $participation_type = apply_filters('translate_text', $EM_Booking->booking_meta['booking']['participation_type'], 'ru');
                    if ($participation_type == 'с проживанием')
                        array_push($keys, 'rooms');
                    else
                        array_push($keys, 'no-accomodation');
                    // add 'bookings' only if there is waiting list limit defined for it
                    foreach ($waiting_list_limits as $key => $value) {
                        if ($key == 'bookings') {
                            array_push($keys, 'bookings');
                            break;
                        }
                    }
                } else {
                    array_push($keys, 'bookings');
                }
            }
            array_push($keys, 'spaces');

            foreach ($keys as $key) {
                if (!array_key_exists($key, $summary))
                    $summary[$key] = array('pending'=>0, 'partial'=>0, 'approved'=>0, 'not_fully_paid'=>0, 'waiting_list'=>0);

                if (($key == 'spaces') || ($key == 'no-accomodation')) {
                    $count = $EM_Booking->get_spaces();
                } else {
                    $count = 1;
                }

                switch ($EM_Booking->booking_status) {
                    case 0:
                    case 5:
                        if ((int)$EM_Booking->get_total_paid() > 0) {
                            $summary[$key]['partial'] += $count;
                        } else {
                            $summary[$key]['pending'] += $count;
                        }
                        break;
                    case 1:
                        $summary[$key]['approved'] += $count;
                        break;
                    case 7:
                        $summary[$key]['not_fully_paid'] += $count;
                        break;
                    case 8:
                        $summary[$key]['waiting_list'] += $count;
                        break;
                }
            }
        }
    }

    public static function summary_keys($summary, $sorted) {
        // summary rows order: hotels, rooms, no-accomodation, bookings, ... and "spaces" (total people) last
        $keys = array_keys($summary);
        if ($sorted) {
            sort($keys);
        }
        $order = array('rooms'=>1, 'no-accomodation'=>2, 'bookings'=>3, 'spaces'=>4);
        $positions = array_flip($keys);
        usort($keys, function($a, $b) use ($order, $positions) {
            $a_order = array_key_exists($a, $order) ? $order[$a] : 0;
            $b_order = array_key_exists($b, $order) ? $order[$b] : 0;
            if ($a_order != $b_order) {
                return $a_order - $b_order;
            }
            // keep original order (e.g. of hotels) within the same group
            return $positions[$a] - $positions[$b];
        });
        return $keys;
    }

    public static function summary_label($key) {
        return ($key == 'spaces') ? 'spaces (people)' : $key;
    }

    public static function output($EM_Event) {
        $EM_Tickets = $EM_Event->get_tickets();
        if (count($EM_Tickets->tickets) > 1) {
        ?>
        <div class="wrap">
            <h2><?php esc_html_e('Tickets','events-limmud'); ?></h2>
            <div class="table-wrap">
            <table class="widefat">
                <thead>
                    <tr valign="top">
                        <th><?php esc_html_e('Ticket Name','events-limmud'); ?></th>
                        <th><?php esc_html_e('Price','events-limmud'); ?></th>
                        <th><?php esc_html_e('Booked Spaces','events-limmud'); ?></th>
                        <th><?php esc_html_e('Pending Spaces','events-limmud'); ?></th>
                    </tr>
                </thead>
                <?php
                    $col_count = 0;
                    foreach ($EM_Tickets->tickets as $EM_Ticket) {
                        ?>
                        <tbody id="em-ticket-<?php echo $col_count ?>" >
                            <tr class="em-tickets-row">
                                <td class="ticket-name">
                                    <span class="ticket_name"><?php if($EM_Ticket->ticket_members) echo '* ';?><?php echo wp_kses_data(apply_filters('translate_text', $EM_Ticket->ticket_name, 'ru')); ?></span>
                                </td>
                                <td class="ticket-price">
                                    <span class="ticket_price"><?php echo ($EM_Ticket->ticket_price) ? esc_html($EM_Ticket->get_price_precise()) : esc_html__('Free','events-manager'); ?></span>
                                </td>
                                <td class="ticket-booked-spaces">
                                    <span class="ticket_booked_spaces"><?php echo $EM_Ticket->get_booked_spaces(); ?></span>
                                </td>
                                <td class="ticket-pending-spaces">
                                    <span class="ticket_pending_spaces"><?php echo $EM_Ticket->get_pending_spaces(); ?></span>
                                </td>
                            </tr>
                        </tbody>
                        <?php
                        $col_count++;
                    }
                ?>
            </table>
            </div>
        </div>
        <?php
        }

        $summary = array();
        EM_Limmud_Tickets::summarize($summary, $EM_Event);

        if (count($summary) > 0) {
        ?>
        <div class="wrap">
            <h2><?php esc_html_e('Summary','events-limmud'); ?></h2>
            <div class="table-wrap">
            <table class="widefat">
                <thead>
                    <tr valign="top">
                        <th><?php esc_html_e('Item','events-limmud'); ?></th>
                        <th><?php esc_html_e('Approved','events-limmud'); ?></th>
                        <th><?php esc_html_e('Partially Paid','events-limmud'); ?></th>
                        <th><?php esc_html_e('Awaiting Payment','events-limmud'); ?></th>
                        <th><?php esc_html_e('Not Fully Paid / Expired','events-limmud'); ?></th>
                        <th><?php esc_html_e('Waiting List','events-limmud'); ?></th>
                        <th>&nbsp;</th>
                    </tr>
                </thead>
                <?php
                    $col_count = 0;
                    foreach (self::summary_keys($summary, false) as $key) {
                        $value = $summary[$key];
                        ?>
                        <tbody id="em-summary-<?php echo $col_count ?>" >
                            <tr class="em-summary-row">
                                <td class="summary-item">
                                    <?php echo esc_html(self::summary_label($key)); ?>
                                </td>
                                <td class="summary-approved">
                                    <?php echo $value['approved']; ?>
                                </td>
                                <td class="summary-partial">
                                    <?php echo $value['partial']; ?>
                                </td>
                                <td class="summary-pending">
                                    <?php echo $value['pending']; ?>
                                </td>
                                <td class="summary-not-fully-paid">
                                    <?php echo $value['not_fully_paid']; ?>
                                </td>
                                <td class="summary-waiting-list">
                                    <?php echo $value['waiting_list']; ?>
                                </td>
                            </tr>
                        </tbody>
                        <?php
                        $col_count++;
                    }
                ?>
            </table>
            </div>
        </div>
        <?php self::output_waiting_list_limits(array($EM_Event), false); ?>
        <?php self::output_room_limits(array($EM_Event), false); ?>
        <?php $event_bookings_url = get_permalink( get_option('dbem_event_bookings_page') ) . "?event_id=" . $EM_Event->event_id; ?>
        <div class="wrap">
            <h2><?php esc_html_e('Event Bookings','events-limmud'); ?></h2>
            <a href="<?php echo $event_bookings_url; ?>"><?php echo esc_url($event_bookings_url); ?></a>
        </div>
        <?php
        }
    }

    public static function payment_state($EM_Booking) {
        // payment state of a booking that is counted towards limits:
        //   'paid' - Approved, 'partial' - something paid (incl. expired "Partially Paid"), 'unpaid' - nothing paid yet
        if ($EM_Booking->booking_status == 1) {
            return 'paid';
        }
        if (($EM_Booking->booking_status == 7) || ((int)$EM_Booking->get_total_paid() > 0)) {
            return 'partial';
        }
        return 'unpaid';
    }

    public static function state_label($remaining) {
        if ($remaining > 0) {
            return '<span style="color: #008a20;">' . esc_html__('Open','events-limmud') . '</span>';
        }
        return '<span style="color: #b32d2e; font-weight: bold;">' . esc_html__('Full','events-limmud') . '</span>';
    }

    public static function get_room_limits_data($EM_Event) {
        // configured "Room Limit" limits vs their current state - using the same rules as check_room_limit()
        // return NULL if event has no room limits, otherwise array('note'=>html, 'rows'=>array of table rows)
        $room_limits = EM_Limmud_Misc::get_room_limit_config($EM_Event);
        if (empty($room_limits)) {
            return NULL;
        }

        $counts = array();
        foreach ($room_limits as $index => $room_limit) {
            $counts[$index] = array('paid'=>0, 'partial'=>0, 'unpaid'=>0, 'waiting_list'=>0);
        }
        foreach ($EM_Event->get_bookings()->bookings as $EM_Booking) {
            $counted = in_array($EM_Booking->booking_status, EM_Limmud_Misc::$limits_counted_statuses);
            if (!$counted && ($EM_Booking->booking_status != 8)) {
                continue;
            }
            $room_type = EM_Limmud_Misc::get_booking_room_type($EM_Booking);
            if (is_null($room_type)) {
                continue;
            }
            $payment = $counted ? self::payment_state($EM_Booking) : 'waiting_list';
            foreach ($room_limits as $index => $room_limit) {
                if (in_array($room_type, $room_limit['configurations'], true)) {
                    $counts[$index][$payment]++;
                }
            }
        }

        $rows = array();
        foreach ($room_limits as $index => $room_limit) {
            $value = $counts[$index];
            $counted = $value['paid'] + $value['partial'] + $value['unpaid'];
            $remaining = $room_limit['limit'] - $counted;
            $rows[] = array(
                'item' => esc_html(implode(' | ', $room_limit['configurations'])),
                'configured' => $room_limit['limit'],
                'counted' => $counted,
                'paid' => $value['paid'],
                'partial' => $value['partial'],
                'unpaid' => $value['unpaid'],
                'remaining' => $remaining,
                'state' => self::state_label($remaining),
                'waiting_list' => $value['waiting_list'],
            );
        }

        $room_limit_behavior = get_post_meta($EM_Event->post_id, '_room_limit_behavior', true);
        if ($room_limit_behavior == 'decline') {
            $note = esc_html__('booking submit is declined','events-limmud');
        } else {
            $note = esc_html__('booking goes to Waiting List','events-limmud');
        }
        return array('note'=>$note, 'rows'=>$rows);
    }

    public static function get_waiting_list_limits_data($EM_Event) {
        // configured "Waiting List" limits vs their current state - as calculated by check_waiting_list()
        // return NULL if event has no waiting list limits, otherwise array('note'=>html, 'rows'=>array of table rows)
        $waiting_list_config = EM_Limmud_Misc::get_waiting_list_config($EM_Event);
        if (empty($waiting_list_config)) {
            return NULL;
        }

        list($waiting_list_status, $waiting_list_remaining) = EM_Limmud_Misc::check_waiting_list($EM_Event);
        // if "spaces" limit is defined - only it is checked
        $spaces_limit = array_key_exists('spaces', $waiting_list_config);

        // split counted amounts by payment state - using the same rules as check_waiting_list()
        $payments = array();
        foreach ($waiting_list_config as $key => $configured) {
            $payments[$key] = array('paid'=>0, 'partial'=>0, 'unpaid'=>0);
        }
        // "spaces" limit is calculated by Events Manager: Approved bookings, plus Pending ones if they reserve spaces
        $spaces_counted_statuses = array(1);
        if (!get_option('dbem_bookings_approval') || get_option('dbem_bookings_approval_reserved')) {
            $spaces_counted_statuses[] = 0;
        }
        foreach ($EM_Event->get_bookings()->bookings as $EM_Booking) {
            $payment = self::payment_state($EM_Booking);
            if ($spaces_limit) {
                if (in_array($EM_Booking->booking_status, $spaces_counted_statuses)) {
                    $payments['spaces'][$payment] += $EM_Booking->get_spaces();
                }
            } elseif (in_array($EM_Booking->booking_status, EM_Limmud_Misc::$limits_counted_statuses)) {
                foreach (EM_Limmud_Misc::get_waiting_list_booking_counts($EM_Booking, $waiting_list_config) as $key => $count) {
                    $payments[$key][$payment] += $count;
                }
            }
        }

        $rows = array();
        foreach ($waiting_list_config as $key => $configured) {
            if ($spaces_limit && ($key != 'spaces')) {
                $rows[] = array(
                    'item' => esc_html($key),
                    'configured' => $configured,
                    'counted' => '&mdash;',
                    'paid' => '&mdash;',
                    'partial' => '&mdash;',
                    'unpaid' => '&mdash;',
                    'remaining' => '&mdash;',
                    'state' => esc_html__('Ignored ("spaces" limit is used)','events-limmud'),
                );
            } else {
                $remaining = array_key_exists($key, $waiting_list_remaining) ? $waiting_list_remaining[$key] : $configured;
                $rows[] = array(
                    'item' => esc_html($key),
                    'configured' => $configured,
                    'counted' => $configured - $remaining,
                    'paid' => $payments[$key]['paid'],
                    'partial' => $payments[$key]['partial'],
                    'unpaid' => $payments[$key]['unpaid'],
                    'remaining' => $remaining,
                    'state' => self::state_label($remaining),
                );
            }
        }

        if ($waiting_list_status == 0) {
            $note = '<span style="color: #b32d2e; font-weight: bold;">' . esc_html__('Full - new bookings go to Waiting List','events-limmud') . '</span>';
        } else {
            $note = '<span style="color: #008a20; font-weight: bold;">' . esc_html__('Open - new bookings are accepted','events-limmud') . '</span>';
        }
        return array('note'=>$note, 'rows'=>$rows);
    }

    public static function output_limits_table($title, $item_header, $note_label, $events_data, $show_event, $waiting_list_column, $description) {
        // $events_data: array of array('event'=>EM_Event, 'data'=>result of get_*_limits_data())
        // $show_event: add "Event" column (with event note) - otherwise event note is shown above the table
        if (empty($events_data)) {
            return;
        }
        $columns = array(
            'configured' => __('Configured','events-limmud'),
            'counted' => __('Counted','events-limmud'),
            'paid' => __('Approved','events-limmud'),
            'partial' => __('Partially Paid','events-limmud'),
            'unpaid' => __('Awaiting Payment','events-limmud'),
            'remaining' => __('Remaining','events-limmud'),
            'state' => __('State','events-limmud'),
        );
        if ($waiting_list_column) {
            $columns['waiting_list'] = __('Waiting List','events-limmud');
        }
        ?>
        <div class="wrap">
            <h2><?php echo esc_html($title); ?></h2>
            <?php if (!$show_event) { ?>
            <p>
                <strong><?php echo esc_html($note_label); ?></strong>
                <?php echo $events_data[0]['data']['note']; ?>
            </p>
            <?php } ?>
            <div class="table-wrap">
            <table class="widefat">
                <thead>
                    <tr valign="top">
                        <?php if ($show_event) { ?>
                        <th><?php esc_html_e('Event','events-limmud'); ?></th>
                        <?php } ?>
                        <th><?php echo esc_html($item_header); ?></th>
                        <?php foreach ($columns as $column_label) { ?>
                        <th><?php echo esc_html($column_label); ?></th>
                        <?php } ?>
                    </tr>
                </thead>
                <?php foreach ($events_data as $event_data) { ?>
                <tbody>
                    <?php foreach ($event_data['data']['rows'] as $row_index => $row) { ?>
                    <tr>
                        <?php if ($show_event && ($row_index == 0)) { ?>
                        <td rowspan="<?php echo count($event_data['data']['rows']); ?>">
                            <?php echo apply_filters('translate_text', $event_data['event']->output('#_BOOKINGSLINK'), 'ru'); ?><br />
                            <small><?php echo esc_html($note_label); ?> <?php echo $event_data['data']['note']; ?></small>
                        </td>
                        <?php } ?>
                        <td><?php echo $row['item']; ?></td>
                        <?php foreach ($columns as $column => $column_label) { ?>
                        <td><?php echo $row[$column]; ?></td>
                        <?php } ?>
                    </tr>
                    <?php } ?>
                </tbody>
                <?php } ?>
            </table>
            </div>
            <p class="description"><?php echo esc_html($description); ?></p>
        </div>
        <?php
    }

    public static function output_room_limits($events, $show_event) {
        $events_data = array();
        foreach ($events as $EM_Event) {
            $data = self::get_room_limits_data($EM_Event);
            if (!empty($data)) {
                $events_data[] = array('event'=>$EM_Event, 'data'=>$data);
            }
        }
        self::output_limits_table(
            __('Room Limits','events-limmud'),
            __('Room Types (adults+children)','events-limmud'),
            __('When room type is full:','events-limmud'),
            $events_data, $show_event, true,
            __('Counted: rooms (bookings with accomodation) in Pending, Awaiting Payment, Approved and Partially Paid statuses. A limit of N accepts exactly N rooms of these types. Waiting List: bookings of these room types currently in Waiting List (not counted).','events-limmud')
        );
    }

    public static function output_waiting_list_limits($events, $show_event) {
        $events_data = array();
        foreach ($events as $EM_Event) {
            $data = self::get_waiting_list_limits_data($EM_Event);
            if (!empty($data)) {
                $events_data[] = array('event'=>$EM_Event, 'data'=>$data);
            }
        }
        self::output_limits_table(
            __('Waiting List Limits','events-limmud'),
            __('Limit','events-limmud'),
            __('Current state:','events-limmud'),
            $events_data, $show_event, false,
            __('Counted: bookings in Pending, Awaiting Payment, Approved and Partially Paid statuses (Waiting List bookings are not counted). "bookings", "rooms" and hotel limits count bookings, "no-accomodation" counts participants, "spaces" counts booked spaces as calculated by Events Manager. A limit of N accepts exactly N; the next booking goes to Waiting List once all limits are full. Partially Paid includes both bookings still awaiting the rest of the payment and expired ones (in "Partially Paid" status); Awaiting Payment - Pending / Awaiting Payment bookings with nothing paid yet.','events-limmud')
        );
    }

    public static function em_bookings_dashboard() {
        $action_scope = ( !empty($_REQUEST['em_obj']) && $_REQUEST['em_obj'] == 'em_bookings_events_table' );
        $action = ( $action_scope && !empty($_GET ['action']) ) ? $_GET ['action']:'';
        $order = ( $action_scope && !empty($_GET ['order']) ) ? $_GET ['order']:'ASC';
        $limit = ( $action_scope && !empty($_GET['limit']) ) ? $_GET['limit'] : 20;//Default limit
        $page = ( $action_scope && !empty($_GET['pno']) ) ? $_GET['pno']:1;
        $offset = ( $action_scope && $page > 1 ) ? ($page-1)*$limit : 0;
        $scope = ( $action_scope && !empty($_GET ['scope']) && array_key_exists($_GET ['scope'], $scope_names) ) ? $_GET ['scope']:'future';

        $owner = !current_user_can('manage_others_bookings') ? get_current_user_id() : false;
        $events = EM_Events::get( array('scope'=>$scope, 'limit'=>$limit, 'offset' => $offset, 'order'=>$order, 'orderby'=>'event_start', 'bookings'=>true, 'owner' => $owner, 'pagination' => 1 ) );
        $events_count = EM_Events::$num_rows_found;

        if (!empty($events)) {
            $events_summary = array();
            foreach ($events as $EM_Event) {
                $summary = array();
                EM_Limmud_Tickets::summarize($summary, $EM_Event);
                $events_summary[$EM_Event->event_id] = $summary;
            }
        ?>
        <div class="wrap">
            <h2><?php esc_html_e('Summary','events-limmud'); ?></h2>
            <div class="table-wrap">
            <table class="widefat">
                <thead>
                    <tr valign="top">
                        <th><?php esc_html_e('Event','events-limmud'); ?></th>
                        <th><?php esc_html_e('Item','events-limmud'); ?></th>
                        <th><?php esc_html_e('Approved','events-limmud'); ?></th>
                        <th><?php esc_html_e('Partially Paid','events-limmud'); ?></th>
                        <th><?php esc_html_e('Awaiting Payment','events-limmud'); ?></th>
                        <th><?php esc_html_e('Not Fully Paid / Expired','events-limmud'); ?></th>
                        <th><?php esc_html_e('Waiting List','events-limmud'); ?></th>
                        <th>&nbsp;</th>
                    </tr>
                </thead>
                <?php
            $col_count = 0;
            foreach ($events as $EM_Event) {
                $event_id = $EM_Event->event_id;
                $summary = $events_summary[$event_id];
                foreach (self::summary_keys($summary, true) as $key) {
                    $value = $summary[$key];
                        ?>
                        <tbody id="em-summary-<?php echo $col_count ?>" >
                            <tr class="em-summary-row">
                                <td class="summary-event">
                                    <?php echo apply_filters('translate_text', $EM_Event->output('#_BOOKINGSLINK'), 'ru'); ?>
                                </td>
                                <td class="summary-item">
                                    <?php echo esc_html(self::summary_label($key)); ?>
                                </td>
                                <td class="summary-approved">
                                    <?php echo $value['approved']; ?>
                                </td>
                                <td class="summary-partial">
                                    <?php echo $value['partial']; ?>
                                </td>
                                <td class="summary-pending">
                                    <?php echo $value['pending']; ?>
                                </td>
                                <td class="summary-not-fully-paid">
                                    <?php echo $value['not_fully_paid']; ?>
                                </td>
                                <td class="summary-waiting-list">
                                    <?php echo $value['waiting_list']; ?>
                                </td>
                            </tr>
                        </tbody>
                        <?php
                        $col_count++;
                }
            }
                ?>
            </table>
            </div>
        </div>
        <?php
            self::output_waiting_list_limits($events, true);
            self::output_room_limits($events, true);
        }
    }

}

EM_Limmud_Tickets::init();