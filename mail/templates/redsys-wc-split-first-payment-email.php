<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_email_header', $email_heading, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */ ?>

<p><?php /* translators: %s/%d: valor dinámico */ printf( esc_html__( 'Hola %s,', 'destaca-imagen-pago-a-plazos-para-redsys' ), esc_html( $order->get_billing_first_name() ) ); ?></p>
<p><?php esc_html_e( 'Hemos recibido tu pedido.', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></p>

<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */
do_action( 'rwsp_first_email_after_order_table', $order );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */

do_action( 'woocommerce_email_footer', $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */