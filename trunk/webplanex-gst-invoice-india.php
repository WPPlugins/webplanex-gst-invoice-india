<?php
/**
 * Plugin Name: WebPlanex: GST Invoice India
 * Description: Download GST-ready invoices. Get useful sales reports with all necessary data for orders, credit notes, and offline orders.
 * Version: 1.0
 * Author: WebPlanex
 * Author URI: https://www.webplanex.com
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once plugin_dir_path( __FILE__ ) . 'autoload.php';

add_action('init', 'webplanex_gst_callback_for_setting_up_scripts');

function webplanex_gst_callback_for_setting_up_scripts() {
    wp_register_style(
        'webplanex-gst-custom-style',
        plugin_dir_url(__FILE__) . 'assets/css/custom-style.css', // Correct path CSS file
        array(),
        '1.0',
        'all'
    );

    // Enqueue the custom style
    wp_enqueue_style('webplanex-gst-custom-style');
}

// Register activation hook
register_activation_hook( __FILE__, 'webplanex_gst_check_woocommerce_and_store_country_on_activation' );

// Hook into the deactivation process
register_deactivation_hook( __FILE__, 'webplanex_gst_plugin_deactivation' );
function webplanex_gst_check_woocommerce_and_store_country_on_activation() {
    
    if ( ! function_exists( 'is_plugin_active' ) ) {
        require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
    }

    $woocommerce_plugin_slug = 'woocommerce/woocommerce.php';

    $gst_plugin_slug = 'webplanex-gst-invoice-india'; // Change the plugin slug

    if ( ! is_plugin_active( $woocommerce_plugin_slug ) || (! is_plugin_active( $woocommerce_plugin_slug ) && is_plugin_active( $gst_plugin_slug ))) {

        $woocommerce_url = admin_url( 'plugin-install.php?tab=search&s=woocommerce' );
        wp_die(
			/* translators: %s: search term */
            wp_kses_post(__( 'Error: WooCommerce is either not installed or not activated. Please install and activate WooCommerce to use this plugin. %s', 'webplanex-gst-invoice-india' ),
            '<a href="' . esc_url( $woocommerce_url ) . '">' . __( 'Click here to install WooCommerce', 'webplanex-gst-invoice-india' ) . '</a>' ) 
        );
    } 

    if ( class_exists( 'WooCommerce' ) ) {
        $store_country = get_option( 'woocommerce_default_country' );
        if ( substr( $store_country, 0, 2 ) !== 'IN' ) {
            wp_die(
                wp_kses_post(__( 'Error: The store country must be set to India to use this plugin.', 'webplanex-gst-invoice-india' ))
            );
        } 
    }
    if (class_exists('WebPlanexGSTInvoiceIndia')) {
        $instance = WebPlanexGSTInvoiceIndia::get_instance();
        $instance->on_activation();
    } else {
        wp_die(
            wp_kses_post(__( 'Error: Required class WebPlanexGSTInvoiceIndia not found.', 'webplanex-gst-invoice-india' ))
        );
    }
}

// Hook into the admin_notices action to display an error message when WooCommerce is deactivated
add_action( 'admin_notices', 'webplanex_gst_display_woocommerce_error_notice' );
function webplanex_gst_display_woocommerce_error_notice() {
    if ( ! function_exists( 'is_plugin_active' ) ) {
        require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
    }
    // Check if WooCommerce is deactivated
    if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
        // WooCommerce is not active, show an error message in the admin area
        echo '<div class="notice notice-error">';
        echo '<p><strong>Error:</strong> WooCommerce is not activated. Please activate WooCommerce to use the WebPlanex: GST Invoice India plugin.</p>';
        echo '</div>';
    }
}

// Remove GST plugin menu item if WooCommerce is deactivated
function webplanex_gst_remove_gst_plugin_menu() {
    if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
        remove_menu_page( 'webplanex-gst-invoice-india' ); 
    }
}
add_action( 'admin_menu', 'webplanex_gst_remove_gst_plugin_menu', 99 );

// wp_unslash() only removes backslashes
// wp_verify_nonce() can handle raw input
// wp_verify_nonce() is resilient, the linter expects explicit sanitization steps for every raw input
//&& isset($_POST['_wpnonce']) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'webplanex_gst_app_submit_form')
if ( isset($_POST['webplanex_gst_authenticate'])) {
    $auth = new WebPlanexGSTHttpClient();
    $response = $auth->request("verify-api-token");

    if(!empty($response) && isset($response->authUrl)){
        // wp_redirect($response->authUrl);
        wp_redirect(esc_url_raw($response->authUrl));
        exit;
    }
}

//Plugin Activation Redirect HomePage
function webplanex_gst_gstplugin_activation_redirect( $plugin ) {
    if( $plugin == plugin_basename( __FILE__ ) ) {
        wp_redirect( esc_url_raw( admin_url( 'admin.php?page=webplanex-gst-invoice-india' ) ) );
        exit;
    }
}
add_action( 'activated_plugin', 'webplanex_gst_gstplugin_activation_redirect' );

//Plugin Deactivation
function webplanex_gst_plugin_deactivation(){

    $client = new WebPlanexGSTHttpClient();
    $response = $client->request("uninstall-store"); 

    // Checking if the response is an object (stdClass) and logging
    if (is_object($response)) {
        // If it's an object, access the body properly
        if (isset($response->body)) {
            $response_body = $response->body;
        }
    } 

    delete_option('webplanex_gst_shop_secret');
}

// Add Settings link
function webplanex_gst_GSTpluginSettingsLink($links) { 
    // $settings_link = '<a href="admin.php?page=webplanex-gst-invoice-india">Settings</a>'; 
    $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=webplanex-gst-invoice-india' ) ) . '">Settings</a>';
    array_unshift($links, $settings_link); 
    return $links; 
}
add_filter("plugin_action_links_".plugin_basename(__FILE__), 'webplanex_gst_GSTpluginSettingsLink',10,2 );

// Initialize the class
if ( class_exists( 'WebPlanexGSTInvoiceIndia' ) ) {
    $instance = WebPlanexGSTInvoiceIndia::get_instance();
}

add_filter('woocommerce_rest_prepare_shop_order_object', 'webplanex_gst_add_full_state_country_to_api', 10, 3);

function webplanex_gst_add_full_state_country_to_api($response, $order, $request) {
    // Billing Address
    if (isset($response->data['billing']['country'])) {
        $country_code = $response->data['billing']['country'];
        $billing_country_code = $country_code;
        $response->data['billing']['country_full'] = WC()->countries->countries[$country_code] ?? $country_code;
    }
    $billing_state_code = '';
    if (isset($response->data['billing']['state'])) {
        $state_code = $response->data['billing']['state'];
        $billing_state_code = $state_code;
        $response->data['billing']['state_full'] = WC()->countries->get_states($country_code)[$state_code] ?? $state_code;
    }

    // Shipping Address
    if (isset($response->data['shipping']['country'])) {
        $country_code = $response->data['shipping']['country'];
        if($country_code == '' && $state_code == $response->data['shipping']['state']) {
            $country_code = $billing_country_code;
        }
        $response->data['shipping']['country_full'] = WC()->countries->countries[$country_code] ?? $country_code;
    }
    if (isset($response->data['shipping']['state'])) {
        $state_code = $response->data['shipping']['state'];
        if($country_code == '' && $state_code == $billing_state_code) {
            $country_code = $billing_country_code;
        }
        $response->data['shipping']['state_full'] = WC()->countries->get_states($country_code)[$state_code] ?? $state_code;
    }

    return $response;
}

add_filter('woocommerce_rest_prepare_customer', 'webplanex_gst_add_full_state_country_to_customer_api', 10, 3);
function webplanex_gst_add_full_state_country_to_customer_api($response, $order, $request) {
    // Billing Address
    if (isset($response->data['billing']['country'])) {
        $country_code = $response->data['billing']['country'];
        $billing_country_code = $country_code;
        $response->data['billing']['country_full'] = WC()->countries->countries[$country_code] ?? $country_code;
    }
    $billing_state_code = '';
    if (isset($response->data['billing']['state'])) {
        $state_code = $response->data['billing']['state'];
        $billing_state_code = $state_code;
        $response->data['billing']['state_full'] = WC()->countries->get_states($country_code)[$state_code] ?? $state_code;
    }

    // Shipping Address
    if (isset($response->data['shipping']['country'])) {
        $country_code = $response->data['shipping']['country'];
        if($country_code == '' && $state_code == $response->data['shipping']['state']) {
            $country_code = $billing_country_code;
        }
        $response->data['shipping']['country_full'] = WC()->countries->countries[$country_code] ?? $country_code;
    }
    if (isset($response->data['shipping']['state'])) {
        $state_code = $response->data['shipping']['state'];
        if($country_code == '' && $state_code == $billing_state_code) {
            $country_code = $billing_country_code;
        }
        $response->data['shipping']['state_full'] = WC()->countries->get_states($country_code)[$state_code] ?? $state_code;
    }

    return $response;
}

