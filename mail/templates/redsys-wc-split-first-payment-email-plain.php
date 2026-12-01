<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

/* translators: %s/%d: valor dinámico */
echo sprintf( esc_html__( 'Hola %s,', 'destaca-imagen-pago-a-plazos-para-redsys' ), esc_html( $order->get_billing_first_name() ) ) . "\n\n";
echo esc_html__( 'Hemos recibido tu pedido.', 'destaca-imagen-pago-a-plazos-para-redsys' ) . "\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */
do_action( 'rwsp_first_email_after_order_table', $order );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */

do_action( 'woocommerce_email_footer', $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */