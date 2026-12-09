<?php
if ( ! function_exists( 'get_home_path' ) ) {
    include_once ABSPATH . '/wp-admin/includes/file.php';
}
require_once(get_home_path() . "wp-includes/pluggable.php");
if (version_compare(get_bloginfo('version'), '5.5.0', '>=')) {
    require_once(get_home_path() . "wp-includes/PHPMailer/PHPMailer.php");
} else {
    require_once(get_home_path() . "wp-includes/class-phpmailer.php");
}
include_once(WOOCOMMERCE_PINTA_DIR . 'includes/WMA_FunctionsClass.php');

function wma_filterNull($param, $default = 0)
{
    return (isset($param) && $param) ? $param : $default;
}


function wma_get_order_statuses()
{
    if (function_exists('wc_get_order_statuses')) {
        return wc_get_order_statuses();
    }

    $statuses = (array)get_terms('shop_order_status', array('hide_empty' => 0, 'orderby' => 'id'));

    $statuses_arr = array();
    if ($statuses):
        foreach ($statuses as $status) {
            $statuses_arr[$status->slug] = $status->name;
        }
    endif;
    return $statuses_arr;
}



function wma_changeOrderStatus($orderID = 0, $statusID = 0, $comment = '', $inform = false, $lang )
{
    if (!$_REQUEST['route']) return;
    $post_object = get_post($orderID);
    $old_status = $post_object->post_status;

    if ($old_status !== $statusID || $comment) :
        $post = [
            'ID' => $orderID,
            'post_status' => $statusID,
        ];

        $post2 = [
            'post_status' => $statusID,
            'comment_post_ID' => $orderID,
            'comment_author' => 'WooCommerce',
            'comment_approved' => 1,
            'comment_agent' => 'WooCommerce',
            'comment_type' => 'order_note',
            'comment_content' => $comment . ' ' . sprintf('Статус заказа изменен с %s на %s.', get_order_statuses()[$old_status],
                    get_order_statuses()[$statusID])
        ];
        wp_insert_comment($post2);
    endif;

    if ($inform) {
        $orderinfo = (new WMAFunctionsClass())->getOrders($orderID);
        $billingEmail = $orderinfo['email'];
        if ($billingEmail) {
            $from_name = get_site_option('site_name') == '' ? 'WordPress' : esc_html(get_site_option('site_name'));

            $admin_email = get_option('admin_email');
            $message_headers = "From: \"{$from_name}\" <{$admin_email}>\n" . "Content-Type: text/plain; charset=\"" . get_option('blog_charset') . "\"\n";

          WC_Post_types::register_post_types(); // Necessary for sending emails.
          require_once(WC_ABSPATH . '/includes/wc-template-functions.php'); // Necessary for sending emails.
          wp_templating_constants(); // Necessary for sending emails.
          global $woocommerce; // Necessary for sending emails.
          $woocommerce->init(); // Necessary for sending emails.
          $GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher(); // Necessary for sending emails.
          $GLOBALS['wp_rewrite'] = new WP_Rewrite(); // Necessary for sending emails.
          WC_Emails::init_transactional_emails(); // Necessary for sending emails.
          
          $wc_order = wc_get_order($orderID);
          $wc_order->set_object_read(true);
          $wc_order->update_status($statusID);
        }
    }
    return true;
}

function action_woocommerce_new_order( $order_id, $order ) {

    $funclass = new WMAFunctionsClass();
    // $post_object = $funclass->getOrders($order_id);

    $devices = $funclass->getUserDevices();
    $access_token = $funclass->getAccessToken();

    if ($order && $devices && $access_token) {
        $msg_data = [
            'action' => 'new_order',
            'body' => 'You have a new order! ' . $order->get_total(),
            'data' => [
                'order_id'      => $order_id,
                'total'         => $order->get_total(),
                'currency_code' => $order->get_currency(),
                'site_url'      => get_site_url()
            ]
        ];
        
        $msg_ios = $funclass->createMessageIos($msg_data);
        $msg_android = $funclass->createMessageAndroid($msg_data);

        foreach ($devices as $device) {
            $fields = ['message' => $device['device_platform'] == 'ios' ? $msg_ios : $msg_android];
            $fields['message']['token'] = $device['device_token'];
            $funclass->sendCurl($fields, $access_token);
        }
    }
};

// add the action
add_action( 'woocommerce_new_order', 'action_woocommerce_new_order', 10, 2 );

add_filter( 'plugin_action_links', 'wp_ma_plugin_action_links', 10, 2 );
function wp_ma_plugin_action_links( $links, $file ) {
	if ( $file != 'woocommerce-mobile-admin-api/woocommerce-mobile-admin-api.php' ) {
		return $links;
	}

	$settings_link = $settings_link = '<a href="admin.php?page=wc_mobile_admin_api_settings">' . __( 'Devices', 'woocommerce-mobile-admin-api' ) . '</a>';

	array_unshift( $links, $settings_link );

	return $links;
}

add_action('admin_menu', 'wp_ma_add_admin_menu', 100);
function wp_ma_add_admin_menu() {
    // Check user permissions before adding the page
    if (current_user_can('manage_options')) {
        add_submenu_page(
            'woocommerce', // Parent menu WooCommerce
            'Mobile Admin API Devices', // Page title
            'Mobile Admin API Devices', // Menu title
            'manage_options', // Required capability
            'wc_mobile_admin_api_settings', // Page slug
            'wp_ma_settings_page' // Function to display content
        );
    }
}

add_action('admin_init', 'wp_ma_register_settings');
function wp_ma_register_settings() {
    register_setting('wp_ma_settings_group', 'wp_ma_setting_option');
}

function wp_ma_settings_page() {
    // Check user permissions when displaying the page
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.'));
    }

    $funclass = new WMAFunctionsClass();
    $devices = $funclass->getUserDevices();

    ?>
    <div id="mobile-admin-api" class="wrap">
        <h1><?php esc_html_e('WooCommerce Mobile Admin API Devices', 'woocommerce-mobile-admin-api'); ?></h1>
            <div class="notice is-dismissible updated d_none deleted">
                <p>
                    <?php esc_html_e('Device has been deleted!', 'woocommerce-mobile-admin-api'); ?>
                </p>    
                <button type="button" class="notice-dismiss">
                    <span class="screen-reader-text"></span>
                </button>
            </div>
            <div class="notice is-dismissible notice-error updated d_none not_deleted">
                <p>
                    <?php esc_html_e('Device has not been deleted!', 'woocommerce-mobile-admin-api'); ?>
                </p>    
                <button type="button" class="notice-dismiss">
                    <span class="screen-reader-text"></span>
                </button>
            </div>
        <table>
            <thead>
                <tr>
                    <td class="w-30"><?php esc_html_e('Device model', 'woocommerce-mobile-admin-api'); ?></td>
                    <td class="w-30"><?php esc_html_e('Device os', 'woocommerce-mobile-admin-api'); ?></td>
                    <td class="w-20"><?php esc_html_e('Created at', 'woocommerce-mobile-admin-api'); ?></td>
                    <td class="w-20"><?php esc_html_e('Delete', 'woocommerce-mobile-admin-api'); ?></td>
                </tr>
            </thead>
            <tbody>
            <?php if ($devices) { ?>
                <?php foreach ($devices as $device) { ?>
                <tr>
                    <td><?php echo $device['device_model']; ?></td>
                    <td><?php echo $device['device_platform']; ?></td>
                    <td><?php echo $device['created_at']; ?></td>
                    <td>
                        <button type="button" class="button button-danger delete" data-device_id="<?php echo esc_attr($device['device_id']); ?>">
                            <img class="trash" src="<?php echo plugins_url('img/trash-can-regular.svg', __FILE__); ?>">
                        </button>
                        <img class="spinner-img d_none" src="<?php echo plugins_url('img/spinner.gif', __FILE__); ?>">
                    </td>
                </tr>
                <?php } ?>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php
}

add_action('admin_enqueue_scripts', 'wp_ma_enqueue_admin_styles_scripts');
function wp_ma_enqueue_admin_styles_scripts($hook) {
    if ($hook !== 'woocommerce_page_wc_mobile_admin_api_settings') {
        return;
    }

    wp_enqueue_style('wp-ma-admin-style', plugin_dir_url(__FILE__) . 'css/admin-style.css');
    wp_enqueue_script('wp-ma-admin-script', plugin_dir_url(__FILE__) . 'js/admin-script.js', array('jquery'), null, true);

    wp_localize_script('wp-ma-admin-script', 'wpMaAjax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('wp_ma_nonce')
    ));
}

add_action('wp_ajax_delete_device', 'wp_ma_delete_device');
function wp_ma_delete_device() {
    // admin screen only: no anonymous hook, and the caller must be able to manage the shop
    if (!current_user_can('manage_woocommerce') || !check_ajax_referer('wp_ma_nonce', '_ajax_nonce', false) || empty($_POST['device_id']) || !is_scalar($_POST['device_id'])) {
        wp_send_json_error();
    }

    $device_id = rawurlencode((string) $_POST['device_id']);

    $funclass = new WMAFunctionsClass();
    if ($funclass->deleteDevice($device_id)) {
        wp_send_json_success();
    } else {
        wp_send_json_error();
    }
}
