<?php
/*
 * Plugin Name: Destaca Imagen Pago a Plazos para Redsys
 * Plugin URI: https://shop.destacaimagen.com/producto/plugin-redsys-woocommerce/
 * Requires Plugins: woocommerce
 * Requires PHP: 8.1
 * Description: Pagos fraccionados, cobros anticipados y calendario de pagos con Redsys. El plugin para WooCommerce que te da el control total sin intermediarios financieros.
 * Author: Destaca Imagen
 * Author URI: https://shop.destacaimagen.com
 * Version: 1.0.0
 * WC requires at least: 3.0.0
 * Text Domain: destaca-imagen-pago-a-plazos-para-redsys
 * Domain Path: /languages/
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 */

defined('ABSPATH') || exit;

define('RWSP_PATH', plugin_dir_path(__FILE__));
define('RWSP_URL', plugins_url('', __FILE__));
define('RWSP_VERSION', '1.0.0');
define('RWSP_IS_PRO', false); // false en la versión Free (lo cambia build-free.sh)


/**
 * Plugin load
 */
function rwsp_plugins_loaded()
{
	if (!class_exists('WC_Payment_Gateway'))
		return;

	add_action('before_woocommerce_init', function () {
		if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
		}
	});


	if (class_exists('Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')) {
		require_once RWSP_PATH . '/blocks/includes/blocks/class-redsys-wc-split-payment-gateway-blocks.php';
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			function (Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry) {
				$payment_method_registry->register(new Redsys_WC_Split_Payment_Gateway_Blocks());
			}
		);
	}


	require_once(__DIR__ . '/vendor/autoload.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-gateway.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-product.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-splitter.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-order.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-payment-method.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-payment.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-email.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-tools.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-psd2.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-logger.php');
	include_once(RWSP_PATH . 'includes/class-redsys-wc-split-payment-diagnostic.php');
	new Redsys_WC_Split_Payment_Diagnostic();


	rwsp_hooks();
}
add_action('plugins_loaded', 'rwsp_plugins_loaded', 5);

/**
 * Inicializa los hooks
 */
function rwsp_hooks()
{
	add_filter('woocommerce_payment_gateways', 'rwsp_add_payment_gateways');
	add_filter('wp_enqueue_scripts', 'rwsp_front_resources');
	if (is_admin()) {
		add_filter('admin_enqueue_scripts', 'rwsp_admin_resources');
	}
}

function RWCSP_Tools() // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- RWCSP_ es el prefijo único del plugin
{
	return Redsys_WC_Split_Payment_Tools::instance();
}

/**
 * Add the gateway to woocommerce
 */
function rwsp_add_payment_gateways($gateways)
{
	$gateways[] = 'Redsys_WC_Split_Payment_Gateway';

	return $gateways;
}

/**
 * Recursos del administrador
 */
function rwsp_admin_resources($page)
{
	wp_enqueue_style('rwsp-jquery-modal-styles', RWSP_URL . '/css/jquery.modal.min.css', array(), "0.9.2");
	wp_enqueue_style('red-woo-split-payment-admin-styles', RWSP_URL . '/css/admin.css', array(), RWSP_VERSION);
	wp_enqueue_script('rwsp-jquery-validate', RWSP_URL . '/js/jquery.validate.min.js', array("jquery"), "1.22.1", true);
	wp_enqueue_script('rwsp-toastr', RWSP_URL . '/js/toastr.min.js', array("jquery"), "2.1.3", true);
	wp_enqueue_script('rwsp-jquery-modal', RWSP_URL . '/js/jquery.modal.min.js', array("jquery"), "0.9.2", true);
}

/**
 * Recursos del front
 */
function rwsp_front_resources()
{
	wp_enqueue_script('rwsp-functions', RWSP_URL . '/js/functions.js', array("jquery"), RWSP_VERSION, true);
	wp_enqueue_style('red-woo-split-payment-styles', RWSP_URL . '/css/styles.css', array(), RWSP_VERSION);

	//Ajax carrito de bloques
	if (class_exists('Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils')) {
		if (Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils::is_cart_block_default() && is_cart()) {
			wp_enqueue_script('rwsp-ajax-cart-block-schedule', RWSP_URL . '/js/ajax-cart-block-schedule.js', ['jquery'], RWSP_VERSION, true);

			wp_localize_script('rwsp-ajax-cart-block-schedule', 'rwspAjaxCartBlockAjax', [
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('rwsp_cart_block_nonce'),
			]);
		}
	}
}