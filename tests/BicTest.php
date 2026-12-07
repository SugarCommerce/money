<?php
/**
 * BIC tests.
 *
 * @package SugarCommerce\Money
 */

declare( strict_types=1 );

namespace SugarCommerce\Money\Tests;

use SugarCommerce\Money\Bic;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A wire sent with a mistyped SWIFT code comes back, weeks and a fee later.
 * The shape and the country catch most typos when the owner saves it.
 */
final class BicTest extends TestCase {

	/**
	 * Real-format BICs.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function validProvider(): array {
		return [
			'eight'             => [ 'BUKBGB22' ],
			'eleven'            => [ 'DEUTDEFF500' ],
			'US'                => [ 'CHASUS33' ],
			'digits in place'   => [ 'NWBKGB2L' ],
			'lower case'        => [ 'deutdeff' ],
			'spaced'            => [ 'DEUT DE FF 500' ],
			'digit in the bank' => [ 'A1B2GB22' ],
			'Kosovo'            => [ 'RBKOXKPR' ],
		];
	}

	/**
	 * Each is valid.
	 *
	 * @param string $bic The BIC.
	 */
	#[DataProvider( 'validProvider' )]
	public function test_a_real_bic_is_valid( string $bic ): void {
		$this->assertTrue( Bic::is_valid( $bic ) );
	}

	/**
	 * BICs that are wrong, each in one way.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function invalidProvider(): array {
		return [
			'empty'           => [ '' ],
			'seven'           => [ 'BUKBGB2' ],
			'nine'            => [ 'BUKBGB22X' ],
			'ten'             => [ 'DEUTDEFF50' ],
			'twelve'          => [ 'DEUTDEFF5000' ],
			'no such country' => [ 'BUKBGX22' ],
			'digit country'   => [ 'BUKB1B22' ],
			'a hyphen'        => [ 'BUKB-GB22' ],
			'an IBAN'         => [ 'GB33BUKB20201555555555' ],
		];
	}

	/**
	 * Each is not.
	 *
	 * @param string $bic The BIC.
	 */
	#[DataProvider( 'invalidProvider' )]
	public function test_a_wrong_bic_is_not_valid( string $bic ): void {
		$this->assertFalse( Bic::is_valid( $bic ) );
	}

	/**
	 * Typed any way, it comes out as one run in capitals.
	 */
	public function test_normalise_joins_and_raises(): void {
		$this->assertSame( 'DEUTDEFF500', Bic::normalise( " deut de\u{00A0}ff 500 " ) );
	}

	/**
	 * The country is the fifth and sixth characters, for a valid one only.
	 */
	public function test_the_country_is_read_from_a_valid_bic(): void {
		$this->assertSame( 'DE', Bic::country( 'deutdeff500' ) );
		$this->assertSame( '', Bic::country( 'BUKBGX22' ) );
	}
}
