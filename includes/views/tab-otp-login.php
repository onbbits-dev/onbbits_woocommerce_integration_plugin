<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$otp_enabled = isset( $otp_settings['enable'] ) ? $otp_settings['enable'] : 'no';
$otp_template = isset( $otp_settings['template'] ) ? $otp_settings['template'] : '';
?>

<div style="background: #fff; padding: 20px; border: 1px solid #ccc; margin-top: 20px;">
    <h2>🔐 WhatsApp OTP Login Module</h2>
    <p>Enable users to login to WordPress admin using WhatsApp OTP verification.</p>

    <?php if ( empty( $stored ) ) : ?>
        <div class="notice notice-warning inline"><p><strong>⚠️ Configure API Key:</strong> Please configure your API key in the WooCommerce tab first.</p></div>
    <?php endif; ?>

    <table class="form-table">
        <tr>
            <th><label>Enable OTP Login Module</label></th>
            <td>
                <select id="otp_enable" class="regular-text">
                    <option value="no" <?php selected( $otp_enabled, 'no' ); ?>>Disabled</option>
                    <option value="yes" <?php selected( $otp_enabled, 'yes' ); ?>>Enabled</option>
                </select>
                <p class="description">Enable WhatsApp OTP login for users</p>
            </td>
        </tr>
    </table>

    <div id="otp_settings_box" style="<?php echo $otp_enabled == 'yes' ? '' : 'display:none'; ?>">
        <hr>
        <h3>OTP Template Configuration</h3>

        <table class="form-table">
            <tr>
                <th><label><strong>Select OTP Template:</strong></label></th>
                <td>
                    <select id="otp_template" class="regular-text">
                        <option value="">Loading templates...</option>
                    </select>
                    <p class="description">
                        Select a template with ONE parameter for OTP code.<br>
                        <strong>Template should have {{1}} parameter for the 4-digit OTP</strong><br>
                        Example: "Your OTP is {{1}}. Valid for 5 minutes."
                    </p>
                </td>
            </tr>
        </table>

        <div id="otp_template_preview" style="display:none; margin-top: 20px;">
            <h4>Template Preview:</h4>
            <div class="wa-preview">
                <div class="wa-card">
                    <div class="wa-image"></div>
                    <div class="wa-body" id="otp_preview_body"><p><em>Select template to see preview...</em></p></div>
                    <div class="wa-footer">Powered by ONBBITS</div>
                </div>
            </div>
        </div>

        <p style="margin-top: 20px;">
            <button type="button" id="save_otp_settings" class="button-primary">💾 Save OTP Settings</button>
        </p>

        <hr style="margin: 30px 0;">

        <h3>📋 Implementation Guide</h3>
        <div class="notice notice-info inline">
            <h4>Shortcode Usage:</h4>
            <p>Use this shortcode on any page or post to display the OTP login form:</p>
            <code style="font-size: 14px; padding: 8px 12px; background: #f5f5f5; display: inline-block;">[onbbits_whatsapp_login]</code>

            <h4 style="margin-top: 20px;">Example Usage:</h4>
            <ol style="margin-left: 20px;">
                <li>Create a new page: <strong>Pages → Add New</strong></li>
                <li>Title: "WhatsApp Login"</li>
                <li>Add the shortcode: <code>[onbbits_whatsapp_login]</code></li>
                <li>Publish the page</li>
                <li>Users can now login using WhatsApp OTP on that page</li>
            </ol>

            <h4 style="margin-top: 20px;">How It Works:</h4>
            <ul style="margin-left: 20px;">
                <li>✅ User enters mobile number</li>
                <li>✅ System sends 4-digit OTP via WhatsApp</li>
                <li>✅ User enters OTP</li>
                <li>✅ System verifies OTP</li>
                <li>✅ User is automatically logged in</li>
                <li>✅ If user doesn't exist, account is created automatically</li>
            </ul>

            <h4 style="margin-top: 20px;">Features:</h4>
            <ul style="margin-left: 20px;">
                <li>🔒 Secure 4-digit OTP</li>
                <li>⏱️ OTP expires in 5 minutes</li>
                <li>🔄 Resend OTP option</li>
                <li>🚫 Maximum 3 verification attempts</li>
                <li>📱 Automatic phone formatting</li>
                <li>👤 Auto user creation on first login</li>
            </ul>
        </div>
    </div>
</div>

<script>
// Store OTP settings in window for JS access
window.otp_settings = <?php echo wp_json_encode( $otp_settings ); ?>;
</script>
