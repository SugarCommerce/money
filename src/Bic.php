<?php
/**
 * BICs (SWIFT codes): whether one is real in form.
 *
 * @package   SugarCommerce\Money
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Money;

/**
 * A Business Identifier Code (ISO 9362), the "SWIFT code" a bank gives for
 * payments from abroad: four characters for the bank, two letters for its
 * country, two for the place, and three more for a branch when there is one
 * -- eight characters or eleven. `is_valid()` checks the shape and that the
 * country is a real one, which catches a dropped or extra character and a
 * mistyped country. There is no check digit, so it cannot catch a wrong
 * letter in the bank's part; only the bank can say the code is theirs.
 *
 * @since 1.0.0
 */
final class Bic {

	/**
	 * Every ISO 3166-1 alpha-2 country code, and XK (Kosovo), which SWIFT
	 * issues codes under.
	 *
	 * @var string
	 */
	private const string COUNTRIES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS XK YE YT ZA ZM ZW';

	/**
	 * A BIC as one run of characters: upper case, with any spaces taken out
	 * (a pasted no-break space too). Nothing else is changed, so a stray
	 * character still makes it invalid.
	 *
	 * @since 1.0.0
	 *
	 * @param string $bic As typed or pasted.
	 *
	 * @return string `DEUTDEFF500` for `deut de ff 500`.
	 */
	public static function normalise( string $bic ): string {
		$joined = preg_replace( '/[\s\x{00A0}\x{2007}\x{202F}]+/u', '', $bic );

		return strtoupper( is_string( $joined ) ? $joined : $bic );
	}

	/**
	 * Whether a BIC is real in form: eight or eleven letters and digits --
	 * the bank's four, a country's two letters, the place's two, and a
	 * branch's three when there is one. Spaces and case do not matter.
	 *
	 * @since 1.0.0
	 *
	 * @param string $bic As typed or pasted.
	 *
	 * @return bool
	 */
	public static function is_valid( string $bic ): bool {
		$bic = self::normalise( $bic );

		if ( 1 !== preg_match( '/^[A-Z0-9]{4}([A-Z]{2})[A-Z0-9]{2}(?:[A-Z0-9]{3})?$/D', $bic, $parts ) ) {
			return false;
		}

		return self::is_country( $parts[1] );
	}

	/**
	 * The country a BIC's bank is in, by its two letters; empty for one not
	 * in the form of a BIC.
	 *
	 * @since 1.0.0
	 *
	 * @param string $bic As typed or pasted.
	 *
	 * @return string `DE` for `DEUTDEFF`.
	 */
	public static function country( string $bic ): string {
		return self::is_valid( $bic ) ? substr( self::normalise( $bic ), 4, 2 ) : '';
	}

	/**
	 * Whether two letters are a country's.
	 *
	 * @param string $code Two letters, upper case.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private static function is_country( string $code ): bool {
		return 2 === strlen( $code ) && str_contains( ' ' . self::COUNTRIES . ' ', ' ' . $code . ' ' );
	}
}
