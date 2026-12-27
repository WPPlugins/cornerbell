<?php
/**
 * Phone numbers: country dialling codes, checking and international format.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns what people type ("050 123 4567", "+44 7911 123456", "0049 30 1234567")
 * into one international number (digits only, country code first).
 */
class Cornerbell_Phone {

	/**
	 * Countries keep their national prefix 0 after the country code.
	 *
	 * @var string[]
	 */
	const KEEP_ZERO = array( 'IT', 'SM', 'VA' );

	/**
	 * Every country with its dialling code. Names stay in English so the list
	 * matches what people search for in the drop-down in any language.
	 *
	 * @return array<string, array{0: string, 1: string}> ISO code => array( name, dialling code ).
	 */
	public static function countries() {
		static $list = null;
		if ( null !== $list ) {
			return $list;
		}
		$list = array(
			'AF' => array( 'Afghanistan', '93' ),
			'AL' => array( 'Albania', '355' ),
			'DZ' => array( 'Algeria', '213' ),
			'AS' => array( 'American Samoa', '1' ),
			'AD' => array( 'Andorra', '376' ),
			'AO' => array( 'Angola', '244' ),
			'AI' => array( 'Anguilla', '1' ),
			'AG' => array( 'Antigua and Barbuda', '1' ),
			'AR' => array( 'Argentina', '54' ),
			'AM' => array( 'Armenia', '374' ),
			'AW' => array( 'Aruba', '297' ),
			'AU' => array( 'Australia', '61' ),
			'AT' => array( 'Austria', '43' ),
			'AZ' => array( 'Azerbaijan', '994' ),
			'BS' => array( 'Bahamas', '1' ),
			'BH' => array( 'Bahrain', '973' ),
			'BD' => array( 'Bangladesh', '880' ),
			'BB' => array( 'Barbados', '1' ),
			'BY' => array( 'Belarus', '375' ),
			'BE' => array( 'Belgium', '32' ),
			'BZ' => array( 'Belize', '501' ),
			'BJ' => array( 'Benin', '229' ),
			'BM' => array( 'Bermuda', '1' ),
			'BT' => array( 'Bhutan', '975' ),
			'BO' => array( 'Bolivia', '591' ),
			'BA' => array( 'Bosnia and Herzegovina', '387' ),
			'BW' => array( 'Botswana', '267' ),
			'BR' => array( 'Brazil', '55' ),
			'VG' => array( 'British Virgin Islands', '1' ),
			'BN' => array( 'Brunei', '673' ),
			'BG' => array( 'Bulgaria', '359' ),
			'BF' => array( 'Burkina Faso', '226' ),
			'BI' => array( 'Burundi', '257' ),
			'KH' => array( 'Cambodia', '855' ),
			'CM' => array( 'Cameroon', '237' ),
			'CA' => array( 'Canada', '1' ),
			'CV' => array( 'Cape Verde', '238' ),
			'KY' => array( 'Cayman Islands', '1' ),
			'CF' => array( 'Central African Republic', '236' ),
			'TD' => array( 'Chad', '235' ),
			'CL' => array( 'Chile', '56' ),
			'CN' => array( 'China', '86' ),
			'CO' => array( 'Colombia', '57' ),
			'KM' => array( 'Comoros', '269' ),
			'CG' => array( 'Congo', '242' ),
			'CD' => array( 'Congo (DRC)', '243' ),
			'CK' => array( 'Cook Islands', '682' ),
			'CR' => array( 'Costa Rica', '506' ),
			'CI' => array( "Côte d'Ivoire", '225' ),
			'HR' => array( 'Croatia', '385' ),
			'CU' => array( 'Cuba', '53' ),
			'CW' => array( 'Curaçao', '599' ),
			'CY' => array( 'Cyprus', '357' ),
			'CZ' => array( 'Czechia', '420' ),
			'DK' => array( 'Denmark', '45' ),
			'DJ' => array( 'Djibouti', '253' ),
			'DM' => array( 'Dominica', '1' ),
			'DO' => array( 'Dominican Republic', '1' ),
			'EC' => array( 'Ecuador', '593' ),
			'EG' => array( 'Egypt', '20' ),
			'SV' => array( 'El Salvador', '503' ),
			'GQ' => array( 'Equatorial Guinea', '240' ),
			'ER' => array( 'Eritrea', '291' ),
			'EE' => array( 'Estonia', '372' ),
			'SZ' => array( 'Eswatini', '268' ),
			'ET' => array( 'Ethiopia', '251' ),
			'FK' => array( 'Falkland Islands', '500' ),
			'FO' => array( 'Faroe Islands', '298' ),
			'FJ' => array( 'Fiji', '679' ),
			'FI' => array( 'Finland', '358' ),
			'FR' => array( 'France', '33' ),
			'GF' => array( 'French Guiana', '594' ),
			'PF' => array( 'French Polynesia', '689' ),
			'GA' => array( 'Gabon', '241' ),
			'GM' => array( 'Gambia', '220' ),
			'GE' => array( 'Georgia', '995' ),
			'DE' => array( 'Germany', '49' ),
			'GH' => array( 'Ghana', '233' ),
			'GI' => array( 'Gibraltar', '350' ),
			'GR' => array( 'Greece', '30' ),
			'GL' => array( 'Greenland', '299' ),
			'GD' => array( 'Grenada', '1' ),
			'GP' => array( 'Guadeloupe', '590' ),
			'GU' => array( 'Guam', '1' ),
			'GT' => array( 'Guatemala', '502' ),
			'GG' => array( 'Guernsey', '44' ),
			'GN' => array( 'Guinea', '224' ),
			'GW' => array( 'Guinea-Bissau', '245' ),
			'GY' => array( 'Guyana', '592' ),
			'HT' => array( 'Haiti', '509' ),
			'HN' => array( 'Honduras', '504' ),
			'HK' => array( 'Hong Kong', '852' ),
			'HU' => array( 'Hungary', '36' ),
			'IS' => array( 'Iceland', '354' ),
			'IN' => array( 'India', '91' ),
			'ID' => array( 'Indonesia', '62' ),
			'IR' => array( 'Iran', '98' ),
			'IQ' => array( 'Iraq', '964' ),
			'IE' => array( 'Ireland', '353' ),
			'IM' => array( 'Isle of Man', '44' ),
			'IL' => array( 'Israel', '972' ),
			'IT' => array( 'Italy', '39' ),
			'JM' => array( 'Jamaica', '1' ),
			'JP' => array( 'Japan', '81' ),
			'JE' => array( 'Jersey', '44' ),
			'JO' => array( 'Jordan', '962' ),
			'KZ' => array( 'Kazakhstan', '7' ),
			'KE' => array( 'Kenya', '254' ),
			'KI' => array( 'Kiribati', '686' ),
			'XK' => array( 'Kosovo', '383' ),
			'KW' => array( 'Kuwait', '965' ),
			'KG' => array( 'Kyrgyzstan', '996' ),
			'LA' => array( 'Laos', '856' ),
			'LV' => array( 'Latvia', '371' ),
			'LB' => array( 'Lebanon', '961' ),
			'LS' => array( 'Lesotho', '266' ),
			'LR' => array( 'Liberia', '231' ),
			'LY' => array( 'Libya', '218' ),
			'LI' => array( 'Liechtenstein', '423' ),
			'LT' => array( 'Lithuania', '370' ),
			'LU' => array( 'Luxembourg', '352' ),
			'MO' => array( 'Macao', '853' ),
			'MG' => array( 'Madagascar', '261' ),
			'MW' => array( 'Malawi', '265' ),
			'MY' => array( 'Malaysia', '60' ),
			'MV' => array( 'Maldives', '960' ),
			'ML' => array( 'Mali', '223' ),
			'MT' => array( 'Malta', '356' ),
			'MH' => array( 'Marshall Islands', '692' ),
			'MQ' => array( 'Martinique', '596' ),
			'MR' => array( 'Mauritania', '222' ),
			'MU' => array( 'Mauritius', '230' ),
			'YT' => array( 'Mayotte', '262' ),
			'MX' => array( 'Mexico', '52' ),
			'FM' => array( 'Micronesia', '691' ),
			'MD' => array( 'Moldova', '373' ),
			'MC' => array( 'Monaco', '377' ),
			'MN' => array( 'Mongolia', '976' ),
			'ME' => array( 'Montenegro', '382' ),
			'MS' => array( 'Montserrat', '1' ),
			'MA' => array( 'Morocco', '212' ),
			'MZ' => array( 'Mozambique', '258' ),
			'MM' => array( 'Myanmar', '95' ),
			'NA' => array( 'Namibia', '264' ),
			'NR' => array( 'Nauru', '674' ),
			'NP' => array( 'Nepal', '977' ),
			'NL' => array( 'Netherlands', '31' ),
			'NC' => array( 'New Caledonia', '687' ),
			'NZ' => array( 'New Zealand', '64' ),
			'NI' => array( 'Nicaragua', '505' ),
			'NE' => array( 'Niger', '227' ),
			'NG' => array( 'Nigeria', '234' ),
			'NU' => array( 'Niue', '683' ),
			'KP' => array( 'North Korea', '850' ),
			'MK' => array( 'North Macedonia', '389' ),
			'MP' => array( 'Northern Mariana Islands', '1' ),
			'NO' => array( 'Norway', '47' ),
			'OM' => array( 'Oman', '968' ),
			'PK' => array( 'Pakistan', '92' ),
			'PW' => array( 'Palau', '680' ),
			'PS' => array( 'Palestine', '970' ),
			'PA' => array( 'Panama', '507' ),
			'PG' => array( 'Papua New Guinea', '675' ),
			'PY' => array( 'Paraguay', '595' ),
			'PE' => array( 'Peru', '51' ),
			'PH' => array( 'Philippines', '63' ),
			'PL' => array( 'Poland', '48' ),
			'PT' => array( 'Portugal', '351' ),
			'PR' => array( 'Puerto Rico', '1' ),
			'QA' => array( 'Qatar', '974' ),
			'RE' => array( 'Réunion', '262' ),
			'RO' => array( 'Romania', '40' ),
			'RU' => array( 'Russia', '7' ),
			'RW' => array( 'Rwanda', '250' ),
			'KN' => array( 'Saint Kitts and Nevis', '1' ),
			'LC' => array( 'Saint Lucia', '1' ),
			'VC' => array( 'Saint Vincent and the Grenadines', '1' ),
			'WS' => array( 'Samoa', '685' ),
			'SM' => array( 'San Marino', '378' ),
			'ST' => array( 'São Tomé and Príncipe', '239' ),
			'SA' => array( 'Saudi Arabia', '966' ),
			'SN' => array( 'Senegal', '221' ),
			'RS' => array( 'Serbia', '381' ),
			'SC' => array( 'Seychelles', '248' ),
			'SL' => array( 'Sierra Leone', '232' ),
			'SG' => array( 'Singapore', '65' ),
			'SX' => array( 'Sint Maarten', '1' ),
			'SK' => array( 'Slovakia', '421' ),
			'SI' => array( 'Slovenia', '386' ),
			'SB' => array( 'Solomon Islands', '677' ),
			'SO' => array( 'Somalia', '252' ),
			'ZA' => array( 'South Africa', '27' ),
			'KR' => array( 'South Korea', '82' ),
			'SS' => array( 'South Sudan', '211' ),
			'ES' => array( 'Spain', '34' ),
			'LK' => array( 'Sri Lanka', '94' ),
			'SD' => array( 'Sudan', '249' ),
			'SR' => array( 'Suriname', '597' ),
			'SE' => array( 'Sweden', '46' ),
			'CH' => array( 'Switzerland', '41' ),
			'SY' => array( 'Syria', '963' ),
			'TW' => array( 'Taiwan', '886' ),
			'TJ' => array( 'Tajikistan', '992' ),
			'TZ' => array( 'Tanzania', '255' ),
			'TH' => array( 'Thailand', '66' ),
			'TL' => array( 'Timor-Leste', '670' ),
			'TG' => array( 'Togo', '228' ),
			'TO' => array( 'Tonga', '676' ),
			'TT' => array( 'Trinidad and Tobago', '1' ),
			'TN' => array( 'Tunisia', '216' ),
			'TR' => array( 'Türkiye', '90' ),
			'TM' => array( 'Turkmenistan', '993' ),
			'TC' => array( 'Turks and Caicos Islands', '1' ),
			'TV' => array( 'Tuvalu', '688' ),
			'UG' => array( 'Uganda', '256' ),
			'UA' => array( 'Ukraine', '380' ),
			'AE' => array( 'United Arab Emirates', '971' ),
			'GB' => array( 'United Kingdom', '44' ),
			'US' => array( 'United States', '1' ),
			'VI' => array( 'US Virgin Islands', '1' ),
			'UY' => array( 'Uruguay', '598' ),
			'UZ' => array( 'Uzbekistan', '998' ),
			'VU' => array( 'Vanuatu', '678' ),
			'VA' => array( 'Vatican City', '39' ),
			'VE' => array( 'Venezuela', '58' ),
			'VN' => array( 'Vietnam', '84' ),
			'YE' => array( 'Yemen', '967' ),
			'ZM' => array( 'Zambia', '260' ),
			'ZW' => array( 'Zimbabwe', '263' ),
		);
		return $list;
	}

	/**
	 * The site's likely country, from its timezone, then from its language.
	 *
	 * @return string ISO country code.
	 */
	public static function guess_country() {
		$countries = self::countries();
		$tz        = function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : '';
		if ( $tz && false !== strpos( $tz, '/' ) ) {
			foreach ( array_keys( $countries ) as $code ) {
				$zones = timezone_identifiers_list( DateTimeZone::PER_COUNTRY, $code );
				if ( is_array( $zones ) && in_array( $tz, $zones, true ) ) {
					return $code;
				}
			}
		}
		$locale = get_locale();
		if ( preg_match( '/_([A-Z]{2})/', $locale, $m ) && isset( $countries[ $m[1] ] ) ) {
			return $m[1];
		}
		return 'US';
	}

	/**
	 * Whether a code is a country we know.
	 *
	 * @param string $code ISO code.
	 * @return bool
	 */
	public static function is_country( $code ) {
		$countries = self::countries();
		return is_string( $code ) && isset( $countries[ $code ] );
	}

	/**
	 * The dialling code that starts an international number, if any.
	 *
	 * @param string $digits International number, digits only.
	 * @return string Dialling code or ''.
	 */
	public static function dialling_code_of( $digits ) {
		static $codes = null;
		if ( null === $codes ) {
			$codes = array();
			foreach ( self::countries() as $row ) {
				$codes[ $row[1] ] = true;
			}
		}
		for ( $len = 3; $len >= 1; $len-- ) {
			$start = substr( $digits, 0, $len );
			if ( isset( $codes[ $start ] ) ) {
				return $start;
			}
		}
		return '';
	}

	/**
	 * Read a typed number and return it in international form.
	 *
	 * @param string $raw     What the owner typed.
	 * @param string $country ISO code used for local numbers.
	 * @return string|WP_Error Digits with the country code first, '' when empty, or an error.
	 */
	public static function normalize( $raw, $country ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		// Arabic-Indic and Persian digits count too.
		$raw = strtr(
			$raw,
			array(
				'٠' => '0',
				'١' => '1',
				'٢' => '2',
				'٣' => '3',
				'٤' => '4',
				'٥' => '5',
				'٦' => '6',
				'٧' => '7',
				'٨' => '8',
				'٩' => '9',
				'۰' => '0',
				'۱' => '1',
				'۲' => '2',
				'۳' => '3',
				'۴' => '4',
				'۵' => '5',
				'۶' => '6',
				'۷' => '7',
				'۸' => '8',
				'۹' => '9',
			)
		);
		if ( preg_match( '/[^0-9+\s().\-\/]/', $raw ) ) {
			return new WP_Error( 'cornerbell_phone_chars', __( 'Use digits only (spaces, dashes, brackets and a leading + are fine).', 'cornerbell' ) );
		}
		// "+44 (0)20 ..." style: the (0) is not dialled from abroad.
		$raw    = preg_replace( '/\(\s*0\s*\)/', '', $raw );
		$plus   = 0 === strpos( ltrim( $raw ), '+' );
		$digits = preg_replace( '/\D+/', '', $raw );

		if ( $plus ) {
			$intl = $digits;
		} elseif ( 0 === strpos( $digits, '00' ) ) {
			$intl = substr( $digits, 2 );
		} else {
			$countries = self::countries();
			if ( ! isset( $countries[ $country ] ) ) {
				return new WP_Error( 'cornerbell_phone_country', __( 'Choose the country of this number, or type it with + and the country code.', 'cornerbell' ) );
			}
			$cc = $countries[ $country ][1];
			if ( 0 === strpos( $digits, '0' ) ) {
				$local = in_array( $country, self::KEEP_ZERO, true ) ? $digits : ltrim( $digits, '0' );
				$intl  = $cc . $local;
			} elseif ( 0 === strpos( $digits, $cc ) && strlen( $digits ) >= 11 ) {
				// Typed with the country code but without + or 00.
				$intl = $digits;
			} else {
				$intl = $cc . $digits;
			}
		}

		if ( '' === self::dialling_code_of( $intl ) ) {
			return new WP_Error( 'cornerbell_phone_code', __( 'This number does not start with a known country code.', 'cornerbell' ) );
		}
		$len = strlen( $intl );
		if ( $len < 7 ) {
			return new WP_Error( 'cornerbell_phone_short', __( 'This number is too short.', 'cornerbell' ) );
		}
		if ( $len > 15 ) {
			return new WP_Error( 'cornerbell_phone_long', __( 'This number is too long (15 digits at most, country code included).', 'cornerbell' ) );
		}
		return $intl;
	}

	/**
	 * Show an international number as "+971 501234567".
	 *
	 * @param string $intl Digits with the country code first.
	 * @return string
	 */
	public static function display( $intl ) {
		if ( '' === $intl ) {
			return '';
		}
		$cc = self::dialling_code_of( $intl );
		return '+' . $cc . ' ' . substr( $intl, strlen( $cc ) );
	}
}
