<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 *
 * @since 0.1
 * @extends \WC_Email
 */
class Redsys_WC_Split_Payment_Success_Email extends WC_Email {

    public $payment;
    public $iteration;
 
    /**
     * Set email defaults
     */
    public function __construct() {

        // set ID, this simply needs to be a unique name
        $this -> id = 'redsys_wc_split_payment_success';
        $this -> payment = '';
        $this -> iteration = '';

        // this is the title in WooCommerce Email settings
        $this -> title = 'Pago aplazado correcto';

        // this is the description in WooCommerce email settings
        $this -> description = 'Este email se envía al cliente cuando se realiza un pago aplazado correcto';

        // these are the default heading and subject lines that can be overridden using the settings
        $this -> heading = 'Pago aplazado procesado';
        $this -> subject = 'Pago aplazado procesado';
        $this -> template_base  = dirname(__FILE__) . '/';

        $this->customer_email = true;

        // these define the locations of the templates that this email should use, we'll just use the new order template since this email is similar
        $this->template_html  = 'templates/redsys-wc-split-payment-success-email.php';
        $this->template_plain = 'templates/redsys-wc-split-payment-success-email-plain.php';

        // Trigger
        add_action( 'rwsp_split_payment_processed', array( $this, 'trigger' ), 10, 2 );

        // Call parent constructor to load any other defaults not explicity defined here
        parent::__construct();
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
        $this -> recipient = $this->object->get_billing_email();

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