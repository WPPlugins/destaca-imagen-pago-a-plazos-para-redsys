<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_email_header', $email_heading, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */ ?>

<p><?php /* translators: %s/%d: valor dinámico */ printf( esc_html__( 'Un pago aplazado del pedido #%1$s de %2$s se ha procesado correctamente. El pedido es como se muestra a continuación:', 'destaca-imagen-pago-a-plazos-para-redsys' ), esc_html( $order->get_order_number() ), esc_html( $order->get_formatted_billing_full_name() ) ); ?></p>
<p><?php /* translators: %s/%d: valor dinámico */ printf( esc_html__( 'Pago nº%1$s - %2$s', 'destaca-imagen-pago-a-plazos-para-redsys' ), esc_html( $iteration ), wp_kses_post( wc_price( $payment ) ) ); ?></p>

<?php
do_action( 'rwsp_email_payments_table', $order );
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */

do_action( 'woocommerce_email_footer', $email ); /* phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook propio de WooCommerce */