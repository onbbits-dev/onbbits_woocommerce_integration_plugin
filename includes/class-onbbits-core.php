<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ONBBITS_Core {
    public function __construct() {
        add_action( 'woocommerce_add_to_cart', array( $this, 'track_cart_activity' ), 20, 6 );
        add_action( 'woocommerce_cart_item_removed', array( $this, 'track_cart_change_from_session' ), 20, 2 );
        add_action( 'woocommerce_after_cart_item_quantity_update', array( $this, 'track_quantity_update' ), 20, 4 );
        add_action( 'woocommerce_cart_emptied', array( $this, 'delete_current_cart_record' ) );
        add_action( 'woocommerce_checkout_order_processed', array( $this, 'mark_ordered_cart' ), 20, 3 );
        add_action( 'woocommerce_thankyou', array( $this, 'mark_ordered_cart_by_order_id' ), 20 );
        add_action( ONBBITS_ABANDONED_CART_CRON_HOOK, array( $this, 'process_abandoned_carts' ) );
    }

    public function track_cart_activity() {
        $this->upsert_current_cart_record();
    }

    public function track_cart_change_from_session() {
        $this->upsert_current_cart_record();
    }

    public function track_quantity_update() {
        $this->upsert_current_cart_record();
    }

    private function upsert_current_cart_record() {
        if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->session ) {
            return;
        }

        $cart = WC()->cart->get_cart();
        if ( empty( $cart ) ) {
            $this->delete_current_cart_record();
            return;
        }

        $minutes = (int) get_option( ONBBITS_ABANDONED_CART_OPTION, 0 );
        if ( $minutes <= 0 ) {
            return;
        }

        $payload = $this->build_cart_payload();
        if ( empty( $payload['destination'] ) || empty( $payload['items'] ) ) {
            return;
        }

        global $wpdb;
        $table_name  = onbbits_get_abandoned_cart_table_name();
        $session_key = $this->get_session_key();
        if ( empty( $session_key ) ) {
            return;
        }

        $cart_hash    = $this->generate_cart_hash( $session_key );
        $local_now    = current_time( 'mysql' );
        $scheduled_at = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp', true ) + ( $minutes * MINUTE_IN_SECONDS ) );

        $data = array(
            'cart_hash'     => $cart_hash,
            'session_key'   => $session_key,
            'user_id'       => get_current_user_id(),
            'customer_name' => $payload['customerName'],
            'user_name'     => $payload['userName'],
            'destination'   => $payload['destination'],
            'items'         => wp_json_encode( $payload['items'] ),
            'status'        => 'active',
            'last_activity' => $local_now,
            'scheduled_at'  => $scheduled_at,
            'updated_at'    => $local_now,
        );

        $existing_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table_name} WHERE cart_hash = %s", $cart_hash ) );

        if ( $existing_id ) {
            $wpdb->update(
                $table_name,
                $data,
                array( 'id' => (int) $existing_id ),
                array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
                array( '%d' )
            );
        } else {
            $data['created_at'] = $local_now;
            $wpdb->insert(
                $table_name,
                $data,
                array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
            );
        }
    }

    private function build_cart_payload() {
        $items = array();
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            if ( empty( $cart_item['data'] ) || ! is_a( $cart_item['data'], 'WC_Product' ) ) {
                continue;
            }

            $product = $cart_item['data'];
            $items[] = array(
                'title' => $product->get_name(),
                'qty'   => (string) ( isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1 ),
            );
        }

        $customer_name = '';
        $destination   = '';
        $user_name     = '';

        if ( is_user_logged_in() ) {
            $user          = wp_get_current_user();
            $first_name    = get_user_meta( $user->ID, 'billing_first_name', true );
            $last_name     = get_user_meta( $user->ID, 'billing_last_name', true );
            $billing_phone = get_user_meta( $user->ID, 'billing_phone', true );
            $customer_name = trim( $first_name . ' ' . $last_name );
            $user_name     = $customer_name ? $customer_name : $user->display_name;
            $destination   = onbbits_format_phone( $billing_phone );
            if ( empty( $customer_name ) ) {
                $customer_name = $user->display_name;
            }
        }

        if ( empty( $customer_name ) && WC()->customer ) {
            $first_name    = WC()->customer->get_billing_first_name();
            $last_name     = WC()->customer->get_billing_last_name();
            $billing_phone = WC()->customer->get_billing_phone();
            $full_name     = trim( $first_name . ' ' . $last_name );
            if ( $full_name ) {
                $customer_name = $full_name;
                $user_name     = $full_name;
            }
            if ( empty( $destination ) ) {
                $destination = onbbits_format_phone( $billing_phone );
            }
        }

        if ( empty( $customer_name ) ) {
            $customer_name = 'Guest Customer';
        }
        if ( empty( $user_name ) ) {
            $user_name = $customer_name;
        }

        return array(
            'userName'     => $user_name,
            'destination'  => $destination,
            'customerName' => $customer_name,
            'items'        => $items,
        );
    }

    private function get_session_key() {
        if ( ! function_exists( 'WC' ) || ! WC()->session ) {
            return '';
        }

        if ( method_exists( WC()->session, 'get_customer_id' ) ) {
            return (string) WC()->session->get_customer_id();
        }

        $cookie = WC()->session->get_session_cookie();
        return isset( $cookie[0] ) ? (string) $cookie[0] : '';
    }

    private function generate_cart_hash( $session_key ) {
        return hash( 'sha256', wp_json_encode( array( 'session' => $session_key, 'site' => home_url() ) ) );
    }

    public function delete_current_cart_record() {
        global $wpdb;

        $session_key = $this->get_session_key();
        if ( empty( $session_key ) ) {
            return;
        }

        $table_name = onbbits_get_abandoned_cart_table_name();
        $cart_hash  = $this->generate_cart_hash( $session_key );
        $wpdb->delete( $table_name, array( 'cart_hash' => $cart_hash ), array( '%s' ) );
    }

    public function mark_ordered_cart() {
        $this->update_current_cart_status( 'ordered' );
    }

    public function mark_ordered_cart_by_order_id( $order_id ) {
        if ( $order_id ) {
            $this->update_current_cart_status( 'ordered' );
        }
    }

    private function update_current_cart_status( $status ) {
        global $wpdb;

        $session_key = $this->get_session_key();
        if ( empty( $session_key ) ) {
            return;
        }

        $table_name = onbbits_get_abandoned_cart_table_name();
        $cart_hash  = $this->generate_cart_hash( $session_key );
        $wpdb->update(
            $table_name,
            array(
                'status'     => sanitize_key( $status ),
                'updated_at' => current_time( 'mysql' ),
            ),
            array( 'cart_hash' => $cart_hash ),
            array( '%s', '%s' ),
            array( '%s' )
        );
    }

    public function process_abandoned_carts() {
        $minutes = (int) get_option( ONBBITS_ABANDONED_CART_OPTION, 0 );
        $enc     = get_option( ONBBITS_OPTION );
        $token   = $enc ? onbbits_decrypt( $enc ) : '';

        if ( $minutes <= 0 || empty( $token ) ) {
            return;
        }

        global $wpdb;
        $table_name = onbbits_get_abandoned_cart_table_name();
        $now_gmt    = current_time( 'mysql', true );
        $records    = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE status = %s AND scheduled_at <= %s ORDER BY id ASC LIMIT 20",
                'active',
                $now_gmt
            ),
            ARRAY_A
        );

        if ( empty( $records ) ) {
            return;
        }

        foreach ( $records as $record ) {
            $items = json_decode( $record['items'], true );
            if ( empty( $record['destination'] ) || empty( $items ) ) {
                $wpdb->update(
                    $table_name,
                    array(
                        'status'     => 'invalid',
                        'updated_at' => current_time( 'mysql' ),
                    ),
                    array( 'id' => (int) $record['id'] ),
                    array( '%s', '%s' ),
                    array( '%d' )
                );
                continue;
            }

            $body = array(
                'userName'     => $record['user_name'],
                'destination'  => $record['destination'],
                'customerName' => $record['customer_name'],
                'items'        => $items,
            );

            $response = wp_remote_post(
                ONBBITS_ABANDONED_CART_API_URL,
                array(
                    'timeout' => 20,
                    'headers' => array(
                        'Authorization' => 'Bearer ' . $token,
                        'Content-Type'  => 'application/json',
                        'Accept'        => 'application/json',
                    ),
                    'body' => wp_json_encode( $body ),
                )
            );

            if ( is_wp_error( $response ) ) {
                continue;
            }

            $status_code = (int) wp_remote_retrieve_response_code( $response );
            if ( $status_code >= 200 && $status_code < 300 ) {
                $wpdb->update(
                    $table_name,
                    array(
                        'status'     => 'sent',
                        'sent_at'    => current_time( 'mysql' ),
                        'updated_at' => current_time( 'mysql' ),
                    ),
                    array( 'id' => (int) $record['id'] ),
                    array( '%s', '%s', '%s' ),
                    array( '%d' )
                );
            }
        }
    }
}
