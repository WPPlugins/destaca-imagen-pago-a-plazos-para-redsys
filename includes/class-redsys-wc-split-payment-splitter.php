<?php

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Clase que contiene todas las funciones relativas a la generación del calendario de pagos
 */
class Redsys_WC_Split_Payment_Splitter
{
	private static $instance = null;

	/**
	 * Instancia única: cada "new" registraría de nuevo todos los hooks.
	 */
	public static function instance()
	{
		return self::$instance ??= new self();
	}

	private function __construct()
	{
		$this->init();
	}

	/**
	 * Inicialización de hooks
	 */
	function init()
	{
		add_action('rwsp_save_new_order_schedule', array($this, 'save_order_schedule'), 20, 1);
		add_action('woocommerce_after_cart_item_name', array($this, 'cart_product_schedule'), 20, 2);
		add_action('woocommerce_cart_totals_after_order_total', array($this, 'cart_totals'), 20);
		add_action('woocommerce_review_order_after_order_total', array($this, 'cart_totals'), 20);
		add_action('woocommerce_order_details_after_order_table', array($this, 'order_totals'), 20, 1);
		add_action('woocommerce_before_add_to_cart_form', array($this, 'product_schedule'), 20, 1);
		add_filter('woocommerce_available_variation', array($this, 'variation_schedule'));
		add_filter('render_block', array($this, 'add_woocommerce_block_actions'), 9999, 2);
		add_action('rwsp_before_woocommerce/proceed-to-checkout-block', array($this, 'cart_block_totals'), 20);
		add_action('rwsp_after_woocommerce/checkout-order-summary-block', array($this, 'cart_block_totals'), 20);
		add_action('wp_ajax_rwsp_get_cart_schedules', array($this, 'cart_item_block_schedule'));
		add_action('wp_ajax_nopriv_rwsp_get_cart_schedules', array($this, 'cart_item_block_schedule'));
		add_action('wp_ajax_rwsp_get_cart_global_schedule', array($this, 'cart_global_block_schedule'));
		add_action('wp_ajax_nopriv_rwsp_get_cart_global_schedule', array($this, 'cart_global_block_schedule'));
	}

	private function get_product_schedule($product)
	{
		$split_data = $this->get_product_split_payment_data($product->get_id());
		$content = '';
		if ($split_data) {

			if ('installment' == $split_data) {
				$product_schedule = $this->get_installment_split_date(
					get_post_meta($product->get_id(), '_rwsp_installments_total', true),
					get_post_meta($product->get_id(), '_rwsp_installments_time', true),
					get_post_meta($product->get_id(), '_rwsp_installments_period', true),
					$product->get_price()
				);
			}

			$content .= sprintf('<div class="rwsp-product-calendar"><p class="rwsp-cart-schedule">%1$s</p><ul class="rwsp-cart-schedule-list">', __('Calendario de pagos', "destaca-imagen-pago-a-plazos-para-redsys"));
			foreach ($product_schedule as $datetime => $payment) {
				if ($datetime == 0)
					$content .= sprintf('<li><span>%1$s</span>: %2$s</li>', __('Ahora', "destaca-imagen-pago-a-plazos-para-redsys"), wc_price($payment['total']));
				else if ($datetime == '9999999999') {
					$note = get_post_meta($product->get_id(), '_rwsp_deposit_manual_warning', true);
					$content .= sprintf('<li><span>%1$s</span>: %2$s<br><i>%3$s</i></li>', __('Pago final', "destaca-imagen-pago-a-plazos-para-redsys"), wc_price($payment['total']), $note);
				} else
					$content .= sprintf('<li><span>%1$s</span>: %2$s</li>', RWCSP_Tools()->format_date($payment['date_str']), wc_price($payment['total']));
			}
			$content .= '</ul></div>';
		}

		return $content;
	}

	/**
	 * Mostrado del calendario en la página del producto
	 */
	function product_schedule()
	{
		if (!is_singular('product'))
			return;

		$product = wc_get_product(get_the_ID());
		if (!$product)
			return;

		if ($product->is_type('variable')) {
			return;
		}

		echo wp_kses_post($this->get_product_schedule($product));
	}

	/**
	 * Carga el calendario en la página de producto para las variaciones
	 */
	function variation_schedule($variation)
	{
		$split_data = $this->get_product_split_payment_data($variation['variation_id']);

		if ($split_data) {
			$variation['schedule'] = $this->get_product_schedule(wc_get_product($variation['variation_id']));
		}

		return $variation;
	}

	/**
	 * Muestra el total del pago ahora y después en la confirmación del pedido
	 * 
	 * @param obj $order Object WooCommerce Order.
	 */
	function order_totals($order)
	{
		$order_schedule = $order->get_meta('_rwsp_payment_schedule', true);

		if (empty($order_schedule))
			return;

		$now = 0;
		$after = 0;

		foreach ($order_schedule as $payment_time => $payment) {
			if ($payment_time == 0)
				$now = $payment['total'];
			else
				$after += $payment['total'];
		}
		if ($now > 0 && $after > 0):
			?>
			<h2 class="woocommerce-order-details__title">
				<?php esc_html_e('Detalles del pedido de pago aplazado', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
			</h2>
			<table class="woocommerce-table woocommerce-table--order-details shop_table order_details rwsp-schedule-table">
				<tbody>
					<tr>
						<th scope="row"><?php esc_html_e('Pagado', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></th>
						<td><?php echo wp_kses_post(wc_price($now)); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e('A pagar después', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></th>
						<td><?php echo wp_kses_post(wc_price($after)); ?></td>
					</tr>
					<tr class="">
						<th><?php esc_html_e('Calendario de pagos', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></td>
						<td>
							<ul class="rwsp-cart-schedule-list">
								<?php
								foreach ($order_schedule as $payment_time => $payment):
									if ($payment_time != 0) {
										if ($payment_time == '9999999999')
											echo wp_kses_post(sprintf('<li><span>%1$s</span>: %2$s</li>', __('Pago final', "destaca-imagen-pago-a-plazos-para-redsys"), wc_price($payment['total'])));
										else
											echo wp_kses_post(sprintf('<li><span>%1$s</span>: %2$s</li>', RWCSP_Tools()->format_date($payment['date_str']), wc_price($payment['total'])));
									}
								endforeach;
								?>
							</ul>
						</td>
					</tr>
				</tbody>
			</table>
			<?php
		endif;
	}

	/**
	 * Muestra el total del pago ahora y después en carrito y checkout
	 */
	function cart_totals()
	{
		$cart_schedule = $this->get_cart_split_schedule();
		$now = 0;
		$after = 0;

		if (empty($cart_schedule))
			return;

		foreach ($cart_schedule as $payment_time => $payment) {
			if ($payment_time == 0)
				$now = $payment['total'];
			else
				$after += $payment['total'];
		}

		if ($now != 0 || $after != 0):
			?>
			<tr class="rwsp-info-row">
				<th><?php esc_html_e('Pagar ahora', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></th>
				<td><?php echo wp_kses_post(wc_price($cart_schedule[0]['total'])); ?></td>
			</tr>
			<tr class="rwsp-info-row">
				<th><?php esc_html_e('A pagar después', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></th>
				<td>
					<ul class="rwsp-cart-schedule-list">
						<?php
						foreach ($cart_schedule as $payment_time => $payment) {
							if ($payment_time != 0) {
								if ($payment_time == '9999999999')
									echo wp_kses_post(sprintf('<li><span>%1$s</span>: %2$s</li>', __('Pago final', "destaca-imagen-pago-a-plazos-para-redsys"), wc_price($payment['total'])));
								else
									echo wp_kses_post(sprintf('<li><span>%1$s</span>: %2$s</li>', RWCSP_Tools()->format_date($payment['date_str']), wc_price($payment['total'])));
							}
						}
						?>
					</ul>
				</td>
			</tr>
			<?php
		endif;
	}

	/**
	 * Muestra el bloque de totales del carrito
	 */
	function cart_block_totals()
	{
		$cart_schedule = $this->get_cart_split_schedule();
		$now = 0;
		$after = 0;

		if (empty($cart_schedule))
			return;

		foreach ($cart_schedule as $payment_time => $payment) {
			if ($payment_time == 0)
				$now = $payment['total'];
			else
				$after += $payment['total'];
		}

		if ($now != 0 || $after != 0):
			?>
			<div class="wp-block-woocommerce-cart-order-summary-block rwsp-cart-block">
				<div class="">
					<div class="wc-block-components-totals-item">
						<span
							class="wc-block-components-totals-item__label"><?php esc_html_e('Pagar ahora', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></span>
						<span
							class="wc-block-formatted-money-amount wc-block-components-formatted-money-amount wc-block-components-totals-item__value"><?php echo wp_kses_post(wc_price($cart_schedule[0]['total'])); ?></span>
					</div>
					<div class="wc-block-components-totals-item">
						<span
							class="wc-block-components-totals-item__label"><?php esc_html_e('A pagar después', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></span>
						<span
							class="wc-block-formatted-money-amount wc-block-components-formatted-money-amount wc-block-components-totals-item__value"></span>
					</div>
					<?php
					foreach ($cart_schedule as $payment_time => $payment) {
						if ($payment_time != 0) {
							if ($payment_time == '9999999999'):
								?>
								<div class="wc-block-components-totals-item">
									<span
										class="wc-block-components-totals-item__label"><?php esc_html_e('Pago final', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></span>
									<span
										class="wc-block-formatted-money-amount wc-block-components-formatted-money-amount wc-block-components-totals-item__value"><?php echo wp_kses_post(wc_price($payment['total'])); ?></span>
								</div>
								<?php
							else:
								?>
								<div class="wc-block-components-totals-item">
									<span
										class="wc-block-components-totals-item__label"><small><?php echo esc_html(RWCSP_Tools()->format_date($payment['date_str'])); ?></small></span>
									<span
										class="wc-block-formatted-money-amount wc-block-components-formatted-money-amount wc-block-components-totals-item__value"><?php echo wp_kses_post(wc_price($payment['total'])); ?></span>
								</div>
								<?php
							endif;
						}
					}
					?>
				</div>
			</div>
			<?php
		endif;
	}

	/**
	 * Muestra el calendario de pago de cada producto en el carrito
	 * 
	 * @param obj $cart_item Item del carrito.
	 * @param obj $cart_item_key Key del carrito
	 */
	function cart_product_schedule($cart_item, $cart_item_key)
	{
		$product_schedule = $this->get_cart_item_schedule($cart_item_key, $cart_item);
		if (!$product_schedule)
			return;
		echo wp_kses_post(sprintf('<p class="rwsp-cart-schedule">%1$s</p><ul class="rwsp-cart-schedule-list">', __('Calendario de pagos', "destaca-imagen-pago-a-plazos-para-redsys")));
		foreach ($product_schedule as $datetime => $payment) {
			if ($datetime == 0)
				echo wp_kses_post(sprintf('<li><span>%1$s</span>: %2$s</li>', __('Ahora', "destaca-imagen-pago-a-plazos-para-redsys"), wc_price($payment['total'])));
			else if ($datetime == '9999999999') {
				$note = get_post_meta($cart_item['data']->get_id(), '_rwsp_deposit_manual_warning', true);
				echo wp_kses_post(sprintf('<li><span>%1$s</span>: %2$s<br>%3$s</li>', __('Pago final', "destaca-imagen-pago-a-plazos-para-redsys"), wc_price($payment['total']), $note));
			} else
				echo wp_kses_post(sprintf('<li><span>%1$s</span>: %2$s</li>', RWCSP_Tools()->format_date($payment['date_str']), wc_price($payment['total'])));
		}
		echo '</ul>';
	}

	/**
	 * Genera el calendario de pagos de los productos en el carrito de pago
	 */
	function get_cart_split_schedule()
	{

		if (is_null(WC()->cart))
			return [];

		$schedule = [
			'0' => [
				'date_str' => __('Ahora', "destaca-imagen-pago-a-plazos-para-redsys"),
				'total' => 0,
				'state' => 'pending'
			]
		];

		$has_schedule = false;

		foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
			$product_schedule = $this->get_cart_item_schedule($cart_item_key, $cart_item, false);
			if (!$product_schedule) {
				$_subtotal = $cart_item['line_total'] + $cart_item['line_tax'];
				$schedule['0']['total'] += $_subtotal;
			} else {
				$has_schedule = true;
				$schedule = $this->merge_schedules($schedule, $product_schedule);
			}
		}

		if (!$has_schedule)
			return [];

		//Añadimos costes de envío en el primer pago
		$schedule['0']['total'] += WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax();

		return $this->sort_schedule($schedule);
	}

	/**
	 * Obtiene el calendario de pago de un producto del carrito
	 * 
	 * @param $cart_item_key Clave del carrito
	 * @param $cart_item Item
	 * @param $subtotal Cierto si usamos la cantidad despues de aplicar el cupón
	 */
	function get_cart_item_schedule($cart_item_key, $cart_item, $subtotal = true)
	{

		$product_schedule = false;
		$product_total = 0;
		$quantity = $cart_item['quantity'];

		if ($subtotal) {
			$product_total = $cart_item['line_subtotal'] + $cart_item['line_subtotal_tax'];
		} else {
			$product_total = $cart_item['line_total'] + $cart_item['line_tax'];
		}

		$split_data = $this->get_product_split_payment_data($cart_item['data']->get_id());

		if ($split_data) {

			if ('installment' == $split_data) {
				$product_schedule = $this->get_installment_split_date(
					get_post_meta($cart_item['data']->get_id(), '_rwsp_installments_total', true),
					get_post_meta($cart_item['data']->get_id(), '_rwsp_installments_time', true),
					get_post_meta($cart_item['data']->get_id(), '_rwsp_installments_period', true),
					$product_total
				);
			}
		}

		return $product_schedule;
	}

	/**
	 * Genera el calendario de pagos de un producto configurado como pagos iguales en X plazos
	 * 
	 * @param $installments Número de plazos
	 * @param $time Tiempo de los plazos
	 * @param $period Periodo de los plazos (months o days)
	 * @param $product_price Precio del producto
	 */
	function get_installment_split_date($installments, $time, $period, $product_price)
	{

		if (empty($installments) || empty($time) || empty($period))
			return [];

		$schedule = [];
		$rest = $product_price;
		$payment = $product_price / $installments;
		$date = \Carbon\Carbon::now()->startOfDay();
		$schedule['0'] = [
			'date_str' => __('Ahora', "destaca-imagen-pago-a-plazos-para-redsys"),
			'total' => round($payment, 2),
			'state' => 'pending'
		];
		$rest -= round($payment, 2);


		for ($i = 1; $i < $installments; $i++) {
			if ($period == 'days')
				$date = $date->addDays((int) $time);
			else
				$date = $date->addMonths((int) $time);

			$schedule[$date->timestamp . ''] = [
				'date_str' => $date->format('d-m-Y'),
				'total' => round($payment, 2),
				'state' => 'pending'
			];
			$rest -= round($payment, 2);
		}

		if (round($rest, 2) != 0)
			$schedule['0']['total'] += round($rest, 2);

		return $schedule;
	}


	/**
	 * Mezcla dos calendarios de pagos
	 * @param $schedule_1 Calendario 1. Este es el que se devuelve
	 * @param $schedule_2 Calendario 2.
	 */
	function merge_schedules($schedule_1, $schedule_2)
	{

		if (empty($schedule_2))
			return $schedule_1;

		foreach ($schedule_2 as $date_key => $info) {
			if (isset($schedule_1[$date_key])) {
				$schedule_1[$date_key]['total'] += $schedule_2[$date_key]['total'];
			} else {
				$schedule_1[$date_key] = $info;
			}
		}

		return $schedule_1;
	}

	/**
	 * Ordena el calendario de pagos por fecha
	 * @param $schedule Calendario de pagos
	 */
	function sort_schedule($schedule)
	{
		ksort($schedule, SORT_NUMERIC);
		return $schedule;
	}

	/**
	 * Comprueba si hay algún producto con pago aplazado en el carrito
	 */
	function cart_has_split_payment_products()
	{
		foreach (WC()->cart->get_cart() as $cart_item) {
			if ($this->get_product_split_payment_data($cart_item['data']->get_id()))
				return true;
		}
		return false;
	}

	/**
	 * Genera el calendario de pagos de un pedido recién completado
	 */
	function get_new_order_split_schedule($order)
	{

		if ($order->get_payment_method() != 'red_woo_split_payment')
			return;

		if (!$this->order_has_split_payment_products($order))
			return;

		$schedule = [
			'0' => [
				'date_str' => __('Ahora', "destaca-imagen-pago-a-plazos-para-redsys"),
				'total' => 0,
				'state' => 'pending'
			]
		];
		foreach ($order->get_items() as $item) {
			$product_id = empty($item->get_variation_id()) ? $item->get_product_id() : $item->get_variation_id();
			$subtotal = $item->get_total() + $item->get_total_tax();
			$quantity = $item->get_quantity();
			$product_schedule = [];

			if ($split_data = $this->get_product_split_payment_data($product_id)) {

				//Generamos el calendario de pagos del producto

				if ('installment' == $split_data) {
					$product_schedule = $this->get_installment_split_date(
						get_post_meta($product_id, '_rwsp_installments_total', true),
						get_post_meta($product_id, '_rwsp_installments_time', true),
						get_post_meta($product_id, '_rwsp_installments_period', true),
						$subtotal
					);
				}

				$schedule = $this->merge_schedules($schedule, $product_schedule);

			} else {
				$schedule['0']['total'] += $subtotal;
			}
		}

		//Añadimos costes de envío en el primer pago
		$schedule['0']['total'] += $order->get_shipping_total() + $order->get_shipping_tax();

		return $this->sort_schedule($schedule);
	}


	/**
	 * Comprueba si hay algún producto con pago aplazado en el carrito
	 * 
	 * @param obj $order Object WooCommerce Order.
	 */
	function order_has_split_payment_products($order)
	{

		foreach ($order->get_items() as $item) {
			$product_id = empty($item->get_variation_id()) ? $item->get_product_id() : $item->get_variation_id();
			if ($this->get_product_split_payment_data($product_id))
				return true;
		}

		return false;
	}

	/**
	 * Guarda el calendario de pagos tras generarse un pedido
	 * 
	 * @param obj $order Object WooCommerce Order.
	 */
	function save_order_schedule($order)
	{

		if (!$this->order_has_split_payment_products($order))
			return;

		//Comprobación de si se quiere pagar en sólo un pago
		//if ( $order -> get_payment_method() === 'red_woo_split_payment_single' ) {
		//	$order -> set_payment_method( $new_gateway_id );
		//	$order -> add_meta_data( 'rwsp_force_unique', true );
		//}

		$order->update_meta_data('_rwsp_payment_schedule', $this->get_new_order_split_schedule($order));


		$order->save();
	}

	/**
	 * Obtiene la configuración de pago a plazos de un producto
	 * 
	 * @param $product_id Id. del producto
	 */
	function get_product_split_payment_data($product_id)
	{
		$split_data = get_post_meta($product_id, '_rwsp_payment_data', true);
		$modes = array('installment');
		if (in_array($split_data, $modes, true))
			return $split_data;

		return false;
	}

	/**
	 * Añade compatibilidad con los bloques de woocommerce
	 */
	function add_woocommerce_block_actions($block_content, $block)
	{

		$blocks = array(
			'woocommerce/proceed-to-checkout-block',
			'woocommerce/checkout-order-summary-block'
		);
		if (!is_admin() && in_array($block['blockName'], $blocks)) {
			ob_start();
			do_action('rwsp_before_' . $block['blockName']);
			$before = ob_get_clean();
			ob_start();
			do_action('rwsp_after_' . $block['blockName']);
			$after = ob_get_clean();
			$block_content = $before . $block_content . $after;
		}
		return $block_content;
	}

	/**
	 * Obtiene el calendario de un producto añadido al carrito para el carrito de bloques de Woocommerce
	 */
	function cart_item_block_schedule()
	{
		check_ajax_referer('rwsp_cart_block_nonce', 'nonce');
		$cart = WC()->cart;
		$product_schedules = [];

		if ($cart && !empty($cart->get_cart())) {
			foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
				$product_id = $cart_item['product_id'];
				$product = wc_get_product($product_id);
				ob_start();
				$this->cart_product_schedule($cart_item, $cart_item_key);
				$schedule = ob_get_contents();
				ob_end_clean();

				$product_schedules[] = [
					'content' => $schedule,
				];
			}
		}

		wp_send_json_success($product_schedules);
	}

	/**
	 * Obtiene el calendario de un producto añadido al carrito para el carrito de bloques de Woocommerce
	 */
	function cart_global_block_schedule()
	{
		check_ajax_referer('rwsp_cart_block_nonce', 'nonce');
		$cart = WC()->cart;

		ob_start();
		$this->cart_block_totals();
		$global_shedule = ob_get_contents();
		ob_end_clean();


		wp_send_json_success($global_shedule);
	}
}

Redsys_WC_Split_Payment_Splitter::instance();