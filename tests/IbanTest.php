<?php
/**
 * IBAN tests.
 *
 * @package SugarCommerce\Money
 */

declare( strict_types=1 );

namespace SugarCommerce\Money\Tests;

use SugarCommerce\Money\Iban;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A mistyped IBAN sends a buyer's money to nobody, or to somebody else. The
 * checksum catches every single wrong character, so a shop can say so when
 * the owner saves it rather than when a buyer's bank refuses it.
 */
final class IbanTest extends TestCase {

	/**
	 * Real-format IBANs, as banks and registries publish them.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function validProvider(): array {
		return [
			'GB'             => [ 'GB82 WEST 1234 5698 7654 32' ],
			'GB, run on'     => [ 'GB33BUKB20201555555555' ],
			'DE'             => [ 'DE89 3704 0044 0532 0130 00' ],
			'NL'             => [ 'NL91 ABNA 0417 1643 00' ],
			'FR'             => [ 'FR14 2004 1010 0505 0001 3M02 606' ],
			'ES'             => [ 'ES91 2100 0418 4502 0005 1332' ],
			'IE'             => [ 'IE29 AIBK 9311 5212 3456 78' ],
			'AE'             => [ 'AE07 0331 2345 6789 0123 456' ],
			'lower case'     => [ 'nl91abna0417164300' ],
			'no-break space' => [ "DE89\u{00A0}3704\u{00A0}0044\u{00A0}0532\u{00A0}0130\u{00A0}00" ],
		];
	}

	/**
	 * Each is valid.
	 *
	 * @param string $iban The IBAN.
	 */
	#[DataProvider( 'validProvider' )]
	public function test_a_real_iban_is_valid( string $iban ): void {
		$this->assertTrue( Iban::is_valid( $iban ) );
	}

	/**
	 * IBANs that are wrong, each in one way.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function invalidProvider(): array {
		return [
			'GB, one digit wrong'       => [ 'GB82 WEST 1234 5698 7654 33' ],
			'DE, two digits swapped'    => [ 'DE89 3704 0044 0532 0103 00' ],
			'NL, a letter wrong'        => [ 'NL91 ABNB 0417 1643 00' ],
			'FR, check digits wrong'    => [ 'FR15 2004 1010 0505 0001 3M02 606' ],
			'ES, one digit wrong'       => [ 'ES91 2100 0418 4502 0005 1333' ],
			'IE, one digit wrong'       => [ 'IE29 AIBK 9311 5212 3456 79' ],
			'AE, one digit wrong'       => [ 'AE07 0331 2345 6789 0123 457' ],
			'DE, a digit too many'      => [ 'DE89 3704 0044 0532 0130 000' ],
			'GB, a digit short'         => [ 'GB82 WEST 1234 5698 7654 3' ],
			'a country with no IBANs'   => [ 'US64 SVBK US6S 3300 9673 8637' ],
			'not a country'             => [ 'XX82 WEST 1234 5698 7654 32' ],
			'check digits 00'           => [ 'GB00 WEST 1234 5698 7654 32' ],
			'check digits 99'           => [ 'GB99 WEST 1234 5698 7654 32' ],
			'punctuation'               => [ 'GB82-WEST-1234-5698-7654-32' ],
			'a trailing newline inside' => [ "GB82WEST12345698765432\n!" ],
			'an account number'         => [ '12345678' ],
			'empty'                     => [ '' ],
			'not UTF-8'                 => [ "GB82WEST\xFF12345698765432" ],
		];
	}

	/**
	 * Each is refused.
	 *
	 * @param string $iban The IBAN.
	 */
	#[DataProvider( 'invalidProvider' )]
	public function test_a_wrong_iban_is_not_valid( string $iban ): void {
		$this->assertFalse( Iban::is_valid( $iban ) );
	}

	public function test_formatting_is_groups_of_four_in_capitals(): void {
		$this->assertSame( 'GB82 WEST 1234 5698 7654 32', Iban::format( 'gb82west12345698765432' ) );
		$this->assertSame( 'FR14 2004 1010 0505 0001 3M02 606', Iban::format( ' FR1420041010050500013m02606 ' ) );
		$this->assertSame( 'NL91 ABNA 0417 1643 00', Iban::format( 'NL91 ABNA 0417 1643 00' ) );
		$this->assertSame( '', Iban::format( '' ) );
	}

	public function test_normalising_takes_out_spaces_and_nothing_else(): void {
		$this->assertSame( 'DE89370400440532013000', Iban::normalise( " de89 3704\t0044\u{202F}0532 0130 00 " ) );
		$this->assertSame( 'GB82-WEST', Iban::normalise( 'gb82-west' ) );
	}

	public function test_the_length_for_a_country(): void {
		$this->assertSame( 22, Iban::length( 'GB' ) );
		$this->assertSame( 27, Iban::length( 'fr' ) );
		$this->assertSame( 0, Iban::length( 'US' ) );
	}
}
