<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase que se encarga de la configuración del producto
 */
class Redsys_WC_Split_Payment_Product {

    /**
     * Constructor
     */
	function __construct(){	
        $this -> init();
	}

    /**
     * Inicialización de hooks
     */
    function init() {
        add_action('admin_enqueue_scripts', array($this, 'enqueue_custom_product_admin_script'));
        add_filter( 'woocommerce_product_data_tabs', array($this, 'rwsp_product_edit_tab'), 10, 1 );
        add_action( 'woocommerce_product_data_panels', array($this, 'rwsp_product_tab_field') );
        add_action( 'woocommerce_product_after_variable_attributes', array($this, 'add_installment_field_to_variations'),10, 3 );
        add_action( 'save_post', array($this, 'rwsp_save_simple_product'), 10, 1 );
        if ( RWSP_IS_PRO ) {
        }
    }

    function enqueue_custom_product_admin_script($hook) {
        $screen = get_current_screen();
        if ($screen && $screen->post_type === 'product' && $screen->base === 'post') {
            // Encolar un script personalizado
            wp_enqueue_script(
                'rwsp-admin-product',
                RWSP_URL . '/js/rwsp-admin-product.js',
                array('jquery'),
                RWSP_VERSION,
                true
            );
    
            // (Opcional) Pasar variables a JavaScript
            wp_localize_script('rwsp-admin-product', 'rwsp_admin_product_var', array(
                'locale' => get_locale(),
                'dateFormat' => get_option( 'date_format' )
            ));
        }
    }

    /**
     * Añade el tab de pago aplazado a la configuración del producto
     * 
     * @param array $default_tabs Tabs por defecto de la configuración del producto.
     */
    function rwsp_product_edit_tab( $default_tabs ) {
        global $post;
        $tabs = array(
            'rwsp_split_payment_data' => array(
                'label'       => esc_html__( 'Pago aplazado', 'destaca-imagen-pago-a-plazos-para-redsys' ),
                'target'      => 'rwsp_split_payment_data',
                'priority'    => 120,
                'class'       => array(),
            ),
        );
        $default_tabs = array_merge( $default_tabs, $tabs );
        return $default_tabs;
    }

    /**
     * Muestra la configuración del producto del pago apalzado. Producton normal
     */
    function rwsp_product_tab_field() {
        global $post;
        ?>
        <div style="display: none;" id="rwsp_split_payment_data" class="panel woocommerce_options_panel rwsp_split_payment_panel">
            <div class="rwsp_split_payment_options">
                <div class="rwsp_fields_container rwsp_fields_container_simple">
                    <?php
                        $this -> product_fields($post);
                     ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Añade los campos del pago aplazado para productos variables y normales
     * 
     * @param int $product Producto/variación  
     * @param string $loop Si es una variación, el loop de la variación. Si no, vacío.
     */
    function product_fields($post, $loop = '' ) {
        $woocommerce_guest_orders = get_option('woocommerce_enable_guest_checkout', 'yes');
        $split_payment_data = get_post_meta( $post->ID, '_rwsp_payment_data', true );
        $diagnostic_status = get_option('rwsp_diagnostic_status', false);
        if ( 'yes' == $woocommerce_guest_orders ) :
        ?>
            <div class="rwsp-guest-orders-warning">
                <p>Para usar el pago a plazos y la tokenización de tarjetas, los clientes necesitan tener una cuenta en tu tienda. Esto es así porque sus tarjetas se guardan de forma segura en su perfil y esto permite realizar los cobros automáticos.<br>
                    Actualmente tienes activada la opción de compra como invitado, que no es compatible con esta funcionalidad.<br>
                    Desactívala <a href="<?php echo esc_url(admin_url('admin.php?page=wc-settings&tab=account')); ?>" target="_blank">aquí</a> para que el pago a plazos funcione correctamente.</p>
            </div>
        <?php
            elseif ( 'done' !== $diagnostic_status ) :
        ?>
            <div class="rwsp-guest-orders-warning rwsp-diagnostic-warning">
                <p>Para utlizar las opciones de pago aplazado es necesario ejecutar el diagnóstico y confirmar que todo está correctamente configurado. Puedes ejecutarlo desde la pantalla de configuración del plugin <a href="<?php echo esc_url(admin_url('admin.php?page=wc-settings&tab=checkout&section=red_woo_split_payment&from=WCADMIN_PAYMENT_SETTINGS#rwsp-diag-panel')); ?>" target="_blank">aquí</a>.</p>
            </div>
        <?php
            else : 
        ?>
            <div class="rwsp-guest-orders-warning rwsp-price-empty-warning">
                <p>Completa el precio del producto para continuar</p>
            </div>

            <div class="rwsp-all-data">
                <div class="rwsp-radio">
                    <input id="rwsp-none<?php echo esc_html($loop); ?>" class="rwsp-none" <?php echo empty( $split_payment_data ) ?  'checked' : ''; ?> type="radio" name="_rwsp_payment_data<?php echo esc_html($loop); ?>" value=""><label for="rwsp-none<?php echo esc_html($loop); ?>"><?php esc_html_e( 'Desactivado', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?><i></i></label>
                </div>
                <div class="rwsp-radio">
                    <input id="rwsp-installment<?php echo esc_html($loop); ?>" class="rwsp-installment" <?php echo 'installment' == $split_payment_data ?  'checked' : ''; ?> type="radio" name="_rwsp_payment_data<?php echo esc_html($loop); ?>" value="installment"><label for="rwsp-installment<?php echo esc_html($loop); ?>"><?php esc_html_e( 'Pagar en varias cuotas iguales', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?><i></i></label>
                </div>
                <?php if ( RWSP_IS_PRO ) : ?>
                <?php else : ?>
                <div class="rwsp-radio">
                    <label for="rwsp-deposit<?php echo esc_html($loop); ?>"><span class="rwsp_pro_feat"><?php esc_html_e( 'Depósito', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></span> <?php RWCSP_Tools()->rwsp_pro_link() ?></label>
                    <span class="rwsp_pro_feature_text">Cobra un porcentaje o señal y el resto pasado un mes, o en una fecha en el calendario. O cuando tu quieras con un simple clic.</span>
                </div>
                <div class="rwsp-radio">
                    <label for="rwsp-calendar<?php echo esc_html($loop); ?>"><span class="rwsp_pro_feat"><?php esc_html_e( 'Calendario de pagos', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></span> <?php RWCSP_Tools()->rwsp_pro_link() ?></label>
                    <span class="rwsp_pro_feature_text">Elige los días de pago en el calendario. Ejemplo: Ahora 30€, el 13 de mayo 80€ y el 21 de diciembre 50€</span>
                </div>
                <?php endif; ?>
                
                <!-- Instalmments Configuration -->
                <div style="display:none;" class="rwsp-options-panel rwsp-installments-field">
                    <?php $rwsp_installments_total = get_post_meta( $post->ID, '_rwsp_installments_total', true );    ?>
                    <label for="_rwsp_installments_total"><?php esc_html_e( 'Pagar en', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></label>
                    <input type="number" class="_rwsp_installments_total" name="_rwsp_installments_total<?php echo esc_html($loop); ?>" min="2" max="24" <?php echo $rwsp_installments_total ? sprintf('value="%1$s"', esc_attr($rwsp_installments_total)) : 'value="2"'; ?> /><label><?php esc_html_e( 'cuotas o pagos cada', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></label>
                    <?php $rwsp_installments_period = get_post_meta( $post->ID, '_rwsp_installments_period', true );    ?>
                    <?php $rwsp_installments_time = get_post_meta( $post->ID, '_rwsp_installments_time', true );    ?>
                    <input type="number" class="_rwsp_installments_time" name="_rwsp_installments_time<?php echo esc_html($loop); ?>" min="1" max="99" <?php echo $rwsp_installments_time ? sprintf('value="%1$s"', esc_attr($rwsp_installments_time)) : 'value="4"'; ?> />
                    <select class="_rwsp_installments_period" name="_rwsp_installments_period<?php echo esc_html($loop); ?>">
                        <option <?php echo ('days' == $rwsp_installments_period) ?  'selected' : ''; ?> value="days"><?php esc_html_e( 'Días', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></option>
                        <option <?php echo ('' == $rwsp_installments_period || 'months' == $rwsp_installments_period ) ? 'selected' : ''; ?> value="months"><?php esc_html_e( 'Meses', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></option>
                    </select>
                    <?php if ( RWSP_IS_PRO ) : ?>
                    <?php endif; ?>
                </div>

                <!-- Ejemplo actual de pago -->
                <div class="rwsp_example-cont">

                </div>
            </div>
    
        <?php
        endif;
    }

    // Mostrar el campo en cada variación dentro del panel de edición del producto

    function add_installment_field_to_variations($loop, $variation_data, $variation) {
        ?>
            <div class="rwsp_fields_container rwsp_fields_container_variation rwsp_clearfix">
            <?php if ( RWSP_IS_PRO ) : ?>
            <?php else : ?>
                <p><strong><?php esc_html_e('Atención:', 'destaca-imagen-pago-a-plazos-para-redsys'); ?></strong> <?php esc_html_e( 'El pago aplazado está limitado a productos simples. Para activar el pago aplazado en productos variables, necesitas la versión ', 'destaca-imagen-pago-a-plazos-para-redsys' ); RWCSP_Tools()->rwsp_pro_link(); ?></p>
            <?php endif; ?>
            </div>
        <?php
    }

    /**
     * Guarda la configuración del pago aplazado
     * 
     * @param int $post_id Id del producto o de la variación
     * @param obj $post Producto
     */
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifica el nonce al guardar el producto y sus variaciones antes de lanzar estos hooks
    function rwsp_save_product( $post_id, $index = null ) {
        
        if ( isset( $_POST['_rwsp_payment_data'] ) ) {
            update_post_meta( $post_id, '_rwsp_payment_data', esc_attr( $this -> rwsp_post_value('_rwsp_payment_data', $index) ) );
            Redsys_WC_Split_Payment_Logger::instance() -> debug(sprintf('El producto %1$s se ha configurado con pago a plazos - Valor %2$s', $post_id, $this -> rwsp_post_value('_rwsp_payment_data', $index) ) );
        }

        //Installments
        if ( isset( $_POST['_rwsp_installments_total'] ) ) {
            update_post_meta( $post_id, '_rwsp_installments_total', esc_attr( $this -> rwsp_post_value('_rwsp_installments_total', $index) ) );
        }
        if ( isset( $_POST['_rwsp_installments_period'] ) ) {
            update_post_meta( $post_id, '_rwsp_installments_period', esc_attr( $this -> rwsp_post_value('_rwsp_installments_period', $index) ) );
        }
        if ( isset( $_POST['_rwsp_installments_time'] ) ) {
            update_post_meta( $post_id, '_rwsp_installments_time', esc_attr( $this -> rwsp_post_value('_rwsp_installments_time', $index) ) );
        }


        //Borrado
        if ( !empty( $post_id )) { 
            //Installments
            if ( ! isset( $_POST['_rwsp_payment_data'] ) || $this -> rwsp_post_value('_rwsp_payment_data', $index) != 'installment' ) {
                delete_post_meta( $post_id, '_rwsp_installments_total' );
                delete_post_meta( $post_id, '_rwsp_installments_period' );
                delete_post_meta( $post_id, '_rwsp_installments_time' );
            }
            
        }

    }


    /**
     * Ejecuta el guardado de un producto simple
     * 
     * @param int $post_id Id del producto guardado
     */
    function rwsp_save_simple_product($post_id) {
        $this -> rwsp_save_product($post_id);
    }


    /**
     * Obtiene el valor de un campo del formulario de producto
     * 
     * @param string $key Clave del campo
     * @param int|null $index Si es un campo de variación, el índice de la variación. Si no, null.
     * @return string El valor del campo, o una cadena vacía si no está definido
     */
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- el nonce lo verifica WooCommerce en el guardado del producto
    private function rwsp_post_value($key, $index = null) {
        if (is_null($index)) {
            return isset($_POST[$key]) ? map_deep(wp_unslash($_POST[$key]), 'sanitize_text_field') : '';
        } else {
            return isset($_POST[$key][$index]) ? map_deep(wp_unslash($_POST[$key][$index]), 'sanitize_text_field') : '';
        }
    }
    // phpcs:enable WordPress.Security.NonceVerification.Missing
}

new Redsys_WC_Split_Payment_Product();