<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( ! class_exists( 'WebPlanexGSTHttpClient' ) ) {
    class WebPlanexGSTHttpClient {
        private $shop_secret;
        private $api_url;

        public function __construct() {

            $shop_secret = get_option('webplanex_gst_shop_secret', null);
            $this->shop_secret = $shop_secret;
            // $this->api_url = defined('WEBPLANEX_GST_API_URL') ? WEBPLANEX_GST_API_URL : '';
            $this->api_url     = defined( 'WEBPLANEX_GST_API_URL' ) ? esc_url_raw( WEBPLANEX_GST_API_URL ) : '';
        }

        /**
        * Make an authenticated API request.
        *
        * @param string $endpoint API endpoint to call.
        * @param array $params Request parameters.
        * @param string $method HTTP method (GET, POST, etc.).
        * @return array Response data or error.
        */
        public function request($endpoint, $params = [], $method = 'POST') {

            // Sanitize endpoint
			$endpoint = sanitize_title_with_dashes( $endpoint );

            $instance = WebPlanexGSTInvoiceIndia::get_instance();  // Get the singleton instance of the class
            $user_info = $instance->getUserInfo();  // Call the non-static method via the instance

            $params['plugin_version'] = sanitize_text_field(WEBPLANEX_GST_PLUGIN_VERSION);
            $params['shop_url']       = esc_url_raw(WEBPLANEX_GST_BASE_URL);
            $params['shop_site_url']  = esc_url_raw(WEBPLANEX_GST_BASE_SITE_URL);
            $params['shop_base_url']  = esc_url_raw(WEBPLANEX_GST_SITE_URL);
            $params['shop_secret']    = sanitize_text_field($this->shop_secret);
            $params['user_info'] = array_map( 'sanitize_text_field', $user_info );

            // $params['request_detail'] = $_SERVER;
            $params['request_detail'] = [
                'REMOTE_ADDR'     => sanitize_text_field( wp_unslash(isset($_SERVER['REMOTE_ADDR'])) ?? '' ),
                'HTTP_USER_AGENT' => sanitize_text_field( wp_unslash(isset($_SERVER['HTTP_USER_AGENT'])) ?? '' ),
                'REQUEST_METHOD'  => sanitize_text_field( wp_unslash(isset($_SERVER['REQUEST_METHOD'])) ?? '' ),
                'REQUEST_URI'     => esc_url_raw( wp_unslash(isset($_SERVER['REQUEST_URI'])) ?? '' ),
            ];


            if ( $endpoint != 'register-store' && (empty($this->api_url) || empty($this->shop_secret))) {
                return [ 'error' => esc_html__('API URL or shop_secret is missing.', 'webplanex-gst-invoice-india') ];
            }

            $url = trailingslashit( $this->api_url ) . $endpoint;

            //wp_json_encode() handles encoding issues more gracefully and is preferred for WordPress compatibility.
            $args = [
                'method' => strtoupper($method),
                'headers' => array('Content-Type' => 'application/json; charset=utf-8'),
                'body' => $method === 'POST' ? wp_json_encode($params) : null,
                'data_format' => 'body',
                'timeout' => 30,
            ];

            $response = wp_remote_request($url, $args);
            
            if (is_wp_error($response)) {
                return (object) [ 'error' => $response->get_error_message() ];
            }

            $status_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body);
    
            if ($status_code >= 200 && $status_code < 300) {
                return $data;
            } else {
                $data = [
                    'error' => isset($data->message) ? $data->message : esc_html__('An unknown error occurred.', 'webplanex-gst-invoice-india')
                ];
            }
            return $data;
        }

        /**
         * Example API call to fetch shop details.
         *
         * @return array Shop details or error.
         */
        public function get_shop_details() {
            return $this->request('shop-details', [], 'GET');
        }

        /**
         * Example API call to update shop configuration.
         *
         * @param array $config Configuration data.
         * @return array Response data or error.
         */
        public function update_shop_config($config) {
            return $this->request('update-shop-config', $config, 'POST');
        }
    }
}

