<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div style="background:#fff;padding:20px;border:1px solid #ccc;margin-top:20px;margin-bottom:30px;">
    <h2>WooCommerce Rest API</h2>
    <p>Generate WooCommerce REST API keys from the WooCommerce settings page using the link below.</p>
    <p><a class="button button-primary" href="<?php echo esc_url( $woocommerce_rest_keys_url ); ?>">Open REST API Keys Page</a></p>
    <p><code><?php echo esc_html( $woocommerce_rest_keys_url ); ?></code></p>
</div>

<div style="background:#fff;padding:20px;border:1px solid #ccc;margin-top:0;margin-bottom:30px;">
    <h2>Abandoned Cart</h2>
    <p>Set the number of minutes after which ONBBITS should trigger the abandoned cart API. The same saved private API key from the WooCommerce WhatsApp Automation tab is reused as the bearer token for this API call.</p>
    <form method="post">
        <?php wp_nonce_field( 'onbbits_save_abandoned_cart' ); ?>
        <table class="form-table">
            <tr>
                <th><label for="onbbits_abandoned_cart_minutes">Minutes</label></th>
                <td>
                    <input type="number" id="onbbits_abandoned_cart_minutes" name="onbbits_abandoned_cart_minutes" value="<?php echo esc_attr( $abandoned_cart_minutes ); ?>" class="small-text" min="0" step="1" inputmode="numeric" pattern="[0-9]*">
                    <p class="description">Digits only, for example: 15</p>
                </td>
            </tr>
        </table>
        <?php submit_button( 'Save Abandoned Cart Settings', 'primary', 'submit', false ); ?>
    </form>
</div>
