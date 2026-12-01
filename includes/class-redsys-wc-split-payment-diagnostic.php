<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Diagnóstico de configuración de Redsys integrado en la pantalla de ajustes
 * del gateway (WooCommerce > Ajustes > Pagos > Redsys pago aplazado).
 *
 * Flujo:
 *   Paso 1 – Tokenización con pago de 0 €
 *   Paso 2 – Pago directo MIT usando el token del paso 1
 *
 * Los resultados se guardan en wp_options con las claves rwsp_diag_*.
 *
 * La sección se inyecta en admin_footer (fuera de #mainform) y el JS la mueve
 * justo después del formulario, situándola visualmente debajo del botón de
 * guardar sin interferir con el submit del gateway.
 */
class Redsys_WC_Split_Payment_Diagnostic
{

    const GATEWAY_ID = 'red_woo_split_payment';
    const OPTION_STEP1_STATUS = 'rwsp_diag_step1_status';
    const OPTION_STEP1_DATA = 'rwsp_diag_step1_data';
    const OPTION_STEP2_STATUS = 'rwsp_diag_step2_status';
    const OPTION_STEP2_DATA = 'rwsp_diag_step2_data';

    public function __construct()
    {
        // Panel inyectado en admin_footer (fuera de #mainform); el JS lo mueve
        // justo después del formulario, visualmente debajo del botón de guardar.
        add_action('admin_footer', [$this, 'render_admin_footer']);

        // Callback servidor-a-servidor de Redsys (paso 1)
        add_action('woocommerce_api_rwsp_diagnostic', [$this, 'handle_step1_callback']);

        // AJAX handlers
        add_action('wp_ajax_rwsp_diagnostic_init_step1', [$this, 'handle_init_step1_ajax']);
        add_action('wp_ajax_rwsp_diagnostic_step2', [$this, 'handle_step2_ajax']);
        add_action('wp_ajax_rwsp_diagnostic_reset', [$this, 'handle_reset_ajax']);

        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);

        add_action('admin_init', [$this, 'manage_restrict_diagnostic']);
    }

    function manage_restrict_diagnostic()
    {
        $current_version = RWSP_VERSION;


        $installed_version = get_option('rwsp_plugin_version', false);
        $diagnostic_status = get_option('rwsp_diagnostic_status', false);

        // Si el estado ya está definido (ya es 'pending', 'exent' o 'completed'), no hacemos nada más
        if (false !== $diagnostic_status) {
            return;
        }

        // CASO A: Instalación completamente nueva 
        $gw_configuration = get_option('woocommerce_red_woo_split_payment_settings', false);

        if (false === $installed_version && false === $gw_configuration) {
            update_option('rwsp_plugin_version', $current_version);
            update_option('rwsp_diagnostic_status', 'pending');
            return; // Terminamos aquí para instalaciones limpias
        }

        // CASO B: Usuario antiguo o actualización
        if (false === $diagnostic_status) {
            if (!empty($gw_configuration)) {
                // Es un usuario antiguo con el plugin ya configurado
                update_option('rwsp_diagnostic_status', 'done');
            } else {
                // Por si acaso no tenía versión pero tampoco pasarela configurada
                update_option('rwsp_diagnostic_status', 'pending');
            }
        }

        // Actualizamos la versión para que este bloque no vuelva a correr en la próxima carga
        update_option('rwsp_plugin_version', $current_version);
    }

    // -------------------------------------------------------------------------
    // Assets
    // -------------------------------------------------------------------------

    public function enqueue_scripts($hook)
    {
        if ($hook !== 'woocommerce_page_wc-settings')
            return;
        if (!isset($_GET['tab']) || $_GET['tab'] !== 'checkout') // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navegación de solo lectura por la pantalla de ajustes
            return;
        if (!isset($_GET['section']) || $_GET['section'] !== self::GATEWAY_ID) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navegación de solo lectura por la pantalla de ajustes
            return;

        wp_enqueue_script(
            'rwsp-diagnostic',
            RWSP_URL . '/js/rwsp-diagnostic.js',
            ['jquery'],
            RWSP_VERSION,
            true
        );
        wp_localize_script('rwsp-diagnostic', 'rwspDiag', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('rwsp_diagnostic_nonce'),
        ]);
    }

    // -------------------------------------------------------------------------
    // Footer injection
    // -------------------------------------------------------------------------

    /**
     * Inyecta el panel en admin_footer, oculto.
     * El JS lo mueve justo después de #mainform en cuanto el DOM está listo.
     */
    public function render_admin_footer()
    {
        if (!is_admin())
            return;
        if (!isset($_GET['page'], $_GET['tab'], $_GET['section'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navegación de solo lectura por la pantalla de ajustes
            return;
        if ($_GET['page'] !== 'wc-settings') // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navegación de solo lectura por la pantalla de ajustes
            return;
        if ($_GET['tab'] !== 'checkout') // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navegación de solo lectura por la pantalla de ajustes
            return;
        if ($_GET['section'] !== self::GATEWAY_ID) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navegación de solo lectura por la pantalla de ajustes
            return;

        //Video
        echo '<div id="rwsp-diag-panel-video" style="display:none;">';
        $this->render_installation_video();
        echo '</div>';

        //Diagnóstico
        echo '<div id="rwsp-diag-panel" style="display:none;">';
        $this->render_diagnostic_ui();
        echo '</div>';
    }

    // -------------------------------------------------------------------------
    // Helpers – gateway / payment instances
    // -------------------------------------------------------------------------

    private function get_gateway()
    {
        if (!function_exists('WC'))
            return null;
        $gateways = WC()->payment_gateways()->payment_gateways();
        return isset($gateways[self::GATEWAY_ID]) ? $gateways[self::GATEWAY_ID] : null;
    }

    private function get_payment_instance()
    {
        $gw = $this->get_gateway();
        if (!$gw)
            return null;
        return new Redsys_WC_Split_Payment_Payment(
            $gw->key,
            $gw->fuc,
            $gw->currency,
            $gw->terminal,
            $gw->merchantName,
            $gw->forceHTTPS == 'https'
        );
    }

    private function get_gateway_form_address()
    {
        $gw = $this->get_gateway();
        if (!$gw)
            return '';
        return ($gw->environment === 'Sis-t')
            ? 'https://sis-t.redsys.es:25443/sis/realizarPago/utf-8'
            : 'https://sis.redsys.es/sis/realizarPago/utf-8';
    }

    private function get_gateway_rest_address()
    {
        $gw = $this->get_gateway();
        if (!$gw)
            return '';
        return ($gw->environment === 'Sis-t')
            ? 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST'
            : 'https://sis.redsys.es/sis/rest/trataPeticionREST';
    }

    private function get_diagnostic_callback_url()
    {
        $gw = $this->get_gateway();
        $callback_url = home_url('/');
        $callback_url = apply_filters('rwsp_callback_url', $callback_url);
        $url = add_query_arg('wc-api', 'rwsp_diagnostic', $callback_url);

        if ($gw && $gw->forceHTTPS == 'https') {
            $url = str_replace('http:', 'https:', $url);
        } else {
            $url = str_replace('https:', 'http:', $url);
        }
        return $url;
    }

    private function get_settings_url($extra_args = [])
    {
        return add_query_arg(
            array_merge([
                'page' => 'wc-settings',
                'tab' => 'checkout',
                'section' => self::GATEWAY_ID,
            ], $extra_args),
            admin_url('admin.php')
        );
    }

    private function generate_order_number()
    {
        $ts = str_pad(gmdate('is'), 12, '0', STR_PAD_LEFT);
        $rand = wp_rand(1, 999);
        return substr_replace($ts, $rand, 0, -9);
    }

    /**
     * Sufijo de entorno ('live' | 'test') según el campo "environment" de la
     * pasarela, usado para mantener el estado del diagnóstico separado entre
     * el modo de pruebas y el modo de producción.
     */
    private function get_env_suffix($gw = null)
    {
        if ($gw === null) {
            $gw = $this->get_gateway();
        }
        return ($gw && $gw->environment === 'Sis') ? 'live' : 'test';
    }

    /**
     * Devuelve el nombre real de la opción (wp_options) para el entorno actual.
     */
    private function get_option_key($base_option, $gw = null)
    {
        return $base_option . '_' . $this->get_env_suffix($gw);
    }

    /**
     * Guarda el estado del diagnóstico sin autocarga (no se lee en cada petición de WordPress).
     */
    private function save_state($base_option, $gw, $value)
    {
        update_option($this->get_option_key($base_option, $gw), $value, false);
    }

    /**
     * Elimina el token de tarjeta del test: solo hace falta hasta que Redsys responde al pago de prueba.
     */
    private function discard_step1_token($gw, $step1_data)
    {
        unset($step1_data['token']);
        $this->save_state(self::OPTION_STEP1_DATA, $gw, $step1_data);
    }

    // -------------------------------------------------------------------------
    // Step 1 – Tokenización (0 €)
    // -------------------------------------------------------------------------

    /**
     * AJAX: genera los parámetros de Redsys y los devuelve como JSON.
     * El JS crea el formulario dinámicamente evitando cualquier anidamiento.
     */
    public function handle_init_step1_ajax()
    {
        check_ajax_referer('rwsp_diagnostic_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(['message' => __('Sin permisos suficientes.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        $gw = $this->get_gateway();
        if (!$gw) {
            wp_send_json_error(['message' => __('Pasarela no configurada.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        if (empty($gw->key)) {
            wp_send_json_error(['message' => __('Clave secreta no configurada.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        if (empty($gw->fuc)) {
            wp_send_json_error(['message' => __('Código FUC de comercio no configurado.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        if (empty($gw->merchantName)) {
            wp_send_json_error(['message' => __('Nombre de comercio no configurado.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        if (empty($gw->terminal)) {
            wp_send_json_error(['message' => __('Terminal no configurada.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        $payment = $this->get_payment_instance();
        $order_number = $this->generate_order_number();

        $merchant_data = urlencode(base64_encode(json_encode([
            'type' => 'rwsp_diagnostic_step1',
            'user_id' => get_current_user_id(),
        ])));

        $args = [
            'Ds_Merchant_Amount' => 0,
            'Ds_Merchant_Order' => $order_number,
            'Ds_Merchant_MerchantCode' => $gw->fuc,
            'Ds_Merchant_Currency' => 978,
            'Ds_Merchant_TransactionType' => 0,
            'Ds_Merchant_Terminal' => $gw->terminal,
            'Ds_Merchant_MerchantURL' => $this->get_diagnostic_callback_url(),
            'Ds_Merchant_UrlOK' => $this->get_settings_url(['rwsp_step1_result' => 'ok']),
            'Ds_Merchant_UrlKO' => $this->get_settings_url(['rwsp_step1_result' => 'ko', 'rwsp_nonce' => wp_create_nonce('rwsp_diagnostic_step1_ko')]),
            'Ds_Merchant_ConsumerLanguage' => '001',
            'Ds_Merchant_ProductDescription' => 'Test diagnostico Redsys Pago a Plazos',
            'Ds_Merchant_MerchantData' => $merchant_data,
            'Ds_Merchant_MerchantName' => $gw->merchantName,
            'Ds_Merchant_PayMethods' => 'C',
            'Ds_Merchant_Identifier' => 'REQUIRED',
            'DS_MERCHANT_COF_INI' => 'S',
            'DS_MERCHANT_COF_TYPE' => 'R',
        ];

        $params_base64 = $payment->generate_merchant_parameters($args);
        $signature = $payment->generate_merchant_signature($gw->key, $order_number, $params_base64);

        $this->save_state(self::OPTION_STEP1_STATUS, $gw, 'pending');
        delete_option($this->get_option_key(self::OPTION_STEP1_DATA, $gw));
        delete_option($this->get_option_key(self::OPTION_STEP2_STATUS, $gw));
        delete_option($this->get_option_key(self::OPTION_STEP2_DATA, $gw));

        wp_send_json_success([
            'gateway' => $this->get_gateway_form_address(),
            'fields' => [
                'Ds_SignatureVersion' => 'HMAC_SHA256_V1',
                'Ds_MerchantParameters' => $params_base64,
                'Ds_Signature' => $signature,
            ],
        ]);
    }

    /**
     * Callback servidor-a-servidor de Redsys para el paso 1.
     */
    public function handle_step1_callback()
    {
        if (empty($_POST['Ds_MerchantParameters']) || empty($_POST['Ds_Signature'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- notificación servidor a servidor de Redsys, se valida por firma
            wp_die('Parámetros inválidos');
        }

        $payment = $this->get_payment_instance();
        $gw = $this->get_gateway();

        if (!$payment || !$gw) {
            wp_die('Gateway no encontrado');
        }

        $params_encoded = sanitize_text_field(wp_unslash($_POST['Ds_MerchantParameters'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- notificación servidor a servidor de Redsys, se valida por firma
        $sig_received = sanitize_text_field(wp_unslash($_POST['Ds_Signature'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- notificación servidor a servidor de Redsys, se valida por firma
        $sig_local = $payment->create_merchant_signature_notif($gw->key, $params_encoded);

        if ($sig_local !== $sig_received) {
            $this->save_state(self::OPTION_STEP1_STATUS, $gw, 'error');
            $this->save_state(self::OPTION_STEP1_DATA, $gw, [
                'error' => 'Firma inválida en la respuesta del banco.',
                'timestamp' => current_time('mysql'),
            ]);
            wp_die('Firma inválida');
        }

        $decoded_json = $payment->decode_merchant_parameters($params_encoded);
        $params = $payment->string_to_array($decoded_json);

        $response_code = isset($params['Ds_Response']) ? intval($params['Ds_Response']) : 9999;
        $token = isset($params['Ds_Merchant_Identifier']) ? sanitize_text_field($params['Ds_Merchant_Identifier']) : '';
        $txnid = isset($params['Ds_Merchant_Cof_Txnid']) ? sanitize_text_field($params['Ds_Merchant_Cof_Txnid']) : '';
        $card_brand = isset($params['Ds_Card_Brand']) ? sanitize_text_field($params['Ds_Card_Brand']) : '';
        $card_number = isset($params['Ds_Card_Number']) ? sanitize_text_field($params['Ds_Card_Number']) : '';
        $expiry = isset($params['Ds_ExpiryDate']) ? sanitize_text_field($params['Ds_ExpiryDate']) : '';
        $auth_code = isset($params['Ds_AuthorisationCode']) ? sanitize_text_field(trim($params['Ds_AuthorisationCode'])) : '';

        if ($response_code <= 99 && !empty($token)) {
            $this->save_state(self::OPTION_STEP1_STATUS, $gw, 'success');
            $this->save_state(self::OPTION_STEP1_DATA, $gw, [
                'response_code' => $response_code,
                'authorization_code' => $auth_code,
                'token' => $token,
                'txnid' => $txnid,
                'card_brand' => $card_brand,
                'card_last4' => substr($card_number, -4),
                'expiry' => $expiry,
                'timestamp' => current_time('mysql'),
            ]);
        } else {
            $this->save_state(self::OPTION_STEP1_STATUS, $gw, 'error');
            $this->save_state(self::OPTION_STEP1_DATA, $gw, [
                'response_code' => $response_code,
                'error' => empty($token)
                    /* translators: %s/%d: valor dinámico */
                    ? sprintf(__('No se recibió token. Código Redsys: %d', 'destaca-imagen-pago-a-plazos-para-redsys'), $response_code)
                    /* translators: %s/%d: valor dinámico */
                    : sprintf(__('Código de respuesta: %d', 'destaca-imagen-pago-a-plazos-para-redsys'), $response_code),
                'timestamp' => current_time('mysql'),
            ]);
        }

        wp_die('OK');
    }

    // -------------------------------------------------------------------------
    // Step 2 – Pago directo MIT
    // -------------------------------------------------------------------------

    public function handle_step2_ajax()
    {
        check_ajax_referer('rwsp_diagnostic_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(['message' => __('Sin permisos suficientes.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        $gw = $this->get_gateway();
        if (!$gw || empty($gw->key) || empty($gw->fuc)) {
            wp_send_json_error(['message' => __('Pasarela no configurada.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        $step1_status = get_option($this->get_option_key(self::OPTION_STEP1_STATUS, $gw), 'idle');
        $step1_data = get_option($this->get_option_key(self::OPTION_STEP1_DATA, $gw), []);

        if ($step1_status !== 'success' || empty($step1_data['token'])) {
            wp_send_json_error(['message' => __('El paso 1 no se completó correctamente.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        $payment = $this->get_payment_instance();
        $order_number = $this->generate_order_number();
        $token = $step1_data['token'];

        $merchant_data = urlencode(base64_encode(json_encode([
            'type' => 'rwsp_diagnostic_step2',
            'user_id' => get_current_user_id(),
        ])));

        $args = [
            'Ds_Merchant_Amount' => 20,
            'Ds_Merchant_Order' => $order_number,
            'Ds_Merchant_MerchantCode' => $gw->fuc,
            'Ds_Merchant_Currency' => 978,
            'Ds_Merchant_TransactionType' => 0,
            'Ds_Merchant_Terminal' => $gw->terminal,
            'Ds_Merchant_ConsumerLanguage' => '001',
            'Ds_Merchant_ProductDescription' => 'Test diagnostico Redsys paso 2',
            'Ds_Merchant_MerchantData' => $merchant_data,
            'Ds_Merchant_MerchantName' => $gw->merchantName,
            'Ds_Merchant_PayMethods' => 'C',
            'Ds_Merchant_Identifier' => $token,
            'Ds_Merchant_DirectPayment' => true,
            'DS_MERCHANT_EXCEP_SCA' => 'MIT',
            'DS_MERCHANT_COF_INI' => 'N',
        ];

        $params_base64 = $payment->generate_merchant_parameters($args);
        $signature = $payment->generate_merchant_signature($gw->key, $order_number, $params_base64);

        $redsys_params = [
            'Ds_SignatureVersion' => 'HMAC_SHA256_V1',
            'Ds_MerchantParameters' => $params_base64,
            'Ds_Signature' => $signature,
        ];

        try {
            $client = new \GuzzleHttp\Client();
            $headers = ['Content-Type' => 'application/x-www-form-urlencoded'];
            $request = new GuzzleHttp\Psr7\Request('POST', $this->get_gateway_rest_address(), $headers);
            $response = $client->sendAsync($request, ['form_params' => $redsys_params])->wait();
            $data = json_decode($response->getBody()->getContents(), true);

            if (empty($data['Ds_MerchantParameters']) || empty($data['Ds_Signature'])) {
                throw new \Exception(__('Respuesta de Redsys vacía o inválida.', 'destaca-imagen-pago-a-plazos-para-redsys'));
            }

            $resp_params_encoded = $data['Ds_MerchantParameters'];
            $sig_received = $data['Ds_Signature'];
            $sig_local = $payment->create_merchant_signature_notif($gw->key, $resp_params_encoded);

            if ($sig_local !== $sig_received) {
                throw new \Exception(__('Firma de respuesta inválida.', 'destaca-imagen-pago-a-plazos-para-redsys'));
            }

            $decoded_json = $payment->decode_merchant_parameters($resp_params_encoded);
            $resp_params = $payment->string_to_array($decoded_json);
            $response_code = isset($resp_params['Ds_Response']) ? intval($resp_params['Ds_Response']) : 9999;
            $auth_code = isset($resp_params['Ds_AuthorisationCode']) ? sanitize_text_field(trim($resp_params['Ds_AuthorisationCode'])) : '';
            $this->discard_step1_token($gw, $step1_data);

            if ($response_code <= 99) {
                $this->save_state(self::OPTION_STEP2_STATUS, $gw, 'success');
                $this->save_state(self::OPTION_STEP2_DATA, $gw, [
                    'response_code' => $response_code,
                    'authorization_code' => $auth_code,
                    'timestamp' => current_time('mysql'),
                ]);
                update_option('rwsp_diagnostic_status', 'done');
                wp_send_json_success([
                    'message' => sprintf(
                        /* translators: %s/%d: valor dinámico */
                        __('Pago de prueba enviado correctamente. Código de autorización: %s', 'destaca-imagen-pago-a-plazos-para-redsys'),
                        $auth_code
                    ),
                ]);
            } else {
                $this->save_state(self::OPTION_STEP2_STATUS, $gw, 'error');
                $this->save_state(self::OPTION_STEP2_DATA, $gw, [
                    'response_code' => $response_code,
                    /* translators: %s/%d: valor dinámico */
                    'error' => sprintf(__('Código de respuesta: %d', 'destaca-imagen-pago-a-plazos-para-redsys'), $response_code),
                    'timestamp' => current_time('mysql'),
                ]);
                wp_send_json_error([
                    'message' => sprintf(
                        /* translators: %s/%d: valor dinámico */
                        __('Error en el pago de prueba. Código Redsys: %d', 'destaca-imagen-pago-a-plazos-para-redsys'),
                        $response_code
                    ),
                ]);
            }
        } catch (\Exception $e) {
            $this->save_state(self::OPTION_STEP2_STATUS, $gw, 'error');
            $this->save_state(self::OPTION_STEP2_DATA, $gw, [
                'error' => $e->getMessage(),
                'timestamp' => current_time('mysql'),
            ]);
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    // -------------------------------------------------------------------------
    // Reset
    // -------------------------------------------------------------------------

    public function handle_reset_ajax()
    {
        check_ajax_referer('rwsp_diagnostic_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(['message' => __('Sin permisos suficientes.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
        }

        delete_option($this->get_option_key(self::OPTION_STEP1_STATUS));
        delete_option($this->get_option_key(self::OPTION_STEP1_DATA));
        delete_option($this->get_option_key(self::OPTION_STEP2_STATUS));
        delete_option($this->get_option_key(self::OPTION_STEP2_DATA));

        wp_send_json_success(['message' => __('Test reiniciado.', 'destaca-imagen-pago-a-plazos-para-redsys')]);
    }

    // -------------------------------------------------------------------------
    // Render
    // -------------------------------------------------------------------------

    private function render_diagnostic_ui()
    {
        $gw = $this->get_gateway();
        $step1_status = get_option($this->get_option_key(self::OPTION_STEP1_STATUS, $gw), 'idle');
        $step1_data = get_option($this->get_option_key(self::OPTION_STEP1_DATA, $gw), []);
        $step2_status = get_option($this->get_option_key(self::OPTION_STEP2_STATUS, $gw), 'idle');
        $step2_data = get_option($this->get_option_key(self::OPTION_STEP2_DATA, $gw), []);

        // Redsys redirigió a UrlKO y el callback de servidor aún no actualizó el estado.
        // Solo se modifica el estado si la URL lleva el nonce generado al iniciar el test y el usuario tiene permisos.
        if (
            $step1_status === 'pending'
            && current_user_can('manage_woocommerce')
            && isset($_GET['rwsp_nonce'], $_GET['rwsp_step1_result'])
            && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['rwsp_nonce'])), 'rwsp_diagnostic_step1_ko')
            && sanitize_key(wp_unslash($_GET['rwsp_step1_result'])) === 'ko'
        ) {
            $step1_status = 'error';
            $this->save_state(self::OPTION_STEP1_STATUS, $gw, 'error');
            $this->save_state(self::OPTION_STEP1_DATA, $gw, [
                'error' => __('El usuario canceló o hubo un error en Redsys.', 'destaca-imagen-pago-a-plazos-para-redsys'),
                'timestamp' => current_time('mysql'),
            ]);
            $step1_data = get_option($this->get_option_key(self::OPTION_STEP1_DATA, $gw), []);
        }

        $is_production = $gw && $gw->environment === 'Sis';
        $step2_locked = ($step1_status !== 'success');
        $mode_label = $is_production
            ? __('modo producción', 'destaca-imagen-pago-a-plazos-para-redsys')
            : __('modo pruebas', 'destaca-imagen-pago-a-plazos-para-redsys');
        ?>

        <h3>
            <?php esc_html_e('Test de tokenización de tarjetas y pagos fraccionados', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
            (<?php echo esc_html($mode_label); ?>)
        </h3>
        <p><?php esc_html_e('Este asistente comprueba en dos pasos que tu TPV cumple con los requisitos para que los pagos aplazados, el calendario y otras funciones avanzadas del plugin funcionen correctamente. Recuerda que debes haber solicitado a tu banco que active la tokenización de tarjetas y la operativa MIT.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
        </p>
        <p>¿Cómo lo solicito? ¿Qué es la operativa MIT? <a
                href="https://shop.destacaimagen.com/documentacion/pago-a-plazos-para-redsys/#redsys" target="_blank">
                <?php esc_html_e('Más información.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
            </a></p>

        <div style="max-width:720px;">

            <!-- ================================================================
                 PASO 1 – Tokenización
            ================================================================ -->
            <div style="border:1px solid #ddd;padding:20px;margin-bottom:16px;border-radius:4px;background:#fff;">
                <h4 style="margin-top:0;">
                    <span
                        style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;background:#2271b1;color:#fff;border-radius:50%;margin-right:8px;font-size:13px;flex-shrink:0;">1</span>
                    <?php esc_html_e('Tokenización | Guardar tarjeta sin cargos (0 €).', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                </h4>
                <p style="margin-top:0;">
                    <?php esc_html_e('Te llevaremos a la página de tu banco para que introduzcas una tarjeta. No se realizará ningún cargo. Solo comprobamos que la operativa MIT está activada y se puede guardar de forma segura para usarla después en los cobros automáticos.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                </p>

                <?php if ($step1_status === 'success'): ?>
                    <div class="notice notice-success inline" style="margin-left:0;">
                        <p>
                            <strong><?php esc_html_e('✓ Tokenización correcta', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></strong>
                            <?php if (!empty($step1_data['card_last4'])): ?>
                                &mdash;
                                <?php /* translators: %s/%d: valor dinámico */ printf(esc_html__('Tarjeta terminada en %s', 'destaca-imagen-pago-a-plazos-para-redsys'), esc_html($step1_data['card_last4'])); ?>
                            <?php endif; ?>
                            <?php if (!empty($step1_data['authorization_code'])): ?>
                                &mdash;
                                <?php /* translators: %s/%d: valor dinámico */ printf(esc_html__('Código de autorización: %s', 'destaca-imagen-pago-a-plazos-para-redsys'), esc_html($step1_data['authorization_code'])); ?>
                            <?php endif; ?>
                            <?php if (!empty($step1_data['timestamp'])): ?>
                                <br><small><?php echo esc_html($step1_data['timestamp']); ?></small>
                            <?php endif; ?>
                        </p>
                    </div>

                <?php elseif ($step1_status === 'error'): ?>
                    <div class="notice notice-error inline" style="margin-left:0;">
                        <p>
                            <strong><?php esc_html_e('✗ Error en la tokenización', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></strong>
                            <?php if (!empty($step1_data['error'])): ?>
                                &mdash; <?php echo esc_html($step1_data['error']); ?>
                            <?php endif; ?>
                            <?php if (!empty($step1_data['response_code'])): ?>
                                (<?php /* translators: %s/%d: valor dinámico */ printf(esc_html__('Código Redsys: %d', 'destaca-imagen-pago-a-plazos-para-redsys'), intval($step1_data['response_code'])); ?>)
                            <?php endif; ?>
                            <?php if (!empty($step1_data['timestamp'])): ?>
                                <br><small><?php echo esc_html($step1_data['timestamp']); ?></small>
                            <?php endif; ?>
                        </p>
                    </div>
                    <p>
                        <button type="button" id="rwsp-diag-step1-btn" class="button button-secondary">
                            <?php esc_html_e('Reintentar tokenización', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                        </button>
                    </p>

                <?php elseif ($step1_status === 'pending'): ?>
                    <div class="notice notice-info inline" style="margin-left:0;">
                        <p><?php esc_html_e('Esperando respuesta de tu banco. Si tardas más de un minuto te recomendamos reiniciar el test haciendo clic aquí.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                        </p>
                    </div>

                <?php else: ?>
                    <p>
                        <button type="button" id="rwsp-diag-step1-btn" class="button button-primary">
                            <?php esc_html_e('Iniciar test de tokenización', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                        </button>
                    </p>
                <?php endif; ?>

                <span id="rwsp-diag-step1-loading" style="display:none;margin-left:10px;vertical-align:middle;">
                    <?php esc_html_e('Redirigiendo al banco...', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                </span>
                <div id="rwsp-diag-step1-result"></div>
            </div>

            <!-- ================================================================
                 PASO 2 – Pago directo MIT (siempre visible; bloqueado si paso 1 no OK)
            ================================================================ -->
            <div
                style="border:1px solid #ddd;padding:20px;margin-bottom:16px;border-radius:4px;background:<?php echo esc_attr($step2_locked ? '#f9f9f9' : '#fff'); ?>;<?php echo esc_attr($step2_locked ? 'opacity:0.6;' : ''); ?>">

                <?php if ($step2_locked): ?>
                    <div style="pointer-events:none;"><?php endif; ?>

                    <h4 style="margin-top:0;">
                        <span
                            style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;background:<?php echo esc_attr($step2_locked ? '#aaa' : '#2271b1'); ?>;color:#fff;border-radius:50%;margin-right:8px;font-size:13px;flex-shrink:0;">2</span>
                        <?php esc_html_e('Cobro automático (0,20 €).', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                    </h4>
                    <p style="margin-top:0;">
                        <?php esc_html_e('Ahora usaremos la tarjeta guardada en el paso anterior para hacer un cobro de prueba de 0,20 € de forma automática. Así confirmamos que tu banco permite los cobros automáticos de tarjetas tokenizadas.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                    </p>

                    <?php if ($step2_locked): ?>
                        <div class="notice notice-warning inline" style="margin-left:0;">
                            <p><?php esc_html_e('Completa correctamente el paso 1 para poder ejecutar este paso.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                            </p>
                        </div>
                    </div><!-- /pointer-events:none -->

                <?php else: ?>

                    <?php if ($is_production): ?>
                        <div class="notice notice-warning inline" style="margin-left:0;">
                            <p><strong><?php esc_html_e('⚠ Atención:', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></strong>
                                <?php esc_html_e('Estás en entorno de producción. Este test realizará un cargo real de 0,20 € en la tarjeta del paso 1.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="notice notice-info inline" style="margin-left:0;">
                            <p><?php esc_html_e('Entorno de pruebas (Sis-t): no se realizará ningún cargo real.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php if ($step2_status === 'success'): ?>
                        <div class="notice notice-success inline" style="margin-left:0;margin-top:12px;">
                            <p>
                                <strong><?php esc_html_e('✓ Cobro automático correcto', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></strong>
                                <?php if (!empty($step2_data['authorization_code'])): ?>
                                    &mdash;
                                    <?php /* translators: %s/%d: valor dinámico */ printf(esc_html__('Código de autorización: %s', 'destaca-imagen-pago-a-plazos-para-redsys'), esc_html($step2_data['authorization_code'])); ?>
                                <?php endif; ?>
                                <?php if (!empty($step2_data['timestamp'])): ?>
                                    <br><small><?php echo esc_html($step2_data['timestamp']); ?></small>
                                <?php endif; ?>
                            </p>
                        </div>

                    <?php elseif ($step2_status === 'error'): ?>
                        <div class="notice notice-error inline" style="margin-left:0;margin-top:12px;">
                            <p>
                                <strong><?php esc_html_e('✗ Error en el cobro automático', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></strong>
                                <?php if (!empty($step2_data['error'])): ?>
                                    &mdash; <?php echo esc_html($step2_data['error']); ?>
                                <?php endif; ?>
                                <?php if (!empty($step2_data['response_code'])): ?>
                                    (<?php /* translators: %s/%d: valor dinámico */ printf(esc_html__('Código Redsys: %d', 'destaca-imagen-pago-a-plazos-para-redsys'), intval($step2_data['response_code'])); ?>)
                                <?php endif; ?>
                                <?php if (!empty($step2_data['timestamp'])): ?>
                                    <br><small><?php echo esc_html($step2_data['timestamp']); ?></small>
                                <?php endif; ?>
                            </p>
                        </div>
                        <p>
                            <button type="button" id="rwsp-diag-step2-btn" class="button button-secondary">
                                <?php esc_html_e('Reintentar pago de prueba', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                            </button>
                        </p>

                    <?php else: ?>
                        <p>
                            <button type="button" id="rwsp-diag-step2-btn" class="button button-primary">
                                <?php esc_html_e('Enviar pago de prueba (0,20 €)', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                            </button>
                        </p>
                    <?php endif; ?>

                    <span id="rwsp-diag-step2-loading" style="display:none;margin-left:10px;vertical-align:middle;">
                        <?php esc_html_e('Enviando...', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                    </span>
                    <div id="rwsp-diag-step2-result"></div>

                <?php endif; ?>
            </div>

            <!-- ================================================================
                 Resumen + Reiniciar
            ================================================================ -->
            <?php if ($step1_status !== 'idle'): ?>
                <div style="margin-bottom:16px;">
                    <?php if ($step1_status === 'success' && $step2_status === 'success'): ?>
                        <div class="notice notice-success inline" style="margin-left:0;margin-bottom:12px;">
                            <p><strong><?php esc_html_e('✓ Configuración correcta. El banco acepta tanto la tokenización como los pagos automáticos.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></strong>
                            </p>
                        </div>
                    <?php endif; ?>
                    <button type="button" id="rwsp-diag-reset-btn" class="button button-link-delete">
                        <?php esc_html_e('Reiniciar test', 'destaca-imagen-pago-a-plazos-para-redsys'); ?>
                    </button>
                </div>
            <?php endif; ?>

        </div><!-- max-width -->
        <?php
    }

    private function render_installation_video()
    {
        ?>
        <div style="margin-bottom:16px;">
            <h3><?php esc_html_e('¿Cómo instalar Redsys?', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></h3>
            <p><?php esc_html_e('En este tutorial te lo explicamos paso a paso.', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></p>
            <iframe width="560" height="315" src="https://www.youtube-nocookie.com/embed/8SmXVH89h6U?si=Mvej8l3lB2iff9ks"
                title="YouTube video player" frameborder="0"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
        </div>
        <?php
    }
}
