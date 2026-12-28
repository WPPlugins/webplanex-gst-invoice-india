<?php

if (! defined('ABSPATH')) {
    exit;
}

if (! defined('WP_GST_BRAND_NAME')) {
    define('WP_GST_BRAND_NAME', 'Webplanex GST');
} 

if (! defined('WP_GST_METHOD_SUFFIX')) {
    define('WP_GST_METHOD_SUFFIX', 'Shipping Rate Provider');
}

$webplanex_gst_api_url = defined('WEBPLANEX_GST_API_URL') ? esc_url_raw(WEBPLANEX_GST_API_URL) : '';

function webplanex_gst_get_carrier_bootstrap_data()
{
    global $webplanex_gst_api_url;

    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $cache = array(
        'carriers'      => array(),
        'display_names' => array(),
    );

    $response = wp_remote_get(
        $webplanex_gst_api_url . 'webplanex-gst-carriers?shop_url=' . urlencode(home_url()),
    );

    if (is_wp_error($response)) {
        return $cache;
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ($code !== 200 || empty($body['success'])) {
        return $cache;
    }

    $cache = array(
        'carriers'      => $body['carriers'] ?? array(),
        'display_names' => $body['display_names'] ?? array(),
    );

    return $cache;
}

function webplanex_gst_get_active_carriers_for_shop()
{
    return webplanex_gst_get_carrier_bootstrap_data()['carriers'];
}

function webplanex_gst_get_carrier_display_name($carrier_key)
{
    $data = webplanex_gst_get_carrier_bootstrap_data();
    return $data['display_names'][$carrier_key] ?? ucwords(str_replace('_', ' ', $carrier_key));
}

add_action('woocommerce_shipping_init', 'webplanex_gst_define_base_shipping_classes', 5);

function webplanex_gst_define_base_shipping_classes()
{

    if (! trait_exists('webplanex_gst_Live_Rates_Package_Trait')) {

        trait webplanex_gst_Live_Rates_Package_Trait
        {
            private function webplanex_gst_get_product_value_with_parent_fallback($product, $getter)
            {
                $value = (float) $product->{$getter}();

                if ($value > 0) {
                    return $value;
                }

                if ($product->is_type('variation')) {
                    $parent = wc_get_product($product->get_parent_id());
                    if ($parent) {
                        $parent_value = (float) $parent->{$getter}();
                        return $parent_value;
                    }
                }

                return $value;
            }

            private function webplanex_gst_convert_dimension_to_cm($value)
            {
                $unit = get_option('woocommerce_dimension_unit');

                switch ($unit) {
                    case 'mm':
                        return $value / 10;
                    case 'cm':
                        return $value;
                    case 'm':
                        return $value * 100;
                    case 'in':
                        return $value * 2.54;
                    case 'yd':
                        return $value * 91.44;
                    default:
                        return $value;
                }
            }
            private function webplanex_gst_convert_weight_to_kg($value)
            {
                $unit = get_option('woocommerce_weight_unit');

                switch ($unit) {
                    case 'kg':
                        return $value;
                    case 'g':
                        return $value / 1000;
                    case 'lbs':
                        return $value * 0.453592;
                    case 'oz':
                        return $value * 0.0283495;
                    default:
                        return $value;
                }
            }

            private function webplanex_gst_resolve_package_weight_and_dims($package, $divisor = 5000)
            {
                $weight = 0;
                $length = 0;
                $width  = 0;
                $height = 0;

                foreach ($package['contents'] as $item) {
                    $product = $item['data'];

                    $item_weight = $this->webplanex_gst_convert_weight_to_kg(
                        $this->webplanex_gst_get_product_value_with_parent_fallback($product, 'get_weight')
                    );
                    $item_length = $this->webplanex_gst_get_product_value_with_parent_fallback($product, 'get_length');
                    $item_width  = $this->webplanex_gst_get_product_value_with_parent_fallback($product, 'get_width');
                    $item_height = $this->webplanex_gst_get_product_value_with_parent_fallback($product, 'get_height');

                    $weight += $item_weight * $item['quantity'];
                    $length  = max($length, $item_length);
                    $width   = max($width, $item_width);
                    $height  = max($height, $item_height);
                }

                $physical_weight = $weight > 0 ? $weight : 0.5;

                $length = $length > 0 ? $length : 10;
                $width  = $width > 0 ? $width : 10;
                $height = $height > 0 ? $height : 10;

                $length_cm = round($this->webplanex_gst_convert_dimension_to_cm($length), 2);
                $width_cm  = round($this->webplanex_gst_convert_dimension_to_cm($width), 2);
                $height_cm = round($this->webplanex_gst_convert_dimension_to_cm($height), 2);

                $divisor = $divisor > 0 ? $divisor : 5000;
                $volumetric_weight = round(($length_cm * $width_cm * $height_cm) / $divisor, 3);

                $chargeable_weight = max($physical_weight, $volumetric_weight);

                return array(
                    'physical_weight'   => $physical_weight,
                    'volumetric_weight' => $volumetric_weight,
                    'chargeable_weight' => $chargeable_weight,
                    'length_cm'         => $length_cm,
                    'width_cm'          => $width_cm,
                    'height_cm'         => $height_cm,
                );
            }
        }
    }

    if (! class_exists('webplanex_gst_Base_Live_Rates_Method')) {

        class webplanex_gst_Base_Live_Rates_Method extends WC_Shipping_Method
        {
            use webplanex_gst_Live_Rates_Package_Trait;

            protected $carrier_key = '';
            protected $default_title = 'Carrier';

            public $volumetric_divisor;

            public function __construct($instance_id = 0)
            {
                $this->instance_id = absint($instance_id);

                $carrier_display_name = webplanex_gst_get_carrier_display_name($this->carrier_key);
                $this->method_title = sprintf(
                    /* translators: 1: brand name, 2: method suffix, 3: carrier display name */
                    __('%1$s - %2$s - %3$s', 'webplanex-gst-invoice-india'),
                    WP_GST_BRAND_NAME,
                    WP_GST_METHOD_SUFFIX,
                    $carrier_display_name
                );
                $this->method_description = __('Fetches live shipping rates from the carrier via the Webplanex Invoices API.', 'webplanex-gst-invoice-india');
                $this->supports = array('shipping-zones', 'instance-settings');

                $this->init();
            }

            public function init()
            {
                $this->webplanex_gst_init_form_fields();
                $this->init_settings();

                $carrier_display_name = webplanex_gst_get_carrier_display_name($this->carrier_key);
                $this->title = $this->get_option('title', $carrier_display_name ?: $this->default_title);
                $this->volumetric_divisor = (float) $this->get_option('volumetric_divisor', 5000);

                add_action('woocommerce_update_options_shipping_' . $this->id, array($this, 'process_admin_options'));
            }

            public function webplanex_gst_init_form_fields()
            {
                $carrier_display_name = webplanex_gst_get_carrier_display_name($this->carrier_key);
                $this->instance_form_fields = array(
                    'title' => array(
                        'title'   => __('Method Title', 'webplanex-gst-invoice-india'),
                        'type'    => 'text',
                        'default' => sprintf(
                            /* translators: 1: brand name, 2: carrier display name */
                            __('%1$s - %2$s', 'webplanex-gst-invoice-india'),
                            WP_GST_BRAND_NAME,
                            $carrier_display_name
                        ),
                    ),
                    'credentials_note' => array(
                        'title'       => sprintf(
                            /* translators: %s: carrier display name */
                            __('%s Credentials', 'webplanex-gst-invoice-india'),
                            $carrier_display_name
                        ),
                        'type'        => 'title',
                        'description' => __('Carrier credentials and rate lookups are handled entirely by the Webplanex Invoices service - there is nothing to configure here manually.', 'webplanex-gst-invoice-india'),
                    ),
                    'volumetric_divisor' => array(
                        'title'       => __('Volumetric Weight Divisor', 'webplanex-gst-invoice-india'),
                        'type'        => 'number',
                        'default'     => 5000,
                        'description' => __('Volumetric weight (kg) = (L x W x H in cm) / divisor. Standard courier value is 5000.', 'webplanex-gst-invoice-india'),
                    ),
                );
            }

            public function calculate_shipping($package = array())
            {
                $dims        = $this->webplanex_gst_resolve_package_weight_and_dims($package, $this->volumetric_divisor);
                $destination = $package['destination'];

                $rates = $this->webplanex_gst_fetch_rates_from_app($destination, $dims, $package);

                $carrier_display_name = webplanex_gst_get_carrier_display_name($this->carrier_key);

                foreach ($rates as $rate) {
                    $price = (float) ($rate['price'] ?? 0);
                    if ($price <= 0) {
                        continue;
                    }

                    $service_name = $rate['service_name'] ?? ($rate['description'] ?? $carrier_display_name);

                    $this->add_rate(array(
                        'id'      => $this->id . $this->instance_id . '_' . sanitize_title($rate['service_code'] ?? uniqid()),
                        'label'   => $carrier_display_name . ' - ' . $service_name,
                        'cost'    => $price,
                        'package' => $package,
                    ));
                }
            }

            private function webplanex_gst_fetch_rates_from_app($destination, $dims, $package)
            {
                global $webplanex_gst_api_url;
                $order_total = 0;
                foreach ($package['contents'] as $item) {
                    $order_total += (float) $item['data']->get_price() * (int) $item['quantity'];
                }

                $payload = array(
                    'shop_url'        => home_url(),
                    'carrier'         => $this->carrier_key,
                    'order_total'     => $order_total > 0 ? $order_total : 1,
                    'currency'        => get_woocommerce_currency(),
                    'physical_weight' => $dims['physical_weight'],
                    'dimensions'      => array(
                        'length'      => $dims['length_cm'],
                        'width'       => $dims['width_cm'],
                        'height'      => $dims['height_cm'],
                        'unit'        => 'cm',
                        'weight_unit' => 'kg',
                    ),
                    'destination' => array(
                        'name'         => trim(($destination['first_name'] ?? '') . ' ' . ($destination['last_name'] ?? '')) ?: 'Customer',
                        'phone'        => $destination['phone'] ?? '',
                        'address1'     => $destination['address'] ?? '',
                        'address2'     => $destination['address_2'] ?? '',
                        'city'         => $destination['city'] ?? '',
                        'state'        => $destination['state'] ?? '',
                        'postcode'     => $destination['postcode'] ?? '',
                        'country_code' => $destination['country'] ?? '',
                    ),
                );

                $cache_key = 'webplanex_gst_rate_' . $this->carrier_key . '_' . md5(wp_json_encode($payload));
                $cached = get_transient($cache_key);
                if ($cached !== false) {
                    return $cached;
                }

                $response = wp_remote_post(
                    $webplanex_gst_api_url . 'webplanex-gst-shipping-rates',
                    array(
                        'headers' => array('Content-Type' => 'application/json'),
                        'body'    => wp_json_encode($payload),
                    )
                );

                if (is_wp_error($response)) {
                    return array();
                }
                
                $code = wp_remote_retrieve_response_code($response);
                $body = json_decode(wp_remote_retrieve_body($response), true);

                if ($code !== 200 || empty($body['success'])) {
                    return array();
                }

                $rates = $body['rates'] ?? array();
                set_transient($cache_key, $rates, 60);

                return $rates;
            }
        }
    }
}

$webplanex_gst__carrier_definitions = array(
    'delhivery_live_rates'           => array('carrier_key' => 'delhivery', 'class' => 'webplanex_gst_delhiveryLiveRates'),
    'amazon_shipping_live_rates' => array('carrier_key' => 'amazon_shipping', 'class' => 'WEBPIN_AmazonShippingLiveRates'),
);

add_action('woocommerce_shipping_init', 'webplanex_gst_register_all_carrier_classes');

function webplanex_gst_register_all_carrier_classes()
{
    if (! class_exists('webplanex_gst_delhiveryLiveRates')) {
        class webplanex_gst_delhiveryLiveRates extends webplanex_gst_Base_Live_Rates_Method
        {
            protected $carrier_key = 'delhivery';
            public function __construct($instance_id = 0)
            {
                $this->id = 'delhivery_live_rates';
                parent::__construct($instance_id);
            }
        }
    }
    if (! class_exists('WEBPIN_AmazonShippingLiveRates')) {
        class WEBPIN_AmazonShippingLiveRates extends webplanex_gst_Base_Live_Rates_Method
        {
            protected $carrier_key = 'amazon_shipping';
            public function __construct($instance_id = 0)
            {
                $this->id = 'amazon_shipping_live_rates';
                parent::__construct($instance_id);
            }
        }
    }
}

add_filter('woocommerce_shipping_methods', 'webplanex_gst_add_all_live_rates_methods');

function webplanex_gst_add_all_live_rates_methods($methods)
{
    global $webplanex_gst__carrier_definitions;

    $active_carriers = webplanex_gst_get_active_carriers_for_shop();

    foreach ($webplanex_gst__carrier_definitions as $method_id => $definition) {
        if (in_array($definition['carrier_key'], $active_carriers, true)) {
            $methods[$method_id] = $definition['class'];
        }
    }

    return $methods;
}
