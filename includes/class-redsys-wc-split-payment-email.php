<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase para añadir los nuevos correos de woocommerce
 */
class Redsys_WC_Split_Payment_Email {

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
        add_action( 'woocommerce_email_classes', array($this, 'add_woocommerce_emails'), 90, 1 );
        add_action( 'rwsp_first_email_after_order_table', array( $this, 'email_totals' ), 20, 1);
        add_action( 'rwsp_email_payments_table', array( $this, 'email_payments_table' ), 20, 1);
        
    }

    /**
	 * Muestra el calendario de pagos en un email de Woocommerce
	 * 
	 * @param obj $order Object WooCommerce Order.
	 */
	function email_totals($order) {
		$order_schedule = $order -> get_meta('_rwsp_payment_schedule', true);

		if ( empty( $order_schedule) )
			return;
		
		$now = 0;
		$after = 0;
		$is_manual_deposit = false;
		$manual_deposit_note = $order -> get_meta('_rwsp_deposit_manual_warning', true);
		
		foreach ( $order_schedule as $payment_time => $payment ) {
			if ( $payment_time == '9999999999') {
				$is_manual_deposit = true;
			}
			
			if ( $payment_time == 0 )
				$now = $payment['total'];
			else 
				$after += $payment['total'];
		}
		if ( $now > 0 && $after > 0 ) :
		?>

		<h2><?php esc_html_e( 'Detalles del pedido de pago aplazado', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></h2>
		<div style="margin-bottom: 40px;">
			<table class="td" cellspacing="0" cellpadding="6" style="width: 100%; font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif;" border="1">
				<tfoot>			
					<tr>
						<th class="td" scope="row"><?php esc_html_e( 'Ahora', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></th>
						<td class="td"><?php echo wp_kses_post(wc_price($now)); ?></td>
					</tr>
					<tr>
						<th class="td" scope="row"><?php esc_html_e( 'A pagar después', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?><?php if($is_manual_deposit && $manual_deposit_note) : ?><br><small style="font-weight:100"><i><?php echo wp_kses_post(str_replace("\n", "<br>", $manual_deposit_note)) ?></i></small><?php endif; ?></th>
						<td class="td"><?php echo wp_kses_post(wc_price($after)); ?></td>
					</tr>
					<?php if( !$is_manual_deposit) : ?>
					<tr class="">
						<th class="td"><?php esc_html_e( 'Calendario de pagos', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></td>
						<td class="td">
							<ul style="padding-left: 0; list-style: none;">
							<?php 
								$payment_index = 1;
								foreach ( $order_schedule as $payment_time => $payment ) :
									if ( $payment_time != 0 ) {
										if ( $payment_time == '9999999999')
											echo wp_kses_post(sprintf( '<li><span style="font-weight:bold">%3$s - %1$s</span>: %2$s</li>', __( 'Pago final', "destaca-imagen-pago-a-plazos-para-redsys" ), wc_price( $payment['total'] ), $payment_index ));
										else
											echo wp_kses_post(sprintf( '<li><span style="font-weight:bold">%3$s - %1$s</span>: %2$s</li>', RWCSP_Tools() -> format_date( $payment['date_str'] ), wc_price( $payment['total'] ), $payment_index ));
										$payment_index++;
									}
								endforeach;
							?>
							</ul>
						</td>
					</tr>
					<?php endif; ?>
				</tfoot>
			</table>
		</div>
		<?php
		endif;
	}

    /**
	 * Muestra el calendario de pagos en un email de pago aplazado de Woocommerce
	 * 
	 * @param obj $order Object WooCommerce Order.
	 */
	function email_payments_table($order) {
		$order_schedule = $order -> get_meta('_rwsp_payment_schedule', true);

		if ( empty( $order_schedule) )
			return;
		
		$paid = 0;
        $error = 0;
		$pending = 0;
		
		foreach ( $order_schedule as $payment_time => $payment ) {
			if ( $payment['state'] == 'pending')
                $pending += $payment['total'];
			else if ( $payment['state'] == 'error') {
				$error += $payment['total'];
                $pending += $payment['total'];
            } else
                $paid += $payment['total'];
		}

		?>

		<h2><?php esc_html_e( 'Detalles del pedido de pago aplazado', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></h2>
		<div style="margin-bottom: 40px;">
			<table class="td" cellspacing="0" cellpadding="6" style="width: 100%; font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif;" border="1">
				<tfoot>			
					<tr>
						<th class="td" scope="row"><?php esc_html_e( 'Pagado', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></th>
						<td class="td"><?php echo wp_kses_post(wc_price($paid)); ?></td>
					</tr>
					<tr>
						<th class="td" scope="row"><?php esc_html_e( 'Pendiente', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></th>
						<td class="td"><?php echo wp_kses_post(wc_price($pending)); ?></td>
					</tr>
                    <?php if( $error > 0 ) : ?>
                    <tr>
						<th class="td" scope="row"><?php esc_html_e( 'Erróneo', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></th>
						<td class="td"><?php echo wp_kses_post(wc_price($error)); ?></td>
					</tr>
                    <?php endif; ?>
					<tr class="">
						<th class="td"><?php esc_html_e( 'Pagos', 'destaca-imagen-pago-a-plazos-para-redsys' ); ?></td>
						<td class="td">
							<ul style="padding-left: 0; list-style: none;">
							<?php 
								$payment_index = 0;
								foreach ( $order_schedule as $payment_time => $payment ) :

                                    $state = __( 'Correcto', 'destaca-imagen-pago-a-plazos-para-redsys' );
                                    if ( $payment['state'] == 'pending')
                                        $state = __( 'Pendiente', 'destaca-imagen-pago-a-plazos-para-redsys' );
			                        else if ( $payment['state'] == 'error') 
                                        $state = __( 'Erróneo', 'destaca-imagen-pago-a-plazos-para-redsys' );
									
                                    if ( $payment_time == 0)
                                        echo wp_kses_post(sprintf( '<li><span style="font-weight:bold">%1$s | %3$s</span>: %2$s</li>', __( 'Pago inicial', "destaca-imagen-pago-a-plazos-para-redsys" ), wc_price( $payment['total'] ), $state ));
                                    else if ( $payment_time == '9999999999')
                                        echo wp_kses_post(sprintf( '<li><span style="font-weight:bold">%3$s - %1$s | %4$s</span>: %2$s</li>', __( 'Ahora', "destaca-imagen-pago-a-plazos-para-redsys" ), wc_price( $payment['total'] ), $payment_index, $state ));
                                    else
                                        echo wp_kses_post(sprintf( '<li><span style="font-weight:bold">%3$s - %1$s | %4$s</span>: %2$s</li>', RWCSP_Tools() -> format_date( $payment['date_str'] ), wc_price( $payment['total'] ), $payment_index, $state ));
                                    
                                    $payment_index++;
								endforeach;
							?>
							</ul>
						</td>
					</tr>
				</tfoot>
			</table>
		</div>
		<?php
	}

    /**
     * Añade los emails personalizado de un pago aplazado
     * 
     * @param array $email_classes Emails de woocommerce
     */
    function add_woocommerce_emails( $email_classes ) {

        //Hay que meter los includes en el filtro porque si no peta.
        include_once( RWSP_PATH . 'mail/class-redsys-wc-split-payment-first-email.php' );
        include_once( RWSP_PATH . 'mail/class-redsys-wc-split-payment-first-email-admin.php' );
        include_once( RWSP_PATH . 'mail/class-redsys-wc-split-payment-success-email.php' );
        include_once( RWSP_PATH . 'mail/class-redsys-wc-split-payment-success-email-admin.php' );
        include_once( RWSP_PATH . 'mail/class-redsys-wc-split-payment-error-email.php' );
        include_once( RWSP_PATH . 'mail/class-redsys-wc-split-payment-error-email-admin.php' );
        
        $email_classes['Redsys_WC_Split_Payment_First_Email'] = new Redsys_WC_Split_Payment_First_Email();
        $email_classes['Redsys_WC_Split_Payment_First_Email_Admin'] = new Redsys_WC_Split_Payment_First_Email_Admin();
        $email_classes['Redsys_WC_Split_Payment_Success_Email'] = new Redsys_WC_Split_Payment_Success_Email();
        $email_classes['Redsys_WC_Split_Payment_Success_Email_Admin'] = new Redsys_WC_Split_Payment_Success_Email_Admin();
        $email_classes['Redsys_WC_Split_Payment_Error_Email'] = new Redsys_WC_Split_Payment_Error_Email();
        $email_classes['Redsys_WC_Split_Payment_Error_Email_Admin'] = new Redsys_WC_Split_Payment_Error_Email_Admin();

        return $email_classes;
    }
}

new Redsys_WC_Split_Payment_Email();