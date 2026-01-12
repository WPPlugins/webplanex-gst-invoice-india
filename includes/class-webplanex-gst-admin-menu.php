<?php
if (! defined('ABSPATH')) exit; // Exit if accessed directly
// Add Admin Menu Functionality for Webplanex: GST Invoice India Plugin

if (! class_exists('WebPlanexGSTAdminMenu')) {
    class WebPlanexGSTAdminMenu
    {

        public function __construct()
        {
            add_action('admin_menu', [$this, 'register_admin_menu']);
        }

        /**
         * Register Admin Menu
         */
        public function register_admin_menu()
        {
            $icon_url = plugins_url('assets/image/' . sanitize_file_name('GST-Logo_20x20.png'), dirname(__FILE__));
            // $icon_url  = WEBPLANEX_GST_PLUGIN_URL . '../assets/image/'.sanitize_file_name('GST-Logo_20x20.png');
            add_menu_page(
                __('Webplanex: GST Invoice India', 'webplanex-gst-invoice-india'), // Page title
                __('Webplanex: GST Invoice India', 'webplanex-gst-invoice-india'), // Menu title
                'manage_options', // Capability
                'webplanex-gst-invoice-india', // Menu slug
                [$this, 'render_admin_page'], // Callback function
                $icon_url, // Icon URL
                79 // Position
            );
        }

        /**
         * Render the Admin Page
         */
        public function render_admin_page()
        {
            // Capability check
            // if ( ! current_user_can( 'manage_options' ) ) {
            //     wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'webplanex-gst-invoice-india' ) );
            // }
            //require_once plugin_dir_path( __FILE__ ) . 'views/dashboard.php';
            //  Open app in embedded screen 
            $auth = new WebPlanexGSTHttpClient();
            $params = [];
            if (isset($_GET['wcaction'])) {
                $params['wcaction'] = sanitize_text_field($_GET['wcaction']);
            }
            $response = $auth->request("verify-api-token", $params);
            if (!empty($response) && isset($response->authUrl)) {
                // wp_redirect(esc_url_raw($response->authUrl));
                // exit;
                $iframe_url = esc_url_raw($response->authUrl);
                require_once plugin_dir_path( __FILE__ ) . '../views/dashboard.php';
            }
            //  Open app in embedded screen 
        }
    }

    // Initialize the Admin Menu Class
    new WebPlanexGSTAdminMenu();
}
add_action('admin_footer', function () {
    if (!isset($_GET['wcaction'])) {
        return;
    }
?>
    <script>
        (function() {
            const url = new URL(window.location.href);
            if (url.searchParams.get('wcaction') === 'bulk_downloads') {
                url.searchParams.delete('wcaction');
                window.history.replaceState({}, document.title, url.toString());
            }
            if (url.searchParams.get('wcaction') === 'downloads_invoice') {
                url.searchParams.delete('wcaction');
                window.history.replaceState({}, document.title, url.toString());
            }
        })();
    </script>
<?php
});
