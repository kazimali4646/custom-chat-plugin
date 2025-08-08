<?php



function homey_get_user_role($user_id)

{

    $user = get_userdata($user_id);

    if ($user) {

        $roles = $user->roles;

        $priority_roles = ['wpamelia-provider', 'cs_candidate', 'administrator'];

        foreach ($priority_roles as $role) {

            if (in_array($role, $roles)) {

                return $role;
            }
        }

        return '';
    }

    return '';
}

// Contact Host
add_action('wp_ajax_jsl_contact_host', 'jsl_contact_host');

function jsl_contact_host()

{

    if (!isset($_POST)) {

        wp_send_json_error('Invalid request.');

        return;
    }

    $receiver_id = intval($_POST['receiver_id']);

    $sender_id = get_current_user_id();

    $message = sanitize_text_field($_POST['message']);

    $sender_role = homey_get_user_role($sender_id);

    $receiver_role = homey_get_user_role($receiver_id);

    $time = current_time('mysql');

    if ($sender_id == $receiver_id) {

        wp_send_json_error('You cannot send a message to yourself.');

        return;
    }

    $sender_name = get_the_author_meta('display_name', $sender_id);

    if (!$sender_name) {

        $sender_name = get_the_author_meta('user_login', $sender_id);
    }

    if (empty($message)) {

        wp_send_json_error('Please enter your message.');

        return;
    }

    global $wpdb;

    $table_name = $wpdb->prefix . 'careersa_messages';

    // Insert message in the database

    $inserted = $wpdb->insert($table_name, array(

        'receiver_id' => $receiver_id,

        'sender_id' => $sender_id,

        'sender_role' => $sender_role,

        'receiver_role' => $receiver_role,

        'message' => $message,

        'created_at' => $time

    ));

    if ($inserted) {

        $notification_title = 'New Message Received from ' . $sender_name;

        $notification_content = 'New Message Received from ' . $sender_name;

        /* We will wp_mail notification */

        wp_send_json_success('Message sent successfully.');
    } else {

        wp_send_json_error('Failed to send message. Please try again.');
    }
}

function fetch_new_messages()

{

    global $wpdb;

    $current_user_id = get_current_user_id();

    $other_user_id = intval($_POST['user_id']);

    $last_message_id = intval($_POST['last_message_id']);

    $current_user_role = homey_get_user_role($current_user_id);

    $last_message_before_new = $wpdb->get_row($wpdb->prepare(

        "

          SELECT created_at FROM {$wpdb->prefix}careersa_messages

          WHERE (

          (sender_id = %d AND receiver_id = %d)

          OR (sender_id = %d AND receiver_id = %d)

          )

          AND id <= %d

          ORDER BY id DESC LIMIT 1",

        $current_user_id,

        $other_user_id,

        $other_user_id,

        $current_user_id,

        $last_message_id

    ));

    $last_message_date = '';

    if ($last_message_before_new) {

        $last_message_date = date('M d, Y', strtotime($last_message_before_new->created_at));
    }

    $messages = $wpdb->get_results($wpdb->prepare(

        "

      SELECT * FROM {$wpdb->prefix}careersa_messages

      WHERE (

          (sender_id = %d AND receiver_id = %d)

          OR (sender_id = %d AND receiver_id = %d)

      )

      AND id > %d

      ORDER BY created_at ASC",

        $current_user_id,

        $other_user_id,

        $other_user_id,

        $current_user_id,

        $last_message_id

    ));

    if (!empty($messages)) {

        $chat_html = '';

        foreach ($messages as $message) {

            $current_message_date = date('M d, Y', strtotime($message->created_at));

            if ($current_message_date !== $last_message_date) {

                $chat_html .= '<div class="message-date">' . esc_html($current_message_date) . '</div>';

                $last_message_date = $current_message_date; // Update the last message date

            }

            $sender_username = get_the_author_meta('user_login', $message->sender_id);

            $user_role = homey_get_user_role($message->sender_id);

            $sender_display_name_public = get_the_author_meta('display_name', $message->sender_id);

            $sender_name = empty($sender_display_name_public) ? $sender_username : $sender_display_name_public;

            $profile_link = get_author_posts_url($message->sender_id);

            $profile_image_id = get_user_meta($message->sender_id, 'user_img', true);

            $user_image = wp_get_attachment_url($profile_image_id);
            if (!empty($user_image)) {
                $user_image = $user_image;
            } else {
                $user_image = get_avatar_url($message->sender_id, array('size' => 50));
            }

            $sender_role = homey_get_user_role($message->sender_id);

            if ($sender_role === 'wpamelia-provider') {
                $sender_name .= ' (Mentor)';
                $message_class = 'chat-mentor';
            } else {
                $message_class = 'chat-candidate';
            }

            $message_time = date('h:i A', strtotime($message->created_at));

            $is_favorite = $wpdb->get_var($wpdb->prepare(

                "SELECT is_favorite 

         FROM {$wpdb->prefix}careersa_message_favorites 

         WHERE user_id = %d AND message_id = %d",

                $current_user_id,

                $message->id

            ));

            $favorite_class = $is_favorite ? 'fas' : 'far';

            $favorite_data = 'data-message-id="' . esc_attr($message->id) . '"';

            $tooltip_text = $is_favorite ? 'Remove from Favorites' : 'Add to Favorites';

            $chat_html .= '<div class="message-user-info ' . $message_class . '">';

            $chat_html .= '<div class="message-user-img">';

            $chat_html .= '<img src="' . esc_url($user_image) . '" class="user-image" width="50" height="50" />';;

            $chat_html .= '</div>';

            $chat_html .= '<div class="message-user-content">';

            $chat_html .= '<span class="user-name" data-sender-id="' . esc_attr($message->sender_id) . '"><a class="user-name-link" href="' . $profile_link . '">' . esc_html($sender_name) . '</a></span>';

            $chat_html .= '<span class="message-time">' . esc_html($message_time) . '</span>';

            $chat_html .= '<span class="last-message last-message-id" data-message-id="' . esc_attr($message->id) . '">' . esc_html($message->message) . '</span>';

            $chat_html .= '</div>';

            $chat_html .= '<div class="favorite-icon-container">';

            $chat_html .= '<i class="' . esc_attr($favorite_class) . ' fa-heart favorite-icon" ' . $favorite_data . ' title="' . esc_attr($tooltip_text) . '"></i>';

            $chat_html .= '<span class="tooltip">' . esc_html($tooltip_text) . '</span>';

            $chat_html .= '</div>';

            $chat_html .= '</div>';
        }

        wp_send_json_success($chat_html);
    } else {

        wp_send_json_error('No new messages.');
    }
}

add_action('wp_ajax_fetch_new_messages', 'fetch_new_messages');



function fetch_chat_messages()

{

    //error_reporting(E_ALL);

    //ini_set("display_errors", 1);

    global $wpdb;

    $current_user_id = get_current_user_id();

    $other_user_id = intval($_POST['user_id']);

    $user_role = homey_get_user_role($other_user_id);

    $sender_username = get_the_author_meta('user_login', $other_user_id);

    $sender_display_name_public = get_the_author_meta('display_name', $other_user_id);

    $user_name = empty($sender_display_name_public) ? $sender_username : $sender_display_name_public;

    $current_user_role = homey_get_user_role($current_user_id);

    $messages = $wpdb->get_results($wpdb->prepare(

        "

      SELECT * FROM {$wpdb->prefix}careersa_messages

      WHERE (

          (sender_id = %d AND receiver_id = %d)

          OR (sender_id = %d AND receiver_id = %d)

      )

      ORDER BY created_at ASC",

        $current_user_id,

        $other_user_id,

        $other_user_id,

        $current_user_id,

    ));


    $average_response_time = calculate_average_response_time($other_user_id);

    $response_time_text = format_response_time($average_response_time);

    $chat_html = '<div class="messaging-block">';

    $chat_html .= '<div class="message-details-block">';

    $chat_html .= '<div class="message-user-header message-details-header">';

    $chat_html .= '<div class="chat-header-left" style="flex:1">';

    $chat_html .= '<h2 class="title">' . esc_html($user_name) . '</h2>';

    $chat_html .= '<div class="response-time">' . esc_html($response_time_text) . '</div>';

    $chat_html .= '</div>';

    $chat_html .= '<input type="text" id="message-search" placeholder="Search..." style="margin-right: 9px; flex:1" />';

    $chat_html .= '</div>';

    $chat_html .= '<div class="all-messages-block">';

    $last_message_date = '';

    if (!empty($messages)) {
        foreach ($messages as $message) {

            $message_date = date('M d, Y', strtotime($message->created_at));

            // Only show the date if it's different from the last message's date

            if ($message_date !== $last_message_date) {

                $chat_html .= '<div class="message-date">' . esc_html($message_date) . '</div>';

                $last_message_date = $message_date;
            }

            $user_role = homey_get_user_role($message->sender_id);

            $sender_display_name_public = '';

            $sender_username = get_the_author_meta('user_login', $message->sender_id);

            $sender_display_name_public = get_the_author_meta('display_name', $message->sender_id);

            $sender_name = empty($sender_display_name_public) ? $sender_username : $sender_display_name_public;

            $profile_link = get_author_posts_url($message->sender_id);

            $profile_image_id = get_user_meta($message->sender_id, 'user_img', true);

            $user_image = wp_get_attachment_url($profile_image_id);
            if (!empty($user_image)) {
                $user_image = $user_image;
            } else {
                $user_image = get_avatar_url($message->sender_id, array('size' => 50));
            }

            $sender_role = homey_get_user_role($message->sender_id);

            if ($sender_role === 'wpamelia-provider') {
                $sender_name .= ' (Mentor)';
                $message_class = 'chat-mentor';
            } else {
                $message_class = 'chat-candidate';
            }

            // Format the message timestamp

            $message_time = date('h:i A', strtotime($message->created_at));

            $is_favorite = $wpdb->get_var($wpdb->prepare(

                "SELECT is_favorite 

       FROM {$wpdb->prefix}careersa_message_favorites 

       WHERE user_id = %d AND message_id = %d",

                $current_user_id,

                $message->id

            ));

            $favorite_class = $is_favorite ? 'fas' : 'far';

            $favorite_data = 'data-message-id="' . esc_attr($message->id) . '"';

            $tooltip_text = $is_favorite ? 'Remove from Favorites' : 'Add to Favorites';

            $chat_html .= '<div class="message-user-info ' . $message_class . '">';

            $chat_html .= '<div class="message-user-img">';

            $chat_html .= '<img src="' . esc_url($user_image) . '" class="user-image" width="50" height="50" />';;

            $chat_html .= '</div>';

            $chat_html .= '<div class="message-user-content">';

            $chat_html .= '<span class="user-name" data-sender-id="' . esc_attr($message->sender_id) . '"><a class="user-name-link" href="' . $profile_link . '">' . esc_html($sender_name) . '</a></span>';

            $chat_html .= '<span class="message-time">' . esc_html($message_time) . '</span>';

            $chat_html .= '<span class="last-message last-message-id" data-message-id="' . esc_attr($message->id) . '">' . esc_html($message->message) . '</span>';

            $chat_html .= '</div>';

            $chat_html .= '<div class="favorite-icon-container">';

            $chat_html .= '<i class="' . esc_attr($favorite_class) . ' fa-heart favorite-icon" ' . $favorite_data . ' title="' . esc_attr($tooltip_text) . '"></i>';

            $chat_html .= '<span class="tooltip">' . esc_html($tooltip_text) . '</span>';

            $chat_html .= '</div>';

            $chat_html .= '</div>';
        }
    } else {
        $chat_html .= '<p class="no-msg">No messages yet.</p>';
    }

    $chat_html .= '</div>';

    $chat_html .= '<div class="message-input">';

    $chat_html .= '<textarea id="chat-input" rows="1" placeholder="Type a message"></textarea>';

    $chat_html .= '<button id="send-homey-message" class="btn btn-primary">Send</button>';

    $chat_html .= '</div>';

    $chat_html .= '</div>';

    $chat_html .= '</div>';

    wp_send_json_success($chat_html);
}

add_action('wp_ajax_fetch_chat_messages', 'fetch_chat_messages');


// Handle sending chat messages

add_action('wp_ajax_send_chat_message', 'send_chat_message');
add_action('wp_ajax_nopriv_send_chat_message', 'send_chat_message');

function send_chat_message()

{

    if (!isset($_POST['message']) || !isset($_POST['recipient_id'])) {

        wp_send_json_error('Message or recipient not found.');

        return;
    }

    $message = sanitize_text_field($_POST['message']);

    $recipient_id = intval($_POST['recipient_id']);

    $sender_id = get_current_user_id();

    if (!$sender_id) {

        wp_send_json_error('You must be logged in to send messages.');

        return;
    }

    if (empty($message) || empty($recipient_id)) {

        wp_send_json_error('Empty message or invalid recipient.');

        return;
    }

    // Check if the recipient has changed their role

    $recipient_role = homey_get_user_role($recipient_id);

    global $wpdb;

    $sender_role = homey_get_user_role($sender_id);

    $receiver_role = homey_get_user_role($recipient_id);

    $response_time = null;

    $last_received_message = $wpdb->get_row($wpdb->prepare(

        "SELECT id, created_at FROM {$wpdb->prefix}careersa_messages 

         WHERE sender_id = %d AND receiver_id = %d 

         ORDER BY created_at DESC LIMIT 1",

        $recipient_id,

        $sender_id

    ));

    if ($last_received_message) {

        $current_time = current_time('mysql');

        $response_time = strtotime($current_time) - strtotime($last_received_message->created_at);
    }

    $wpdb->insert(

        "{$wpdb->prefix}careersa_messages",

        array(

            'sender_id' => $sender_id,

            'receiver_id' => $recipient_id,

            'sender_role' => $sender_role,

            'receiver_role' => $receiver_role,

            'message' => $message,

            'response_time' => $response_time,

            'created_at' => current_time('mysql')

        ),

        array('%d', '%d', '%s', '%s', '%s', '%d', '%s')

    );

    $message_id = $wpdb->insert_id;

    if ($message_id) {

        $last_message = $wpdb->get_row($wpdb->prepare(

            "SELECT created_at FROM {$wpdb->prefix}careersa_messages WHERE id < %d AND ((sender_id = %d AND receiver_id = %d) OR (sender_id = %d AND receiver_id = %d)) ORDER BY created_at DESC LIMIT 1",

            $message_id,

            $sender_id,

            $recipient_id,

            $recipient_id,

            $sender_id

        ));

        $last_message_date = $last_message ? date('M d, Y', strtotime($last_message->created_at)) : '';

        $current_message_date = date('M d, Y', strtotime(current_time('mysql')));

        $message_html = '';

        if ($current_message_date !== $last_message_date) {

            $message_html .= '<div class="message-date">' . esc_html($current_message_date) . '</div>';
        }

        $sender_username = get_the_author_meta('user_login', $sender_id);

        $user_role = homey_get_user_role($sender_id);

        $sender_display_name_public = '';

        $sender_display_name_public = get_the_author_meta('display_name', $sender_id);

        $sender_name = empty($sender_display_name_public) ? $sender_username : $sender_display_name_public;

        $profile_link = get_author_posts_url($sender_id);

        $profile_image_id = get_user_meta($sender_id, 'user_img', true);

        $user_image = wp_get_attachment_url($profile_image_id);
        if (!empty($user_image)) {
            $user_image = $user_image;
        } else {
            $user_image = get_avatar_url($sender_id, array('size' => 50));
        }

        // Save the new message notification to the receiver

        $notification_title = 'New Message Received from ' . $sender_name;

        $notification_content = 'New Message Received from ' . $sender_name;

        $notification_link = home_url('/all-messages/?chat_with=' . $sender_id);

        $sender_role = homey_get_user_role($sender_id);

        if ($sender_role === 'wpamelia-provider') {
            $sender_name .= ' (Mentor)';
            $message_class = 'chat-mentor';
        } else {
            $message_class = 'chat-candidate';
        }

        $message_time = date('h:i A', strtotime(current_time('mysql')));

        $is_favorite = $wpdb->get_var($wpdb->prepare(

            "SELECT is_favorite 

       FROM {$wpdb->prefix}careersa_message_favorites 

       WHERE user_id = %d AND message_id = %d",

            $sender_id,

            $message_id

        ));

        $favorite_class = $is_favorite ? 'fas' : 'far';

        $favorite_data = 'data-message-id="' . esc_attr($message_id) . '"';

        $tooltip_text = $is_favorite ? 'Remove from Favorites' : 'Add to Favorites';

        $message_html .= '<div class="message-user-info ' . $message_class . '">';

        $message_html .= '<div class="message-user-img">';

        $message_html .= '<img src="' . esc_url($user_image) . '" class="user-image" width="50" height="50" />';

        $message_html .= '</div>';

        $message_html .= '<div class="message-user-content">';

        $message_html .= '<span class="user-name" data-sender-id="' . esc_attr($sender_id) . '"><a class="user-name-link" href="' . $profile_link . '">' . esc_html($sender_name) . '</a></span>';

        $message_html .= '<span class="message-time">' . esc_html($message_time) . '</span>';

        $message_html .= '<span class="last-message last-message-id" data-message-id="' . esc_attr($message_id) . '">' . esc_html($message) . '</span>';

        $message_html .= '</div>';

        $message_html .= '<div class="favorite-icon-container">';

        $message_html .= '<i class="' . esc_attr($favorite_class) . ' fa-heart favorite-icon" ' . $favorite_data . ' title="' . esc_attr($tooltip_text) . '"></i>';

        $message_html .= '<span class="tooltip">' . esc_html($tooltip_text) . '</span>';

        $message_html .= '</div>';

        $message_html .= '</div>';

        wp_send_json_success($message_html);
    } else {

        wp_send_json_error('Could not send the message.');
    }
}

add_action('wp_ajax_toggle_favorite_message', 'toggle_favorite_message_ajax');

function toggle_favorite_message_ajax()

{

    if (!isset($_POST['message_id']) || !isset($_POST['is_favorite'])) {

        wp_send_json_error('Invalid request.');

        return;
    }

    $message_id = intval($_POST['message_id']);

    $is_favorite = intval($_POST['is_favorite']);

    $user_id = get_current_user_id();

    global $wpdb;

    $table_name = $wpdb->prefix . 'careersa_message_favorites';

    // Check if the user has already marked this message as a favorite

    $existing_favorite = $wpdb->get_row($wpdb->prepare(

        "SELECT * FROM $table_name 

         WHERE user_id = %d AND message_id = %d",

        $user_id,

        $message_id

    ));

    if ($existing_favorite) {

        $updated = $wpdb->update(

            $table_name,

            array('is_favorite' => $is_favorite),

            array('user_id' => $user_id, 'message_id' => $message_id),

            array('%d'),

            array('%d', '%d')

        );
    } else {

        $updated = $wpdb->insert(

            $table_name,

            array(

                'user_id' => $user_id,

                'message_id' => $message_id,

                'is_favorite' => $is_favorite

            ),

            array('%d', '%d', '%d')

        );
    }

    if ($updated !== false) {

        wp_send_json_success('Favorite status updated.');
    } else {

        wp_send_json_error('Failed to update favorite status.');
    }
}



function calculate_average_response_time($user_id)

{

    global $wpdb;

    $response_times = $wpdb->get_col($wpdb->prepare(

        "SELECT response_time 

       FROM {$wpdb->prefix}careersa_messages 

       WHERE sender_id = %d AND response_time IS NOT NULL",

        $user_id

    ));

    if (empty($response_times)) {
        return null;
    }

    $total_response_time = array_sum($response_times);

    $average_response_time = $total_response_time / count($response_times);

    return $average_response_time;
}

function format_response_time($average_response_time)

{

    if ($average_response_time === null) {

        return "No responses yet";
    }

    $seconds = $average_response_time;

    $minutes = floor($seconds / 60);

    $hours = floor($seconds / 3600);

    $days = floor($seconds / 86400);

    $months = floor($seconds / 2592000);

    if ($months > 0) {

        return "Response time: $months month" . ($months > 1 ? "s" : "");
    } elseif ($days > 0) {

        return "Response time: $days day" . ($days > 1 ? "s" : "");
    } elseif ($hours > 0) {

        return "Response time: $hours hour" . ($hours > 1 ? "s" : "");
    } elseif ($minutes > 0) {

        return "Response time: $minutes minute" . ($minutes > 1 ? "s" : "");
    } else {

        $seconds = round($seconds);

        return "Response time: $seconds second" . ($seconds > 1 ? "s" : "");
    }
}

// Report Spam

add_action('wp_ajax_report_conversation_as_spam', 'report_conversation_as_spam');

function report_conversation_as_spam()

{

    if (!isset($_POST['user_id'])) {

        wp_send_json_error('Invalid request.');

        return;
    }

    $user_id = intval($_POST['user_id']);

    $current_user_id = get_current_user_id();

    if (!$current_user_id) {

        wp_send_json_error('You must be logged in to report a conversation as spam.');

        return;
    }

    global $wpdb;

    $table_name = $wpdb->prefix . 'careersa_message_spam';

    // Check if the conversation is already marked as spam

    $existing_spam = $wpdb->get_row($wpdb->prepare(

        "SELECT * FROM $table_name 

         WHERE user_id = %d AND reported_by = %d",

        $user_id,

        $current_user_id

    ));

    if ($existing_spam) {

        wp_send_json_error('This conversation is already marked as spam.');

        return;
    }

    // Insert the spam record

    $inserted = $wpdb->insert(

        $table_name,

        array(

            'user_id' => $user_id,

            'reported_by' => $current_user_id,

            'reported_at' => current_time('mysql'),

        ),

        array('%d', '%d', '%s')

    );

    if ($inserted) {

        wp_send_json_success('Conversation reported as spam.');
    } else {

        wp_send_json_error('Failed to report conversation as spam.');
    }
}

// Archive a conversation

add_action('wp_ajax_archive_conversation', 'archive_conversation');

function archive_conversation()

{

    if (!isset($_POST['user_id'])) {

        wp_send_json_error('Invalid request.');

        return;
    }



    $user_id = intval($_POST['user_id']);

    $current_user_id = get_current_user_id();



    if (!$current_user_id) {

        wp_send_json_error('You must be logged in to archive a conversation.');

        return;
    }

    global $wpdb;

    $table_name = $wpdb->prefix . 'careersa_message_archive';

    // Check if the conversation is already archived

    $existing_archive = $wpdb->get_row($wpdb->prepare(

        "SELECT * FROM $table_name 

         WHERE user_id = %d AND archived_by = %d",

        $user_id,

        $current_user_id

    ));

    if ($existing_archive) {

        wp_send_json_error('This conversation is already archived.');

        return;
    }

    // Insert the archive record

    $inserted = $wpdb->insert(

        $table_name,

        array(

            'user_id' => $user_id,

            'archived_by' => $current_user_id,

            'archived_at' => current_time('mysql'),

        ),

        array('%d', '%d', '%s')

    );

    if ($inserted) {

        wp_send_json_success('Conversation archived.');
    } else {

        wp_send_json_error('Failed to archive conversation.');
    }
}

// Block a conversation

add_action('wp_ajax_block_conversation', 'block_conversation');

function block_conversation()

{

    if (!isset($_POST['user_id'])) {

        wp_send_json_error('Invalid request.');

        return;
    }

    $user_id = intval($_POST['user_id']);

    $current_user_id = get_current_user_id();

    if (!$current_user_id) {

        wp_send_json_error('You must be logged in to block a conversation.');

        return;
    }

    global $wpdb;

    $table_name = $wpdb->prefix . 'careersa_message_blocked';

    // Check if the conversation is already blocked

    $existing_block = $wpdb->get_row($wpdb->prepare(

        "SELECT * FROM $table_name 

         WHERE user_id = %d AND blocked_by = %d",

        $user_id,

        $current_user_id

    ));



    if ($existing_block) {

        wp_send_json_error('This conversation is already blocked.');

        return;
    }

    // Insert the block record

    $inserted = $wpdb->insert(

        $table_name,

        array(

            'user_id' => $user_id,

            'blocked_by' => $current_user_id,

            'blocked_at' => current_time('mysql'),

        ),

        array('%d', '%d', '%s')

    );

    if ($inserted) {

        wp_send_json_success('Conversation blocked.');
    } else {

        wp_send_json_error('Failed to block conversation.');
    }
}

add_action('wp_ajax_move_conversation_to_inbox', 'move_conversation_to_inbox');

function move_conversation_to_inbox()

{

    if (!isset($_POST['user_id'])) {

        wp_send_json_error('Invalid request.');

        return;
    }



    $user_id = intval($_POST['user_id']);

    $current_user_id = get_current_user_id();



    if (!$current_user_id) {

        wp_send_json_error('You must be logged in to move a conversation to the inbox.');

        return;
    }

    global $wpdb;

    // Tables and their respective "by" columns

    $tables = [

        $wpdb->prefix . 'careersa_message_spam' => 'reported_by',

        $wpdb->prefix . 'careersa_message_archive' => 'archived_by',

        $wpdb->prefix . 'careersa_message_blocked' => 'blocked_by',

    ];

    $success = false;

    // Loop through each table and delete the record if it exists

    foreach ($tables as $table_name => $by_column) {

        $deleted = $wpdb->delete(

            $table_name,

            array(

                'user_id' => $user_id,

                $by_column => $current_user_id,

            ),

            array('%d', '%d')

        );

        if ($deleted !== false) {

            $success = true;
        }
    }

    if ($success) {

        wp_send_json_success('Conversation moved to inbox.');
    } else {

        wp_send_json_error('Failed to move conversation to inbox.');
    }
}

add_action('wp_ajax_fetch_spam_conversations', 'fetch_spam_conversations');

function fetch_spam_conversations()

{

    global $wpdb;

    $current_user_id = get_current_user_id();

    // Fetch spam conversations

    $spam_conversations = $wpdb->get_results($wpdb->prepare(

        "

        SELECT DISTINCT sender_id, receiver_id 

        FROM {$wpdb->prefix}careersa_messages 

        WHERE (

            (sender_id = %d AND sender_role = %s) 

            OR (receiver_id = %d AND receiver_role = %s)

        )

        AND (

            sender_id IN (

                SELECT user_id 

                FROM {$wpdb->prefix}careersa_message_spam 

                WHERE reported_by = %d

            )

            OR receiver_id IN (

                SELECT user_id 

                FROM {$wpdb->prefix}careersa_message_spam 

                WHERE reported_by = %d

            )

        )",

        $current_user_id,

        homey_get_user_role($current_user_id),

        $current_user_id,

        homey_get_user_role($current_user_id),

        $current_user_id,

        $current_user_id

    ));

    if (!$spam_conversations) {

        wp_send_json_success('<p>No spam conversation found.</p>');

        return;
    }

    $users_list = [];

    foreach ($spam_conversations as $user) {

        if ($user->sender_id != $current_user_id) {

            $users_list[$user->sender_id] = get_userdata($user->sender_id);
        }

        if ($user->receiver_id != $current_user_id) {

            $users_list[$user->receiver_id] = get_userdata($user->receiver_id);
        }
    }

    $html = '';

    foreach ($users_list as $user_id => $user_data) {

        $username = get_the_author_meta('user_login', $user_id);

        $user_role = homey_get_user_role($user_id);

        $display_name_public = get_the_author_meta('display_name', $user_id);

        $user_name = empty($display_name_public) ? $username : $display_name_public;

        $city = '';

        $city = get_user_meta($user_id, 'city', true);

        if (!empty($city)) {

            $city_name = ' - ' . esc_html($city);
        } else {

            $city_name = '';
        }

        $profile_image_id = get_user_meta($user_id, 'user_img', true);

        $user_image = wp_get_attachment_url($profile_image_id);
        if (!empty($user_image)) {
            $user_image = $user_image;
        } else {
            $user_image = get_avatar_url($user_id, array('size' => 50));
        }

        $profile_link = get_author_posts_url($user_id);

        $last_message = $wpdb->get_row($wpdb->prepare(

            "

            SELECT message, created_at 

            FROM {$wpdb->prefix}careersa_messages 

            WHERE (

                (sender_id = %d AND receiver_id = %d) 

                OR (sender_id = %d AND receiver_id = %d)

            )

            ORDER BY created_at DESC

            LIMIT 1",

            $current_user_id,

            $user_id,

            $user_id,

            $current_user_id,

        ));

        $last_message_text = $last_message ? esc_html($last_message->message) : 'No messages yet.';

        $last_message_date = $last_message ? date_i18n('F j', strtotime($last_message->created_at)) : '';


        $html .= '<li class="message-user" data-user-id="' . esc_attr($user_id) . '">';

        $html .= '<div class="message-user-info">';

        $html .= '<div class="message-user-img">';

        $html .= '<img src="' . esc_url($user_image) . '" class="user-image" width="50" height="50" />';

        $html .= '</div>';

        $html .= '<div class="message-user-content">';

        $html .= '<span class="user-name"><a href="' . $profile_link . '" class="user-name-link">' . esc_html($user_name) . '</a></span>';

        $html .= '<span class="user-name-city">' . $city_name . '</span>';

        $html .= '<span class="last-message">' . esc_html($last_message_text) . '</span>';

        if ($last_message_date) {

            $html .= '<span class="last-message-date">Last message sent on ' . esc_html($last_message_date) . '</span>';
        }

        $html .= '</div>';

        $html .= '<div class="move-to-inbox">';

        $html .= '<button class="btn btn-move-inbox msg-spam-button" data-user-id="' . esc_attr($user_id) . '">Move to Inbox</button>';

        $html .= '</div>';

        $html .= '</div>';

        $html .= '</li>';
    }



    wp_send_json_success($html);
}

// Fetch Archive Conversations

add_action('wp_ajax_fetch_archive_conversations', 'fetch_archive_conversations');

function fetch_archive_conversations()

{

    global $wpdb;

    $current_user_id = get_current_user_id();

    // Fetch archived conversations

    $archive_conversations = $wpdb->get_results($wpdb->prepare(

        "

        SELECT DISTINCT sender_id, receiver_id 

        FROM {$wpdb->prefix}careersa_messages 

        WHERE (

            (sender_id = %d AND sender_role = %s) 

            OR (receiver_id = %d AND receiver_role = %s)

        )

        AND (

            sender_id IN (

                SELECT user_id 

                FROM {$wpdb->prefix}careersa_message_archive 

                WHERE archived_by = %d

            )

            OR receiver_id IN (

                SELECT user_id 

                FROM {$wpdb->prefix}careersa_message_archive 

                WHERE archived_by = %d

            )

        )",

        $current_user_id,

        homey_get_user_role($current_user_id),

        $current_user_id,

        homey_get_user_role($current_user_id),

        $current_user_id,

        $current_user_id

    ));

    if (!$archive_conversations) {

        wp_send_json_success('<p>No archived conversation found.</p>');

        return;
    }

    $users_list = [];

    foreach ($archive_conversations as $user) {

        if ($user->sender_id != $current_user_id) {

            $users_list[$user->sender_id] = get_userdata($user->sender_id);
        }

        if ($user->receiver_id != $current_user_id) {

            $users_list[$user->receiver_id] = get_userdata($user->receiver_id);
        }
    }

    $html = '';

    foreach ($users_list as $user_id => $user_data) {

        $username = get_the_author_meta('user_login', $user_id);

        $user_role = homey_get_user_role($user_id);

        $display_name_public = $user_role == 'homey_renter' ? get_the_author_meta('display_name_public_guest', $user_id) : get_the_author_meta('display_name_public', $user_id);

        $user_name = empty($display_name_public) ? $username : $display_name_public;

        $city = '';

        $city = get_user_meta($user_id, 'city', true);

        if (!empty($city)) {

            $city_name = ' - ' . esc_html($city);
        } else {

            $city_name = '';
        }

        $profile_image_id = get_user_meta($user_id, 'user_img', true);

        $user_image = wp_get_attachment_url($profile_image_id);
        if (!empty($user_image)) {
            $user_image = $user_image;
        } else {
            $user_image = get_avatar_url($user_id, array('size' => 50));
        }

        $profile_link = get_author_posts_url($user_id);

        $last_message = $wpdb->get_row($wpdb->prepare(

            "

            SELECT message, created_at 

            FROM {$wpdb->prefix}careersa_messages 

            WHERE (

                (sender_id = %d AND receiver_id = %d) 

                OR (sender_id = %d AND receiver_id = %d)

            )

            ORDER BY created_at DESC

            LIMIT 1",

            $current_user_id,

            $user_id,

            $user_id,

            $current_user_id,

        ));

        $last_message_text = $last_message ? esc_html($last_message->message) : 'No messages yet.';

        $last_message_date = $last_message ? date_i18n('F j', strtotime($last_message->created_at)) : '';

        $html .= '<li class="message-user" data-user-id="' . esc_attr($user_id) . '">';

        $html .= '<div class="message-user-info">';

        $html .= '<div class="message-user-img">';

        $html .= '<img src="' . esc_url($user_image) . '" class="user-image" width="50" height="50" />';

        $html .= '</div>';

        $html .= '<div class="message-user-content">';

        $html .= '<span class="user-name"><a href="' . $profile_link . '" class="user-name-link">' . esc_html($user_name) . '</a></span>';

        $html .= '<span class="user-name-city">' . $city_name . '</span>';

        $html .= '<span class="last-message">' . esc_html($last_message_text) . '</span>';

        if ($last_message_date) {

            $html .= '<span class="last-message-date">Last message sent on ' . esc_html($last_message_date) . '</span>';
        }

        $html .= '</div>';

        $html .= '<div class="move-to-inbox">';

        $html .= '<button class="btn btn-move-inbox msg-spam-button" data-user-id="' . esc_attr($user_id) . '">Move to Inbox</button>';

        $html .= '</div>';

        $html .= '</div>';

        $html .= '</li>';
    }

    wp_send_json_success($html);
}

// Fetch Blocked Conversations

add_action('wp_ajax_fetch_blocked_conversations', 'fetch_blocked_conversations');

function fetch_blocked_conversations()

{

    global $wpdb;

    $current_user_id = get_current_user_id();

    // Fetch blocked conversations

    $blocked_conversations = $wpdb->get_results($wpdb->prepare(

        "

        SELECT DISTINCT sender_id, receiver_id 

        FROM {$wpdb->prefix}careersa_messages 

        WHERE (

            (sender_id = %d AND sender_role = %s) 

            OR (receiver_id = %d AND receiver_role = %s)

        )

        AND (

            sender_id IN (

                SELECT user_id 

                FROM {$wpdb->prefix}careersa_message_blocked 

                WHERE blocked_by = %d

            )

            OR receiver_id IN (

                SELECT user_id 

                FROM {$wpdb->prefix}careersa_message_blocked 

                WHERE blocked_by = %d

            )

        )",

        $current_user_id,

        homey_get_user_role($current_user_id),

        $current_user_id,

        homey_get_user_role($current_user_id),

        $current_user_id,

        $current_user_id

    ));

    if (!$blocked_conversations) {

        wp_send_json_success('<p>No blocked conversation found.</p>');

        return;
    }

    $users_list = [];

    foreach ($blocked_conversations as $user) {

        if ($user->sender_id != $current_user_id) {

            $users_list[$user->sender_id] = get_userdata($user->sender_id);
        }

        if ($user->receiver_id != $current_user_id) {

            $users_list[$user->receiver_id] = get_userdata($user->receiver_id);
        }
    }

    $html = '';

    foreach ($users_list as $user_id => $user_data) {

        $username = get_the_author_meta('user_login', $user_id);

        $user_role = homey_get_user_role($user_id);

        $display_name_public = get_the_author_meta('display_name', $user_id);

        $user_name = empty($display_name_public) ? $username : $display_name_public;

        $city = '';

        $city = get_user_meta($user_id, 'city', true);

        if (!empty($city)) {

            $city_name = ' - ' . esc_html($city);
        } else {

            $city_name = '';
        }

        $profile_image_id = get_user_meta($user_id, 'user_img', true);

        $user_image = wp_get_attachment_url($profile_image_id);
        if (!empty($user_image)) {
            $user_image = $user_image;
        } else {
            $user_image = get_avatar_url($user_id, array('size' => 50));
        }

        $profile_link = get_author_posts_url($user_id);

        $last_message = $wpdb->get_row($wpdb->prepare(

            "

            SELECT message, created_at 

            FROM {$wpdb->prefix}careersa_messages 

            WHERE (

                (sender_id = %d AND receiver_id = %d) 

                OR (sender_id = %d AND receiver_id = %d)

            )

            ORDER BY created_at DESC

            LIMIT 1",

            $current_user_id,

            $user_id,

            $user_id,

            $current_user_id,

        ));

        $last_message_text = $last_message ? esc_html($last_message->message) : 'No messages yet.';

        $last_message_date = $last_message ? date_i18n('F j', strtotime($last_message->created_at)) : '';



        $html .= '<li class="message-user" data-user-id="' . esc_attr($user_id) . '">';

        $html .= '<div class="message-user-info">';

        $html .= '<div class="message-user-img">';

        $html .= '<img src="' . esc_url($user_image) . '" class="user-image" width="50" height="50" />';

        $html .= '</div>';

        $html .= '<div class="message-user-content">';

        $html .= '<span class="user-name"><a href="' . $profile_link . '" class="user-name-link">' . esc_html($user_name) . '</a></span>';

        $html .= '<span class="user-name-city">' . $city_name . '</span>';

        $html .= '<span class="last-message">' . esc_html($last_message_text) . '</span>';

        if ($last_message_date) {

            $html .= '<span class="last-message-date">Last message sent on ' . esc_html($last_message_date) . '</span>';
        }

        $html .= '</div>';

        $html .= '<div class="move-to-inbox">';

        $html .= '<button class="btn btn-move-inbox msg-spam-button" data-user-id="' . esc_attr($user_id) . '">Move to Inbox</button>';

        $html .= '</div>';

        $html .= '</div>';

        $html .= '</li>';
    }

    wp_send_json_success($html);
}



add_action('wp_ajax_fetch_regular_conversations', 'fetch_regular_conversations');

function fetch_regular_conversations()

{

    global $wpdb;

    $current_user_id = get_current_user_id();

    // Fetch regular conversations (excluding spam)

    $users = $wpdb->get_results($wpdb->prepare(

        "

    SELECT DISTINCT sender_id, receiver_id 

    FROM {$wpdb->prefix}careersa_messages 

    WHERE (

        (sender_id = %d AND sender_role = %s) 

        OR (receiver_id = %d AND receiver_role = %s)

    )

    AND sender_id NOT IN (

        SELECT user_id 

        FROM {$wpdb->prefix}careersa_message_spam 

        WHERE reported_by = %d

    )

    AND sender_id NOT IN (

        SELECT user_id 

        FROM {$wpdb->prefix}careersa_message_archive 

        WHERE archived_by = %d

    )

    AND sender_id NOT IN (

        SELECT user_id 

        FROM {$wpdb->prefix}careersa_message_blocked 

        WHERE blocked_by = %d

    )

    AND receiver_id NOT IN (

        SELECT user_id 

        FROM {$wpdb->prefix}careersa_message_spam 

        WHERE reported_by = %d

    )

    AND receiver_id NOT IN (

        SELECT user_id 

        FROM {$wpdb->prefix}careersa_message_archive 

        WHERE archived_by = %d

    )

    AND receiver_id NOT IN (

        SELECT user_id 

        FROM {$wpdb->prefix}careersa_message_blocked 

        WHERE blocked_by = %d

    )",

        $current_user_id,

        homey_get_user_role($current_user_id),

        $current_user_id,

        homey_get_user_role($current_user_id),

        $current_user_id,

        $current_user_id,

        $current_user_id,

        $current_user_id,

        $current_user_id,

        $current_user_id

    ));

    if (!$users) {

        wp_send_json_success('<p>No inbox conversation found.</p>');

        return;
    }

    $users_list = [];

    foreach ($users as $user) {

        if ($user->sender_id != $current_user_id) {

            $users_list[$user->sender_id] = get_userdata($user->sender_id);
        }

        if ($user->receiver_id != $current_user_id) {

            $users_list[$user->receiver_id] = get_userdata($user->receiver_id);
        }
    }

    $html = '';

    foreach ($users_list as $user_id => $user_data) {

        $username = get_the_author_meta('user_login', $user_id);

        $user_role = homey_get_user_role($user_id);

        $display_name_public = $user_role == 'homey_renter' ? get_the_author_meta('display_name_public_guest', $user_id) : get_the_author_meta('display_name_public', $user_id);

        $user_name = empty($display_name_public) ? $username : $display_name_public;

        $city = '';

        $city = get_user_meta($user_id, 'city', true);

        if (!empty($city)) {

            $city_name = ' - ' . esc_html($city);
        } else {

            $city_name = '';
        }

        $profile_image_id = get_user_meta($user_id, 'user_img', true);

        $user_image = wp_get_attachment_url($profile_image_id);
        if (!empty($user_image)) {
            $user_image = $user_image;
        } else {
            $user_image = get_avatar_url($user_id, array('size' => 50));
        }

        $profile_link = get_author_posts_url($user_id);

        $last_message = $wpdb->get_row($wpdb->prepare(

            "

            SELECT message, created_at 

            FROM {$wpdb->prefix}careersa_messages 

            WHERE (

                (sender_id = %d AND receiver_id = %d AND sender_role = %s) 

                OR (sender_id = %d AND receiver_id = %d AND receiver_role = %s)

            )

            ORDER BY created_at DESC

            LIMIT 1",

            $current_user_id,

            $user_id,

            homey_get_user_role($current_user_id),

            $user_id,

            $current_user_id,

            homey_get_user_role($current_user_id)

        ));

        $last_message_text = $last_message ? esc_html($last_message->message) : 'No messages yet.';

        $last_message_date = $last_message ? date_i18n('F j', strtotime($last_message->created_at)) : '';



        $html .= '<li class="message-user" data-user-id="' . esc_attr($user_id) . '">';

        $html .= '<div class="message-user-info">';

        $html .= '<div class="message-user-img">';

        $html .= '<img src="' . esc_url($user_image) . '" class="user-image" width="50" height="50" />';

        $html .= '</div>';

        $html .= '<div class="message-user-content">';

        $html .= '<span class="user-name"><a href="' . $profile_link . '" class="user-name-link">' . esc_html($user_name) . '</a></span>';

        $html .= '<span class="user-name-city">' . $city_name . '</span>';

        $html .= '<span class="last-message">' . esc_html($last_message_text) . '</span>';

        if ($last_message_date) {

            $html .= '<span class="last-message-date">Last message sent on ' . esc_html($last_message_date) . '</span>';
        }

        $html .= '</div>';

        $html .= '<div class="report-msg-buttons">';

        $html .= '<button class="btn btn-report-spam msg-spam-button" data-user-id="' . esc_attr($user_id) . '">Report as Spam</button>';

        $html .= '<button class="btn btn-report-archive msg-spam-button" data-user-id="' . esc_attr($user_id) . '">Archive Messages</button>';

        $html .= '<button class="btn btn-report-block msg-spam-button" data-user-id="' . esc_attr($user_id) . '">Block Messages</button>';

        $html .= '</div>';

        $html .= '</div>';

        $html .= '</li>';
    }



    wp_send_json_success($html);
}



function send_booking_message($reservation_id, $sender_id, $receiver_id, $message)

{

    global $wpdb;

    $table_name = $wpdb->prefix . 'careersa_messages';



    $sender_role = homey_get_user_role($sender_id);

    $receiver_role = homey_get_user_role($receiver_id);



    $wpdb->insert(

        $table_name,

        array(

            'sender_id' => $sender_id,

            'receiver_id' => $receiver_id,

            'sender_role' => $sender_role,

            'receiver_role' => $receiver_role,

            'message' => $message,

            'reservation_id' => $reservation_id,

            'created_at' => current_time('mysql'),

        ),

        array('%d', '%d', '%s', '%s', '%s', '%d', '%s')

    );
}
