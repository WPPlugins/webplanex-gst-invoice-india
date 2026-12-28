<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WebPlanexGSTIntegration')) {
    
    class WebPlanexGSTIntegration
    {
        public function __construct()
        {
            add_action('rest_api_init', [$this, 'register_routes']);
        }

        /**
         * Register REST API Routes
         */
        public function register_routes()
        {
            register_rest_route('wpnex/v1', '/settings', array(
                array(
                    'methods'  => 'GET',
                    'callback' => [$this, 'wpnex_get_settings'],
                    'permission_callback' => [$this, 'wpnex_api_permission_check'],
                ),
                array(
                    'methods'  => 'POST',
                    'callback' => [$this, 'wpnex_update_settings'],
                    'permission_callback' => [$this, 'wpnex_api_permission_check'],
                ),
            ));
        }

        /**
         * Check API Permission using shop secret
         */
        public function wpnex_api_permission_check($request)
        {
            $auth_header = $request->get_header('Authorization');
            if (!$auth_header || stripos($auth_header, 'Bearer ') !== 0) {
                return false;
            }
            $token = trim(str_ireplace('Bearer', '', $auth_header));
            $shop_secret = get_option('webplanex_gst_shop_secret', null);
            return ($shop_secret && hash_equals($shop_secret, $token));
        }

        /**
         * Default Settings
         */
        public function wpnex_default_settings()
        {
            return array(
                'b2b_integration'      => 0,
                'b2b_integration_required' => 0,
                'invoice_btn_account_page_integration'  => 0,
                'invoice_btn_email_integration'         => 0,
                'invoice_btn_order_status_integration'  => 0,
            );
        }

        /**
         * Get Settings
         */
        public function wpnex_get_settings(WP_REST_Request $request)
        {
            $defaults = $this->wpnex_default_settings();
            return array(
                'b2b_integration'      => (int) get_option('webplanex_gst_b2b_integration', $defaults['b2b_integration']),
                'b2b_integration_required'      => (int) get_option('webplanex_gst_b2b_integration_required', $defaults['b2b_integration_required']),
                'invoice_btn_account_page_integration'  => (int) get_option('webplanex_gst_invoice_btn_account_page_integration', $defaults['invoice_btn_account_page_integration']),
                'invoice_btn_email_integration'         => (int) get_option('webplanex_gst_invoice_btn_email_integration', $defaults['invoice_btn_email_integration']),
                'invoice_btn_order_status_integration' =>(int)
                    get_option('webplanex_gst_invoice_btn_order_status_integration', $defaults['invoice_btn_order_status_integration']),
            );
        }

        /**
         * Update Settings
         */
        public function wpnex_update_settings(WP_REST_Request $request)
        {
            $data = $request->get_json_params();
            $defaults = $this->wpnex_default_settings();

            foreach ($defaults as $key => $default) {
                if (isset($data[$key])) {
                    update_option('webplanex_gst_' . $key, $data[$key]);
                }
            }

            return $this->wpnex_get_settings($request);
        }
    }

    new WebPlanexGSTIntegration();
}
