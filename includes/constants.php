<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
// Define plugin constants
define( 'WEBPLANEX_GST_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBPLANEX_GST_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WEBPLANEX_GST_PLUGIN_VERSION', '1.5' );
define( 'WEBPLANEX_GST_API_URL', 'https://gst-woo.webplanex.net/api/' );
define( 'WEBPLANEX_GST_APP_URL', 'https://gst-woo.webplanex.net' );
define( 'WEBPLANEX_GST_BASE_URL', get_bloginfo('url') );
define( 'WEBPLANEX_GST_BASE_SITE_URL', get_site_url());
define( 'WEBPLANEX_GST_SITE_URL', site_url() );
