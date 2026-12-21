<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<form method="post" style="background:#fff;padding:20px;border:1px solid #ccc;margin-top:20px;margin-bottom:30px;">
    <?php wp_nonce_field( 'onbbits_save_key' ); ?>
    <h2>API Configuration</h2>
    <table class="form-table">
        <tr>
            <th><label for="onbbits_key">Private API Key</label></th>
            <td>
                <input type="password" id="onbbits_key" name="onbbits_key" value="<?php echo esc_attr( $mask ); ?>" class="regular-text">
                <p class="description">Get your API key from <a href="https://onbbits.io" target="_blank" rel="noopener noreferrer">ONBBITS Dashboard</a>
                <?php if ( ! empty( $stored ) ) : ?>
                    <br><strong>Status:</strong> <span style="color:green;">✓ Configured</span>
                <?php endif; ?>
                </p>
            </td>
        </tr>
        <tr>
            <th><label for="onbbits_country">Default Country Code</label></th>
            <td>
                <select id="onbbits_country" name="onbbits_country" class="regular-text">
                    <option value="IN" <?php selected( $default_country, 'IN' ); ?>>India (+91)</option>
                    <option value="US" <?php selected( $default_country, 'US' ); ?>>United States (+1)</option>
                    <option value="GB" <?php selected( $default_country, 'GB' ); ?>>United Kingdom (+44)</option>
                    <option value="AE" <?php selected( $default_country, 'AE' ); ?>>UAE (+971)</option>
                    <option value="AU" <?php selected( $default_country, 'AU' ); ?>>Australia (+61)</option>
                    <option value="CA" <?php selected( $default_country, 'CA' ); ?>>Canada (+1)</option>
                    <option value="SG" <?php selected( $default_country, 'SG' ); ?>>Singapore (+65)</option>
                    <option value="MY" <?php selected( $default_country, 'MY' ); ?>>Malaysia (+60)</option>
                    <option value="PK" <?php selected( $default_country, 'PK' ); ?>>Pakistan (+92)</option>
                    <option value="BD" <?php selected( $default_country, 'BD' ); ?>>Bangladesh (+880)</option>
                </select>
                <p class="description">Default country code for phone number formatting.</p>
            </td>
        </tr>
    </table>
    <?php submit_button( 'Save Configuration', 'primary', 'submit', false ); ?>
</form>

<div class="notice notice-info"><p><strong>Note:</strong> Order Status Automation is now managed from your ONBBITS account, so it has been removed from this plugin.</p></div>
