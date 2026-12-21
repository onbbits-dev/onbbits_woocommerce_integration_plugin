<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$tab_url = admin_url( 'admin.php?page=onbbits-wp&tab=' );
?>
<div class="wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?> <span style="font-size:14px;color:#666;">v<?php echo esc_html( ONBBITS_VERSION ); ?></span></h1>

    <?php if ( empty( $stored ) ) : ?>
        <div class="notice notice-warning"><p><strong>Important:</strong> Please enter your ONBBITS API key below.</p></div>
    <?php endif; ?>

    <h2 class="nav-tab-wrapper">
        <a href="<?php echo esc_url( $tab_url . 'woocommerce' ); ?>" class="nav-tab <?php echo 'woocommerce' === $active_tab ? 'nav-tab-active' : ''; ?>">WooCommerce WhatsApp Automation</a>
        <a href="<?php echo esc_url( $tab_url . 'otp' ); ?>" class="nav-tab <?php echo 'otp' === $active_tab ? 'nav-tab-active' : ''; ?>">Login through WhatsApp OTP</a>
        <a href="<?php echo esc_url( $tab_url . 'abandoned-cart' ); ?>" class="nav-tab <?php echo 'abandoned-cart' === $active_tab ? 'nav-tab-active' : ''; ?>">Abandoned Cart</a>
    </h2>

    <?php if ( 'woocommerce' === $active_tab ) : ?>
        <?php include ONBBITS_PLUGIN_DIR . 'includes/views/tab-woocommerce.php'; ?>
    <?php elseif ( 'otp' === $active_tab ) : ?>
        <?php include ONBBITS_PLUGIN_DIR . 'includes/views/tab-otp-login.php'; ?>
    <?php elseif ( 'abandoned-cart' === $active_tab ) : ?>
        <?php include ONBBITS_PLUGIN_DIR . 'includes/views/tab-abandoned-cart.php'; ?>
    <?php endif; ?>
</div>
