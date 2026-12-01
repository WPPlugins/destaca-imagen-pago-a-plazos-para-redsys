<?php

use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

/**
 * Class for integrating with WooCommerce Blocks
 */
class Redsys_WC_Split_Payment_Blocks implements IntegrationInterface {
	
    /**
	 * The name of the integration.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'redsys-wc-split-payment';
	}

	/**
	 * When called invokes any initialization/setup for the integration.
	 */
	public function initialize() {
		$script_path = '/build/index.js';
		$style_path = '/build/style-index.css';

        /**
         * The assets linked below should be a path to a file, for the sake of brevity
         * we will assume \WooCommerce_Example_Plugin_Assets::$plugin_file is a valid file path
        */
		
		$script_asset      = array(
            'dependencies' => array(),
            'version'      => $this->get_file_version( $script_path ),
        );

		/*wp_enqueue_style(
			'wc-blocks-integration',
			$style_url,
			[],
			$this->get_file_version( $style_path )
		);*/

		wp_register_script(
			'wc-blocks-integration',
			RWSP_URL . '/js/blocks.js',
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);
		wp_set_script_translations(
			'wc-blocks-integration',
			'destaca-imagen-pago-a-plazos-para-redsys',
			RWSP_PATH . '/languages'
		);
	}

	/**
	 * Returns an array of script handles to enqueue in the frontend context.
	 *
	 * @return string[]
	 */
	public function get_script_handles() {
		return array( 'wc-blocks-integration' );
	}

	/**
	 * Returns an array of script handles to enqueue in the editor context.
	 *
	 * @return string[]
	 */
	public function get_editor_script_handles() {
		return array( 'wc-blocks-integration' );
	}

	/**
	 * An array of key, value pairs of data made available to the block on the client side.
	 *
	 * @return array
	 */
	public function get_script_data() {
        $splitter = Redsys_WC_Split_Payment_Splitter::instance();
        $cart_schedule = [];
        
        if ( empty( WC()->cart ) )
            return $cart_schedule;
        
        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$product_schedule = $splitter -> get_cart_item_schedule( $cart_item_key, $cart_item );
            if ( $product_schedule )
                $cart_schedule[$cart_item_key] = $product_schedule;
        }

	    return [
	        'cart_schedule' => $cart_schedule
        ];
	}

	/**
	 * Get the file modified time as a cache buster if we're in dev mode.
	 *
	 * @param string $file Local path to the file.
	 * @return string The cache buster value to use for the given file.
	 */
	protected function get_file_version( $file ) {
		return RWSP_VERSION;
	}
}