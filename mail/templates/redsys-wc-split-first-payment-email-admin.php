<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_email_header', $email_heading, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */ ?>

<p><?php printf( esc_html__( 'Un nuevo pedido con pagos aplazados se ha procesado correctamente. El pedido es como se muestra a continuación:', 'destaca-imagen-pago-a-plazos-para-redsys' ), esc_html( $order->get_order_number() ), esc_html( $order->get_formatted_billing_full_name() ) ); ?></p>

<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */
do_action( 'rwsp_first_email_after_order_table', $order );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */

do_action( 'woocommerce_email_footer', $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */