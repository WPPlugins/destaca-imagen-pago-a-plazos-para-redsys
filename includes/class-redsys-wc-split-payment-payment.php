<?php

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Clase encargada de ejecutar y procesar los pagos a través de Redsys
 */
class Redsys_WC_Split_Payment_Payment
{

	protected $key;
	protected $fuc;
	protected $currency;
	protected $terminal;
	protected $merchant_name;
	protected $https;

	/**
	 * Constructor
	 */
	function __construct($key, $fuc, $currency, $terminal, $merchant_name, $https)
	{
		$this->key = $key;
		$this->fuc = $fuc;
		$this->currency = $currency;
		$this->terminal = $terminal;
		$this->merchant_name = $merchant_name;
		$this->https = $https;
	}

	/**
	 * Genera los parámetros para la llamada a Redsys
	 * 
	 * @param obj $order Pedido de Woocommerce
	 * @param mixed $iteration Iteración del pago del pedido o 'new|suscription'
	 * @param float $amount Cantidad del pago
	 * @param string $return_url Url de redirección de vuelta
	 * @param int $transaction_type Tipo de transacción de Redsys
	 * @param bool $add_payment_method Cierto si es añadir una nueva tarjeta
	 */
	public function redsys_request_params($order, $iteration, $amount, $return_url, $transaction_type = 0, $add_payment_method = false)
	{
		Redsys_WC_Split_Payment_Logger::instance()->debug("redsys_request_params");
		$args = array(
			'Ds_Merchant_Amount' => $add_payment_method ? 0 : $this->prepare_amount($amount),
			'Ds_Merchant_Order' => $add_payment_method ? $this->prepare_ds_card() : $this->prepare_ds_order($order, $iteration),
			'Ds_Merchant_MerchantCode' => $this->fuc,
			'Ds_Merchant_Currency' => $this->currency,
			'Ds_Merchant_TransactionType' => $transaction_type,
			'Ds_Merchant_Terminal' => $this->terminal,
			'Ds_Merchant_MerchantURL' => $this->get_callback_url(),
			'Ds_Merchant_UrlOK' => $return_url,
			'Ds_Merchant_UrlKO' => $add_payment_method ? $return_url : ($order->get_cancel_order_url() . '&gw=red_woo_split_payment'),
			'Ds_Merchant_ConsumerLanguage' => '001',
			'Ds_Merchant_ProductDescription' => $this->get_redsys_description($order, $iteration, $add_payment_method),
			'Ds_Merchant_MerchantData' => $this->prepare_merchant_data($order, $iteration, $transaction_type, $add_payment_method),
			'Ds_Merchant_MerchantName' => $this->merchant_name,
			'Ds_Merchant_PayMethods' => 'C'
		);

		//Sólo usuamos tokens si es un pago aplazado o se añade una tarjeta
		$use_tokens = $add_payment_method || $this->is_split_payment($order, $iteration);
		if ($use_tokens) {

			//Primer pago -> almacenamos tokens
			if ($iteration == 0 || $add_payment_method) {

				$args['Ds_Merchant_Identifier'] = 'REQUIRED';
				$args['DS_MERCHANT_COF_INI'] = 'S';
				$args['DS_MERCHANT_COF_TYPE'] = 'R';

			} else {

				$payment_method = new Redsys_WC_Split_Payment_Payment_Method($order->get_user_id());
				$customer_token = $payment_method->get_card_to_pay($order->get_id());
				$txnid = empty($customer_token) ? '' : $customer_token->get_meta('txnid', true);

				$args['Ds_Merchant_Identifier'] = empty($customer_token) ? '' : $customer_token->get_token();
				$args['Ds_Merchant_DirectPayment'] = true;
				$args['DS_MERCHANT_EXCEP_SCA'] = 'MIT';
				$args['DS_MERCHANT_COF_INI'] = 'N';

				unset($args['Ds_Merchant_MerchantURL']);
				unset($args['Ds_Merchant_UrlOK']);
				unset($args['Ds_Merchant_UrlKO']);

			}
		}

		//PSD2
		if (!$add_payment_method) {
			$psd2_obj = new Redsys_WC_Split_Payment_PSD2();
			$acctinfo = $psd2_obj->get_acctinfo($order);
			$args['Ds_Merchant_EMV3DS'] = $acctinfo;
		}

		$version = "HMAC_SHA256_V1";
		$paramsBase64 = $this->generate_merchant_parameters($args);
		$signatureMac = $this->generate_merchant_signature($this->key, $args['Ds_Merchant_Order'], $paramsBase64);

		$redsys_args = array(
			'Ds_SignatureVersion' => $version,
			'Ds_MerchantParameters' => $paramsBase64,
			'Ds_Signature' => $signatureMac
		);

		return $redsys_args;
	}


	/**
	 * Obtiene la información en los datos devueltos en el callback de Redsys
	 * 
	 * @param string $ds_merchant_parameter Parámetros devueltos por Redsys
	 * @param string $ds_signature Firma devuelta por Redsys
	 */
	public function callback($ds_merchant_parameter, $ds_signature)
	{
		Redsys_WC_Split_Payment_Logger::instance()->debug("callback");

		$key = $this->key;
		$local_signature = $this->create_merchant_signature_notif($key, $ds_merchant_parameter);
		$decode_parameters = $this->string_to_array($this->decode_merchant_parameters($ds_merchant_parameter));


		$transaction_data = $this->parse_merchant_data_callback($decode_parameters['Ds_MerchantData']);

		$order_id = -1;
		$order = null;
		$has_split_payment = false;
		$has_subscription = false;
		$user_id = -1;
		$add_payment_method = $transaction_data->order_id == 'add_payment_method';
		if (!$add_payment_method) {
			$order_id = intval($transaction_data->order_id);
			$order = new WC_Order($order_id);
			$user_id = $order->get_user_id();
			$has_split_payment = $this->is_split_payment($order, $transaction_data->iteration);
		} else {
			$user_id = $transaction_data->user_id;
		}

		$id_trans = trim($decode_parameters['Ds_AuthorisationCode']);
		$answer = $decode_parameters['Ds_Response'];
		$Ds_Merchant_Identifier = (isset($decode_parameters['Ds_Merchant_Identifier']) && !empty($decode_parameters['Ds_Merchant_Identifier'])) ? $decode_parameters['Ds_Merchant_Identifier'] : '';

		$condicion = $local_signature === $ds_signature;

		//Fallo de Redsys - Los parámetros no coinciden
		if (!$condicion) {
			$notes = [];
			$notes[] = 'Clave local: ' . $key;
			$notes[] = 'Firmas local: ' . $local_signature . " - remota: " . $ds_signature . " clave de firma: " . $key;

			return [
				'success' => false,
				'has_split_payment' => $has_split_payment,
				'has_subscription' => $has_subscription,
				'notes' => $notes,
				'order_id' => $transaction_data->order_id,
				'iteration' => $transaction_data->iteration,
				'transaction_type' => $transaction_data->transaction_type,
				'card' => []
			];
		}


		//Devolución
		if ($transaction_data->transaction_type == '3') {
			return [
				'success' => true,
				'has_split_payment' => $has_split_payment,
				'has_subscription' => $has_subscription,
				'notes' => [],
				'order_id' => $transaction_data->order_id,
				'iteration' => $transaction_data->iteration,
				'transaction_type' => $transaction_data->transaction_type,
				'card' => []
			];
		}

		$answer = intval($answer);

		//Operación correcta de Redsys
		if ($answer <= 99) {
			$card = [];
			if ($transaction_data->iteration == 0 && ($has_split_payment || $add_payment_method || $has_subscription) && !empty($Ds_Merchant_Identifier)) {
				$card = $this->get_payment_card($Ds_Merchant_Identifier, $decode_parameters, $user_id, $transaction_data->order_id);
			}

			$notes = [];
			/* translators: %s/%d: valor dinámico */
			$notes[] = sprintf(__('Redsys pago correcto, código %s', "destaca-imagen-pago-a-plazos-para-redsys"), $id_trans);

			return [
				'success' => true,
				'has_split_payment' => $has_split_payment,
				'has_subscription' => $has_subscription,
				'notes' => $notes,
				'order_id' => $transaction_data->order_id,
				'iteration' => $transaction_data->iteration,
				'transaction_type' => $transaction_data->transaction_type,
				'card' => $card
			];

			//Redsys - La operación no es correcta
		} else {

			$notes = [];
			$notes[] = 'La respuesta es: ' . $answer . " - Authcode recibido: " . $id_trans . " - Error: " . $answer;

			return [
				'success' => false,
				'has_split_payment' => $has_split_payment,
				'has_subscription' => $has_subscription,
				'notes' => $notes,
				'order_id' => $transaction_data->order_id,
				'iteration' => $transaction_data->iteration,
				'transaction_type' => $transaction_data->transaction_type,
				'card' => []
			];
		}
	}

	/**
	 * Extrae la información de la tarjeta de crédito del pago recibido
	 * 
	 * @param string $token Identificador de la tarjeta
	 * @param array $decode_parameters Datos devuelto por Redsys
	 * @param int $user_id Id del usuario
	 * @param mixed $order_id Id del pedido o 'add_new_payment' en caso de ser desde la pantalla de nuevo método de pago
	 */
	private function get_payment_card($token, $decode_parameters, $user_id, $order_id)
	{

		$Ds_Card_Brand = isset($decode_parameters['Ds_Card_Brand']) ? $decode_parameters['Ds_Card_Brand'] : '';
		$Ds_Card_Number = isset($decode_parameters['Ds_Card_Number']) ? $decode_parameters['Ds_Card_Number'] : 'xxxx';
		$Ds_ExpiryDate = isset($decode_parameters['Ds_ExpiryDate']) ? $decode_parameters['Ds_ExpiryDate'] : '';
		$txnid = isset($decode_parameters['Ds_Merchant_Cof_Txnid']) ? $decode_parameters['Ds_Merchant_Cof_Txnid'] : '';

		$supplier = $this->get_card_supplier($Ds_Card_Brand);
		$Ds_Card_Number_4 = substr($Ds_Card_Number, -4);
		$expiry_year = '20' . substr($Ds_ExpiryDate, 0, 2);
		$expiry_month = substr($Ds_ExpiryDate, -2);


		return [
			'token' => $token,
			'supplier' => $supplier,
			'last_4' => $Ds_Card_Number_4,
			'expiry_month' => $expiry_month,
			'expiry_year' => $expiry_year,
			'txnid' => $txnid,
			'user_id' => $user_id,
			'order_id' => $order_id
		];
	}

	/**
	 * Genera la cantidad en el formato de redsys (sin decimales, las últimas dos posiciones son estos)
	 * 
	 * @param float $amount Cantidad del pago
	 */
	private function prepare_amount($amount)
	{
		return intval(round($amount * 100));
	}

	/**
	 * Obtiene el código de pedido que se le envía a Redsys. Formato <PEDIDO-8><MARCA-TIEMPO-4> Se añade un rand al principio para evitar duplicados
	 * 
	 * @param obj $order Pedido de Woocommerce
	 * @param int $iteration Iteración del pago del pedido
	 */
	private function prepare_ds_order($order, $iteration = 0)
	{
		$transaction_id = str_pad($order->get_id(), 12, '0', STR_PAD_LEFT);
		$transaction_id1 = wp_rand(1, 999); // lets to create a random number.
		$transaction_id2 = substr_replace($transaction_id, $transaction_id1, 0, -9); // new order number.
		return $transaction_id2;
	}

	/**
	 * Obtiene el código pedido para redsys de añadir una nueva tarjeta
	 */
	private function prepare_ds_card()
	{
		$transaction_id = str_pad(gmdate('is'), 12, '0', STR_PAD_LEFT);
		$transaction_id1 = wp_rand(1, 999); // lets to create a random number.
		$transaction_id2 = substr_replace($transaction_id, $transaction_id1, 0, -9); // new order number.
		return $transaction_id2;
	}

	/**
	 * Comprueba si el pedido tiene pagos aplazados
	 * 
	 * @param obj $order Pedido de Woocommerce
	 * @param int $iteration Iteración del pago del pedido
	 */
	private function is_split_payment($order, $iteration)
	{
		if ($iteration > 0)
			return true;

		$split_payment_data = $order->get_meta('_rwsp_payment_schedule', true);
		return !empty($split_payment_data);
	}

	/**
	 * Prepara los datos personalizados que se enviar al pago para luego procesarlos en el callback
	 * 
	 * @param obj $order Pedido de Woocommerce
	 * @param int $iteration Iteración del pago del pedido
	 * @param int $transaction_type Tipo de operación
	 * @param bool $add_payment_method Cierto si la operación es añadir una nueva tarjeta
	 */
	private function prepare_merchant_data($order, $iteration, $transaction_type, $add_payment_method)
	{
		if ($add_payment_method) {
			$data = [
				'order_id' => 'add_payment_method',
				'iteration' => 0,
				'user_id' => get_current_user_id(),
				'transaction_type' => $transaction_type
			];
		} else {

			$data = [
				'order_id' => $order->get_id(),
				'iteration' => $iteration,
				'transaction_type' => $transaction_type
			];
		}

		$data = json_encode($data);
		$data = urlencode(base64_encode($data));
		return $data;
	}

	/**
	 * Obtiene la descripción para Redsys
	 * 
	 * @param obj $order Pedido de Woocommerce
	 * @param int $iteration Iteración del pago del pedido
	 * @param bool $add_payment_method Cierto si la operación es añadir una nueva tarjeta
	 * 
	 */
	private function get_redsys_description($order, $iteration, $add_payment_method)
	{
		if ($add_payment_method)
			return sprintf(__('Añadir nueva tarjeta', 'destaca-imagen-pago-a-plazos-para-redsys'));
		if ($iteration == 'suscription')
			/* translators: %s/%d: valor dinámico */
			return sprintf(__('Pago de suscripción pedido #%s', 'destaca-imagen-pago-a-plazos-para-redsys'), $order->get_id());

		$split_payment_data = $order->get_meta('_rwsp_payment_schedule', true);
		if (empty($split_payment_data))
			/* translators: %s/%d: valor dinámico */
			return sprintf(__('Pedido %s', 'destaca-imagen-pago-a-plazos-para-redsys'), $order->get_id());

		/* translators: %s/%d: valor dinámico */
		return sprintf(__('Pago #%1$d - Pedido %2$s', 'destaca-imagen-pago-a-plazos-para-redsys'), ($iteration + 1), $order->get_id());
	}

	/**
	 * Obtiene la url del callback de Redsys
	 */
	private function get_callback_url()
	{
		$callback_url = str_replace('https:', 'http:', home_url('/'));
		if ($this->https)
			$callback_url = str_replace('http:', 'https:', home_url('/'));

		$callback_url = apply_filters('rwsp_callback_url', $callback_url);
		$callback_url = add_query_arg('wc-api', 'red_woo_split_payment', $callback_url);

		Redsys_WC_Split_Payment_Logger::instance()->debug($callback_url);

		return $callback_url;
	}

	/**
	 * Preprocesa los datos personalizados devueltos por redsys
	 * 
	 * @param string $encode_data Datos personalizados devueltos por Redsys
	 */
	private function parse_merchant_data_callback($encoded_data)
	{
		$encoded_data = base64_decode(urldecode($encoded_data));
		return json_decode($encoded_data);
	}

	/*UTILIDADES REDSYS*/

	function generate_merchant_parameters($args)
	{
		$json = $this->array_to_json($args);
		return $this->encode_base64($json);
	}

	function generate_merchant_signature($key, $ds_order, $entrada)
	{

		$key = $this->decode_base64($key);
		// Get key with Order and key
		$key = $this->encrypt_3DES($ds_order, $key);
		// Generated Hmac256 of Merchant Parameter
		$res = $this->hmac256($entrada, $key);

		// Base64 encoding
		return $this->encode_base64($res);
	}

	function array_to_json($data)
	{
		return json_encode($data);
	}

	function string_to_array($datos_decod)
	{
		return json_decode($datos_decod, true);
	}

	function encode_base64($data)
	{
		return base64_encode($data);
	}

	function decode_base64($data)
	{
		$data = base64_decode($data);
		return $data;
	}

	function decode_merchant_parameters($datos)
	{
		$decodec = $this->base64_url_decode($datos);
		return $decodec;
	}

	function encrypt_3DES($data, $key)
	{
		$iv = "\0\0\0\0\0\0\0\0";
		$data_padded = $data;

		if (strlen($data_padded) % 8) {
			$data_padded = str_pad($data_padded, strlen($data_padded) + 8 - strlen($data_padded) % 8, "\0");
		}

		return openssl_encrypt($data_padded, "DES-EDE3-CBC", $key, OPENSSL_RAW_DATA | OPENSSL_NO_PADDING, $iv);
	}

	function hmac256($data, $key)
	{
		$res = hash_hmac('sha256', $data, $key, true);//(PHP 5 >= 5.1.2)

		return $res;
	}

	function base64_url_decode($input)
	{
		return base64_decode(strtr($input, '-_', '+/'));
	}

	function base64_url_encode($input)
	{
		return strtr(base64_encode($input), '+/', '-_');
	}

	function create_merchant_signature_notif($key, $datos)
	{
		$key = $this->decode_base64($key);
		$decodificados = $this->base64_url_decode($datos);
		$ds_order = $this->get_order_notif($this->string_to_array($decodificados));
		$key = $this->encrypt_3DES($ds_order, $key);
		$res = $this->hmac256($datos, $key);

		return $this->base64_url_encode($res);
	}



	/**
	 * Obtiene el proveedor de la tarjeta
	 */
	function get_card_supplier($card_id)
	{
		switch ($card_id) {
			case '1':
				return 'Visa';
			case '2':
				return 'MasterCard';
			case '6':
				return 'Diners';
			case '8':
				return 'Amex';
			case '9':
				return 'JCB';
			case '22':
				return 'UPI';
			default:
				return __('Desconocido', "destaca-imagen-pago-a-plazos-para-redsys");
		}
	}

	function get_order_notif($args)
	{
		return (empty($args['Ds_Order'])) ? $args['DS_ORDER'] : $args['Ds_Order'];
	}

}