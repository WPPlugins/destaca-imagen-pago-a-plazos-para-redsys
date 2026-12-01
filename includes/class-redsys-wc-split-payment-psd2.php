<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Redsys_WC_Split_Payment_PSD2 {
	/**
	 * Clean data
	 *
	 * @param string $out String to clean.
	 */
	public function clean_data( $out ) {
		$replacements = array(
			'Á' => 'A',
			'À' => 'A',
			'Ä' => 'A',
			'É' => 'E',
			'È' => 'E',
			'Ë' => 'E',
			'Í' => 'I',
			'Ì' => 'I',
			'Ï' => 'I',
			'Ó' => 'O',
			'Ò' => 'O',
			'Ö' => 'O',
			'Ú' => 'U',
			'Ù' => 'U',
			'Ü' => 'U',
			'á' => 'a',
			'à' => 'a',
			'ä' => 'a',
			'é' => 'e',
			'è' => 'e',
			'ë' => 'e',
			'í' => 'i',
			'ì' => 'i',
			'ï' => 'i',
			'ó' => 'o',
			'ò' => 'o',
			'ö' => 'o',
			'ú' => 'u',
			'ù' => 'u',
			'ü' => 'u',
			'Ñ' => 'N',
			'ñ' => 'n',
			'&' => '-',
			'<' => ' ',
			'>' => ' ',
			'/' => ' ',
			'"' => ' ',
			"'" => ' ',
			'?' => ' ',
			'¿' => ' ',
			'º' => ' ',
			'ª' => ' ',
			'#' => ' ',
			'@' => ' ',
		);

		foreach ( $replacements as $search => $replacement ) {
			$out = str_replace( $search, $replacement, $out );
		}

		return $out;
	}
	
	/**
	 * Get redsys option
	 *
	 * @param string $option Option.
	 * @param string $gateway Gateway ID.
	 */
	public function get_redsys_option( $option, $gateway ) {

		$options = get_option( 'woocommerce_' . $gateway . '_settings' );

		if ( ! empty( $options ) ) {
			$redsys_options = maybe_unserialize( $options );
			if ( array_key_exists( $option, $redsys_options ) ) {
				$option_value = $redsys_options[ $option ];
				return $option_value;
			} else {
				return false;
			}
		} else {
			return false;
		}
	}

	/**
	 * Get email
	 *
	 * @param obj $order Object WooCommerce Order.
	 */
	public function get_email( $order ) {

		return $order->get_billing_email();
	}

	/**
	 * Shipname indicator
	 *
	 * @param obj $order Object WooCommerce Order.
	 */
	public function get_homephone( $order ) {

		return $order->get_billing_phone();
	}

	/**
	 * Get Work
	 *
	 * @param obj $order Object WooCommerce Order.
	 */
	public function get_work( $order ) {

		return $order->get_billing_phone();
	}

	/**
	 * Get Adress Ship
	 *
	 * @param obj $order Object WooCommerce Order.
	 */
	public function get_adress_ship( $order ) {

		$adress_ship                     = array();
		$adress_ship['shipAddrLine1']    = $order->get_billing_address_1();
		$adress_ship['shipAddrLine2']    = $order->get_billing_address_2();
		$adress_ship['shipAddrCity']     = $order->get_billing_city();
		$adress_ship['shipAddrPostCode'] = $order->get_billing_postcode();

		return $adress_ship;
	}

	/**
	 * Addr Match
	 *
	 * @param obj $order Object WooCommerce Order.
	 */
	public function addr_match( $order ) {

		if ( ! empty( $order->get_address( 'billing' ) ) ) {
			$adress_bill_bill_addr_line1     = $order->get_billing_address_1();
			$adress_bill_bill_addr_line2     = $order->get_billing_address_2();
			$adress_bill_bill_addr_city      = $order->get_billing_city();
			$adress_bill_bill_addr_post_code = $order->get_billing_postcode();
		} else {
			return 'Y';
		}

		if ( $order->has_shipping_address() ) {
			$adress_ship_ship_addr_line1     = $order->get_shipping_address_1();
			$adress_ship_ship_addr_line2     = $order->get_shipping_address_2();
			$adress_ship_ship_addr_city      = $order->get_shipping_city();
			$adress_ship_ship_addr_post_code = $order->get_shipping_postcode();
		} else {
			return 'Y';
		}

		if (
			$adress_ship_ship_addr_line1 === $adress_bill_bill_addr_line1 &&
			$adress_ship_ship_addr_line2 === $adress_bill_bill_addr_line2 &&
			$adress_ship_ship_addr_city === $adress_bill_bill_addr_city &&
			$adress_ship_ship_addr_post_code === $adress_bill_bill_addr_post_code
		) {
			return 'Y';
		} else {
			return 'N';
		}
	}

	/**
	 * Get Challenge.
	 */
	public function get_challenge_wwndow_size() {

		/**
		 * 01 = 250x 400
		 * 02 = 390x 400
		 * 03 = 500x 600
		 * 04 = 600x 400
		 * 05 = Pantalla completa (valor por defecto).
		 */

		$redsys = $this->get_redsys_option( 'windowssize', 'redsys' );

		if ( ! empty( $redsys ) ) {
			$windows_size = $redsys;
		} else {
			$windows_size = '05';
		}
		return $windows_size;
	}

	/**
	 * Days
	 *
	 * @param string $start_time Time.
	 */
	public function days( $start_time ) {

		$current_time    = time();
		$unix_start_time = date( 'U', strtotime( $start_time ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
		$diff            = (int) abs( $current_time - $unix_start_time );

		// Now, we change seconds for days.
		if ( $diff >= DAY_IN_SECONDS ) {
			$days = round( $diff / DAY_IN_SECONDS );
		}
		return $days;
	}

	/**
	 * Get post num
	 *
	 * @param array $post_status Post Status Array.
	 * @param array $date_query Data Query.
	 */
	public function get_post_num( $post_status = array(), $date_query = array() ) {

		$args   = array(
			'customer_id'  => get_current_user_id(),
			'limit'        => -1, // to retrieve _all_ orders by this user.
			'date_created' => $date_query,
			'status'       => $post_status,
			'paginate'     => true,
		);
		$orders = wc_get_orders( $args );

		return $orders->total;
	}

	/**
	 * Get accept header
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_accept_headers( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			return $order->get_meta( '_accept_haders', true );
		} else {
			return false;
		}
	}

	/**
	 * Get Agente navegador
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_agente_navegador( $order_id ) {
		$order = wc_get_order( $order_id );
		$data = false;
		if ( $order ) {
			$data = $order->get_meta( '_billing_agente_navegador_field', true );
		}
		
		if ( $data ) {
			return $data;
		} else {
			return '';
		}
	}

	/**
	 * Get idioma navegador
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_idioma_navegador( $order_id ) {
		$order = wc_get_order( $order_id );
		$data = false;
		if ( $order ) {
			$data = $order->get_meta( '_billing_idioma_navegador_field', true );
		}

		if ( $data ) {
			return $data;
		} else {
			return '';
		}
	}

	/**
	 * Get altura pantalla
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_altura_pantalla( $order_id ) {

		$order = wc_get_order( $order_id );
		$data = false;
		if ( $order ) {
			$data = $order->get_meta( '_billing_altura_pantalla_field', true );
		}

		if ( $data ) {
			return $data;
		} else {
			return '0';
		}
	}

	/**
	 * Get anchura pantalla
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_anchura_pantalla( $order_id ) {

		$order = wc_get_order( $order_id );
		$data = false;
		if ( $order ) {
			$data = $order->get_meta( '_billing_anchura_pantalla_field', true );
		}

		if ( $data ) {
			return $data;
		} else {
			return '0';
		}
	}

	/**
	 * Get profundidad color
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_profundidad_color( $order_id ) {
		$order = wc_get_order( $order_id );
		$data = false;
		if ( $order ) {
			$data = $order->get_meta( '_billing_profundidad_color_field', true );
		}
		
		if ( $data ) {
			if ( $data < '4' ) {
				$data = '1';
			} elseif ( $data < '8' ) {
				$data = '4';
			} elseif ( $data < '15' ) {
				$data = '8';
			} elseif ( $data < '16' ) {
				$data = '15';
			} elseif ( $data < '24' ) {
				$data = '16';
			} elseif ( $data < '32' ) {
				$data = '24';
			} elseif ( $data < '48' ) {
				$data = '32';
			} elseif ( '48' >= $data ) {
				$data = '48';
			}
			return $data;
		} else {
			$data = '1';
			return $data;
		}
	}

	/**
	 * Get diferencia horaria
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_diferencia_horaria( $order_id ) {

		$order = wc_get_order( $order_id );
		$data = false;
		if ( $order ) {
			$data = $order->get_meta( '_billing_diferencia_horaria_field', true );
		}

		if ( $data ) {
			return $data;
		} else {
			return '0';
		}
	}

	/**
	 * Get Browser Java Enabled
	 *
	 * @param int $order_id Order ID.
	 */
	public function get_browserjavaenabled( $order_id ) {
		$data = $this->get_idioma_navegador( $order_id );
		if ( '' !== $data ) {
			return '1';
		} else {
			return 'false';
		}
	}

	/**
	 * Get accept header
	 *
	 * @param int $user_id User ID.
	 */
	public function get_accept_headers_user( $user_id ) {

		return get_user_meta( $user_id, '_accept_haders', true );
	}

	/**
	 * Get Agente navegador
	 *
	 * @param int $user_id User ID.
	 */
	public function get_agente_navegador_user( $user_id ) {

		$data = get_user_meta( $user_id, '_billing_agente_navegador_field', true );

		if ( $data ) {
			return $data;
		} else {
			return '';
		}
	}

	/**
	 * Get idioma navegador
	 *
	 * @param int $user_id User ID.
	 */
	public function get_idioma_navegador_user( $user_id ) {

		$data = get_user_meta( $user_id, '_billing_idioma_navegador_field', true );

		if ( $data ) {
			return $data;
		} else {
			return '';
		}
	}

	/**
	 * Get altura pantalla usuario
	 *
	 * @param int $user_id User ID.
	 */
	public function get_altura_pantalla_user( $user_id ) {

		$data = get_user_meta( $user_id, '_billing_altura_pantalla_field', true );

		if ( $data ) {
			return $data;
		} else {
			return '0';
		}
	}

	/**
	 * Get acgura pantlla usuario
	 *
	 * @param int $user_id User ID.
	 */
	public function get_anchura_pantalla_user( $user_id ) {

		$data = get_user_meta( $user_id, '_billing_anchura_pantalla_field', true );

		if ( $data ) {
			return $data;
		} else {
			return '0';
		}
	}

	/**
	 * Get profundidad color usuario
	 *
	 * @param int $user_id User ID.
	 */
	public function get_profundidad_color_user( $user_id ) {

		$data = get_user_meta( $user_id, '_billing_profundidad_color_field', true );

		if ( $data ) {
			if ( $data < '4' ) {
				$data = '1';
			} elseif ( $data < '8' ) {
				$data = '4';
			} elseif ( $data < '15' ) {
				$data = '8';
			} elseif ( $data < '16' ) {
				$data = '15';
			} elseif ( $data < '24' ) {
				$data = '16';
			} elseif ( $data < '32' ) {
				$data = '24';
			} elseif ( $data < '48' ) {
				$data = '32';
			} elseif ( '48' >= $data ) {
				$data = '48';
			}
			return $data;
		} else {
			$data = '1';
			return $data;
		}
	}

	/**
	 * Get diferencia horaria
	 *
	 * @param int $user_id User ID.
	 */
	public function get_diferencia_horaria_user( $user_id ) {

		$data = get_user_meta( $user_id, '_billing_diferencia_horaria_field', true );

		if ( $data ) {
			return $data;
		} else {
			return '0';
		}
	}

	/**
	 * Get browser Java
	 *
	 * @param int $user_id User ID.
	 */
	public function get_browserjavaenabled_user( $user_id ) {
		$data = $this->get_idioma_navegador_user( $user_id );
		if ( '' !== $data ) {
			return '1';
		} else {
			return 'false';
		}
	}
	/**
	 * Shipname indicator
	 *
	 * @param obj $order Object WooCommerce Order.
	 */
	public function shipnameindicator( $order ) {

		if ( $order->has_shipping_address() ) {
			$billing_first_name  = $order->get_billing_first_name();
			$billing_last_name   = $order->get_billing_last_name();
			$shipping_first_name = $order->get_shipping_first_name();
			$shipping_last_name  = $order->get_shipping_last_name();

			if (
				$billing_first_name === $shipping_first_name &&
				$billing_last_name === $shipping_last_name
			) {
				$shipnameindicator = '01';
			} else {
				$shipnameindicator = '02';
			}
		} else {
			$shipnameindicator = '01';
		}
		return $shipnameindicator;
	}

	/**
	 * Get country codes 2
	 *
	 * @param string $country_code_2 Country Code 2.
	 */
	public function get_country_codes_2( $country_code_2 ) {

		$countries = array();
		$countries = $this->get_country_codes_phone();

		if ( $countries ) {
			foreach ( $countries as $country => $valor ) {
				$country_2_up = strtoupper( $country_code_2 );
				if ( $country_2_up === $country ) {
					return $valor;
				} else {
					continue;
				}
			}
		}
		return false;
	}

	/**
	 * Get country codes phone.
	 *
	 * @return array The country codes phone.
	 */
	public function get_country_codes_phone() {

		$countries = array(
			'AF' => '93',
			'AL' => '355',
			'DZ' => '213',
			'AD' => '376',
			'AO' => '244',
			'AG' => '1268',
			'AR' => '54',
			'AM' => '374',
			'AU' => '61',
			'AT' => '43',
			'AZ' => '994',
			'BS' => '1242',
			'BH' => '973',
			'BD' => '880',
			'BB' => '1246',
			'BY' => '375',
			'BE' => '32',
			'BZ' => '501',
			'BJ' => '229',
			'BT' => '975',
			'BO' => '591',
			'BA' => '387',
			'BW' => '267',
			'BR' => '55',
			'BN' => '673',
			'BG' => '359',
			'BF' => '226',
			'BI' => '257',
			'KH' => '855',
			'CM' => '237',
			'CA' => '1',
			'CV' => '238',
			'CF' => '236',
			'TD' => '235',
			'CL' => '56',
			'CN' => '86',
			'CO' => '57',
			'KM' => '269',
			'CD' => '243',
			'CG' => '242',
			'CR' => '506',
			'CI' => '225',
			'HR' => '385',
			'CU' => '53',
			'CY' => '357',
			'CZ' => '420',
			'DK' => '45',
			'DJ' => '253',
			'DM' => '1767',
			'DO' => '1809',
			'EC' => '593',
			'EG' => '20',
			'SV' => '503',
			'GQ' => '240',
			'ER' => '291',
			'EE' => '372',
			'ET' => '251',
			'FJ' => '679',
			'FI' => '358',
			'FR' => '33',
			'GA' => '241',
			'GM' => '220',
			'GE' => '995',
			'DE' => '49',
			'GH' => '233',
			'GR' => '30',
			'GD' => '1473',
			'GT' => '502',
			'GN' => '224',
			'GW' => '245',
			'GY' => '592',
			'HT' => '509',
			'HN' => '504',
			'HU' => '36',
			'IS' => '354',
			'IN' => '91',
			'ID' => '62',
			'IR' => '98',
			'IQ' => '964',
			'IE' => '353',
			'IL' => '972',
			'IT' => '39',
			'JM' => '1876',
			'JP' => '81',
			'JO' => '962',
			'KZ' => '7',
			'KE' => '254',
			'KI' => '686',
			'KW' => '965',
			'KG' => '996',
			'LA' => '856',
			'LV' => '371',
			'LB' => '961',
			'LS' => '266',
			'LR' => '231',
			'LY' => '218',
			'LI' => '423',
			'LT' => '370',
			'LU' => '352',
			'MG' => '261',
			'MW' => '265',
			'MY' => '60',
			'MV' => '960',
			'ML' => '223',
			'MT' => '356',
			'MH' => '692',
			'MR' => '222',
			'MU' => '230',
			'MX' => '52',
			'FM' => '691',
			'MD' => '373',
			'MC' => '377',
			'MN' => '976',
			'ME' => '382',
			'MA' => '212',
			'MZ' => '258',
			'MM' => '95',
			'NA' => '264',
			'NR' => '674',
			'NP' => '977',
			'NL' => '31',
			'NZ' => '64',
			'NI' => '505',
			'NE' => '227',
			'NG' => '234',
			'KP' => '850',
			'MK' => '389',
			'NO' => '47',
			'OM' => '968',
			'PK' => '92',
			'PW' => '680',
			'PA' => '507',
			'PG' => '675',
			'PY' => '595',
			'PE' => '51',
			'PH' => '63',
			'PL' => '48',
			'PT' => '351',
			'QA' => '974',
			'RO' => '40',
			'RU' => '7',
			'RW' => '250',
			'KN' => '1869',
			'LC' => '1758',
			'VC' => '1784',
			'WS' => '685',
			'SM' => '378',
			'ST' => '239',
			'SA' => '966',
			'SN' => '221',
			'RS' => '381',
			'SC' => '248',
			'SL' => '232',
			'SG' => '65',
			'SK' => '421',
			'SI' => '386',
			'SB' => '677',
			'SO' => '252',
			'ZA' => '27',
			'KR' => '82',
			'SS' => '211',
			'ES' => '34',
			'LK' => '94',
			'SD' => '249',
			'SR' => '597',
			'SZ' => '268',
			'SE' => '46',
			'CH' => '41',
			'SY' => '963',
			'TW' => '886',
			'TJ' => '992',
			'TZ' => '255',
			'TH' => '66',
			'TL' => '670',
			'TG' => '228',
			'TO' => '676',
			'TT' => '1868',
			'TN' => '216',
			'TR' => '90',
			'TM' => '993',
			'TV' => '688',
			'UG' => '256',
			'UA' => '380',
			'AE' => '971',
			'GB' => '44',
			'US' => '1',
			'UY' => '598',
			'UZ' => '998',
			'VU' => '678',
			'VA' => '39',
			'VE' => '58',
			'VN' => '84',
			'YE' => '967',
			'ZM' => '260',
			'ZW' => '263',
		);

		return $countries;
	}

	/**
	 * Get Acct Info
	 *
	 * @param obj   $order Order Object.
	 * @param array $user_data_3ds User data 3DS array.
	 * @param int   $user_id User ID can be false.
	 */
	public function get_acctinfo( $order, $user_data_3ds = false, $user_id = false ) {

		/**
		 * 1569057946
		 * 01 = Sin cuenta (invitado)
		 * 02 = Recién creada
		 * 03 = Menos de 30 días
		 * 04 = Entre 30 y 60días
		 * 05 = Más de 60 días
		 */
		if ( is_user_logged_in() || $user_id ) {

			if ( is_user_logged_in() ) {
				$user_id = get_current_user_id();
			} else {
				$user_id = $user_id;
			}
			$usr_data         = get_userdata( $user_id );
			$usr_registered   = $usr_data->user_registered;
			$dt               = new DateTime( $usr_registered );
			$usr_registered   = $dt->format( 'Ymd' );
			$last_update      = get_user_meta( $user_id, 'last_update', true );
			$minu_registered  = intval( ( strtotime( 'now' ) - strtotime( $usr_registered ) ) / 60 );
			$days_registered  = intval( $minu_registered / 1440 );
			$account_modified = intval( ( ( strtotime( 'now' ) - $last_update ) ) / DAY_IN_SECONDS );

			if ( $minu_registered < 20 ) {
				$ch_acc_age_ind = '02';
			} elseif ( $days_registered < 30 ) {
				$ch_acc_age_ind = '03';
			} elseif ( $days_registered >= 30 && $days_registered <= 60 ) {
				$ch_acc_age_ind = '04';
			} else {
				$ch_acc_age_ind = '05';
			}

			$customer         = new WC_Customer( $user_id );
			$dt               = new DateTime( $customer->get_date_modified() );
			$ch_acc_change    = $dt->format( 'Ymd' );
			$account_modified = intval( ( strtotime( 'now' ) - strtotime( $customer->get_date_modified() ) ) / 60 );
			$n_days           = intval( $account_modified / 1440 );

			if ( $account_modified < 20 ) {
				$ch_acc_change_ind = '01';
			} elseif ( $n_days < 30 ) {
				$ch_acc_change_ind = '02';
			} elseif ( $n_days >= 30 && $n_days <= 60 ) {
				$ch_acc_change_ind = '03';
			} else {
				$ch_acc_change_ind = '04';
			}

			$nb_purchase_account = $this->get_post_num( array( 'wc-completed' ), '>' . ( time() - 6 * MONTH_IN_SECONDS ) );
			$txn_activity_day    = $this->get_post_num( array( 'wc-completed', 'wc-pending' ), '>' . ( time() - DAY_IN_SECONDS ) );
			$txn_activity_year   = $this->get_post_num( array( 'wc-completed', 'wc-pending' ), '>' . ( time() - YEAR_IN_SECONDS ) );

			if ( $order->has_shipping_address() ) {
				$args   = array(
					'shipping_address_1' => $order->get_shipping_address_1(),
					'shipping_address_2' => $order->get_shipping_address_2(),
					'shipping_city'      => $order->get_shipping_city(),
					'shipping_postcode'  => $order->get_shipping_postcode(),
					'shipping_country'   => $order->get_shipping_country(),
					'order'              => 'ASC',
					'paginate'           => true,
				);
				$orders = wc_get_orders( $args );

				if ( $orders->total > 0 ) {
					$order_data         = $orders->orders[0]->get_data();
					$ship_address_usage = $order_data['date_created']->date( 'Ymd' );
					$days               = intval( ( ( strtotime( 'now' ) - strtotime( $orders->orders[0]->get_date_created() ) ) / MINUTE_IN_SECONDS ) / HOUR_IN_SECONDS );
					if ( $days < 30 ) {
						$ship_address_usage_ind = '02';
					} elseif ( $days >= 30 && $days <= 60 ) {
						$ship_address_usage_ind = '03';
					} else {
						$ship_address_usage_ind = '04';
					}
				} else {
					$ship_address_usage     = date( 'Ymd' ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
					$ship_address_usage_ind = '01';
				}
			}
		} else {
			$ch_acc_age_ind = '01';
		}

		$acct_info = array(
			'chAccAgeInd' => $ch_acc_age_ind,
		);
		if ( $order->has_shipping_address() ) {
			if ( isset( $acct_info['shipAddressUsage'] ) && isset( $acct_info['shipAddressUsageInd'] ) ) {
				$acct_info['shipAddressUsage']    = $ship_address_usage;
				$acct_info['shipAddressUsageInd'] = $ship_address_usage_ind;
			}
		}
		if ( is_user_logged_in() ) {
			$acct_info['chAccDate']         = $usr_registered;
			$acct_info['chAccChange']       = $ch_acc_change;
			$acct_info['chAccChangeInd']    = $ch_acc_change_ind;
			$acct_info['nbPurchaseAccount'] = (string) $nb_purchase_account;
			$acct_info['txnActivityDay']    = (string) $txn_activity_day;
			$acct_info['txnActivityYear']   = (string) $txn_activity_year;
		}

		$ds_merchant_emv3ds = array();
		if ( $user_data_3ds ) {
			foreach ( $user_data_3ds as $data => $valor ) {
				$ds_merchant_emv3ds[ $data ] = $valor;
			}
		}
		$ds_merchant_emv3ds['addrMatch']        = $this->addr_match( $order );
		$ds_merchant_emv3ds['billAddrCity']     = $this->clean_data( $order->get_billing_city() );
		$ds_merchant_emv3ds['billAddrLine1']    = $this->clean_data( $order->get_billing_address_1() );
		$ds_merchant_emv3ds['billAddrPostCode'] = $this->clean_data( $order->get_billing_postcode() );
		$ds_merchant_emv3ds['email']            = $this->get_email( $order );
		$ds_merchant_emv3ds['acctInfo']         = $acct_info;
		if ( $this->get_homephone( $order ) !== '' && $order->get_billing_country() !== '' ) {
			$ds_merchant_emv3ds['homePhone'] = array(
				'subscriber' => $this->get_homephone( $order ),
				'cc'         => $this->get_country_codes_2( $order->get_billing_country() ),
			);
		}

		/**
		 * TO-DO: suspiciousAccActivity, en una futura versión añadiré un meta a los usuarios para que el admistrador pueda marcar alguna cuenta fraudulenta o que ha habido algún problema.
		 */

		if ( $order->get_billing_address_2() !== '' ) {
			$ds_merchant_emv3ds['billAddrLine2'] = $this->clean_data( $order->get_billing_address_2() );
		}
		if ( $order->has_shipping_address() ) {
			$ds_merchant_emv3ds['shipAddrCity']     = $this->clean_data( $order->get_shipping_city() );
			$ds_merchant_emv3ds['shipAddrLine1']    = $this->clean_data( $order->get_shipping_address_1() );
			$ds_merchant_emv3ds['shipAddrPostCode'] = $this->clean_data( $order->get_shipping_postcode() );

			if ( $order->get_shipping_address_2() !== '' ) {
				$ds_merchant_emv3ds['shipAddrLine2'] = $this->clean_data( $order->get_shipping_address_2() );
			}
		}
		$ds_merchant_emv3ds = wp_json_encode( $ds_merchant_emv3ds );
		return $ds_merchant_emv3ds;
	}
}