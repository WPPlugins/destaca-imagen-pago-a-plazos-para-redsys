<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Funciones auxiliares
 */
class Redsys_WC_Split_Payment_Payment_Method {

    private $user_id;
    private $getaway = 'red_woo_split_payment';
    
	/**
	 * Constructor
	 */
	function __construct($user_id) { 	
        $this -> user_id = $user_id;
	}

    /**
     * Elimina las tarjetas caducadas de un usuario
     */
    public function clear_old_cards() {
        /*$user_cards = WC_Payment_Tokens::get_customer_tokens($this -> user_id, $this -> getaway);
        $now = \Carbon\Carbon::now();
        foreach ( $user_cards as $card ) {
            if ( $now -> year > $card -> get_expiry_year() || ( $now -> year == $card -> get_expiry_year() && $now -> month > $card -> get_expiry_month() )) {
                Redsys_WC_Split_Payment_Logger::instance() -> debug(sprintf('Eliminando la tarjeta terminada en %1$s del usuario %2$s', $card -> get_last4(), $this -> user_id ));                
                $card -> delete();
            }
        }*/
    }
    
    /**
     * Añade una nueva tarjeta a woocommerce
     * 
     * @param array $data Datos de al tarjeta
     * @param bool $default Cierto si la marcamos como "Por defecto"
     */
    public function add_new_card($data, $default = false) {

        Redsys_WC_Split_Payment_Logger::instance() -> debug(sprintf('Almacenando tarjeta del usuario %1$s', $this -> user_id ));                

        //Limpiamos las tarjetas caducadas
        $this -> clear_old_cards();

        //Comprobación de duplicados
        if ( $card = $this -> exists_card($data) ) {
            Redsys_WC_Split_Payment_Logger::instance() -> debug(sprintf('Tarjeta duplicada, añadiendo pedido'));                
            $card_orders = $card -> get_meta('order_ids');
            if (  !is_array( $card_orders ) ) {
                $card_orders = [];
            }
            $card_orders[]= $data['order_id'];
            $card -> update_meta_data('order_ids', $card_orders);
            $card -> save();
            return;
        }

        $token = new WC_Payment_Token_CC();
        $token -> set_token( $data['token'] );
        $token -> set_gateway_id( $this -> getaway );
        $token -> set_user_id( $data['user_id'] );
        $token -> set_card_type( $data['supplier'] );
        $token -> set_last4( $data['last_4'] );
        $token -> set_expiry_month( $data['expiry_month'] );
        $token -> set_expiry_year( $data['expiry_year'] );
        if ( $default )
            $token -> set_default( true );
        $token -> update_meta_data('txnid', $data['txnid']);
        $token -> update_meta_data('order_ids', [ $data['order_id'] ]);
        $token -> save();
    }

    /**
     * Comprueba si la tarjeta existe ya en los métodos de pago del usuario
     * 
     * @param array $data Datos de la nueva tarjeta
     */
    private function exists_card($data) {
        $user_cards = WC_Payment_Tokens::get_customer_tokens($this -> user_id, $this -> getaway);
        foreach ( $user_cards as $card ) {
            if ( 
                $card -> get_token() == $data['token'] &&
                $card -> get_card_type() == $data['supplier'] &&
                $card -> get_last4() == $data['last_4'] &&
                $card -> get_expiry_month() == $data['expiry_month'] &&
                $card -> get_expiry_year() == $data['expiry_year']
             ) {
                return $card;
            }
        }

        return false;
    }

    /**
     * Obtiene la tarjeta de pago del cliente
     * 
     * @param int $order_id Id. del pedido que lanza el pago
     */
    public function get_card_to_pay($order_id) {

        //Limpiamos las tarjetas caducadas
        $this -> clear_old_cards();

        Redsys_WC_Split_Payment_Logger::instance() -> debug(sprintf('Obteniendo tarjeta para el pago'));                
        $user_cards = WC_Payment_Tokens::get_customer_tokens($this -> user_id, $this -> getaway);

        //Criterio 1 -> La tarjeta del pedido
        foreach ( $user_cards as $card ) {
            if ( $card -> get_meta('order_ids') && is_array( $card -> get_meta('order_ids') ) && in_array( $order_id, $card -> get_meta('order_ids') ) ) {
                Redsys_WC_Split_Payment_Logger::instance() -> debug(sprintf('Criterio 1 - Tarjeta terminada en %1$s', $card -> get_last4()));
                return $card;
            }
        }

        //Criterio 2 -> Tarjeta por defecto
        foreach ( $user_cards as $card ) {
            if ( $card -> is_default() ) {
                Redsys_WC_Split_Payment_Logger::instance() -> debug(sprintf('Criterio 2 - Tarjeta terminada en %1$s', $card -> get_last4()));
                return $card;
            }
        }

        //Criterio 3 -> La más reciente
        $newest = null;
        foreach ( $user_cards as $card ) {
            if ( is_null( $newest ) || $card -> get_id() > $newest -> get_id() ) 
                $newest = $card;
        }

        if ( empty( $newest ) )
            Redsys_WC_Split_Payment_Logger::instance() -> debug(sprintf('No se han obtenido tarjetas'));
        else
            Redsys_WC_Split_Payment_Logger::instance() -> debug(sprintf('Criterio 3 - Tarjeta terminada en %1$s', $card -> get_last4()));

        return $newest;
    }
}