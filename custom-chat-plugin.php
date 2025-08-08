<?php

/**

 * Plugin Name: Custom Chat Plugin

 * Description: A custom chat solution for WordPress

 * Version: 1.0.0

 * Author: Custom CHat

 * Author URI: #

 * License: GPL2

 */

// Prevent direct access

if (!defined('ABSPATH')) {

    exit;
}

// Define plugin constants

define('CUSTOM_CHAT_PLUGIN_VERSION', '1.0.0');

define('CUSTOM_CHAT_PLUGIN_PATH', plugin_dir_path(__FILE__));

define('CUSTOM_CHAT_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once CUSTOM_CHAT_PLUGIN_PATH . 'includes/chat-functions.php';


add_action('wp_enqueue_scripts', 'enqueue_scripts');
function enqueue_scripts()

{

    wp_enqueue_style(

        'custom-chat-style',

        CUSTOM_CHAT_PLUGIN_URL . 'assets/css/chat.css',

        array(),

        CUSTOM_CHAT_PLUGIN_VERSION

    );

    wp_enqueue_script(

        'custom-chat-js',

        CUSTOM_CHAT_PLUGIN_URL . 'assets/js/chat.js',

        array('jquery'),

        CUSTOM_CHAT_PLUGIN_VERSION,

        true

    );

    wp_localize_script(

        'custom-chat-js',

        'customChatVars',

        array(

            'ajaxurl' => admin_url('admin-ajax.php'),

            'process_loader_spinner' => 'fa fa-spin fa-spinner',

            'success_icon' => 'fa fa-check',

            'uid' => get_current_user_id(),

            'nonce' => wp_create_nonce('custom_chat_nonce')

        )

    );
}

// shortcode
add_shortcode('messages', 'render_messages_interface');
function render_messages_interface()
{
    ob_start();
    include plugin_dir_path(__FILE__) . 'frontend/dashboard-chat.php';
    return ob_get_clean();
}

// add messages tab
add_action('jobhunt_candidate_dashboard_menu_left', 'add_candidate_messages_tab', 10, 2);
add_action('jobhunt_employer_dashboard_menu_left', 'add_employer_messages_tab', 10, 2);

function add_candidate_messages_tab($profile_tab, $uid)
{
    $active_class = (isset($_REQUEST['profile_tab']) && $_REQUEST['profile_tab'] == 'messages') ? 'class="active"' : '';
?>
    <li id="candidate_left_messages_link" <?php echo $active_class; ?>>
        <a id="candidate_messages_click_link_id" href="javascript:void(0);" onclick="cs_dashboard_tab_load('messages', 'candidate', '<?php echo esc_js(admin_url('admin-ajax.php')); ?>', '<?php echo absint($uid); ?>');">
            <i class="icon-chat4"></i><?php esc_html_e('Messages', 'jobhunt'); ?>
        </a>
    </li>
<?php
}

function add_employer_messages_tab($profile_tab, $uid)
{
    $active_class = (isset($_REQUEST['profile_tab']) && $_REQUEST['profile_tab'] == 'mentormessages') ? 'class="active"' : '';
?>
    <li id="employer_left_messages_link" <?php echo $active_class; ?>>
        <a id="employer_messages_click_link_id" href="javascript:void(0);" onclick="cs_dashboard_tab_load('mentormessages', 'employer', '<?php echo esc_js(admin_url('admin-ajax.php')); ?>', '<?php echo absint($uid); ?>');">
            <i class="icon-chat4"></i><?php esc_html_e('Messages', 'jobhunt'); ?>
        </a>
    </li>
<?php
}

add_action('wp_ajax_cs_ajax_candidate_messages', 'handle_messages_tab_content');
add_action('wp_ajax_nopriv_cs_ajax_candidate_messages', 'handle_messages_tab_content');

function handle_messages_tab_content()
{
    echo do_shortcode('[messages]');
    wp_die();
}

add_action('wp_ajax_cs_ajax_employer_messages', 'handle_emp_messages_tab_content');
add_action('wp_ajax_nopriv_cs_ajax_employer_messages', 'handle_emp_messages_tab_content');

function handle_emp_messages_tab_content()
{
    echo do_shortcode('[messages]');
    wp_die();
}

//activation hook
register_activation_hook(__FILE__, 'careersa_create_on_activation');

function careersa_create_on_activation()
{
    global $wpdb;

    $charset_collate = $wpdb->get_charset_collate();

    // Table for messages
    $messages_table = $wpdb->prefix . 'careersa_messages';
    $messages_sql = "CREATE TABLE $messages_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        receiver_id bigint(20) NOT NULL,
        sender_id bigint(20) NOT NULL,
        sender_role varchar(50) NOT NULL,
        receiver_role varchar(50) NOT NULL,
        message text NOT NULL,
        created_at datetime NOT NULL,
        response_time datetime NULL,
        PRIMARY KEY  (id),
        KEY receiver_id (receiver_id),
        KEY sender_id (sender_id)
    ) $charset_collate;";

    // Table for message favorites
    $favorites_table = $wpdb->prefix . 'careersa_message_favorites';
    $favorites_sql = "CREATE TABLE $favorites_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        message_id bigint(20) NOT NULL,
        is_favorite tinyint(1) DEFAULT 0,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY user_message (user_id, message_id),
        KEY user_id (user_id),
        KEY message_id (message_id)
    ) $charset_collate;";

    // Table for spam reports
    $spam_table = $wpdb->prefix . 'careersa_message_spam';
    $spam_sql = "CREATE TABLE $spam_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        reported_by bigint(20) NOT NULL,
        reported_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY user_id (user_id),
        KEY reported_by (reported_by)
    ) $charset_collate;";

    // Table for archived messages
    $archive_table = $wpdb->prefix . 'careersa_message_archive';
    $archive_sql = "CREATE TABLE $archive_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        archived_by bigint(20) NOT NULL,
        archived_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY user_id (user_id),
        KEY archived_by (archived_by)
    ) $charset_collate;";

    // Table for blocked users
    $blocked_table = $wpdb->prefix . 'careersa_message_blocked';
    $blocked_sql = "CREATE TABLE $blocked_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        blocked_by bigint(20) NOT NULL,
        blocked_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY user_id (user_id),
        KEY blocked_by (blocked_by)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($messages_sql);
    dbDelta($favorites_sql);
    dbDelta($spam_sql);
    dbDelta($archive_sql);
    dbDelta($blocked_sql);
}
