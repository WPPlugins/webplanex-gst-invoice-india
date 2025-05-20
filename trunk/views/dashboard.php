<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
// Check if the permalink structure is "Plain"
$current_permalink = get_option( 'permalink_structure' );
if ( $current_permalink === '' ) {
?>
<div class="wpi-error-top">		
    <div class="wpi-alert">
        <div class="">
            <svg width="32px" height="32px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10zm-1.5-5.009c0-.867.659-1.491 1.491-1.491.85 0 1.509.624 1.509 1.491 0 .867-.659 1.509-1.509 1.509-.832 0-1.491-.642-1.491-1.509zM11.172 6a.5.5 0 0 0-.499.522l.306 7a.5.5 0 0 0 .5.478h1.043a.5.5 0 0 0 .5-.478l.305-7a.5.5 0 0 0-.5-.522h-1.655z" fill="#fc1928"/></svg>
        </div>
        <div>
            <span class="wpi-error-close" data-dismiss="alert" onclick="this.parentElement.parentElement.parentElement.style.display='none';">×</span>
            <span class="wpi-error-message">To ensure seamless integration of our plugin with your store, please update your WordPress Permalink settings. The current setting, 'Plain', is not compatible. <br>Please navigate to <b>WordPress &gt; Settings &gt; Permalinks</b> and select an alternative permalink structure.</span>
        </div>
    </div>
</div>
<?php } ?>

<div class="custom_card_main">
    <div class="custom_card-img">
        <?php $GST_Logo = sanitize_file_name('GST-Logo.png');?>
        <img src="<?php echo esc_url( plugins_url( 'assets/image/GST-Logo.png', dirname(__FILE__) ) ); ?>" alt="GST Logo"/>

        <!-- <img src="<?php //echo esc_url( plugins_url( 'assets/image/' . $GST_Logo, __FILE__ ) ); ?>" alt=" "/> -->
    </div>
    <h1>WebPlanex: GST Invoice India</h1>
    <div class="custom_card_button">
        <?php
        // If the permalink structure is "Plain", display the error message
        if ( $current_permalink === '' ) {
        ?>
        <div>
            <a style="margin-top:10px;" href="options-permalink.php" target="_blank" class="button button-primary">Change Permalink Settings</a>
            <button style="margin-top:10px;" onClick="window.location.reload();" class="btn-secondary">Refresh</button>
        </div>
        <?php
        } else { ?>
            <!-- <button type="btn">Login</button> -->
            <form method="POST" action="admin.php?page=webplanex-gst-invoice-india" target="_blank">
                <?php  wp_nonce_field('webplanex_gst_app_submit_form'); ?>
                <input type="hidden" value="1" name="webplanex_gst_authenticate" />
                    <?php submit_button( 'Dashboard', 'primary', 'submit_button', false ); ?>
                    <a class="btn-secondary" href="https://support.webplanex.com" target="_blank">Need Help?</a>
                    <div class="meeting-link"><a href="https://support.webplanex.com/m/webplanex" target="_blank">Schedule Meeting</a></div>
            </form>
            <div class="custom_card_heading">
                <h2>Key Features of the app</h2>
                <ul>
                    <li>Generate Branded Invoices with your Store Logo, Legal Name, Address, Phone no etc</li>
                    <li>Create offline Invoices</li>
                    <li>Auto Generation of Credit notes upon order cancellation</li>
                    <li>Automated Invoice email to Customers</li>
                    <li>Get 5 different Invoice templates with own customization</li>
                    <li>QR Code to download Invoice option</li>
                    <li>Get useful sales reports with all necessary GST data</li>
                </ul>
            </div>
        <?php }?>
    </div>
</div>