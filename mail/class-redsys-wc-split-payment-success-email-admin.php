<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 *
 * @since 0.1
 * @extends \WC_Email
 */
class Redsys_WC_Split_Payment_Success_Email_Admin extends WC_Email {

    public $payment;
    public $iteration;
 
    /**
     * Set email defaults
     */
    public function __construct() {

        // set ID, this simply needs to be a unique name
        $this -> id = 'redsys_wc_split_payment_success_admin';
        $this -> payment = '';
        $this -> iteration = '';

        // this is the title in WooCommerce Email settings
        $this -> title = 'Pago aplazado correcto admin';

        // this is the description in WooCommerce email settings
        $this -> description = 'Este email se envía al administrador cuando se realiza un pago aplazado correcto';

        // these are the default heading and subject lines that can be overridden using the settings
        $this -> heading = 'Pago aplazado procesado';
        $this -> subject = 'Pago aplazado procesado';
        $this -> template_base  = dirname(__FILE__) . '/';

        // these define the locations of the templates that this email should use, we'll just use the new order template since this email is similar
        $this->template_html  = 'templates/redsys-wc-split-payment-success-email-admin.php';
        $this->template_plain = 'templates/redsys-wc-split-payment-success-email-admin-plain.php';

        // Trigger
        add_action( 'rwsp_split_payment_processed', array( $this, 'trigger' ), 10, 2 );

        // Call parent constructor to load any other defaults not explicity defined here
        parent::__construct();

        // this sets the recipient to the settings defined below in init_form_fields()
        $this->recipient = $this->get_option( 'recipient' );

        // if none was entered, just use the WP admin email as a fallback
        if ( ! $this->recipient )
            $this->recipient = get_option( 'admin_email' );
    }

    //Campos del email
    public function init_form_fields() {

        // Campos de configuración del email en el admin de WooCommerce
        /* translators: %s: lista de marcadores */
        $placeholder_text  = sprintf( __( 'Marcadores disponibles: %s', 'destaca-imagen-pago-a-plazos-para-redsys' ), '<code>' . esc_html( implode( '</code>, <code>', array_keys( $this->placeholders ) ) ) . '</code>' );
        $this->form_fields = array(

            'enabled'            => array(
				'title'   => __( 'Activar/Desactivar', 'destaca-imagen-pago-a-plazos-para-redsys' ),
				'type'    => 'checkbox',
				'label'   => __( 'Activar esta notificación por email', 'destaca-imagen-pago-a-plazos-para-redsys' ),
				'default' => 'yes',
			),
            'recipient' => array(
                'title'       => __( 'Destinatario(s)', 'destaca-imagen-pago-a-plazos-para-redsys' ),
                'type'        => 'text',
                'description' => sprintf(
                    /* translators: %s = admin email */
                    __( 'Introduce una o varias direcciones separadas por coma. Si lo dejas vacío, se usará el email del administrador (%s).', 'destaca-imagen-pago-a-plazos-para-redsys' ),
                    get_option( 'admin_email' )
                ),
                'placeholder' => get_option( 'admin_email' ),
                'default'     => get_option( 'admin_email' ),
                // Comentario: permite personalizar a qué email(s) se envía este aviso
            ),
			'subject'            => array(
				'title'       => __( 'Asunto', 'destaca-imagen-pago-a-plazos-para-redsys' ),
				'type'        => 'text',
				'desc_tip'    => true,
				'description' => $placeholder_text,
				'placeholder' => $this->get_default_subject(),
				'default'     => '',
			),
			'heading'            => array(
				'title'       => __( 'Encabezado del email', 'destaca-imagen-pago-a-plazos-para-redsys' ),
				'type'        => 'text',
				'desc_tip'    => true,
				'description' => $placeholder_text,
				'placeholder' => $this->get_default_heading(),
				'default'     => '',
			),
			'email_type'         => array(
				'title'       => __( 'Tipo de email', 'destaca-imagen-pago-a-plazos-para-redsys' ),
				'type'        => 'select',
				'description' => __( 'Elige el formato del email a enviar.', 'destaca-imagen-pago-a-plazos-para-redsys' ),
				'default'     => 'html',
				'class'       => 'email_type wc-enhanced-select',
				'options'     => $this->get_email_type_options(),
				'desc_tip'    => true,
			),
        );
    }


    /**
     * Determine if the email should actually be sent and setup email merge variables
     *
     * @param int $order
     */
    public function trigger( $order, $iteration ) {
        
        // bail if no order ID is present
        if ( empty( $order ) )
            return;
            
        // setup order object
        $this -> object = $order;

        // replace variables in the subject/headings
        $this->find[] = '{order_date}';
        $this->replace[] = wc_format_datetime( $this->object->get_date_created() );

        //setup iteration + amount
        $this -> iteration = $iteration;
        $order_schedule = $order -> get_meta('_rwsp_payment_schedule', true);
        $current_iteration = 0;
        foreach ( $order_schedule as $payment_time => $payment ) {
            if ( $current_iteration == $this -> iteration ) {
                $this -> payment = $payment['total'];
                break;
            }
            $current_iteration++;
        }

        $this->find[] = '{order_number}';
        $this->replace[] = $this->object->get_order_number();

        if ( ! $this->is_enabled() || ! $this->get_recipient() )
            return;

        // woohoo, send the email!
        $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
    }

    /**
     * get_content_html function.
     *
     * @since 0.1
     * @return string
     */
    public function get_content_html() {
        return wc_get_template_html( $this->template_html, array(
			'order'         => $this->object,
			'email_heading' => $this->get_heading(),
			'sent_to_admin' => false,
			'plain_text'    => false,
			'email'			=> $this,
            'iteration'     => $this -> iteration,
            'payment'       => $this -> payment
		), '', $this->template_base );
    }


    /**
     * get_content_plain function.
     *
     * @since 0.1
     * @return string
     */
    public function get_content_plain() {
        return wc_get_template_html( $this->template_plain, array(
            'order'         => $this->object,
            'email_heading' => $this->get_heading(),
            'sent_to_admin' => false,
			'plain_text'    => true,
			'email'			=> $this,
            'iteration'     => $this -> iteration,
            'payment'       => $this -> payment
        ), '', $this->template_base );
    }
}