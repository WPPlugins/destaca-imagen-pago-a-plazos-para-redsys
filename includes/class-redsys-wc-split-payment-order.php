<?php

if (!defined('ABSPATH')) {
    exit;
}

class Redsys_WC_Split_Payment_Order
{
    function __construct()
    {
        $this->init();
    }

    /**
     * Inicialización de hooks
     */
    function init()
    {
        add_action('init', array($this, 'register_partial_payment_order_status'));
        add_action('add_meta_boxes', array($this, 'add_schedule_meta_box'), 10, 2);
        add_action('admin_enqueue_scripts', array($this, 'admin_order_javascript'));
        add_filter('wc_order_statuses', array($this, 'add_partial_payment_to_order_statuses'));
        add_action('rwsp_cron_payments', array($this, 'cron_payments'), 10);
        add_action('wp_ajax_rwsp_retry_payment', array($this, 'ajax_retry_payment'));
    }

    /**
     * Custom Status a los pedidos
     */
    function register_partial_payment_order_status()
    {
        register_post_status('wc-partially-paid', array(
            'label' => __('Parcialmente pagado', "destaca-imagen-pago-a-plazos-para-redsys"),
            'public' => true,
            'show_in_admin_status_list' => true,
            'show_in_admin_all_list' => true,
            'exclude_from_search' => false,
            /* translators: %s/%d: valor dinámico */
            'label_count' => _n_noop('Parcialmente pagado <span class="count">(%s)</span>', 'Parcialmente pagados <span class="count">(%s)</span>', "destaca-imagen-pago-a-plazos-para-redsys")
        ));

        register_post_status('wc-partially-error', array(
            'label' => __('Parcialmente pagado con errores', "destaca-imagen-pago-a-plazos-para-redsys"),
            'public' => true,
            'show_in_admin_status_list' => true,
            'show_in_admin_all_list' => true,
            'exclude_from_search' => false,
            /* translators: %s/%d: valor dinámico */
            'label_count' => _n_noop('Parcialmente pagado con errores <span class="count">(%s)</span>', 'Parcialmente pagados con errores <span class="count">(%s)</span>', "destaca-imagen-pago-a-plazos-para-redsys")
        ));
    }

    /**
     * Añade el nuevo estado a la lista de woocommerce
     */
    function add_partial_payment_to_order_statuses($order_statuses)
    {
        $new_order_statuses = array();
        foreach ($order_statuses as $key => $status) {
            $new_order_statuses[$key] = $status;
            if ('wc-pending' === $key) {
                $new_order_statuses['wc-partially-paid'] = __('Parcialmente pagado', "destaca-imagen-pago-a-plazos-para-redsys");
                $new_order_statuses['wc-partially-error'] = __('Parcialmente pagado con errores', "destaca-imagen-pago-a-plazos-para-redsys");
            }
        }
        return $new_order_statuses;
    }

    /**
     * Comprueba si el pedido tiene pago a plazos y muestra el calendario en el pedido (backend)
     */
    function add_schedule_meta_box($screen, $post_or_order_object)
    {
        if ($screen != 'woocommerce_page_wc-orders' && $screen != 'shop_order')
            return;

        if (class_exists('\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController') && wc_get_container()->get(Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class)->custom_orders_table_usage_is_enabled()) {
            $screen = wc_get_page_screen_id('shop-order');
            $schedule = $post_or_order_object->get_meta('_rwsp_payment_schedule', true);
        } else {
            $screen = 'shop_order';
            $order = wc_get_order($post_or_order_object->ID);
            $schedule = $order->get_meta('_rwsp_payment_schedule', true);
        }

        if (empty($schedule))
            return;

        add_meta_box(
            'rwsp_payment_schedule',
            __('Calendario de pagos', "destaca-imagen-pago-a-plazos-para-redsys"),
            array($this, 'schedule_meta_box'),
            $screen,
            'side',
            'core'
        );
    }

    /**
     * Mostramos el metabox del calendario de pagos
     */
    function schedule_meta_box($post_or_order_object)
    {
        $order = ($post_or_order_object instanceof WP_Post) ? wc_get_order($post_or_order_object->ID) : $post_or_order_object;
        $this->schedule_meta_box_content($order);
    }

    /**
     * Contenido del metabox del calendario
     * 
     * @param int $order Pedido
     */
    function schedule_meta_box_content($order)
    {

        $schedule = $order->get_meta('_rwsp_payment_schedule');
        ?>
        <table style="width: 100%; text-align: left;">
            <thead>
                <tr>
                    <th><?php echo esc_html__('Fecha', "destaca-imagen-pago-a-plazos-para-redsys"); ?></th>
                    <th><?php echo esc_html__('Cantidad', "destaca-imagen-pago-a-plazos-para-redsys"); ?></th>
                    <th><?php echo esc_html__('Estado', "destaca-imagen-pago-a-plazos-para-redsys"); ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $iteration = 0;
                foreach ($schedule as $timestamp => $payment):
                    ?>
                    <tr>
                        <td>
                            <?php
                            if ($timestamp == 0)
                                echo esc_html(RWCSP_Tools()->format_date(\Carbon\Carbon::parse($order->get_date_created())->format('d-m-Y')));
                            else if ($timestamp == '9999999999')
                                echo esc_html__('Pago final', "destaca-imagen-pago-a-plazos-para-redsys");
                            else
                                echo esc_html(RWCSP_Tools()->format_date($payment['date_str']));
                            ?>
                        </td>
                        <td><?php echo wp_kses_post(wc_price($payment['total'])); ?></td>
                        <td><?php
                        switch ($payment['state']) {
                            case 'success':
                                echo esc_html__('Correcto', "destaca-imagen-pago-a-plazos-para-redsys");
                                break;
                            case 'error':
                                echo esc_html__('Error', "destaca-imagen-pago-a-plazos-para-redsys");
                                break;
                            case 'pending':
                                echo esc_html__('Pendiente', "destaca-imagen-pago-a-plazos-para-redsys");
                                break;
                            default:
                                break;
                        }
                        ?></td>
                        <td>
                            <?php
                            $retry = false;
                            if ($payment['state'] == 'error') {
                                $retry = true;
                            } else if ($payment['state'] == 'pending' && $timestamp != '0' && $timestamp != '9999999999') {
                                $now = \Carbon\Carbon::now();
                                $payment_date = \Carbon\Carbon::createFromFormat("d-m-Y", $payment['date_str']);
                                if ($now > $payment_date)
                                    $retry = true;
                            }
                            ?>
                            <?php if ($retry): ?><a href="" class="rwsp_retry_failed"
                                    data-iteration="<?php echo esc_attr($iteration); ?>"><?php echo esc_html__('Reintentar', "destaca-imagen-pago-a-plazos-para-redsys") ?></a><?php endif; ?>
                        </td>
                    </tr>

                    <?php
                    $iteration++;
                endforeach;
                ?>
            </tbody>
        </table>

        <div id="rwsp_retry_fail" class="modal rwsp_modal">
            <h3 class="rwsp_modal_title"><?php echo esc_html__('CONFIRMAR', "destaca-imagen-pago-a-plazos-para-redsys"); ?></h3>
            <div class="rwsp_modal_body">
                <p><?php echo esc_html__('¿Seguro que quieres volver a intentar el pago seleccionado?', "destaca-imagen-pago-a-plazos-para-redsys"); ?>
                </p>
            </div>
            <div class="rwsp_modal_buttons">
                <a id="btn_rwsp_confirm_retry" class="rwsp_modal_confirm"
                    href="#"><?php echo esc_html__('Confirmar', "destaca-imagen-pago-a-plazos-para-redsys"); ?></a>
                <a class="rwsp_modal_cancel" href="#"
                    rel="modal:close"><?php echo esc_html__('Cancelar', "destaca-imagen-pago-a-plazos-para-redsys"); ?></a>
            </div>
        </div>

        <?php
    }

    /**
     * Añade el javascript necesario a la pantalla de administrar el pedido
     */
    function admin_order_javascript()
    {

        if ('shop_order' != get_current_screen()->id && 'woocommerce_page_wc-orders' != get_current_screen()->id)
            return;

        //Nueva versión de Woocommerce
        if ('woocommerce_page_wc-orders' == get_current_screen()->id) {
            if (!isset($_GET['id'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                return;
            $order = wc_get_order(absint(wp_unslash($_GET['id']))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lectura de solo consulta del pedido en pantalla de administración
        } else {
            global $post;
            $order = wc_get_order($post->ID);
        }

        $schedule = $order->get_meta('_rwsp_payment_schedule');
        if (empty($schedule))
            return;

        $deps = array('jquery', 'rwsp-jquery-modal');
        wp_enqueue_script('rwsp-admin-order', RWSP_URL . '/js/rwsp-admin-order.js', $deps, RWSP_VERSION, true);
        wp_localize_script('rwsp-admin-order', 'rwspOrder', array(
            'orderId' => absint($order->get_id()),
            'nonce' => wp_create_nonce('rwsp_security_nonce'),
        ));
    }

    /**
     * Reintenta un pago fallido
     */
    function ajax_retry_payment()
    {
        Redsys_WC_Split_Payment_Logger::instance()->debug("ajax_retry_payment");
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['security'] ?? '')), 'rwsp_security_nonce'))
            wp_die('Nonce failure');

        $gateway = new Redsys_WC_Split_Payment_Gateway();

        $order = wc_get_order(absint(wp_unslash($_POST['id'] ?? 0)));
        $iteration_to_execute = absint(wp_unslash($_POST['iteration'] ?? 0));

        $split_payment_data = $order->get_meta('_rwsp_payment_schedule', true);
        if (empty($split_payment_data))
            wp_die();

        $iteration = 0;
        foreach ($split_payment_data as $payment) {
            if (
                $iteration == $iteration_to_execute && $payment['state'] == 'error'
                || $iteration == $iteration_to_execute && $payment['state'] == 'pending'
            ) {

                $gateway->send_order_payment($order, $iteration, $payment['total']);
                break;
            }
            $iteration++;
        }

        echo 'success';
        wp_die();
    }


    /**
     * Proceso cron de pagos
     */
    function cron_payments()
    {

        $date_to_compare = wp_date('d-m-Y');
        $date_to_compare = apply_filters('rwsp_cron_date', $date_to_compare);

        Redsys_WC_Split_Payment_Logger::instance()->debug(sprintf('Cron %1$s', $date_to_compare));

        $orders = wc_get_orders(array(
            'limit' => -1,
            'status' => apply_filters('rwsp_cron_status', ['wc-partially-paid', 'wc-partially-error']),
            'meta_key' => '_rwsp_payment_schedule',
            'meta_value' => $date_to_compare,
            'meta_compare' => 'LIKE',
        ));

        if (empty($orders)) {
            Redsys_WC_Split_Payment_Logger::instance()->debug("Sin pedidos");
            return;
        }

        Redsys_WC_Split_Payment_Logger::instance()->debug(sprintf('Analizando %1$s pedidos', count($orders)));

        WC()->mailer();

        $getaway = new Redsys_WC_Split_Payment_Gateway();

        foreach ($orders as $order) {
            $split_payment_data = $order->get_meta('_rwsp_payment_schedule', true);
            if (empty($split_payment_data))
                continue;

            $iteration = 0;
            foreach ($split_payment_data as &$payment) {
                if ($payment['date_str'] == $date_to_compare && $payment['state'] == 'pending') {
                    $getaway->send_order_payment($order, $iteration, $payment['total']);
                    sleep(5);
                }
                $iteration++;
            }
        }
    }
}

new Redsys_WC_Split_Payment_Order();