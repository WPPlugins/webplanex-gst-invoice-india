<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WebPlanexGSTCustomFields')) {
    class WebPlanexGSTCustomFields
    {

        public function __construct()
        {
            $b2benabled = get_option('webplanex_gst_b2b_integration', 0);
            if ($b2benabled) {
                // Register fields for block-based checkout (WooCommerce 8.3+)
                if (function_exists('woocommerce_register_additional_checkout_field')) {
                    woocommerce_register_additional_checkout_field(array(
                        'id'       => 'webplanex-gst/gst_number',
                        'label'    => __('GST Number', 'webplanex-gst-invoice-india'),
                        'location' => 'order',
                        'type'     => 'text',
                        'required' => false,
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function ($value) {
                            if (!empty($value) && !preg_match('/^[0-9A-Z]{15}$/', $value)) {
                                return new WP_Error('invalid_gst_number', __('Please enter a valid GST Number (15 characters, A-Z, 0-9).', 'webplanex-gst-invoice-india'));
                            }
                            return true;
                        },
                    ));
                    woocommerce_register_additional_checkout_field(array(
                        'id'       => 'webplanex-gst/company_name',
                        'label'    => __('Company Name', 'webplanex-gst-invoice-india'),
                        'location' => 'order',
                        'type'     => 'text',
                        'required' => false,
                        'sanitize_callback' => 'sanitize_text_field',
                    ));
                }
                //add_action('woocommerce_init', array($this, 'add_block_checkout_fields'));
                // Classic checkout fields
                add_action('woocommerce_after_order_notes', array($this, 'add_checkout_fields'));
                add_action('woocommerce_checkout_process', array($this, 'validate_fields'));
                add_action('woocommerce_checkout_create_order', array($this, 'save_fields'), 20, 2);
                add_action('woocommerce_admin_order_data_after_billing_address', array($this, 'display_in_admin'), 10, 1);
                // REST API
                add_filter('woocommerce_rest_prepare_shop_order_object', array($this, 'add_rest_data'), 10, 3);
            }

            // Add Invoice download button customer account page
            $accountpageenabled = get_option('webplanex_gst_invoice_btn_account_page_integration', 0);
            if ($accountpageenabled) {
                // Add Invoice download button customer account page
                add_filter('woocommerce_account_orders_columns', array($this, 'add_invoice_column'));
                add_action('woocommerce_my_account_my_orders_column_invoice_download', array($this, 'add_invoice_download_button'));

                // Add Invoice download button order details page admin
                add_action('woocommerce_admin_order_data_after_order_details', array($this, 'add_invoice_button_admin_single'), 10, 1);
            }

            // Add Invoice download button order notification email
            $emailenabled = get_option('webplanex_gst_invoice_btn_email_integration', 0);
            if ($emailenabled) {
                add_action('woocommerce_email_after_order_table', array($this, 'add_invoice_button_to_email'), 10, 4);
            }
            // Classic Orders
            add_filter('manage_edit-shop_order_columns', [$this, 'webplanex_gst_add_invoice_label_column_orders']);
            add_action('manage_shop_order_posts_custom_column', [$this, 'webplanex_gst_render_invoice_label_column_orders'], 10, 2);        

            // HPOS Orders
            add_filter('manage_woocommerce_page_wc-orders_columns', [$this, 'webplanex_gst_add_invoice_lebale_column_orders_hpos']);
            add_action('manage_woocommerce_page_wc-orders_custom_column', [$this, 'webplanex_gst_render_invoice_label_column_orders'], 10, 2);
        }

        /** Add CSS for UI */
        public function add_custom_css()
        {
            echo '<style>
                .custom-cart-fields, #custom_checkout_field {
                    border: 1px solid #ccc; padding: 15px; margin-top: 15px; border-radius: 6px; background: #f9f9f9;
                }
                .custom-cart-fields h3, #custom_checkout_field h3 {
                    font-size: 16px; margin-bottom: 10px; color:#333;
                }
                .custom-cart-fields input, #custom_checkout_field input {
                    width:100%; padding:8px; margin:5px 0; border:1px solid #ccc; border-radius:4px;
                }
                .custom-mini-cart-fields {
                    border-top:1px solid #ddd; padding:15px; background:#fafafa;
                }
                .custom-mini-cart-fields h3 { font-size:15px; margin-bottom:8px; }
                .custom-mini-cart-fields input { width:100%; margin-bottom:8px; padding:6px; border:1px solid #ccc; border-radius:4px; }
                #save-mini-cart-fields {
                    background:#2271b1; color:#fff; border:none; padding:8px 15px; cursor:pointer; border-radius:4px; font-size:14px;
                }
                #mini-cart-message { margin-top:8px; font-size:13px; color:green; display:none; }
            </style>';
        }

        /** Checkout page fields */
        public function add_block_checkout_fields()
        {
            if (!function_exists('woocommerce_register_additional_checkout_field')) {
                return;
            }
            // Company Name field
            woocommerce_register_additional_checkout_field(array(
                'id'       => 'webplanex-gst/company_name',
                'label'    => __('Company Name', 'webplanex-gst-invoice-india'),
                'location' => 'order',
                'type'     => 'text',
                'required' => false,
                'sanitize_callback' => function ($value) {
                    return sanitize_text_field($value);
                },
            ));

            // GST Number field
            woocommerce_register_additional_checkout_field(array(
                'id'       => 'webplanex-gst/gst_number',
                'label'    => __('GST Number', 'webplanex-gst-invoice-india'),
                'location' => 'order', // 'order', 'contact', or 'address'
                'type'     => 'text',
                'required' => false,
                'sanitize_callback' => function ($value) {
                    return sanitize_text_field($value);
                },
                'validate_callback' => function ($value) {
                    if (! empty($value) && ! preg_match('/^[0-9A-Z]{15}$/', $value)) {
                        return new WP_Error('invalid_gst_number', __('Please enter a valid GST Number (15 characters, A-Z, 0-9).', 'webplanex-gst-invoice-india'));
                    }
                    return true;
                },
            ));
        }

        /** Cart page fields */
        public function add_cart_fields()
        {
            $company_name = WC()->session->get('company_name', '');
            $gst_number = WC()->session->get('gst_number', '');
?>
            <div class="custom-cart-fields">
                <h3><?php esc_html_e('Enter Details for B2B invoice', 'webplanex-gst-invoice-india'); ?></h3>
                <p>
                    <label><?php esc_html_e('Company Name', 'webplanex-gst-invoice-india'); ?></label>
                    <input type="text" name="company_name" id="company_name" value="<?php echo esc_attr($company_name); ?>" />
                </p>
                <p>
                    <label><?php esc_html_e('GST Number', 'webplanex-gst-invoice-india'); ?></label>
                    <input type="text" name="gst_number" id="gst_number" value="<?php echo esc_attr($gst_number); ?>" />
                </p>
            </div>
            <script>
                jQuery(function($) {
                    $('body').on('change', '#company_name, #gst_number', function() {
                        $.post('<?php echo esc_js(admin_url('admin-ajax.php')); ?>', {
                            action: 'save_custom_cart_fields',
                            company_name: $('#company_name').val(),
                            gst_number: $('#gst_number').val()
                        });
                    });
                });
            </script>
        <?php
        }

        public function inject_js_for_cart_drawer()
        {
        ?>
            <script>
                jQuery(document).ready(function($) {
                    function appendCustomFields() {
                        if ($('.custom-mini-cart-fields').length === 0 && $('.wc-block-mini-cart__items').length) {
                            $('.wc-block-mini-cart__items').after(`
                            <div class="custom-mini-cart-fields">
                                <h3><?php echo esc_html__('Enter Details for B2B invoice', 'webplanex-gst-invoice-india'); ?></h3>
                                <p><input type="text" id="mini_company_name" placeholder="<?php echo esc_attr__('Company Name', 'webplanex-gst-invoice-india'); ?>"></p>
                                <p><input type="text" id="mini_gst_number" placeholder="<?php echo esc_attr__('GST Number', 'webplanex-gst-invoice-india'); ?>"></p>
                                <button id="save-mini-cart-fields"><?php echo esc_html__('Save Details', 'webplanex-gst-invoice-india'); ?></button>
                                <div id="mini-cart-message"><?php echo esc_html__('Details saved!', 'webplanex-gst-invoice-india'); ?></div>
                            </div>
                        `);

                            // Fetch session values
                            $.post('<?php echo esc_js(admin_url('admin-ajax.php')); ?>', {
                                action: 'get_custom_cart_fields'
                            }, function(res) {
                                if (res.success) {
                                    $('#mini_company_name').val(res.data.company_name);
                                    $('#mini_gst_number').val(res.data.gst_number);
                                }
                            });

                            // Save details
                            $(document).on('click', '#save-mini-cart-fields', function(e) {
                                e.preventDefault();
                                $.post('<?php echo esc_js(admin_url('admin-ajax.php')); ?>', {
                                    action: 'save_custom_cart_fields',
                                    company_name: $('#mini_company_name').val(),
                                    gst_number: $('#mini_gst_number').val()
                                }, function() {
                                    $('#mini-cart-message').fadeIn().delay(1500).fadeOut();
                                    $(document.body).trigger('wc_fragment_refresh');
                                });
                            });
                        }
                    }
                    appendCustomFields();
                    $(document.body).on('wc_fragments_refreshed wc_fragment_refresh', appendCustomFields);

                    // Detect dynamically inserted mini cart using MutationObserver
                    var observer = new MutationObserver(function(mutations) {
                        mutations.forEach(function() {
                            appendCustomFields();
                        });
                    });
                    observer.observe(document.body, {
                        childList: true,
                        subtree: true
                    });
                });
            </script>
<?php
        }

        /** Checkout page fields */
        public function add_checkout_fields($checkout)
        {
            $company_name = WC()->session->get('company_name', '');
            $gst_number = WC()->session->get('gst_number', '');

            echo '<div id="custom_checkout_field"><h3>' . esc_html__('Enter Details for B2B invoice', 'webplanex-gst-invoice-india') . '</h3>';
            $b2benabledrequired = get_option('webplanex_gst_b2b_integration_required', 0);
            if($b2benabledrequired){
                $required = true;
            }else{
                $required = false;
            }

            woocommerce_form_field('company_name', array(
                'type'        => 'text',
                'class'       => array('form-row-wide'),
                'label'       => __('Company Name', 'webplanex-gst-invoice-india'),
                'required'    => $required,
            ), $checkout->get_value('company_name') ?: $company_name);

            woocommerce_form_field('gst_number', array(
                'type'        => 'text',
                'class'       => array('form-row-wide'),
                'label'       => __('GST Number', 'webplanex-gst-invoice-india'),
                'required'    => $required,
            ), $checkout->get_value('gst_number') ?: $gst_number);

            echo '</div>';
        }

        /** Validate */
        public function validate_fields()
        {
            $b2benabledrequired = get_option('webplanex_gst_b2b_integration_required', 0);
            if($b2benabledrequired){
                if ( empty($_POST['company_name']) && empty($_POST['gst_number'])) {
                    wc_add_notice(
                        __('<strong>Company Name</strong> and <strong>GST Number</strong> is a required field..', 'webplanex-gst-invoice-india'),
                        'error'
                    );
                }elseif ( empty($_POST['company_name']) ) {
                    wc_add_notice(
                        __('<strong>Company Name</strong> is a required field..', 'webplanex-gst-invoice-india'),
                        'error'
                    );
                }elseif ( empty($_POST['gst_number']) ) {
                    wc_add_notice(
                        __('<strong>GST Number</strong> is a required field..', 'webplanex-gst-invoice-india'),
                        'error'
                    );
                }elseif (!empty($_POST['gst_number']) && !preg_match('/^[0-9A-Z]{15}$/', $_POST['gst_number'])) {
                    wc_add_notice(__('Please enter a valid GST Number (15 characters, A-Z, 0-9).', 'webplanex-gst-invoice-india'), 'error');
                }
            }else{
                if (!empty($_POST['gst_number']) && !preg_match('/^[0-9A-Z]{15}$/', $_POST['gst_number'])) {
                    wc_add_notice(__('Please enter a valid GST Number (15 characters, A-Z, 0-9).', 'webplanex-gst-invoice-india'), 'error');
                }
            }
        }

        /** Save order meta + update session */
        public function save_fields($order, $data)
        {
            if (!empty($_POST['company_name'])) {
                $order->update_meta_data(
                    '_company_name',
                    sanitize_text_field($_POST['company_name'])
                );
            }

            if (!empty($_POST['gst_number'])) {
                $order->update_meta_data(
                    '_gst_number',
                    sanitize_text_field($_POST['gst_number'])
                );
            }
        }

        /** Admin order page */
        public function display_in_admin($order)
        {
            echo '<p><strong>Company Name:</strong> ' . esc_html($order->get_meta('_company_name', true)) . '</p>';
            echo '<p><strong>GST Number:</strong> ' . esc_html($order->get_meta('_gst_number', true)) . '</p>';
        }

        /** AJAX save */
        public function ajax_save_fields()
        {
            if (isset($_POST['company_name'])) {
                WC()->session->set('company_name', sanitize_text_field($_POST['company_name']));
            }
            if (isset($_POST['gst_number'])) {
                WC()->session->set('gst_number', sanitize_text_field($_POST['gst_number']));
            }
            wp_send_json_success();
        }

        /** AJAX get fields */
        public function ajax_get_fields()
        {
            wp_send_json_success([
                'company_name' => WC()->session->get('company_name', ''),
                'gst_number' => WC()->session->get('gst_number', '')
            ]);
        }

        /** Add fields to WooCommerce REST API response */
        public function add_rest_data($response, $order, $request)
        {
            $data = $response->get_data();

            $data['gst_number'] =
                $order->get_meta('_gst_number', true);

            $data['company_name'] =
                $order->get_meta('_company_name', true);

            $response->set_data($data);

            return $response;
        }

        /** Clear session after order completion */
        public function clear_session_after_order()
        {
            WC()->session->__unset('company_name');
            WC()->session->__unset('gst_number');
        }

        public function add_invoice_column($columns)
        {
            $new_columns = [];
            foreach ($columns as $key => $column) {
                $new_columns[$key] = $column;
                if ($key === 'order-actions') {
                    $new_columns['invoice_download'] = __('Invoice', 'webplanex-gst-invoice-india');
                }
            }
            return $new_columns;
        }
        public function encrypt_order_id($order_id)
        {
            $secret_key = sanitize_text_field(get_option('webplanex_gst_shop_secret'));
            $method     = 'AES-256-CBC';
            $iv         = substr(hash('sha256', $secret_key), 0, 16);

            $encrypted = openssl_encrypt($order_id, $method, $secret_key, 0, $iv);

            return urlencode(base64_encode($encrypted));
        }

        public function add_invoice_download_button($order)
        {
            $order_id = $order->get_id();

            $app_url = WEBPLANEX_GST_APP_URL;
            $shop_url = WEBPLANEX_GST_BASE_URL;
            // Encrypt Order ID
            $encrypted_id = $this->encrypt_order_id($order_id);
            $invoice_url = $app_url . '/download-pdf?id=' . $encrypted_id . '&shop=' . $shop_url;
            $statusenabled = get_option('webplanex_gst_invoice_btn_order_status_integration');
            $accountpageenabled = get_option('webplanex_gst_invoice_btn_account_page_integration', 0);
            if($order->status != "checkout-draft" && $order->status != "failed" && $accountpageenabled){
                if($statusenabled == 1 && $order->status == "processing"){
                    echo '<a href="' . esc_url($invoice_url) . '" class="woocommerce-button wp-element-button button" style="margin-left:5px;">Download GST Invoice</a>';
                }elseif($statusenabled == 2 && $order->status == "completed"){
                    echo '<a href="' . esc_url($invoice_url) . '" class="woocommerce-button wp-element-button button" style="margin-left:5px;">Download GST Invoice</a>';
                }elseif($statusenabled == 0) {
                    echo '<a href="' . esc_url($invoice_url) . '" class="woocommerce-button wp-element-button button ' . esc_attr($statusenabled) . '" style="margin-left:5px;">Download GST Invoice</a>';
                }
            }
        }

        public function add_invoice_button_admin_single($order)
        {
            $order_id = $order->get_id();
            // SaaS URL and Shop URL
            $app_url  = WEBPLANEX_GST_APP_URL;
            $shop_url = WEBPLANEX_GST_BASE_URL;

            $encrypted_id = $this->encrypt_order_id($order_id);
            $invoice_url = $app_url . '/download-pdf?id=' . $encrypted_id . '&shop=' . $shop_url;
            $shipping_url = $app_url . '/download-shippinglabel?shop=' . $shop_url . '&order_id=' . $encrypted_id;
            $packing_url = $app_url . '/download-packinglabel?shop=' . $shop_url . '&order_id=' . $encrypted_id;
            $delivery_url = $app_url . '/deliverynote-download?shop=' . $shop_url . '&order_id=' . $encrypted_id;

            $logo_url = plugins_url('/webplanex-gst-invoice-india/assets/image/GST-Logo.png', dirname(__FILE__, 2));
            $download = plugins_url("/webplanex-gst-invoice-india/assets/image/download.svg", dirname(__FILE__, 2));
            $shipping = plugins_url("/webplanex-gst-invoice-india/assets/image/shipping_label.svg", dirname(__FILE__, 2));
            $packing  = plugins_url("/webplanex-gst-invoice-india/assets/image/packing-label.svg", dirname(__FILE__, 2));
            $delivery = plugins_url("/webplanex-gst-invoice-india/assets/image/delivery_note.svg", dirname(__FILE__, 2));
            
            // Display Button
            if($order->status != "checkout-draft" && $order->status != "failed"){
                echo '<div style="display:inline-flex; justify-content:left; border:1px solid #ddd; padding:5px; border-radius:6px; margin-top:25px; background:#fff;">';

                    echo '<div style="display:flex; align-items:center; margin-right:10px;">
                            <img src="' . esc_url($logo_url) . '" alt="GST Logo" style="width:38px;">
                        </div>';

                    echo '<div style="margin-right:10px;width:44px;">
                        <a href="' . esc_url($invoice_url) . '" class="button" target="_blank" title="Download Invoice" style="padding:8px 10px; font-size:12px; display:flex; align-items:center; justify-content:center; background-color:white;">
                            <img src="' . esc_url($download) . '" alt="Invoice Icon" style="width:35px; height:20px;">
                        </a>
                    </div>';
                    if($order->get_shipping_address_1() && $order->status != 'cancelled' && $order->status != 'refunded' && $order->status != 'partially_refunded'){
                        echo '<div style="margin-right:10px;width:44px;">
                            <a href="' . esc_url($shipping_url) . '" class="button download-btn" target="_blank" title="Download Shipping Label"
                                style="padding:8px 10px; font-size:12px; display:flex; align-items:center; justify-content:center; background-color:white;">
                                <img src="' . esc_url($shipping) . '" alt="Shipping Label" style="width:25px; height:20px;">
                            </a>
                        </div>';

                        echo '<div style="margin-right:10px;width:44px;">
                            <a href="' . esc_url($packing_url) . '" class="button download-btn" target="_blank" title="Download Packing Slip"
                                style="padding:8px 10px; font-size:12px; display:flex; align-items:center; justify-content:center; background-color:white;">
                                <img src="' . esc_url($packing) . '" alt="Packing Label" style="width:25px; height:20px;">
                            </a>
                        </div>';

                        echo '<div style="width:44px;">
                            <a href="' . esc_url($delivery_url) . '" class="button download-btn" target="_blank" title="Download Delivery Note"
                                style="padding:8px 10px; font-size:12px; display:flex; align-items:center; justify-content:center; background-color:white;">
                                <img src="' . esc_url($delivery) . '" alt="Delivery Label" style="width:25px; height:20px;">
                            </a>
                        </div>';
                    }

                echo '</div>';
            }
        }

        public function add_invoice_button_to_email($order, $sent_to_admin, $plain_text, $email)
        {
            $order_id = $order->get_id();
            // SaaS App URL and Shop URL
            $app_url = WEBPLANEX_GST_APP_URL;
            $shop_url = WEBPLANEX_GST_BASE_URL;
            $encrypted_id = $this->encrypt_order_id($order_id);
            // Button URL
            $invoice_url = $app_url . '/download-pdf?id=' . $encrypted_id . '&shop=' . $shop_url;
            if($order->status != "checkout-draft" && $order->status != "failed"){
                echo '<p style="margin:20px 0;">
                        <a href="' . esc_url($invoice_url) . '" style="background:#96588a;color:#fff;padding:12px 24px;text-decoration:none;border-radius:3px;font-weight:bold;">
                            Download GST Invoice
                        </a>
                    </p>';
            }
        }
        function webplanex_gst_add_invoice_label_column_orders($columns)
        {
            return $this->webplanex_gst_insert_invoice_column($columns);
        }
        function webplanex_gst_add_invoice_lebale_column_orders_hpos($columns)
        {
            return $this->webplanex_gst_insert_invoice_column($columns);
        }
        function webplanex_gst_insert_invoice_column($columns)
        {
            $new = [];

            foreach ($columns as $key => $label) {

                if ($key === 'order_total') {
                    $logo_url = plugins_url('/webplanex-gst-invoice-india/assets/image/GST-Logo.png', dirname(__FILE__, 2));
                    $new['wpi_order_label_actions'] = '<img src="' . esc_url($logo_url) . '" style="width:40px;">';
                }

                $new[$key] = $label;
            }

            return $new;
        }
        function webplanex_gst_render_invoice_label_column_orders($column, $order)
        {
            if ($column !== 'wpi_order_label_actions')
            {
                return;
            }

            if ($order instanceof WC_Order) {
                $order_id = $order->get_id();
            } else {
                $order = wc_get_order((int) $order);
                $order_id = $order->get_id();
            }
            if (!$order) {
                return;
            }
            $app_url = WEBPLANEX_GST_APP_URL;
            $shop_url = WEBPLANEX_GST_BASE_URL;
            // Encrypt Order ID
            // Encrypt Order ID
            $encrypted_id = $this->encrypt_order_id($order_id);

            $invoice_url = $app_url . '/download-pdf?id=' . $encrypted_id . '&shop=' . $shop_url;
            $shipping_url = $app_url . '/download-shippinglabel?shop=' . $shop_url . '&order_id=' . $encrypted_id;
            $packing_url = $app_url . '/download-packinglabel?shop=' . $shop_url . '&order_id=' . $encrypted_id;
            $delivery_url = $app_url . '/deliverynote-download?shop=' . $shop_url . '&order_id=' . $encrypted_id;

            $download = plugins_url("/webplanex-gst-invoice-india/assets/image/download.svg", dirname(__FILE__, 2));
            $shipping = plugins_url("/webplanex-gst-invoice-india/assets/image/shipping_label.svg", dirname(__FILE__, 2));
            $packing  = plugins_url("/webplanex-gst-invoice-india/assets/image/packing-label.svg", dirname(__FILE__, 2));
            $delivery = plugins_url("/webplanex-gst-invoice-india/assets/image/delivery_note.svg", dirname(__FILE__, 2));
            
            echo '
            <div class="wpi-action-buttons">
                
                <a href="' . esc_url($invoice_url) . '" target="_blank" title="Download Invoice" class="wpi-btn">
                    <img src="' . esc_url($download) . '" alt="Invoice Icon">
                </a>';        
                if($order->get_shipping_address_1() && $order->status != 'cancelled' && $order->status != 'refunded' && $order->status != 'partially_refunded'){
                echo '<a href="' . esc_url($shipping_url) . '" target="_blank" title="Download Shipping Label" class="wpi-btn download-btn">
                    <img src="' . esc_url($shipping) . '" alt="Shipping Label">
                </a>

                <a href="' . esc_url($packing_url) . '" target="_blank" title="Download Packing Slip>" class="wpi-btn download-btn">
                    <img src="' . esc_url($packing) . '" alt="Packing Label">
                </a>

                <a href="' . esc_url($delivery_url) . '" target="_blank" title="Download Delivery Note" class="wpi-btn download-btn">
                    <img src="' . esc_url($delivery) . '" alt="Delivery Label">
                </a>';
            }
            echo '</div>';
        }
    }

    new WebPlanexGSTCustomFields();
}
