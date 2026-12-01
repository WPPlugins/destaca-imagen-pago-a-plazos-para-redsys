<?php

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Funciones auxiliares
 */
class Redsys_WC_Split_Payment_Tools
{

	private static $instance = null;

	/**
	 * Instancia única: cada "new" registraría de nuevo los hooks.
	 */
	public static function instance()
	{
		return self::$instance ??= new self();
	}

	/**
	 * Constructor
	 */
	private function __construct()
	{
		$this->init();
	}

	/**
	 * Inicialización de la clase
	 */
	function init()
	{
		add_action('wp_ajax_rwsp_go_to_redsys', array($this, 'go_to_redsys'));
		add_action('wp_ajax_nopriv_rwsp_go_to_redsys', array($this, 'go_to_redsys'));
	}

	/**
	 * Free: enlace a la versión PRO
	 */
	public function rwsp_pro_link()
	{
		echo '<a class="rwsp_pro_link" href="https://shop.destacaimagen.com/producto/plugin-redsys-woocommerce/?utm_source=wp_plugin&utm_medium=inside_plugin&utm_campaign=redsys_360_free" target="_blank">' . esc_html(apply_filters('rwsp_sc_upgrade_to_pro', __('PRO', 'destaca-imagen-pago-a-plazos-para-redsys'))) . '</a>';
	}

	/**
	 * Free: tabla comparativa Free / PRO de la configuración de la pasarela
	 */
	public function rwsp_pro_comparison()
	{
		return '<div class="rwsp_pro_comparison">
				<div class="rwsp_free">
					<h4>Versión gratuita</h4>
					<ul>
						<li>Cobro básico Redsys</li>
						<li>Pagos fraccionados<br><span>Solo productos simples</span></li>
					</ul>
				</div>
				<div class="rwsp_pro">
					<h4>Versión Pro</h4>
					<ul>
						<li>Cobro básico Redsys</li>
						<li>Pagos fraccionados<br><span style="color:green">Productos simples y variables</span></li>
						<li>Integración con Yith Suscripciones</li>
						<li>Depósitos y reservas</li>
						<li>Calendario de pagos</li>
						<li>Ajuste de cuotas a la fecha del evento</li>
						<li>Botón paga ahora</li>
						<li><a href="https://shop.destacaimagen.com/producto/plugin-redsys-woocommerce/?utm_source=wp_plugin&utm_medium=inside_plugin&utm_campaign=redsys_360_free" target="_blank" class="button button-link">Conseguir Pro</a></li>
					</ul>
				</div>
			</div>';
	}

	/**
	 * Redirige a redsys tras crear el formulario con los parámeteros que se envían por $_GET
	 */
	function go_to_redsys()
	{

		if (!check_ajax_referer('rwsp_security_nonce')) {
			wp_die('Nonce error');
		}

		foreach ($_GET as $param_key => $param) {
			if (in_array($param_key, array('Ds_SignatureVersion', 'Ds_MerchantParameters', 'Ds_Signature')))
				$redsys_args_preparado[] = '<input type="hidden" name="' . esc_attr($param_key) . '" value="' . esc_attr(sanitize_text_field(wp_unslash($param))) . '" />';
		}
		?>
		<form action="<?php echo isset($_GET['gateway']) ? esc_url(esc_url_raw(wp_unslash($_GET['gateway']))) : ''; ?>" method="post" id="redsys_form" name="redsys_form" target="_top">
			<?php echo wp_kses(implode('', $redsys_args_preparado), array('input' => array('type' => array(), 'name' => array(), 'value' => array()))); ?>
		</form>
		<?php
		// Página intermedia sin wp_head/wp_footer: se registra el script y se imprime con la API de WordPress
		wp_register_script('rwsp-go-to-redsys', RWSP_URL . '/js/rwsp-go-to-redsys.js', array(), RWSP_VERSION, false);
		wp_print_scripts('rwsp-go-to-redsys');
		wp_die();
	}

	/**
	 * Formatea la fecha del calendario de pagos al formato configurado en Wordpress
	 * @param string $date_str Fecha en formato d-m-Y
	 */
	function format_date($date_str)
	{
		$configured_format = get_option('date_format');
		$lang = get_locale();
		return ucfirst(\Carbon\Carbon::createFromFormat('d-m-Y', $date_str)->locale($lang)->translatedFormat($configured_format));
	}

	/**
	 * Obtiene la posición en la que iría un nuevo pago manual
	 * @param $order Pedidos
	 */
	function get_new_iteration_index($order)
	{
		$schedule = $order->get_meta('_rwsp_payment_schedule');
		if (!$schedule)
			return -1;

		return count(array_keys($schedule)) - 1;
	}


	/**
	 * Obtiene el total de la última iteración (pago manual)
	 * @param $schedule Calendario
	 */
	function get_manual_iteration_total($schedule)
	{
		foreach ($schedule as $payment_time => $payment) {
			if ($payment_time == '9999999999')
				return $payment['total'];
		}

		return 0;
	}


	/**
	 * Comprueba si es un checkout como invitado
	 */
	function is_guest_checkout()
	{
		if (function_exists('is_woocommerce') && is_checkout() && !is_user_logged_in() && 'yes' !== get_option('woocommerce_enable_signup_and_login_from_checkout')) {
			return true;
		}
		return false;
	}

	/**
	 * Comprueba si el carr
	 */
	function is_split_payment_cart()
	{
		$splitter = Redsys_WC_Split_Payment_Splitter::instance();

		if (empty(WC()->cart))
			return false;

		foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
			$product_schedule = $splitter->get_cart_item_schedule($cart_item_key, $cart_item, false);
			if ($product_schedule)
				return true;
		}

		return false;
	}

}

Redsys_WC_Split_Payment_Tools::instance();