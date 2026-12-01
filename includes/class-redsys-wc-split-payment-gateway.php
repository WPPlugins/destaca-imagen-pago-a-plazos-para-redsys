<?php

if (!defined('ABSPATH')) {
	exit;
}

class Redsys_WC_Split_Payment_Gateway extends WC_Payment_Gateway
{
	var $fuc;
	var $terminal;
	var $key;
	var $currency;
	var $environment;
	var $paymentType;
	var $merchantName;
	var $after_payment;
	var $forceHTTPS;
	var $image;
	var $description_order;
	var $partial_payments_downloads;
	var $checkout_show_only_on_split_order;
	var $checkout_hide_rest_if_split_order;

	function __construct()
	{
		$this->id = 'red_woo_split_payment';
		$this->has_fields = false;
		if (RWSP_IS_PRO) {
			$this->method_title = 'Redsys 360 | Destaca Imagen';
		} else {
			$this->method_title = 'Destaca Imagen | Pago a plazos para Redsys';
		}
		$this->method_description = 'Pagos con Redsys, además de pagos aplazados, reservas, tokenización de tarjetas y mucho más.';

		$supports = array(
			'products',
			'tokenization',
			'refunds',
			'add_payment_method'
		);
		$this->supports = apply_filters('rwsp_supports', $supports);

		$this->init_form_fields();
		$this->init_settings();

		$this->title = apply_filters('rwsp_title', $this->get_option('title'));
		$this->description = apply_filters('rwsp_description', $this->get_option('description'));

		$this->merchantName = $this->get_option('merchantName');
		$this->fuc = $this->get_option('fuc');
		$this->terminal = $this->get_option('terminal');
		$this->key = $this->get_option('key');
		$this->environment = $this->get_option('environment');

		$this->forceHTTPS = $this->get_option('forceHTTPS');
		$this->after_payment = $this->get_option('after_payment');
		$this->partial_payments_downloads = $this->get_option('partial_payments_downloads');
		$this->checkout_show_only_on_split_order = $this->get_option('checkout_show_only_on_split_order', 'no');
		$this->checkout_hide_rest_if_split_order = $this->get_option('checkout_hide_rest_if_split_order', 'no');

		$this->currency = 978;
		$this->paymentType = 'T';

		add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
		add_action('woocommerce_api_red_woo_split_payment', array($this, 'redsys_callback'));
		add_action('woocommerce_receipt_' . $this->id, array($this, 'receipt_page'));
		add_filter('woocommerce_available_payment_gateways', array($this, 'hide_getaway_if_guest_order'), 10, 1);

		if (!wp_next_scheduled('rwsp_cron_payments')) {
			wp_schedule_event(time(), 'daily', 'rwsp_cron_payments');
		}

		if ($this->checkout_show_only_on_split_order == 'yes') {
			add_filter('woocommerce_available_payment_gateways', array($this, 'show_only_rwsp_gateway'), 10, 1);
		}

		if ($this->checkout_hide_rest_if_split_order == 'yes') {
			add_filter('woocommerce_available_payment_gateways', array($this, 'hide_rest_if_rwsp_gateway'), 10, 1);
		}

		add_filter('woocommerce_order_is_download_permitted', array($this, 'add_split_payment_download_permission'), 10, 2);

		add_filter('woocommerce_get_customer_payment_tokens', array($this, 'hide_tokens_payment_methods'), 10, 3);
	}

	/**
	 * Inicializa los campos de configuración del método de pago
	 */
	function init_form_fields()
	{
		$this->form_fields = array(
			'enabled' => array(
				'title' => __('Activo', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'checkbox',
				'label' => __('Activa este método de pago', "destaca-imagen-pago-a-plazos-para-redsys"),
				'default' => 'no'
			),
			'title' => array(
				'title' => __('Título', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'text',
				'description' => __('Este es el título que se muestra en el checkout de WooCommerce', "destaca-imagen-pago-a-plazos-para-redsys"),
				'default' => __('Pago con tarjeta a través de Redsys', "destaca-imagen-pago-a-plazos-para-redsys"),
				'desc_tip' => true,
			),
		);

		if (!RWSP_IS_PRO) {
			$this->form_fields['pro_info'] = array(
				'title' => __('Disfruta de todas las funcionalidades de Redsys 360 PRO', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'title',
				'description' => RWCSP_Tools()->rwsp_pro_comparison(),
			);
		}

		$this->form_fields += array(
			'connection_data_title' => array(
				'title' => __('Configuración de Redsys', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'title',
			),
			'description' => array(
				'title' => __('Descripción', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'textarea',
				'description' => __('Descripción del método de pago. Se utiliza para indicar al usuario que es un sistema seguro a través de banco y que permite el pago con tarjetas de crédito.', "destaca-imagen-pago-a-plazos-para-redsys"),
				'default' => __('Pago seguro con tarjeta de crédito. Serás redirigido a la página web segura del banco.', "destaca-imagen-pago-a-plazos-para-redsys"),
				'desc_tip' => true
			),
			'merchantName' => array(
				'title' => __('Nombre de comercio', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'text',
				'default' => '',
				'description' => __('¿Cuál es el nombre de comercio de la tienda online?', "destaca-imagen-pago-a-plazos-para-redsys"),
				'desc_tip' => true
			),
			'fuc' => array(
				'title' => __('Código FUC del comercio', 'destaca-imagen-pago-a-plazos-para-redsys'),
				'type' => 'text',
				'description' => __('El banco debería haberte dado estos datos, normalmente un número grande.', 'destaca-imagen-pago-a-plazos-para-redsys'),
				'default' => ''
			),
			'terminal' => array(
				'title' => __('Terminal', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'text',
				'description' => __('Si tienes dudas, déjalo en 1.', "destaca-imagen-pago-a-plazos-para-redsys"),
				'default' => '1',
				'desc_tip' => true,
			),
			'key' => array(
				'title' => __('Clave secreta', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'text',
				'description' => __('Clave secreta de cifrado, también llamada clave SHA256', "destaca-imagen-pago-a-plazos-para-redsys"),
				'default' => ''
			),
			'environment' => array(
				'title' => __('Entorno', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'select',
				'description' => __('Elige el entorno de trabajo activo.', "destaca-imagen-pago-a-plazos-para-redsys"),
				'default' => 'Sis-t',
				'options' => array(
					'Sis-t' => __('Entorno de pruebas (Sis-t)', "destaca-imagen-pago-a-plazos-para-redsys"),
					'Sis' => __('Producción (Sis)', "destaca-imagen-pago-a-plazos-para-redsys")
				),
				'desc_tip' => true
			),
			'forceHTTPS' => array(
				'title' => __('Forzar respuesta HTTPS', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'select',
				'default' => 'https',
				'options' => array(
					'http' => __('No, utiliza la respuesta estándar mediante HTTP', "destaca-imagen-pago-a-plazos-para-redsys"),
					'https' => __('Sí, fuerza la respuesta usando HTTPS', "destaca-imagen-pago-a-plazos-para-redsys")
				),
				'description' => __('Si el sistema está funcionando, deja el modo estándar. Si estás usando HTTPS y tienes problemas cuando se pagan los pedidos pero no se marcan como completados o en proceso, intenta forzar HTTPS.', "destaca-imagen-pago-a-plazos-para-redsys"),
				'desc_tip' => true,
			),
			'after_payment' => array(
				'title' => __('¿Qué hacer después de haber abonado el pago en su totalidad?', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'select',
				'options' => [
					'processing' => __('Establecer el pedido como procesando', "destaca-imagen-pago-a-plazos-para-redsys"),
					'completed' => __('Establecer el pedido como completado', "destaca-imagen-pago-a-plazos-para-redsys")
				],
				'description' => __('Después del pago, ¿cómo quieres marcar el pedido?', "destaca-imagen-pago-a-plazos-para-redsys"),
				'desc_tip' => true,
			),
			'partial_payments_downloads' => array(
				'title' => __('¿Permitir descargas en pagos parciales?', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'select',
				'default' => 'yes',
				'options' => [
					'yes' => __('Sí', "destaca-imagen-pago-a-plazos-para-redsys"),
					'no' => __('No', "destaca-imagen-pago-a-plazos-para-redsys")
				],
				'description' => __('Para los productos descargables, elige si quieres permitir la descarga con el pago parcial del pedido o no.', "destaca-imagen-pago-a-plazos-para-redsys"),
				'desc_tip' => true,
			),
			'checkout_show_only_on_split_order' => array(
				'title' => __('¿Mostrar solo cuando haya algún producto con pagos aplazados en el pedido?', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'checkbox',
				'label' => __('Activar', "destaca-imagen-pago-a-plazos-para-redsys"),
				'default' => 'no',
				'description' => __('Este método de pago solo aparecerá si tu cliente va a pagar algún producto configurado con el pago aplazado. Si no hay ningún producto con pago aplazado, este método de pago no aparecerá.', "destaca-imagen-pago-a-plazos-para-redsys"),
				'desc_tip' => true
			),
			'checkout_hide_rest_if_split_order' => array(
				'title' => __('¿Ocultar el resto de métodos de pago si hay algún producto con pagos aplazados en el pedido?', "destaca-imagen-pago-a-plazos-para-redsys"),
				'type' => 'checkbox',
				'label' => __('Activar', "destaca-imagen-pago-a-plazos-para-redsys"),
				'default' => 'no',
				'description' => __('Si tus clientes añaden un producto con pago aplazado al carrito, solo se mostrará este método de pago para forzarles a utilizarlo.', "destaca-imagen-pago-a-plazos-para-redsys"),
				'desc_tip' => true
			),
		);
	}

	/**
	 * Panel de configuración
	 */
	function admin_options()
	{
		wp_enqueue_script('rwsp-gateway-settings', RWSP_URL . '/js/rwsp-gateway-settings.js', array('jquery', 'rwsp-jquery-validate'), RWSP_VERSION, true);
		wp_localize_script('rwsp-gateway-settings', 'rwspGateway', array(
			'id' => $this->id,
			'i18n' => array(
				'required' => __('Este campo es obligatorio si la pasarela está activada', 'destaca-imagen-pago-a-plazos-para-redsys'),
				'title' => __('Debes completar un título para esta puerta de enlace', 'destaca-imagen-pago-a-plazos-para-redsys'),
				'merchantName' => __('Debes completar el nombre del comerciante', 'destaca-imagen-pago-a-plazos-para-redsys'),
				'fuc' => __('Debes completar el FUC', 'destaca-imagen-pago-a-plazos-para-redsys'),
				'terminal' => __('Debes completar el número de terminal, si no lo sabes probablemente sea el número: 1', 'destaca-imagen-pago-a-plazos-para-redsys'),
				'key' => __('Debes completar la clave', 'destaca-imagen-pago-a-plazos-para-redsys'),
			),
		));
		?>
		<h3><?php echo esc_html(apply_filters('rwsp_admin_title', __('Pago Redsys', "destaca-imagen-pago-a-plazos-para-redsys"))); ?></h3>
		<p><?php echo esc_html(apply_filters('rwsp_admin_description', __('Permite pagos con tarjeta Redsys', "destaca-imagen-pago-a-plazos-para-redsys"))); ?>
		</p>
		<table class="form-table">
			<?php $this->generate_settings_html(); ?>
		</table>
		<?php
	}

	/**
	 * Redsys callback
	 */
	function redsys_callback()
	{
		Redsys_WC_Split_Payment_Logger::instance()->debug("Callback Redsys");

		if (empty($_REQUEST) || empty($_POST)) { // phpcs:ignore WordPress.Security.NonceVerification -- notificación servidor a servidor de Redsys, se valida por firma
			wp_die(esc_html__('Respuesta de Redsys no válida: parámetros vacíos', 'destaca-imagen-pago-a-plazos-para-redsys'));
		}

		$payment = new Redsys_WC_Split_Payment_Payment(
			$this->key,
			$this->fuc,
			$this->currency,
			$this->terminal,
			$this->merchantName,
			$this->forceHTTPS == 'https'
		);

		$callback_result = $payment->callback(sanitize_text_field(wp_unslash($_POST["Ds_MerchantParameters"] ?? '')), sanitize_text_field(wp_unslash($_POST["Ds_Signature"] ?? ''))); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- notificación servidor a servidor de Redsys, se valida por firma
		$order = wc_get_order($callback_result['order_id']);


		$this->process_callback($order, $callback_result);
	}

	/**
	 * Envia un pago programado a Redsys
	 * 
	 * @param obj $order Pedido de Woocommerce
	 * @param int $iteration Iteración del pago del pedido. Puede ser el número o 'new|suscription'
	 * @param floa $amount Cantidad a enviar
	 */
	public function send_order_payment($order, $iteration, $amount)
	{
		$payment = new Redsys_WC_Split_Payment_Payment(
			$this->key,
			$this->fuc,
			$this->currency,
			$this->terminal,
			$this->merchantName,
			$this->forceHTTPS == 'https'
		);

		$manual_payment = false;
		if ($iteration == 'new') {
			$iteration = RWCSP_Tools()->get_new_iteration_index($order);
			$manual_payment = true;
		}

		$params = $payment->redsys_request_params($order, $iteration, $amount, false);


		//Llamada HTTP
		$client = new \GuzzleHttp\Client();
		$headers = ['Content-Type' => 'application/x-www-form-urlencoded'];
		$options = [
			'form_params' => $params
		];
		$request = new GuzzleHttp\Psr7\Request('POST', $this->get_gateway_rest_address(), $headers);
		$response = $client->sendAsync($request, $options)->wait();
		$data = json_decode($response->getBody()->getContents(), true);

		$callback_result = $payment->callback($data["Ds_MerchantParameters"], $data["Ds_Signature"]);


		$this->process_callback($order, $callback_result, $manual_payment ? $amount : 0);

		Redsys_WC_Split_Payment_Logger::instance()->debug("Fin");

		return true;
	}

	/**
	 * Procesa el resultado de ejecutar el callback de resdys
	 * 
	 * @param $order Pedido
	 * @param $callback_result Resultado del callback
	 * @param $new_iteration_amount Si añade una nueva iteración, incluye su total
	 */
	private function process_callback($order, $callback_result, $new_iteration_amount = 0)
	{

		//Operación correcta
		if ($callback_result['success']) {

			if ($callback_result['transaction_type'] == 0) {

				if ($callback_result['iteration'] == 0) {

					if ($callback_result['order_id'] == 'add_payment_method' || $callback_result['has_split_payment'] || $callback_result['has_subscription']) {

						if (!empty($callback_result['card'])) {

							$user_id = null;
							if ($callback_result['order_id'] == 'add_payment_method') {
								$user_id = $callback_result['card']['user_id'];
							} else {
								$user_id = $order->get_user_id();
							}

							$payment_method = new Redsys_WC_Split_Payment_Payment_Method($user_id);
							$payment_method->add_new_card($callback_result['card'], $callback_result['order_id'] == 'add_payment_method');

						}

						if ($callback_result['order_id'] == 'add_payment_method')
							return;

						{
							$order->update_status(apply_filters('rwsp_default_new_order_status', 'wc-partially-paid'));
						}

						if ('yes' == $this->partial_payments_downloads) {
							wc_downloadable_product_permissions($order->get_id());
						}

						$this->process_order_iteration($order, $callback_result['iteration'], true, 0);

					} else {
						$order->update_status($this->after_payment);
					}

					do_action('rwsp_payment_processed', $order, $callback_result, $this);

					wc_reduce_stock_levels($order->get_id());
					WC()->cart->empty_cart();
					$order->save();

					//Enviar email de nuevo pedido con pago a plazos (solo si tiene algún pago aplazado. Si no, se encarga WooCommerce)
					if ($callback_result['has_split_payment']) {
						Redsys_WC_Split_Payment_Logger::instance()->debug("Enviando correo");
						WC()->mailer();
						do_action('rwsp_split_order_created', $order);
					}
				}
				else {
					$this->process_order_iteration($order, $callback_result['iteration'], true, $new_iteration_amount);
				}
			} else {
				//Devolución
			}

			//Operación errónea
		} else {
			if ($callback_result['transaction_type'] == 0) {

				if ($callback_result['iteration'] == 0) {
					$order->update_status('failed');
					$order->save();
				}
				else {
					$this->process_order_iteration($order, $callback_result['iteration'], false, $new_iteration_amount);
				}

			} else {
				//Procesar fallo devolución
			}
		}

		if (!empty($callback_result['notes'])) {
			foreach ($callback_result['notes'] as $note)
				$order->add_order_note($note);
		}
	}

	/**
	 * Procesa la respuesta de un pago de una iteración del cuadro de pagos
	 * 
	 * @param obj $order Pedido de Woocommerce
	 * @param int $iteration Iteración de pago de Woocommerce
	 * @param bool $success Cierto si el pago de la iteración es correcto
	 * @param bool $new_iteration_amount Si añade una nueva iteración, incluye su total
	 */
	function process_order_iteration($order, $iteration, $success, $new_iteration_amount)
	{
		Redsys_WC_Split_Payment_Logger::instance()->debug("process_order_iteration");
		$split_payment_data = $order->get_meta('_rwsp_payment_schedule', true);
		if (empty($split_payment_data))
			return;

		//Añadimos la iteración generada por el pago manual
		if ($new_iteration_amount) {
			$pending = RWCSP_Tools()->get_manual_iteration_total($split_payment_data);
			$new_schedule = [];
			$new_schedule_iteration = 0;
			foreach ($split_payment_data as $payment_iteration => $payment_data) {
				$new_schedule[$payment_iteration] = $payment_data;
				$new_schedule_iteration++;

				//Añadimos la nueva iteración
				if ($new_schedule_iteration == $iteration) {
					$new_schedule[\Carbon\Carbon::now()->timestamp . ''] = [
						'date_str' => \Carbon\Carbon::now()->format('d-m-Y'),
						'total' => $new_iteration_amount,
						'state' => 'pending'
					];
				}

				//Resta del total
				if ($payment_iteration == '9999999999') {
					$new_schedule['9999999999']['total'] -= $new_iteration_amount;
				}
			}

			$split_payment_data = $new_schedule;
		}

		$schedule_iteration = 0;
		$action_to_execute = '';
		foreach ($split_payment_data as $payment_iteration => &$payment_data) {
			if ($iteration == $schedule_iteration) {
				if ($success) {
					$payment_data['state'] = 'success';
					if ($iteration > 0) {
						$action_to_execute = 'rwsp_split_payment_processed';
					}
				} else {
					$payment_data['state'] = 'error';
					if ($iteration > 0) {
						$action_to_execute = 'rwsp_split_payment_error';
					}
				}
			}
			$schedule_iteration++;
		}


		//Eliminamos el envío de los emails de pedido completado para evitar duplicidad
		$emails = WC()->mailer()->get_emails();
		if (!empty($emails) && isset($emails['WC_Email_Customer_Completed_Order'])) {
			// Eliminamos el trigger que envía el correo cuando el pedido pasa a "completed"
			remove_action('woocommerce_order_status_completed_notification', array($emails['WC_Email_Customer_Completed_Order'], 'trigger'));
		}

		$order->update_meta_data('_rwsp_payment_schedule', $split_payment_data);
		$this->update_order_state_after_iteration($order);
		$order->save();

		if ($action_to_execute) {
			do_action($action_to_execute, $order, $iteration); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- siempre rwsp_split_payment_processed o rwsp_split_payment_error
		}
	}

	/**
	 * Actualiza el estado del pedido tras terminar una iteración
	 * 
	 * @param obj $order Pedido de Woocommerce
	 */
	public function update_order_state_after_iteration($order)
	{
		Redsys_WC_Split_Payment_Logger::instance()->debug("update_order_state_after_iteration");
		$split_payment_data = $order->get_meta('_rwsp_payment_schedule', true);
		$pending = false;
		$error = false;
		foreach ($split_payment_data as $payment_iteration => $payment_data) {
			if ($payment_data['state'] == 'error')
				$error = true;
			else if ($payment_data['state'] == 'pending')
				$pending = true;
		}
		if ($error) {
			Redsys_WC_Split_Payment_Logger::instance()->debug("Pedido con pagos aplazados erroneos");
			$order->update_status('wc-partially-error');
			$order->save();

		} else if (!$error && !$pending) {
			Redsys_WC_Split_Payment_Logger::instance()->debug("Pedido terminado");
			$order->update_status($this->after_payment);
			$order->save();
			do_action('rwsp_all_payments_completed', $order, $this);
		}
	}

	/**
	 * Filtro para añadir los permisos de descarga si está parcialmente pagado
	 */
	function add_split_payment_download_permission($condition, $order)
	{

		if ('yes' !== get_option('woocommerce_downloads_grant_access_after_payment'))
			return $condition;

		if ('yes' == $this->partial_payments_downloads) {
			if ($order->has_status('partially-paid') || $order->has_status('partially-error')) {
				return true;
			}
		}

		return $condition;
	}

	/**
	 * Página de pago del pedido
	 * 
	 * @param obj $order Pedido de Woocommerce
	 */
	function receipt_page($order)
	{
		echo '<p>' . esc_html__('Gracias por tu pedido. Te estamos redirigiendo a la pantalla de pago.', "destaca-imagen-pago-a-plazos-para-redsys") . '</p>';
		echo wp_kses($this->generate_redsys_new_order_form($order), array(
			'form'  => array('style' => true, 'action' => true, 'method' => true, 'id' => true, 'target' => true),
			'input' => array('type' => true, 'name' => true, 'value' => true, 'class' => true, 'id' => true),
			'a'     => array('class' => true, 'href' => true),
		));
	}

	/**
	 * Página resultado del pago correcto de un nuevo pedido
	 * 
	 * @param int $order_id Id del pedido
	 */
	function process_payment($order_id)
	{

		$order = new WC_Order($order_id);
		return array(
			'result' => 'success',
			'redirect' => $order->get_checkout_payment_url(true)
		);
	}

	/**
	 * Obtiene la dirección de Redsys en función del entorno seleccionado
	 */
	function get_gateway_address()
	{
		return ($this->environment == "Sis-t") ? "https://sis-t.redsys.es:25443/sis/realizarPago/utf-8" : "https://sis.redsys.es/sis/realizarPago/utf-8";
	}

	/**
	 * Obtiene la dirección de Redsys (rest) en función del entorno seleccionado
	 */
	function get_gateway_rest_address()
	{
		return ($this->environment == "Sis-t") ? "https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST" : "https://sis.redsys.es/sis/rest/trataPeticionREST";
	}

	/*function get_request_url( $order ){
		$redsys_args = $this->prepare_args( $order );
		$redsys_args[ "gateway" ] = $this -> get_gateway_address();
		$redsys_args[ "_wpnonce" ] = wp_create_nonce( 'rwsp_security_nonce' );
		$redsys_args[ "action" ] = 'rwsp_go_to_redsys';

		$redsys_args_get = http_build_query( $redsys_args, '', '&' );
		return admin_url( 'admin-ajax.php' ) . "?" . $redsys_args_get;
	}*/

	/**
	 * Obtiene la url a la que redirecciona para añadir un nuevo método de pago
	 */
	function get_add_payment_method_url()
	{
		$redsys_args = $this->generate_redsys_add_payment_args();
		$redsys_args["gateway"] = $this->get_gateway_address();
		$redsys_args["action"] = 'rwsp_go_to_redsys';
		$redsys_args["_wpnonce"] = wp_create_nonce('rwsp_security_nonce');

		$redsys_args_get = http_build_query($redsys_args, '', '&');
		return admin_url('admin-ajax.php') . "?" . $redsys_args_get;
	}

	/**
	 * Genera el fomrulario del nuevo pedido para redirigir al pago de Redsys
	 * 
	 * @param int $order_id Id del pedido
	 */
	function generate_redsys_new_order_form($order_id)
	{
		$order = new WC_Order($order_id);

		do_action('rwsp_save_new_order_schedule', $order);

		$gateway_address = $this->get_gateway_address();
		$payment = new Redsys_WC_Split_Payment_Payment(
			$this->key,
			$this->fuc,
			$this->currency,
			$this->terminal,
			$this->merchantName,
			$this->forceHTTPS == 'https'
		);

		//Obtenemos el primer pago. Si no hay pagos aplazados, usamos el total del pedido
		$total = $order->get_total();
		$split_payment_data = $order->get_meta('_rwsp_payment_schedule', true);
		if (!empty($split_payment_data)) {
			$total = $split_payment_data[0]['total'];
		}

		$redsys_args = $payment->redsys_request_params(
			$order,
			0,
			$total,
			$this->get_return_url($order)
		);
		$redsys_args_preparado = array();

		foreach ($redsys_args as $key => $value) {
			$redsys_args_preparado[] = '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" />';
		}

		wp_add_inline_script('jquery', '
			jQuery(document).ready(function() {
				jQuery("body").block({
					message: "' . esc_js(__('Redirigiendo al pago...', 'destaca-imagen-pago-a-plazos-para-redsys')) . '",
					overlayCSS:
					{
						background: "#fff",
						opacity: 1,
						zIndex: 1000000
					},
					css: {
						
						padding:        "20px",
						fontSize:		"15px",
						textAlign:      "center",
						color:          "#000",
						border:         "2px solid #6b6b6b",
						backgroundColor:"#fff",
						cursor:         "wait",
						lineHeight:		"32px",
						zIndex: 1000001
					}
				});
				setTimeout(function () {
					jQuery("#submit_rwsp_form").click();
				}, 1000);
			});
		');

		return '<form style="display:none" action="' . esc_url($gateway_address) . '" method="post" id="rwsp_form" target="_top">
				' . implode('', $redsys_args_preparado) . '
				<input type="submit" class="button-alt" id="submit_rwsp_form" value="' . esc_attr__('Pagar con Redsys', "destaca-imagen-pago-a-plazos-para-redsys") . '" /> <a class="button cancel" href="' . esc_url($order->get_cancel_order_url()) . '">' . esc_html__('Cancelar pedido', "destaca-imagen-pago-a-plazos-para-redsys") . '</a>
				</form>';
	}

	/**
	 * Genera los parámetros para añadir un nuevo método de pago
	 */
	function generate_redsys_add_payment_args()
	{

		$payment = new Redsys_WC_Split_Payment_Payment(
			$this->key,
			$this->fuc,
			$this->currency,
			$this->terminal,
			$this->merchantName,
			$this->forceHTTPS == 'https'
		);

		$redsys_args = $payment->redsys_request_params(
			null,
			0,
			0,
			wc_get_endpoint_url('payment-methods'),
			0,
			true
		);

		return $redsys_args;
	}

	/**
	 * Configuración del getaway para añadir un nuevo método de pago
	 */
	function add_payment_method()
	{
		return array(
			'result' => '',
			'redirect' => $this->get_add_payment_method_url(),
		);
	}

	/**
	 * Configuración del getaway al volver a añadir 
	 */
	function add_payment_method_return_url()
	{
		return array(
			'result' => 'success',
			'redirect' => wc_get_endpoint_url('payment-methods'),
		);
	}

	/**
	 * Oculta la pasarela de pago si es un usuario invitado y el pedido tiene pagos aplazados
	 */
	function hide_getaway_if_guest_order($getways)
	{

		if (RWCSP_Tools()->is_guest_checkout() && RWCSP_Tools()->is_split_payment_cart())
			unset($getways['red_woo_split_payment']);

		return $getways;
	}

	/**
	 * Muestra sólo esta pasarela de pago si el pedido tiene pagos aplazados
	 */
	function show_only_rwsp_gateway($getways)
	{

		if (is_checkout() && !RWCSP_Tools()->is_split_payment_cart()) {
			unset($getways['red_woo_split_payment']);
		}
		return $getways;
	}

	/**
	 * Oculta el resto de pasarelas de pago si el pedido tiene pagos aplazados
	 */
	function hide_rest_if_rwsp_gateway($getways)
	{

		if (is_checkout() && RWCSP_Tools()->is_split_payment_cart() && isset($getways['red_woo_split_payment'])) {
			foreach ($getways as $key => $getway) {
				if ($key != 'red_woo_split_payment') {
					unset($getways[$key]);
				}
			}
		}
		return $getways;
	}

	function hide_tokens_payment_methods($tokens, $customer_id, $gateway_id)
	{
		if (!function_exists('is_checkout') || !is_checkout()) {
			return $tokens;
		}
		$result = [];
		foreach ($tokens as $token) {
			if ($token->get_gateway_id() != $this->id) {
				$result[] = $token;
			}
		}
		return $result;
	}
}