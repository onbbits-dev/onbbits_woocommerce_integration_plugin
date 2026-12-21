<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function onbbits_encrypt( $value ) {
    if ( empty( $value ) ) {
        return '';
    }

    $key    = wp_salt( 'auth' );
    $cipher = 'AES-256-CBC';
    $iv     = substr( hash( 'sha256', $key ), 0, 16 );
    $raw    = openssl_encrypt( $value, $cipher, $key, 0, $iv );

    return $raw ? base64_encode( $raw ) : '';
}

function onbbits_decrypt( $value ) {
    if ( empty( $value ) ) {
        return '';
    }

    $key     = wp_salt( 'auth' );
    $cipher  = 'AES-256-CBC';
    $iv      = substr( hash( 'sha256', $key ), 0, 16 );
    $decoded = base64_decode( $value, true );

    if ( false === $decoded ) {
        return '';
    }

    $plain = openssl_decrypt( $decoded, $cipher, $key, 0, $iv );
    return false === $plain ? '' : $plain;
}

function onbbits_real_to_safe_status( $status ) {
    return sanitize_key( str_replace( 'wc-', '', (string) $status ) );
}

function onbbits_safe_to_real_status( $status ) {
    $status = sanitize_key( $status );
    return 'on-hold' === $status ? 'on-hold' : str_replace( '_', '-', $status );
}

function onbbits_format_phone( $phone ) {
    $phone   = preg_replace( '/\D+/', '', (string) $phone );
    $country = get_option( 'onbbits_default_country', 'IN' );

    if ( empty( $phone ) ) {
        return '';
    }

    $prefixes = array(
        'IN' => '91',
        'US' => '1',
        'GB' => '44',
        'AE' => '971',
        'AU' => '61',
        'CA' => '1',
        'SG' => '65',
        'MY' => '60',
        'PK' => '92',
        'BD' => '880',
    );

    $prefix = isset( $prefixes[ $country ] ) ? $prefixes[ $country ] : '91';

    if ( 0 === strpos( $phone, $prefix ) ) {
        return $phone;
    }

    if ( 10 === strlen( $phone ) ) {
        return $prefix . $phone;
    }

    return $phone;
}

function onbbits_get_abandoned_cart_table_name() {
    global $wpdb;
    return $wpdb->prefix . 'onbbits_abandoned_carts';
}

function onbbits_maybe_create_abandoned_cart_table() {
    global $wpdb;

    $installed = get_option( ONBBITS_ABANDONED_CART_TABLE_VERSION_KEY );
    if ( ONBBITS_ABANDONED_CART_TABLE_VERSION === $installed ) {
        return;
    }

    $table_name      = onbbits_get_abandoned_cart_table_name();
    $charset_collate = $wpdb->get_charset_collate();

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $sql = "CREATE TABLE {$table_name} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        cart_hash varchar(64) NOT NULL,
        session_key varchar(191) NOT NULL,
        user_id bigint(20) unsigned NOT NULL DEFAULT 0,
        customer_name varchar(191) NOT NULL DEFAULT '',
        user_name varchar(191) NOT NULL DEFAULT '',
        destination varchar(32) NOT NULL DEFAULT '',
        items longtext NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'active',
        last_activity datetime NOT NULL,
        scheduled_at datetime NOT NULL,
        sent_at datetime NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY cart_hash (cart_hash),
        KEY status_scheduled_at (status, scheduled_at)
    ) {$charset_collate};";

    dbDelta( $sql );
    update_option( ONBBITS_ABANDONED_CART_TABLE_VERSION_KEY, ONBBITS_ABANDONED_CART_TABLE_VERSION );
}
