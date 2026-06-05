<?php
/**
 * Plugin Name: WebPlanex: GST Invoice India
 * Requires Plugins: woocommerce
 * Plugin URI: https://gst.webplanex.com/woocommerce/
 * Description: Download GST-ready invoices. Get useful sales reports with all necessary data for orders, credit notes, and offline orders.
 * Version: 1.7
 * Author: WebPlanex
 * Author URI: https://www.webplanex.com
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: webplanex-gst-invoice-india
 * WC tested up to: 10.1.2
 */

if (! defined('ABSPATH')) {
    exit;
}

// Declare HPOS compatibility for WooCommerce
add_action('before_woocommerce_init', function() {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
});
require_once plugin_dir_path(__FILE__) . 'autoload.php';

add_action('init', 'webplanex_gst_callback_for_setting_up_scripts');
add_action('admin_footer', 'webplanex_gst_feedback_scripts');

function webplanex_gst_callback_for_setting_up_scripts()
{
    wp_register_style(
        'webplanex-gst-custom-style',
        plugin_dir_url(__FILE__) . 'assets/css/custom-style.css', // Correct path CSS file
        array(),
        '1.7',
        'all'
    );
    // Enqueue the custom style
    wp_enqueue_style('webplanex-gst-custom-style');
}

// Register activation hook
register_activation_hook(__FILE__, 'webplanex_gst_check_woocommerce_and_store_country_on_activation');

// Hook into the deactivation process
register_deactivation_hook(__FILE__, 'webplanex_gst_plugin_deactivation');
function webplanex_gst_check_woocommerce_and_store_country_on_activation()
{

    if (! function_exists('is_plugin_active')) {
        require_once(ABSPATH . 'wp-admin/includes/plugin.php');
    }

    $woocommerce_plugin_slug = 'woocommerce/woocommerce.php';

    $gst_plugin_slug = 'webplanex-gst-invoice-india'; // Change the plugin slug

    if (! is_plugin_active($woocommerce_plugin_slug) || (! is_plugin_active($woocommerce_plugin_slug) && is_plugin_active($gst_plugin_slug))) {

        $woocommerce_url = admin_url('plugin-install.php?tab=search&s=woocommerce');
        wp_die(
            /* translators: %s: search term */
            wp_kses_post(
                __('Error: WooCommerce is either not installed or not activated. Please install and activate WooCommerce to use this plugin. %s', 'webplanex-gst-invoice-india'),
                '<a href="' . esc_url($woocommerce_url) . '">' . __('Click here to install WooCommerce', 'webplanex-gst-invoice-india') . '</a>'
            )
        );
    }

    if (class_exists('WooCommerce')) {
        $store_country = get_option('woocommerce_default_country');
        if (substr($store_country, 0, 2) !== 'IN') {
            wp_die(
                wp_kses_post(__('Error: The store country must be set to India to use this plugin.', 'webplanex-gst-invoice-india'))
            );
        }
    }
    if (class_exists('WebPlanexGSTInvoiceIndia')) {
        $instance = WebPlanexGSTInvoiceIndia::get_instance();
        $instance->on_activation();
    } else {
        wp_die(
            wp_kses_post(__('Error: Required class WebPlanexGSTInvoiceIndia not found.', 'webplanex-gst-invoice-india'))
        );
    }
}

// Hook into the admin_notices action to display an error message when WooCommerce is deactivated
add_action('admin_notices', 'webplanex_gst_display_woocommerce_error_notice');
function webplanex_gst_display_woocommerce_error_notice()
{
    if (! function_exists('is_plugin_active')) {
        require_once(ABSPATH . 'wp-admin/includes/plugin.php');
    }
    // Check if WooCommerce is deactivated
    if (! is_plugin_active('woocommerce/woocommerce.php')) {
        // WooCommerce is not active, show an error message in the admin area
        echo '<div class="notice notice-error">';
        echo '<p><strong>Error:</strong> WooCommerce is not activated. Please activate WooCommerce to use the WebPlanex: GST Invoice India plugin.</p>';
        echo '</div>';
    }
}

// Remove GST plugin menu item if WooCommerce is deactivated
function webplanex_gst_remove_gst_plugin_menu()
{
    if (! is_plugin_active('woocommerce/woocommerce.php')) {
        remove_menu_page('webplanex-gst-invoice-india');
    }
}
add_action('admin_menu', 'webplanex_gst_remove_gst_plugin_menu', 99);

// wp_unslash() only removes backslashes
// wp_verify_nonce() can handle raw input
// wp_verify_nonce() is resilient, the linter expects explicit sanitization steps for every raw input
//&& isset($_POST['_wpnonce']) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'webplanex_gst_app_submit_form')
if (isset($_POST['webplanex_gst_authenticate'])) {
    $auth = new WebPlanexGSTHttpClient();
    $response = $auth->request("verify-api-token");

    if (!empty($response) && isset($response->authUrl)) {
        // wp_redirect($response->authUrl);
        wp_redirect(esc_url_raw($response->authUrl));
        exit;
    }
}

//Plugin Activation Redirect HomePage
function webplanex_gst_gstplugin_activation_redirect($plugin)
{
    if ($plugin == plugin_basename(__FILE__)) {
        wp_redirect(esc_url_raw(admin_url('admin.php?page=webplanex-gst-invoice-india')));
        exit;
    }
}
add_action('activated_plugin', 'webplanex_gst_gstplugin_activation_redirect');

//Plugin Deactivation
function webplanex_gst_plugin_deactivation()
{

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
function webplanex_gst_GSTpluginSettingsLink($links)
{
    // $settings_link = '<a href="admin.php?page=webplanex-gst-invoice-india">Settings</a>'; 
    $settings_link = '<a href="' . esc_url(admin_url('admin.php?page=webplanex-gst-invoice-india')) . '">Settings</a>';
    $review_link = '<a href="https://wordpress.org/support/plugin/webplanex-gst-invoice-india/reviews/?rate=5#new-post" target="_blank">Review</a>';
    $documentation_link = '<a href="https://docs.webplanex.com/app/webplanex-gst-invoice-india-woocommerce/en" target="_blank">Documentation</a>';
    $support_link = '<a href="https://support.webplanex.com/" target="_blank">Support</a>';
    // Add the settings link at the beginning of the array
    array_unshift($links, $review_link);
    array_unshift($links, $documentation_link);
    array_unshift($links, $support_link);
    array_unshift($links, $settings_link);
    return $links;
}
add_filter("plugin_action_links_" . plugin_basename(__FILE__), 'webplanex_gst_GSTpluginSettingsLink', 10, 2);

// Initialize the class
if (class_exists('WebPlanexGSTInvoiceIndia')) {
    $instance = WebPlanexGSTInvoiceIndia::get_instance();
}

add_filter('woocommerce_rest_prepare_shop_order_object', 'webplanex_gst_add_full_state_country_to_api', 10, 3);

function webplanex_gst_add_full_state_country_to_api($response, $order, $request)
{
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
        if ($country_code == '' && $state_code == $response->data['shipping']['state']) {
            $country_code = $billing_country_code;
        }
        $response->data['shipping']['country_full'] = WC()->countries->countries[$country_code] ?? $country_code;
    }
    if (isset($response->data['shipping']['state'])) {
        $state_code = $response->data['shipping']['state'];
        if ($country_code == '' && $state_code == $billing_state_code) {
            $country_code = $billing_country_code;
        }
        $response->data['shipping']['state_full'] = WC()->countries->get_states($country_code)[$state_code] ?? $state_code;
    }

    return $response;
}

add_filter('woocommerce_rest_prepare_customer', 'webplanex_gst_add_full_state_country_to_customer_api', 10, 3);
function webplanex_gst_add_full_state_country_to_customer_api($response, $order, $request)
{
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
        if ($country_code == '' && $state_code == $response->data['shipping']['state']) {
            $country_code = $billing_country_code;
        }
        $response->data['shipping']['country_full'] = WC()->countries->countries[$country_code] ?? $country_code;
    }
    if (isset($response->data['shipping']['state'])) {
        $state_code = $response->data['shipping']['state'];
        if ($country_code == '' && $state_code == $billing_state_code) {
            $country_code = $billing_country_code;
        }
        $response->data['shipping']['state_full'] = WC()->countries->get_states($country_code)[$state_code] ?? $state_code;
    }

    return $response;
}

/** Fetch notices from API **/
function webplanex_gst_fetch_notices_from_api()
{
    $api_url = defined('WEBPLANEX_GST_API_URL') ? esc_url_raw(WEBPLANEX_GST_API_URL) : '';
    $api_url = $api_url . 'noticies';

    // Make API request
    $response = wp_remote_get($api_url, array(
        'timeout' => 15,
        'headers' => array(
            'User-Agent' => 'WordPress/' . get_bloginfo('version') . '; ' . get_bloginfo('url'),
            'Accept' => 'application/json'
        )
    ));

    if (is_wp_error($response)) {
        return false;
    }

    $status_code = wp_remote_retrieve_response_code($response);
    if ($status_code !== 200) {
        return false;
    }

    $body = wp_remote_retrieve_body($response);
    $notices = json_decode($body);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return false;
    }

    if (is_array($notices)) {
        return $notices;
    }
    return false;
}

// Show admin notices for different features
add_action('admin_notices', function () {
    // Only show on dashboard and plugin settings page
    $current_screen = get_current_screen();
    $allowed_pages = array('dashboard', 'toplevel_page_webplanex-gst-invoice-india');

    if (current_user_can('manage_woocommerce') && $current_screen && in_array($current_screen->id, $allowed_pages)) {
        $current_time = current_time('timestamp');

        // Fetch notices from API
        $api_notices = webplanex_gst_fetch_notices_from_api();
        // Define notices array with API data
        $notices = array();

        if (!empty($api_notices) && is_array($api_notices)) {
            foreach ($api_notices as $notice) {
                if (isset($notice->id) && isset($notice->title) && isset($notice->description) && isset($notice->type) && isset($notice->status) && $notice->status == 1) {
                    $notice_key = 'api_notice_' . $notice->id;
                    $notices[$notice_key] = array(
                        'enabled' => 0,
                        'dismiss_until' => get_option('webplanex_gst_' . $notice_key . '_notice_dismiss_until', 0),
                        'title' => $notice->title,
                        'message' => $notice->description,
                        'api_id' => $notice->id,
                        'api_type' => $notice->type
                    );
                }
            }
        }

        // Filter active notices
        $active_notices = array();
        foreach ($notices as $key => $notice) {
            if (isset($notice['api_type'])) {
                if ($notice['api_type'] == 'b2b') {
                    $integration_enabled = get_option('webplanex_gst_b2b_integration', 0);
                } elseif ($notice['api_type'] == 'accountpage_downloadinvoice') {
                    $integration_enabled = get_option('webplanex_gst_invoice_btn_account_page_integration', 0);
                } elseif ($notice['api_type'] == 'email_downloadinvoice') {
                    $integration_enabled = get_option('webplanex_gst_invoice_btn_email_integration', 0);
                } else {
                    $integration_enabled = 0;
                }

                if (!$integration_enabled && $notice['dismiss_until'] <= $current_time) {
                    $active_notices[$key] = $notice;
                }
            } else {
                if (!$notice['enabled'] && $notice['dismiss_until'] <= $current_time) {
                    $active_notices[$key] = $notice;
                }
            }
        }

        if (!empty($active_notices)) {
?>
            <div id="webplanex-gst-notices-container" style="margin: 40px 20px 15px 0;<?php if ($current_screen->id == 'toplevel_page_webplanex-gst-invoice-india') echo ' margin-top: 20px;'; ?>">
                <div id="webplanex-gst-notices-slider" style="position: relative;">
                    <?php
                    $first = true;
                    foreach ($active_notices as $key => $notice):
                    ?>
                        <div class="webplanex-gst-notice <?php echo $first ? 'active' : ''; ?>"
                            data-notice="<?php echo esc_attr($key); ?>"
                            style="border-left: 4px solid #ed845c; background: #fff; padding: 12px 15px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); display: <?php echo $first ? 'block' : 'none'; ?>; position: relative;">
                            <div style="position: absolute; top: 8px; right: 45px; display: flex; align-items: center; gap: 8px; z-index: 10;">
                                <?php if (count($active_notices) > 1): ?>
                                    <button type="button" class="webplanex-gst-nav-btn webplanex-gst-prev"
                                        style="background: #f9f9f9; border: 1px solid #eee; border-radius: 3px; padding: 4px 6px; cursor: pointer; color: #50575e; display: flex; align-items: center; justify-content: center; transition: all 0.2s; min-width: 24px; height: 24px; font-size: 12px;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z" />
                                        </svg>
                                    </button>
                                    <div style="display: flex; align-items: center; gap: 4px; font-size: 11px; color: #50575e; background: #f9f9f9; border: 1px solid #eee; border-radius: 3px; padding: 2px 6px;">
                                        <span class="webplanex-gst-slide-counter" style="font-weight: 500;">1</span>
                                        <span style="color: #8c8f94;">/</span>
                                        <span style="color: #8c8f94;" class="slides_count"><?php echo count($active_notices); ?></span>
                                    </div>
                                    <button type="button" class="webplanex-gst-nav-btn webplanex-gst-next"
                                        style="background: #f9f9f9; border: 1px solid #eee; border-radius: 3px; padding: 4px 6px; cursor: pointer; color: #50575e; display: flex; align-items: center; justify-content: center; transition: all 0.2s; min-width: 24px; height: 24px; font-size: 12px;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M8.59 16.59L10 18l6-6-6-6-1.41 1.41L13.17 12z" />
                                        </svg>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div style="display: flex; align-items: flex-start; gap: 12px; padding-right: <?php echo count($active_notices) > 1 ? '150px' : '0'; ?>;">
                                <div style="flex-shrink: 0; width: 48px; height: 48px; display: flex; align-items: center; justify-content: center;">
                                    <img src="<?php echo esc_url(plugins_url('assets/image/GST-Logo.png', __FILE__)); ?>" alt="GST Plugin" style="width: 45px; height: 45px; object-fit: contain;">
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <h4 style="margin: 0 0 8px 0; color: #1d2327; font-size: 16px; font-weight: 600;">
                                        <?php echo wp_kses_post($notice['title']); ?>
                                    </h4>
                                    <p style="margin: 0; color: #50575e; line-height: 1.5; font-size: 14px;">
                                        <?php echo wp_kses_post($notice['message']); ?>
                                    </p>
                                </div>
                                <div style="flex-shrink: 0; position: absolute;right: 10px;top: 10px;">
                                    <button type="button" class="notice-dismiss webplanex-gst-dismiss"
                                        data-notice="<?php echo esc_attr($key); ?>"
                                        style="background: none; border: none; cursor: pointer; padding: 0; margin: 0; position: relative;">
                                        <span class="screen-reader-text"><?php _e('Dismiss this notice.', 'webplanex-gst'); ?></span>
                                    </button>
                                    <div class="webplanex-gst-dismiss-options"
                                        data-notice="<?php echo esc_attr($key); ?>"
                                        style="display: none; position: absolute; top: 100%; right: 0; background: white; border: 1px solid #ddd; border-radius: 4px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); z-index: 1000; min-width: 150px; margin-top: 5px;">
                                        <div style="padding: 8px 12px; border-bottom: 1px solid #eee; font-size: 12px; color: #666; font-weight: 500;">
                                            <?php _e('Dismiss for:', 'webplanex-gst'); ?>
                                        </div>
                                        <div style="padding: 4px 0;">
                                            <button type="button" class="webplanex-dismiss-option" data-days="1" style="width: 100%; text-align: left; padding: 8px 12px; background: none; border: none; cursor: pointer; font-size: 13px; color: #333;">
                                                <?php _e('1 Day', 'webplanex-gst'); ?>
                                            </button>
                                            <button type="button" class="webplanex-dismiss-option" data-days="7" style="width: 100%; text-align: left; padding: 8px 12px; background: none; border: none; cursor: pointer; font-size: 13px; color: #333;">
                                                <?php _e('1 Week', 'webplanex-gst'); ?>
                                            </button>
                                            <button type="button" class="webplanex-dismiss-option" data-days="30" style="width: 100%; text-align: left; padding: 8px 12px; background: none; border: none; cursor: pointer; font-size: 13px; color: #333;">
                                                <?php _e('1 Month', 'webplanex-gst'); ?>
                                            </button>
                                            <button type="button" class="webplanex-dismiss-option" data-days="0" style="width: 100%; text-align: left; padding: 8px 12px; background: none; border: none; cursor: pointer; font-size: 13px; color: #333; border-top: 1px solid #eee;">
                                                <?php _e('Don\'t show again', 'webplanex-gst'); ?>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php
                        $first = false;
                    endforeach;
                    ?>
                </div>
            </div>

            <style>
                @keyframes spin {
                    0% {
                        transform: rotate(0deg);
                    }

                    100% {
                        transform: rotate(360deg);
                    }
                }
            </style>
            <script>
                jQuery(document).ready(function($) {
                    var currentSlide = 0;
                    var slides = $('.webplanex-gst-notice');
                    var totalSlides = slides.length;
                    var autoSlideInterval = null;
                    if (totalSlides > 1) {
                        autoSlideInterval = setInterval(function() {
                            nextSlide();
                        }, 10000);
                    }

                    $('.webplanex-gst-next').on('click', function() {
                        nextSlide();
                    });

                    $('.webplanex-gst-prev').on('click', function() {
                        prevSlide();
                    });

                    function showSlide(index) {
                        slides.hide();
                        slides.eq(index).show();
                        currentSlide = index;
                        $('.webplanex-gst-slide-counter').text(index + 1);
                        updateNavButtons();
                    }

                    function nextSlide() {
                        var next = (currentSlide + 1) % totalSlides;
                        showSlide(next);
                    }

                    function prevSlide() {
                        var prev = (currentSlide - 1 + totalSlides) % totalSlides;
                        showSlide(prev);
                    }

                    function updateNavButtons() {
                        if (totalSlides <= 1) {
                            $('.webplanex-gst-nav-btn').hide();
                        } else {
                            $('.webplanex-gst-nav-btn').show();
                        }
                    }

                    $('.webplanex-gst-dismiss').on('click', function(e) {
                        e.preventDefault();
                        var noticeType = $(this).data('notice');
                        $('.webplanex-gst-dismiss-options[data-notice="' + noticeType + '"]').toggle();
                    });

                    $('.webplanex-dismiss-option').on('click', function() {
                        var days = $(this).data('days');
                        var noticeType = $(this).closest('.webplanex-gst-dismiss-options').data('notice');

                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'webplanex_gst_dismiss_notice',
                                days: days,
                                notice_type: noticeType,
                                nonce: '<?php echo wp_create_nonce('webplanex_gst_dismiss_nonce'); ?>'
                            },
                            success: function(response) {
                                if (response.success) {
                                    var slideToRemove = $('.webplanex-gst-notice[data-notice="' + noticeType + '"]');

                                    slideToRemove.fadeOut(function() {
                                        slideToRemove.remove();

                                        slides = $('.webplanex-gst-notice[data-notice!="' + noticeType + '"]');
                                        totalSlides = slides.length;
                                        $('.slides_count').text(totalSlides);
                                        if (totalSlides === 0) {
                                            $('#webplanex-gst-notices-container').fadeOut();
                                            $('.webplanex-gst-nav-btn').hide();
                                            if (autoSlideInterval) {
                                                clearInterval(autoSlideInterval);
                                                autoSlideInterval = null;
                                            }
                                            return;
                                        }
                                        if (currentSlide >= totalSlides) {
                                            currentSlide = totalSlides - 1;
                                        }
                                        showSlide(currentSlide);
                                        updateNavButtons();
                                    });
                                }
                            }
                        });
                    });

                    // Close dropdown when clicking outside
                    $(document).on('click', function(e) {
                        if (!$(e.target).closest('.webplanex-gst-dismiss').length) {
                            $('.webplanex-gst-dismiss-options').hide();
                        }
                    });
                });
            </script>
<?php
        }
    }
});

// AJAX handler for dismissing notice
add_action('wp_ajax_webplanex_gst_dismiss_notice', 'webplanex_gst_dismiss_notice_callback');
function webplanex_gst_dismiss_notice_callback()
{
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'webplanex_gst_dismiss_nonce')) {
        wp_die('Security check failed');
    }

    $days = intval($_POST['days']);
    $notice_type = sanitize_text_field($_POST['notice_type']);
    $current_time = current_time('timestamp');

    if ($days == 0) {
        // Don't show again - set to a very far future date
        $dismiss_until = $current_time + (365 * 24 * 60 * 60); // 1 year
    } else {
        $dismiss_until = $current_time + ($days * 24 * 60 * 60);
    }

    // Update the specific notice type dismissal
    $option_name = 'webplanex_gst_' . $notice_type . '_notice_dismiss_until';
    update_option($option_name, $dismiss_until);

    wp_send_json_success();
}
function webplanex_gst_feedback_scripts()
{
    $reasons = array(
        "No longer needed",
        "Found a better alternative",
        "The plugin has bugs or doesn't work properly",
        "It doesn't have features I need",
        "The plugin is difficult to use or set up",
        "Not satisfied with support",
        "Temporarily deactivating",
    );
    ?>
    <div class="deactivate-feedback-webplanex-model" id="deactivate-feedback-webplanex-model">
        <div class="deactivate-webplanex-gst-feedback-modal-wrap">
            <div class="deactivate-webplanex-gst-feedback-modal-header">
                <h3><?php echo esc_html("We're Sorry to See You Go"); ?></h3>
                <button type="button" class="deactivate-webplanex-gst-feedback-modal-close"></button>
                <h4 class="deactivate-webplanex-gst-feedback-caption"><?php echo esc_html("Your feedback helps us improve. Would you mind telling us why you're deactivating WebPlanex: GST Invoice India?"); ?></h4>
            </div>
            <div class="deactivate-webplanex-gst-feedback-modal-body">
                <div class="webplanex-gst-feedback-checkbox-group gst-feedback-form-group">
                    <?php foreach ($reasons as $key => $reason) { ?>
                        <div class="gst-webplanex-form-item">
                            <input class="gst-feedback-input-checkbox" id="gst_wpn_reason_<?php echo $key; ?>" type="checkbox" value="<?php echo $reason; ?>" name="feedback[]" />
                            <label class="gst-webplanex-feedback-label" for="gst_wpn_reason_<?php echo $key; ?>"><?php echo $reason; ?></label>
                        </div>
                    <?php } ?>
                    <div class="gst-webplanex-form-item">
                        <div class="feedback-option" id="other_reason_main">
                            <input type="checkbox" class="gst-feedback-input-checkbox" id="other_reason" name="">
                            <label class="gst-webplanex-feedback-label" for="other_reason">
                                <span class="option-title">Other reason</span>
                            </label>
                        </div>
                        <textarea rows="5" cols="45" maxlength="500" class="gst-feedback-input-field" id="gst-feedback-input-field" name="other_feedback" placeholder="Something else (please specify here)" style="display: none;"></textarea>
                    </div>
                </div>
            </div>
            <div class="deactivate-feedback-webplanex-modal-footer">
                <button class="button-secondary gst-webplanex-feedback-modal-skip">
                    <?php echo esc_html('Skip & Deactivate'); ?>
                </button>
                <button class="button-primary gst-webplanex-feedback-modal-submit" disabled>
                    <?php echo esc_html('Submit & Deactivate'); ?>
                </button>
                <button class="button-secondary button-link-delete gst-webplanex-cancel-modal">
                        <?php echo esc_html('Cancel'); ?>
                </button>
            </div>
        </div>
    </div>
    <script type="text/javascript">
        (function($) {
            $(function() {
                var modal = $('#deactivate-feedback-webplanex-model');
                var deactivateLink = '';
                $('a#deactivate-webplanex-gst-invoice-india').click(function(e) {
                    e.preventDefault();
                    modal.find("input, textarea").each(function() {
                        if ($(this).is(":checkbox")) {
                            $(this).prop("checked", false);
                        } else {
                            $(this).val("");
                        }
                    });
                    modal.addClass('modal-active');
                    deactivateLink = $(this).attr('href');
                    modal.find('a.dont-bother-me').attr('href', deactivateLink).css('float', 'right');
                });
                modal.on('click', '.gst-webplanex-feedback-modal-skip', function(e) {
                        $('button.gst-webplanex-feedback-modal-skip').prop('disabled', true);
                        $('button.gst-webplanex-feedback-modal-submit').prop('disabled', true);
                        e.preventDefault();
                        modal.removeClass('modal-active');
                        window.location.href = deactivateLink;
                    });
                modal.on('click', 'button.deactivate-webplanex-gst-feedback-modal-close, button.gst-webplanex-cancel-modal', function(e) {
                    e.preventDefault();
                    $('.gst-feedback-input-field').css("display", "none");
                    modal.removeClass('modal-active');
                });
                modal.on('click', function(e) {
                    if ($(event.target).closest(".deactivate-webplanex-gst-feedback-modal-wrap").length === 0) {
                        e.preventDefault();
                        $('.gst-feedback-input-field').css("display", "none");
                        modal.removeClass('modal-active');
                    }
                });
                modal.on('change keyup', 'input[name="feedback[]"], textarea[name="other_feedback"]', function() {
                    if ($('input[name="feedback[]"]:checked').length > 0 ||
                        $.trim($('textarea[name="other_feedback"]').val()).length > 0) {
                        $('button.gst-webplanex-feedback-modal-submit').prop('disabled', false);
                    } else {
                        $('button.gst-webplanex-feedback-modal-submit').prop('disabled', true);
                    }
                });
                document.getElementById('other_reason').addEventListener('change', function() {
                    if (this.checked) {
                        $('.gst-feedback-input-field').css("display", "block");
                        $('#gst-feedback-input-field').focus();
                    } else {
                        $('.gst-feedback-input-field').css("display", "none");
                    }
                });
                modal.on('click', 'button.gst-webplanex-feedback-modal-submit', function(e) {
                    $('button.gst-webplanex-feedback-modal-skip').prop('disabled', true);
                    $('button.gst-webplanex-feedback-modal-submit').prop('disabled', true);
                    e.preventDefault();
                    var button = $(this);
                    var reasons = $("input[type='checkbox']:checked", modal).map(function() {
                        return $(this).val();
                    }).get();

                    var feedback = $.trim($("textarea[name='other_feedback']", modal).val());
                    $.ajax({
                        url: ajaxurl,
                        type: "POST",
                        data: {
                            action: "webplanex_gst_send_feedback",
                            reasons: reasons,
                            feedback: feedback,
                        },
                        success: function(res) {
                            window.location.href = deactivateLink;
                        }
                    });
                });
            });
        }(jQuery));
    </script>
<?php
}
add_action('wp_ajax_webplanex_gst_send_feedback', 'webplanex_gst_send_feedback');
function webplanex_gst_send_feedback()
{
    $reasons  = $_POST['reasons'] ?? [];
    $feedback = sanitize_text_field($_POST['feedback']);

    $api_url = defined('WEBPLANEX_GST_API_URL') ? esc_url_raw(WEBPLANEX_GST_API_URL) : '';
    $api_url = $api_url . 'wp-feedback-store';
    $shop_url = WEBPLANEX_GST_BASE_URL;

    $response = wp_remote_post($api_url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => json_encode([
            'reasons'  => $reasons,
            'feedback' => $feedback,
            'shop_url' => $shop_url,
        ])
    ]);

    wp_send_json_success("sent");
}
add_action('admin_head', function () {
?>
    <style>
        .wp-admin.edit-php.post-type-product table.wp-list-table.fixed {
            table-layout: auto !important;
        }
    </style>
<?php
});

add_action('admin_head', function () { ?>
    <style>
        .wpi-action-buttons {
            display: flex;
            gap: 6px;
        }

        .wpi-btn {
            width: 36px;
            height: 36px;
            border: 1px solid #6ba6d8;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            cursor: pointer;
        }

        .wpi-btn img {
            width: 20px;
            height: 20px;
        }

        .wpi-btn:hover {
            background: #f0f7ff;
        }
    </style>

    <script>
        document.addEventListener("DOMContentLoaded", function() {

            document.querySelectorAll(".wpi-dots").forEach(function(dot) {
                dot.addEventListener("click", function(e) {
                    e.stopPropagation();

                    const dropdown = this.closest(".wpi-dropdown");

                    document.querySelectorAll(".wpi-dropdown").forEach(function(d) {
                        if (d !== dropdown) d.classList.remove("active");
                    });

                    dropdown.classList.toggle("active");
                });
            });

            document.addEventListener("click", function(e) {
                if (e.target.closest(".wpi-menu")) {
                    e.stopPropagation();
                    return;
                }

                document.querySelectorAll(".wpi-dropdown").forEach(function(d) {
                    d.classList.remove("active");
                });
            });

            document.querySelectorAll("td.column-wpi_order_label_actions").forEach(function(td) {
                td.addEventListener("click", function(e) {
                    e.stopPropagation();
                });
            });

        });
    </script>


<?php });

add_filter('bulk_actions-edit-shop_order', 'gst_add_bulk_download_action');

add_filter('bulk_actions-woocommerce_page_wc-orders', 'gst_add_bulk_download_action');

function gst_add_bulk_download_action($bulk_actions)
{
    $bulk_actions['gst_invoice_bulk_download'] = 'GST - Invoice Bulk download';//download_bulk_invoice
    $bulk_actions['gst_shipping_bulk_download'] = 'GST - Shipping Label Bulk download'; //download_bulk_shipping_label
    $bulk_actions['gst_packing_bulk_download'] = 'GST - Packing Label Bulk download'; //download_bulk_packing_label
    $bulk_actions['gst_delivery_note_bulk_download'] = 'GST - Delivery Note Bulk download'; //download_bulk_delivery_note
    return $bulk_actions;
}

add_filter('handle_bulk_actions-edit-shop_order', 'gst_handle_bulk_download_action', 10, 3);

add_filter('handle_bulk_actions-woocommerce_page_wc-orders', 'gst_handle_bulk_download_action', 10, 3);

function gst_handle_bulk_download_action($redirect_url, $action, $order_ids)
{
    $allowed_actions = [
        'gst_invoice_bulk_download'  => 'invoice',
        'gst_shipping_bulk_download' => 'shipping',
        'gst_packing_bulk_download' => 'packing',
        'gst_delivery_note_bulk_download' => 'deliverynote',
    ];
    if (!isset($allowed_actions[$action])) {
        return $redirect_url;
    }


    $ids = implode(',', $order_ids);
    return add_query_arg(['gst_download_trigger' => 1,'order_ids' => $ids,'gst_download_type' => $allowed_actions[$action]], admin_url('edit.php?post_type=shop_order'));
}

add_action('admin_notices', 'gst_bulk_download_notice');

function gst_bulk_download_notice()
{
    if (empty($_GET['gst_bulk_download_done'])) {
        return;
    }
        $count = intval($_GET['gst_bulk_download_done']);
        echo '<div class="notice notice-success is-dismissible"><p><strong>' . $count . ' orders processed for Bulk Download.</strong></p></div>';
}
add_action('admin_footer', function () {
    if (!isset($_GET['gst_download_trigger']) || empty($_GET['order_ids'])) {
        return;
    }
    $order_ids = sanitize_text_field($_GET['order_ids']);
    $shop_url  = site_url();
    $api_base  = WEBPLANEX_GST_APP_URL;
    $download_type = sanitize_text_field($_GET['gst_download_type'] ?? 'invoice');
?>
    <script>
        jQuery(document).ready(function($) {

            let orderIds = "<?php echo esc_js($order_ids); ?>";
            let shopUrl = "<?php echo esc_js($shop_url); ?>";
            let apiBase = "<?php echo esc_js($api_base); ?>";
            let type = "<?php echo esc_js($download_type); ?>";

            if (!orderIds || !apiBase) {
                alert("Server configuration error");
                return;
            }

            let waitWindow = window.open("", "_blank");

            waitWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Please wait</title>
                    <style>
                        body {
                            margin: 0;
                            height: 100vh;
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            background: #f7f7f7;
                        }
                        .loader {
                            border: 8px solid #f3f3f3; /* Light grey */
                            border-top: 8px solid #3498db; /* Blue */
                            border-radius: 50%;
                            width: 60px;
                            height: 60px;
                            animation: spin 1s linear infinite;
                        }
                        @keyframes spin {
                            0% { transform: rotate(0deg); }
                            100% { transform: rotate(360deg); }
                        }
                    </style>
                </head>
                <body>
                    <div class="loader"></div>
                </body>
                </html>
            `);          
            const urlParams = new URLSearchParams(window.location.search);
            switch (type) {
                case 'shipping':
                    downloadUrl = apiBase + "/shipping-bulk-download-pdf?order_ids=" + encodeURIComponent(orderIds) + "&shop_url=" + encodeURIComponent(shopUrl);
                    break;
                case 'packing':
                    downloadUrl = apiBase + "/packing-bulk-download-pdf?order_ids=" + encodeURIComponent(orderIds) + "&shop_url=" + encodeURIComponent(shopUrl);
                    break;
                case 'deliverynote':
                    downloadUrl = apiBase + "/deliverynote-bulk-download-pdf?order_ids=" + encodeURIComponent(orderIds) + "&shop_url=" + encodeURIComponent(shopUrl);
                    break;
                default: // invoice
                    downloadUrl = apiBase + "/bulk-download-pdf?order_ids=" + encodeURIComponent(orderIds) + "&shop_url=" + encodeURIComponent(shopUrl) + "&invoice_type=original&download_type=1";
                break;
            }
            

            setTimeout(function() {
                waitWindow.location.href = downloadUrl;
            }, 1500);
        });
    </script>
<?php
});
add_action('admin_footer', function () {
    $screen = get_current_screen();

    if (!in_array($screen->id, ['edit-shop_order', 'woocommerce_page_wc-orders'])) {
        return;
    }
?>
    <script>
        (function() {
            const paramsToRemove = ['gst_download_trigger', 'order_ids'];

            document.querySelectorAll('.tablenav-pages a, .pagination-links a').forEach(function(link) {
                const url = new URL(link.href);

                paramsToRemove.forEach(param => url.searchParams.delete(param));

                let newUrl = url.pathname;
                const q = url.searchParams.toString();
                if (q.length) newUrl += '?' + q;

                link.href = newUrl;
            });
            const currentUrl = new URL(window.location.href);
            let changed = false;

            paramsToRemove.forEach(param => {
                if (currentUrl.searchParams.has(param)) {
                    currentUrl.searchParams.delete(param);
                    changed = true;
                }
            });

            if (changed) {
                let finalUrl = currentUrl.pathname;
                const qs = currentUrl.searchParams.toString();
                if (qs.length) finalUrl += '?' + qs;

                window.history.replaceState({}, '', finalUrl);
            }
        })();
    </script>
<?php
});
