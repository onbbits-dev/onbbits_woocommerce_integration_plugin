<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ONBBITS_Admin {
    public function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_ajax_onbbits_get_templates', array( $this, 'ajax_get_templates' ) );
        add_action( 'wp_ajax_onbbits_save_settings', array( $this, 'ajax_save_settings' ) );
        add_action( 'wp_ajax_onbbits_save_otp_settings', array( $this, 'ajax_save_otp_settings' ) );
        add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
    }

    public function add_admin_menu() {
        add_menu_page(
            'ONBBITS WP',
            'ONBBITS WP',
            'manage_options',
            'onbbits-wp',
            array( $this, 'render_settings_page' ),
            ONBBITS_PLUGIN_URL . 'assets/images/icon.png',
            25
        );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( 'toplevel_page_onbbits-wp' !== $hook ) {
            return;
        }

        wp_enqueue_style( 'onbbits-admin-style', ONBBITS_PLUGIN_URL . 'assets/css/admin-style.css', array(), ONBBITS_VERSION );
        wp_enqueue_script( 'onbbits-admin-script', ONBBITS_PLUGIN_URL . 'assets/js/admin-script.js', array( 'jquery', 'underscore' ), ONBBITS_VERSION, true );
        wp_localize_script( 'onbbits-admin-script', 'onbbitsAdmin', array(
            'nonce' => wp_create_nonce( 'onbbits_ajax_nonce' ),
        ) );
    }

    public function ajax_get_templates() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'onbbits_ajax_nonce' ) ) {
            wp_send_json_error( 'Security check failed' );
        }

        $enc   = get_option( ONBBITS_OPTION );
        $token = $enc ? onbbits_decrypt( $enc ) : '';

        if ( empty( $token ) ) {
            wp_send_json_error( 'Please configure your API key first' );
        }

        $response = wp_remote_get(
            'https://api.onbbits.io/v1/get-templates',
            array(
                'headers' => array(
                    'token'        => $token,
                    'Content-Type' => 'text/plain',
                ),
                'timeout' => 30,
            )
        );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error( 'API connection failed: ' . $response->get_error_message() );
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $status_code ) {
            wp_send_json_error( 'API error (Status: ' . $status_code . ')' );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( JSON_ERROR_NONE !== json_last_error() ) {
            wp_send_json_error( 'Invalid JSON response' );
        }

        if ( ! isset( $data['data'] ) || ! is_array( $data['data'] ) ) {
            wp_send_json_error( 'No templates found. Create templates in ONBBITS dashboard.' );
        }

        $formatted_templates = array();
        foreach ( $data['data'] as $template ) {
            if ( ! is_array( $template ) ) {
                continue;
            }

            $name      = isset( $template['name'] ) ? $template['name'] : 'Unnamed';
            $body_text = '';

            if ( isset( $template['body'] ) ) {
                if ( is_string( $template['body'] ) ) {
                    $body_text = $template['body'];
                } elseif ( is_array( $template['body'] ) && isset( $template['body']['text'] ) ) {
                    $body_text = $template['body']['text'];
                }
            }

            $formatted_templates[] = array(
                'name' => $name,
                'body' => $body_text,
            );
        }

        wp_send_json_success( $formatted_templates );
    }

    public function ajax_save_settings() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'onbbits_ajax_nonce' ) ) {
            wp_send_json_error( 'Security check failed' );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $status  = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : '';
        $enabled = isset( $_POST['enabled'] ) ? sanitize_text_field( $_POST['enabled'] ) : 'no';
        $template = isset( $_POST['template'] ) ? sanitize_text_field( $_POST['template'] ) : '';
        $mapping = isset( $_POST['mapping'] ) && is_array( $_POST['mapping'] ) ? $_POST['mapping'] : array();

        if ( empty( $status ) ) {
            wp_send_json_error( 'Invalid status' );
        }

        $clean_mapping = array();
        foreach ( $mapping as $key => $value ) {
            $clean_mapping[ sanitize_text_field( $key ) ] = sanitize_text_field( $value );
        }

        $settings = get_option( ONBBITS_SETTINGS, array() );
        $settings[ $status ] = array(
            'enable'   => $enabled,
            'template' => $template,
            'mapping'  => $clean_mapping,
        );

        update_option( ONBBITS_SETTINGS, $settings );
        wp_send_json_success( 'Settings saved!' );
    }

    public function ajax_save_otp_settings() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'onbbits_ajax_nonce' ) ) {
            wp_send_json_error( 'Security check failed' );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $enabled  = isset( $_POST['enabled'] ) ? sanitize_text_field( $_POST['enabled'] ) : 'no';
        $template = isset( $_POST['template'] ) ? sanitize_text_field( $_POST['template'] ) : '';

        update_option( ONBBITS_OTP_SETTINGS, array(
            'enable'     => $enabled,
            'template'   => $template,
            'otp_expiry' => 300,
        ) );

        wp_send_json_success( 'OTP settings saved!' );
    }

    public function register_rest_routes() {
        register_rest_route(
            'onbbits/v1',
            '/abandoned-cart-minutes',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'get_abandoned_cart_minutes' ),
                'permission_callback' => '__return_true',
            )
        );
    }

    public function get_abandoned_cart_minutes() {
        return rest_ensure_response(
            array(
                'minutes'     => (int) get_option( ONBBITS_ABANDONED_CART_OPTION, 0 ),
                'setting_key' => ONBBITS_ABANDONED_CART_OPTION,
            )
        );
    }

    public function render_settings_page() {
        if ( isset( $_POST['onbbits_key'] ) && current_user_can( 'manage_options' ) ) {
            check_admin_referer( 'onbbits_save_key' );
            $key = sanitize_text_field( wp_unslash( $_POST['onbbits_key'] ) );
            if ( '********' !== $key && ! empty( $key ) ) {
                update_option( ONBBITS_OPTION, onbbits_encrypt( $key ) );
                echo '<div class="updated"><p><strong>Success!</strong> API Key saved.</p></div>';
            }
        }

        if ( isset( $_POST['onbbits_country'] ) && current_user_can( 'manage_options' ) ) {
            check_admin_referer( 'onbbits_save_key' );
            $country = sanitize_text_field( wp_unslash( $_POST['onbbits_country'] ) );
            update_option( 'onbbits_default_country', $country );
            echo '<div class="updated"><p><strong>Success!</strong> Default country saved.</p></div>';
        }

        if ( isset( $_POST['onbbits_abandoned_cart_minutes'] ) && current_user_can( 'manage_options' ) ) {
            check_admin_referer( 'onbbits_save_abandoned_cart' );
            $minutes = absint( wp_unslash( $_POST['onbbits_abandoned_cart_minutes'] ) );
            update_option( ONBBITS_ABANDONED_CART_OPTION, $minutes );
            onbbits_maybe_create_abandoned_cart_table();
            echo '<div class="updated"><p><strong>Success!</strong> Abandoned cart settings saved.</p></div>';
        }

        $stored          = get_option( ONBBITS_OPTION );
        $mask            = ! empty( $stored ) ? '********' : '';
        $default_country = get_option( 'onbbits_default_country', 'IN' );
        $otp_settings    = get_option( ONBBITS_OTP_SETTINGS, array() );
        $active_tab      = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'woocommerce';
        $abandoned_cart_minutes = (int) get_option( ONBBITS_ABANDONED_CART_OPTION, 0 );
        $abandoned_cart_api_url = rest_url( 'onbbits/v1/abandoned-cart-minutes' );
        $woocommerce_rest_keys_url = admin_url( 'admin.php?page=wc-settings&tab=advanced&section=keys' );

        include ONBBITS_PLUGIN_DIR . 'includes/views/admin-settings.php';
    }
}
