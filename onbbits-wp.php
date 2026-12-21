<?php
/**
 * Plugin Name: ONBBITS WP
 * Plugin URI: https://onbbits.io
 * Description: Transform your store into a social chat sales engine.
 * Version: 2.1
 * Text Domain: onbbits-integration
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * WC requires at least: 3.0
 * WC tested up to: 8.5
 * License: GPL v2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'ONBBITS_VERSION', '2.1' );
define( 'ONBBITS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ONBBITS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ONBBITS_OPTION', 'onbbits_private_key_enc' );
define( 'ONBBITS_SETTINGS', 'onbbits_wc_dynamic_settings' );
define( 'ONBBITS_OTP_SETTINGS', 'onbbits_otp_settings' );
define( 'ONBBITS_ABANDONED_CART_OPTION', 'onbbits_abandoned_cart_minutes' );
define( 'ONBBITS_ABANDONED_CART_TABLE_VERSION_KEY', 'onbbits_abandoned_cart_table_version' );
define( 'ONBBITS_ABANDONED_CART_TABLE_VERSION', '1.0.0' );
define( 'ONBBITS_ABANDONED_CART_API_URL', 'https://api.onbbits.io/integrations/commerce/abandoned-cart' );
define( 'ONBBITS_ABANDONED_CART_CRON_HOOK', 'onbbits_process_abandoned_carts' );

require_once ONBBITS_PLUGIN_DIR . 'includes/functions.php';
require_once ONBBITS_PLUGIN_DIR . 'includes/class-onbbits-admin.php';
require_once ONBBITS_PLUGIN_DIR . 'includes/class-onbbits-core.php';
require_once ONBBITS_PLUGIN_DIR . 'includes/class-onbbits-otp.php';

class ONBBITS_WP {
    private static $instance = null;
    public $admin;
    public $core;
    public $otp;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'plugins_loaded', array( $this, 'init' ) );
        add_action( 'before_woocommerce_init', array( $this, 'declare_wc_compatibility' ) );
        add_filter( 'cron_schedules', array( $this, 'register_minute_schedule' ) );
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
    }

    public function declare_wc_compatibility() {
        if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        }
    }

    public function init() {
        $this->admin = new ONBBITS_Admin();
        $this->otp   = new ONBBITS_OTP();

        if ( class_exists( 'WooCommerce' ) ) {
            $this->core = new ONBBITS_Core();
        }

        load_plugin_textdomain( 'onbbits-wp', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    }

    public function register_minute_schedule( $schedules ) {
        if ( ! isset( $schedules['minute'] ) ) {
            $schedules['minute'] = array(
                'interval' => MINUTE_IN_SECONDS,
                'display'  => __( 'Every Minute', 'onbbits-integration' ),
            );
        }
        return $schedules;
    }

    public function activate() {
        if ( ! get_option( ONBBITS_SETTINGS ) ) {
            update_option( ONBBITS_SETTINGS, array() );
        }

        if ( ! get_option( 'onbbits_default_country' ) ) {
            update_option( 'onbbits_default_country', 'IN' );
        }

        if ( ! get_option( ONBBITS_OTP_SETTINGS ) ) {
            update_option( ONBBITS_OTP_SETTINGS, array(
                'enable'     => 'no',
                'template'   => '',
                'otp_expiry' => 300,
            ) );
        }

        if ( false === get_option( ONBBITS_ABANDONED_CART_OPTION, false ) ) {
            update_option( ONBBITS_ABANDONED_CART_OPTION, 0 );
        }

        onbbits_maybe_create_abandoned_cart_table();

        if ( ! wp_next_scheduled( ONBBITS_ABANDONED_CART_CRON_HOOK ) ) {
            wp_schedule_event( time() + 60, 'minute', ONBBITS_ABANDONED_CART_CRON_HOOK );
        }

        flush_rewrite_rules();
    }

    public function deactivate() {
        $timestamp = wp_next_scheduled( ONBBITS_ABANDONED_CART_CRON_HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, ONBBITS_ABANDONED_CART_CRON_HOOK );
        }

        flush_rewrite_rules();
    }
}

function onbbits_wp() {
    return ONBBITS_WP::get_instance();
}

onbbits_wp();
