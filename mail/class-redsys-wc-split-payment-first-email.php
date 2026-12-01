<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 *
 * @since 0.1
 * @extends \WC_Email
 */
class Redsys_WC_Split_Payment_First_Email extends WC_Email {

    public $payment;
 
    /**
     * Set email defaults
     */
    public function __construct() {

        // set ID, this simply needs to be a unique name
        $this -> id = 'redsys_wc_split_first_payment';
        $this -> payment = '';

        // this is the title in WooCommerce Email settings
        $this -> title = 'Nuevo pedido con pagos aplazados';

        // this is the description in WooCommerce email settings
        $this -> description = 'Este email se envía al cliente cuando realiza un pedido con pagos aplazados';

        // these are the default heading and subject lines that can be overridden using the settings
        $this -> heading = 'Gracias por tu compra';
        $this -> subject = 'Tu pedido en {site_title} ya está completo';
        $this -> template_base  = dirname(__FILE__) . '/';

        $this->customer_email = true;

        // these define the locations of the templates that this email should use, we'll just use the new order template since this email is similar
        $this->template_html  = 'templates/redsys-wc-split-first-payment-email.php';
        $this->template_plain = 'templates/redsys-wc-split-first-payment-email-plain.php';

        // Trigger
        add_action( 'rwsp_split_order_created', array( $this, 'trigger' ), 10, 1);

        // Call parent constructor to load any other defaults not explicity defined here
        parent::__construct();
    }

    /**
     * Determine if the email should actually be sent and setup email merge variables
     *
     * @param int $order
     */
    public function trigger( $order ) {
        
        Redsys_WC_Split_Payment_Logger::instance() -> debug("Trigger");

        // bail if no order ID is present
        if ( empty( $order ) )
            return;
            
        // setup order object
        $this -> object = $order;
        $this -> recipient = $this->object->get_billing_email();

        //setup iteration + amount
        $order_schedule = $order -> get_meta('_rwsp_payment_schedule', true);
        $current_iteration = 0;
        foreach ( $order_schedule as $payment_time => $payment ) {
            if ( $current_iteration == 0 ) {
                $this -> payment = $payment['total'];
                break;
            }
            $current_iteration++;
        }

        // replace variables in the subject/headings
        $this->find[] = '{order_date}';
        $this->replace[] = wc_format_datetime( $this->object->get_date_created() );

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
            'payment'       => $this -> payment
        ), '', $this->template_base );
    }
}