<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase para el control del log
 */
class Redsys_WC_Split_Payment_Logger {

    private static $instance;
    private $wc_log;
    private $context;
    
    /**
     * Constructor
     */
    function __construct(){	
        $this -> wc_log = wc_get_logger();
        $this -> context = array( 'source' => 'redsys-woocommerce-split-payment' );
	}

    /**
     * Instancia singleton
     */
    public static function instance() {
        if ( !self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Traza de debug
     * 
     * @param string $message Mensaje para loguear
     */
    public function debug( $message ) {
        $this -> wc_log -> debug( $message, $this -> context );
    }

    /**
     * Traza de error
     * 
     * @param string $message Mensaje para loguear
     */
    public function error( $message ) {
        $this -> wc_log -> error( $message, $this -> context );
    }

    /**
     * Traza de warning
     * 
     * @param string $message Mensaje para loguear
     */
    public function warning( $message ) {
        $this -> wc_log -> warning( $message, $this -> context );
    }    
}