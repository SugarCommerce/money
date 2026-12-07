<?php
/**
 * IBANs: whether one is real, and how it is printed.
 *
 * @package   SugarCommerce\Money
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Money;

/**
 * An International Bank Account Number (ISO 13616): two letters for the
 * country, two check digits, then the country's own account number, at a
 * length each country fixes. `is_valid()` checks all three -- a known country,
 * its length, and the mod-97 checksum -- which catches every single mistyped
 * character and almost every swapped pair. It cannot say the account exists;
 * only the bank can.
 *
 * Nothing here reaches a bank or a network. The country lengths are the SWIFT
 * IBAN registry's.
 *
 * @since 1.0.0
 */
final class Iban {

	/**
	 * How long an IBAN is in each country that issues them, by its two
	 * letters (the SWIFT IBAN registry).
	 *
	 * @var array<string, int>
	 */
	private const array LENGTHS = array(
		'AD' => 24,
		'AE' => 23,
		'AL' => 28,
		'AT' => 20,
		'AZ' => 28,
		'BA' => 20,
		'BE' => 16,
		'BG' => 22,
		'BH' => 22,
		'BI' => 27,
		'BR' => 29,
		'BY' => 28,
		'CH' => 21,
		'CR' => 22,
		'CY' => 28,
		'CZ' => 24,
		'DE' => 22,
		'DJ' => 27,
		'DK' => 18,
		'DO' => 28,
		'EE' => 20,
		'EG' => 29,
		'ES' => 24,
		'FI' => 18,
		'FK' => 18,
		'FO' => 18,
		'FR' => 27,
		'GB' => 22,
		'GE' => 22,
		'GI' => 23,
		'GL' => 18,
		'GR' => 27,
		'GT' => 28,
		'HN' => 28,
		'HR' => 21,
		'HU' => 28,
		'IE' => 22,
		'IL' => 23,
		'IQ' => 23,
		'IS' => 26,
		'IT' => 27,
		'JO' => 30,
		'KW' => 30,
		'KZ' => 20,
		'LB' => 28,
		'LC' => 32,
		'LI' => 21,
		'LT' => 20,
		'LU' => 20,
		'LV' => 21,
		'LY' => 25,
		'MC' => 27,
		'MD' => 24,
		'ME' => 22,
		'MK' => 19,
		'MN' => 20,
		'MR' => 27,
		'MT' => 31,
		'MU' => 30,
		'NI' => 28,
		'NL' => 18,
		'NO' => 15,
		'OM' => 23,
		'PK' => 24,
		'PL' => 28,
		'PS' => 29,
		'PT' => 25,
		'QA' => 29,
		'RO' => 24,
		'RS' => 22,
		'RU' => 33,
		'SA' => 24,
		'SC' => 31,
		'SD' => 18,
		'SE' => 24,
		'SI' => 19,
		'SK' => 24,
		'SM' => 27,
		'SO' => 23,
		'ST' => 25,
		'SV' => 28,
		'TL' => 23,
		'TN' => 24,
		'TR' => 26,
		'UA' => 29,
		'VA' => 22,
		'VG' => 24,
		'XK' => 20,
		'YE' => 30,
	);

	/**
	 * An IBAN as one run of characters: upper case, with the spaces it is
	 * printed with taken out (a pasted no-break space too). Nothing else is
	 * changed, so a stray character still makes it invalid.
	 *
	 * @since 1.0.0
	 *
	 * @param string $iban As typed or pasted.
	 *
	 * @return string `GB82WEST12345698765432` for `gb82 west 1234 5698 7654 32`.
	 */
	public static function normalise( string $iban ): string {
		$joined = preg_replace( '/[\s\x{00A0}\x{2007}\x{202F}]+/u', '', $iban );

		return strtoupper( is_string( $joined ) ? $joined : $iban );
	}

	/**
	 * Whether an IBAN is real in form: a country that issues them, that
	 * country's length, letters and digits only, and the mod-97 checksum.
	 * Spaces and case do not matter.
	 *
	 * @since 1.0.0
	 *
	 * @param string $iban As typed or pasted.
	 *
	 * @return bool
	 */
	public static function is_valid( string $iban ): bool {
		$iban = self::normalise( $iban );

		if ( 1 !== preg_match( '/^[A-Z]{2}\d{2}[A-Z0-9]+$/D', $iban ) ) {
			return false;
		}

		if ( strlen( $iban ) !== ( self::LENGTHS[ substr( $iban, 0, 2 ) ] ?? 0 ) ) {
			return false;
		}

		// 00, 01 and 99 are never issued: 98 minus a remainder is 2 to 98.
		$check = (int) substr( $iban, 2, 2 );

		if ( $check < 2 || $check > 98 ) {
			return false;
		}

		return 1 === self::mod97( substr( $iban, 4 ) . substr( $iban, 0, 4 ) );
	}

	/**
	 * An IBAN as banks print it: upper case, in groups of four.
	 *
	 * @since 1.0.0
	 *
	 * @param string $iban As typed or pasted.
	 *
	 * @return string `GB82 WEST 1234 5698 7654 32`; empty for empty.
	 */
	public static function format( string $iban ): string {
		return trim( chunk_split( self::normalise( $iban ), 4, ' ' ) );
	}

	/**
	 * How long an IBAN is in a country, or nought where none is issued.
	 *
	 * @since 1.0.0
	 *
	 * @param string $country Two letters.
	 *
	 * @return int
	 */
	public static function length( string $country ): int {
		return self::LENGTHS[ strtoupper( trim( $country ) ) ] ?? 0;
	}

	/**
	 * The remainder of the rearranged IBAN, letters as numbers (A is 10, Z
	 * is 35), divided by 97 -- a few digits at a time, so the number never
	 * outgrows an integer and no big-number extension is needed.
	 *
	 * @param string $rearranged Letters and digits, the first four moved to the end.
	 *
	 * @return int
	 * @since 1.0.0
	 */
	private static function mod97( string $rearranged ): int {
		$digits = '';

		foreach ( str_split( $rearranged ) as $character ) {
			$digits .= ctype_digit( $character ) ? $character : (string) ( ord( $character ) - 55 );
		}

		$remainder = 0;

		foreach ( str_split( $digits, 7 ) as $chunk ) {
			$remainder = (int) ( $remainder . $chunk ) % 97;
		}

		return $remainder;
	}
}
