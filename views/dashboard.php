<?php
if (! defined('ABSPATH')) exit; // Exit if accessed directly
// Check if the permalink structure is "Plain"
$current_permalink = get_option('permalink_structure');
if ($current_permalink === '') {
?>
    <div class="wpi-error-top">
        <div class="wpi-alert">
            <div class="">
                <svg width="32px" height="32px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10zm-1.5-5.009c0-.867.659-1.491 1.491-1.491.85 0 1.509.624 1.509 1.491 0 .867-.659 1.509-1.509 1.509-.832 0-1.491-.642-1.491-1.509zM11.172 6a.5.5 0 0 0-.499.522l.306 7a.5.5 0 0 0 .5.478h1.043a.5.5 0 0 0 .5-.478l.305-7a.5.5 0 0 0-.5-.522h-1.655z" fill="#fc1928" />
                </svg>
            </div>
            <div>
                <span class="wpi-error-close" data-dismiss="alert" onclick="this.parentElement.parentElement.parentElement.style.display='none';">×</span>
                <span class="wpi-error-message">To ensure seamless integration of our plugin with your store, please update your WordPress Permalink settings. The current setting, 'Plain', is not compatible. <br>Please navigate to <b>WordPress &gt; Settings &gt; Permalinks</b> and select an alternative permalink structure.</span>
            </div>
        </div>
    </div>
<?php } ?>
<style>
    #wpcontent {
        padding-left: 0;
    }
</style>
<!-- Open app in embedded screen -->
<iframe id="AppIframe" src="<?php echo esc_url($iframe_url); ?>" style="width:100%; height:100%; border:none;" frameborder="0"></iframe>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const iframe = document.getElementById("AppIframe");

        function resizeIframe() {
            const wpAdminBar = document.getElementById("wpbody");
            const adminBarHeight = wpAdminBar ? wpAdminBar.offsetHeight : 0;
            iframe.style.height = adminBarHeight + "px";
        }
        resizeIframe();
        window.addEventListener("resize", resizeIframe);
    });
</script>
<!-- Open app in embedded screen -->
