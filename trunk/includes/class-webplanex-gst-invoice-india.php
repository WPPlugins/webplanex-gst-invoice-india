<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WebPlanexGSTInvoiceIndia' ) ) {
    class WebPlanexGSTInvoiceIndia {
        private static $instance = null;
        private $shop_secret;

        // Singleton instance
        public static function get_instance() {
            if ( null === self::$instance ) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        private function __construct() {
            $this->load_shop_secret();
            $this->register_hooks();
        }

        // Load shop_secret from the database
        private function load_shop_secret() {
            $this->shop_secret = sanitize_text_field(get_option( 'webplanex_gst_shop_secret' ));
        }

        // Register activation and other hooks
        private function register_hooks() {
            register_activation_hook( __FILE__, [ 'WebPlanexGSTInvoiceIndia', 'on_activation' ] );
        }

        // Handle plugin activation
        public static function on_activation() {
            $instance = self::get_instance();
            $instance->register_shop();
        }

        private function register_shop() {
        
            $country_code = "";
            $province_code = "";
        
            $store_raw_country = sanitize_text_field(get_option('woocommerce_default_country'));
            if (isset($store_raw_country)) {
                $country = explode(":", $store_raw_country);
                $country_code = isset($country[0]) ? $country[0] : '';
                $province_code = isset($country[1]) ? $country[1] : '';
            }

            $country_code = substr( $store_raw_country, 0, 2 ); // Extract country code
            $state_code = substr( $store_raw_country, 3, 2 ); // Extract state code
            $state_name = WC()->countries->get_states( $country_code )[$state_code];
            
            $countries = WC()->countries->get_countries();
            $country_name = isset( $countries[$country_code] ) ? $countries[$country_code] : 'Country not found';
            
            $instance = WebPlanexGSTInvoiceIndia::get_instance();  // Get the singleton instance of the class
            $user_info = $instance->getUserInfo();  // Call the non-static method via the instance

            $shopData = [
                'user_id' => $user_info['id'],
                'shop_url' => WEBPLANEX_GST_BASE_URL,
                'shop_email' => $user_info['user_email'],
                'shop_owner' => $user_info['display_name'],
                'shop_name' => sanitize_text_field(get_bloginfo('name')),
                'currency' => get_woocommerce_currency(),
                'country_code' => $country_code,
                'province_code' => $province_code,
                'city' => sanitize_text_field(get_option('woocommerce_store_city')),
                'address1' => sanitize_text_field(get_option('woocommerce_store_address')),
                'address2' => sanitize_text_field(get_option('woocommerce_store_address_2')),
                'gmt_offset_timezone' => sanitize_text_field(get_option('gmt_offset')),
                'string_timezone' => sanitize_text_field(get_option('timezone_string')),
                'shop_phone' => sanitize_text_field(get_user_meta( $user_info['id'], 'billing_phone', true )),
                'shop_pincode' => get_option( 'woocommerce_store_postcode' ),
                'shop_state' => $state_name,
                'shop_country' => $country_name,
                'shop_currency_code' => get_option( 'woocommerce_currency' ),
            ];
        
            $client = new WebPlanexGSTHttpClient();
            $response = $client->request('register-store', $shopData);
            
            if ($response) {
                update_option('webplanex_gst_shop_secret', sanitize_text_field($response->shop_secret));
                update_option('woocommerce_api_enabled', 'yes');
            }

        
            if (isset($response->shop_secret)) {
                update_option('webplanex_gst_shop_secret', sanitize_text_field($response->shop_secret));
                $this->shop_secret = $response->shop_secret;
            }
        }

        // Make authenticated API calls
        public function api_request( $endpoint, $params = [] ) {
            $params['shop_secret'] = $this->shop_secret;

            $response = wp_remote_post( WEBPLANEX_GST_API_URL . $endpoint, [
                'body' => $params
            ]);

            if ( is_wp_error( $response ) ) {
                return [ 'error' => $response->get_error_message() ];
            }

            return json_decode( wp_remote_retrieve_body( $response ), true );
        }

        public static function getUserInfo(){
            global $wpdb;
            
            $search_term = 'administrator';
            $like_pattern = '%' . $search_term . '%';
            
            // Cache key and settings
            $cache_key = 'wp_gst_user_info';
            $cache_group = 'wp_gst_user_data';
            $cache_ttl = 300; // Cache for 5 minutes

            // Check cache first
            $cached_user = wp_cache_get($cache_key, $cache_group);
            if ($cached_user !== false) {
                return $cached_user;
            }
            
            $current_users = []; 
            
            if (self::isUserLoggedInGST()) { 
                $current_user_data = wp_get_current_user();
            } else {
                $current_user_data = array();
            }
            if(!empty($current_user_data) && isset($current_user_data->ID)) {
                $current_users['id']           = isset($current_user_data->ID)?$current_user_data->ID : 1;
                $current_users['user_email']   = isset($current_user_data->user_email)? sanitize_email($current_user_data->user_email) : "";
                $current_users['display_name'] = isset($current_user_data->display_name)? sanitize_text_field($current_user_data->display_name) : ""; 
                // Store in cache
                wp_cache_set($cache_key, $current_users, $cache_group, $cache_ttl);
            }
            return $current_users; 
        }

        public static function isUserLoggedInGST() {
        
            if ( ! function_exists( 'wp_get_current_user' ) ) {
                include_once(ABSPATH . 'wp-includes/pluggable.php');
            }
            
            $user = wp_get_current_user();
            if($user->exists()){
                return true;
            } else {
                return false;
            }
        }
    }
}
