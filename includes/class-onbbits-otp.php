<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ONBBITS_OTP {

    public function __construct() {
        add_shortcode( 'onbbits_whatsapp_login', array( $this, 'render_login_form' ) );
        add_action( 'wp_ajax_onbbits_send_otp', array( $this, 'ajax_send_otp' ) );
        add_action( 'wp_ajax_nopriv_onbbits_send_otp', array( $this, 'ajax_send_otp' ) );
        add_action( 'wp_ajax_onbbits_verify_otp', array( $this, 'ajax_verify_otp' ) );
        add_action( 'wp_ajax_nopriv_onbbits_verify_otp', array( $this, 'ajax_verify_otp' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
    }

    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'onbbits-otp-style',
            ONBBITS_PLUGIN_URL . 'assets/css/otp-login.css',
            array(),
            ONBBITS_VERSION
        );

        wp_enqueue_script(
            'onbbits-otp-script',
            ONBBITS_PLUGIN_URL . 'assets/js/otp-login.js',
            array( 'jquery' ),
            ONBBITS_VERSION,
            true
        );

        wp_localize_script( 'onbbits-otp-script', 'onbbitsOTP', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'onbbits_otp_nonce' )
        ) );
    }

    public function render_login_form( $atts ) {
        $settings = get_option( ONBBITS_OTP_SETTINGS, array() );
        $enabled  = isset( $settings['enable'] ) ? $settings['enable'] : 'no';

        if ( $enabled !== 'yes' ) {
            return '<p>WhatsApp OTP Login is currently disabled.</p>';
        }

        if ( is_user_logged_in() ) {
        // Redirect back to the current shortcode page after logout
        $logout_redirect = home_url( '/login/' );
        return '<p>You are already logged in. <a href="' . esc_url( wp_logout_url( $logout_redirect ) ) . '">Logout</a></p>';
    }

        ob_start();
        ?>
        <div class="onbbits-otp-login-container">
            <div class="onbbits-otp-box">
                <h3>Login with WhatsApp OTP</h3>

                <div id="onbbits-otp-message" class="onbbits-message" style="display:none;"></div>

                <form id="onbbits-otp-form" class="onbbits-otp-form">
                    <div class="onbbits-form-group" id="phone-group">
                        <!--<label for="onbbits_phone">Mobile Number</label> -->
                        <input type="text"
                               id="onbbits_phone"
                               name="onbbits_phone"
                               class="onbbits-input"
                               placeholder="Enter mobile number (e.g., 9xxxxxxxxx)"
                               required>
                        <button type="button"
                                id="onbbits-send-otp"
                                class="onbbits-btn onbbits-btn-primary btn">
                            Send OTP
                        </button>
                    </div>

                    <div class="onbbits-form-group" id="otp-group" style="display:none;">
                        <label for="onbbits_otp">Enter OTP</label>
                        <input type="text"
                               id="onbbits_otp"
                               name="onbbits_otp"
                               class="onbbits-input"
                               placeholder="Enter 4-digit OTP"
                               maxlength="4"
                               pattern="[0-9]{4}">
                        <button type="submit"
                                id="onbbits-verify-otp"
                                class="onbbits-btn onbbits-btn-success btn">
                            VERIFY & LOGIN
                        </button>
                        <button type="button"
                                id="onbbits-resend-otp"
                                class="onbbits-btn onbbits-btn-secondary btn"
                                style="margin-top: 10px;">
                            Resend OTP
                        </button>
                    </div>

                    <div class="onbbits-loading" id="onbbits-loading" style="display:none;">
                        <div class="onbbits-spinner"></div>
                        <span>Please wait...</span>
                    </div>
                </form>

                <p class="onbbits-footer-text">
                    Secure login powered by <a href="https://onbbits.io/" target="_blank"><strong>ONBBITS</strong></a>
                </p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function ajax_send_otp() {
        check_ajax_referer( 'onbbits_otp_nonce', 'nonce' );

        $phone = isset( $_POST['phone'] ) ? sanitize_text_field( $_POST['phone'] ) : '';

        if ( empty( $phone ) ) {
            wp_send_json_error( 'Please enter mobile number' );
            return;
        }

        $settings = get_option( ONBBITS_OTP_SETTINGS, array() );
        $enabled  = isset( $settings['enable'] ) ? $settings['enable'] : 'no';

        if ( $enabled !== 'yes' ) {
            wp_send_json_error( 'OTP login is disabled' );
            return;
        }

        $template = isset( $settings['template'] ) ? $settings['template'] : '';
        if ( empty( $template ) ) {
            wp_send_json_error( 'OTP template not configured' );
            return;
        }

        $otp = sprintf( '%04d', wp_rand( 1000, 9999 ) );

        $formatted_phone = onbbits_format_phone( $phone );
        if ( empty( $formatted_phone ) ) {
            wp_send_json_error( 'Invalid phone number format' );
            return;
        }

        $session_id  = md5( $formatted_phone );
        $session_key = 'onbbits_otp_' . $session_id;
        $expiry      = isset( $settings['otp_expiry'] ) ? intval( $settings['otp_expiry'] ) : 300;

        set_transient(
            $session_key,
            array(
                'otp'      => $otp,
                'phone'    => $formatted_phone,
                'attempts' => 0,
            ),
            $expiry
        );

        $sent = $this->send_otp_via_whatsapp( $formatted_phone, $otp, $template );

        if ( $sent ) {
            wp_send_json_success(
                array(
                    'message' => 'OTP sent successfully to ' . esc_html( $phone ),
                    'session' => $session_id,
                )
            );
        } else {
            wp_send_json_error( 'Failed to send OTP. Please try again.' );
        }
    }

    public function ajax_verify_otp() {
        check_ajax_referer( 'onbbits_otp_nonce', 'nonce' );

        $otp     = isset( $_POST['otp'] ) ? sanitize_text_field( $_POST['otp'] ) : '';
        $session = isset( $_POST['session'] ) ? sanitize_text_field( $_POST['session'] ) : '';

        if ( empty( $otp ) || empty( $session ) ) {
            wp_send_json_error( 'Invalid request' );
            return;
        }

        $session_key = 'onbbits_otp_' . $session;
        $stored_data = get_transient( $session_key );

        if ( ! $stored_data ) {
            wp_send_json_error( 'OTP expired. Please request a new one.' );
            return;
        }

        if ( $stored_data['attempts'] >= 3 ) {
            delete_transient( $session_key );
            wp_send_json_error( 'Maximum attempts exceeded. Please request a new OTP.' );
            return;
        }

        if ( $otp !== $stored_data['otp'] ) {
            $stored_data['attempts']++;
            // keep same expiry (300 is fine here, or you can reuse settings)
            set_transient( $session_key, $stored_data, 300 );

            $remaining = 3 - $stored_data['attempts'];
            wp_send_json_error( 'Invalid OTP. ' . $remaining . ' attempts remaining.' );
            return;
        }

        delete_transient( $session_key );

        $user = $this->get_or_create_user_by_phone( $stored_data['phone'] );

        if ( is_wp_error( $user ) ) {
            wp_send_json_error( $user->get_error_message() );
            return;
        }

        wp_set_auth_cookie( $user->ID, true );
        wp_set_current_user( $user->ID );
        do_action( 'wp_login', $user->user_login, $user );

        wp_send_json_success(
            array(
                'message'  => 'Login successful! Redirecting...',
                'redirect' => admin_url(),
            )
        );
    }

    /**
     * UPDATED to match latest ONBBITS send-template JSON
     * (body + button component, like your cURL example).
     */
    private function send_otp_via_whatsapp( $phone, $otp, $template ) {

        $enc   = get_option( ONBBITS_OPTION );
        $token = $enc ? onbbits_decrypt( $enc ) : '';

        if ( empty( $token ) ) {
            error_log( 'ONBBITS OTP Error: API key not configured' );
            return false;
        }

        // Build components as per latest API example
        $components = array(
            array(
                'type'       => 'body',
                'parameters' => array(
                    array(
                        'type' => 'text',
                        'text' => $otp, // body text param (e.g. "123456")
                    ),
                ),
            ),
            array(
                'type'      => 'button',
                'sub_type'  => 'url',
                'index'     => 0,
                'parameters'=> array(
                    array(
                        'type' => 'text',
                        // you can send same OTP or another code – here we reuse OTP
                        'text' => $otp,
                    ),
                ),
            ),
        );

        $payload = array(
            'name'              => get_bloginfo( 'name' ),
            'number'            => $phone,          
            'template_name'     => $template,       // e.g. "authentication_code_copy_code_button"
            'template_language' => 'en_US',
            'components'        => $components,
        );

        $response = wp_remote_post(
            'https://api.onbbits.io/v1/send-template',
            array(
                'headers' => array(
                    'token'        => $token,
                    'Content-Type' => 'application/json',
                ),
                'body'    => wp_json_encode( $payload ),
                'timeout' => 30,
            )
        );
        
        if ( is_wp_error( $response ) ) {
            error_log( 'ONBBITS OTP Error: ' . $response->get_error_message() );
            return false;
        }

        $status = wp_remote_retrieve_response_code( $response );
        $body   = wp_remote_retrieve_body( $response );

        // Accept 200 or 201 as success; log anything else
        if ( $status !== 200 && $status !== 201 ) {
            error_log( 'ONBBITS OTP Error: HTTP ' . $status . ' - ' . $body );
            return false;
        }

        // Optional: if API returns JSON with a success flag
        $decoded = json_decode( $body, true );
        if ( json_last_error() === JSON_ERROR_NONE && isset( $decoded['success'] ) && ! $decoded['success'] ) {
            error_log( 'ONBBITS OTP Error: API response indicates failure - ' . $body );
            return false;
        }

        return true;
    }

    private function get_or_create_user_by_phone( $phone ) {
        global $wpdb;

        $user = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'onbbits_phone' AND meta_value = %s",
                $phone
            )
        );

        if ( $user ) {
            // Update WooCommerce billing phone as well
            update_user_meta( $user->user_id, 'onbbits_phone', $phone );
            update_user_meta( $user->user_id, 'billing_phone', $phone );

            return get_user_by( 'id', $user->user_id );
        }

        $username = 'user_' . $phone;
        $email    = $phone . '@thebuzzbrew.local';
        $password = wp_generate_password( 16, true, true );

        $user_id = wp_create_user( $username, $password, $email );

        if ( is_wp_error( $user_id ) ) {
            return $user_id;
        }

        update_user_meta( $user_id, 'onbbits_phone', $phone );
        update_user_meta( $user_id, 'billing_phone', $phone );
        update_user_meta( $user_id, 'first_name', 'WhatsApp' );
        update_user_meta( $user_id, 'last_name', 'User' );

        return get_user_by( 'id', $user_id );
    }
}
