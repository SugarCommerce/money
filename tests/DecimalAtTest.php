<?php
/**
 * An amount written at another system's decimals, and read back.
 *
 * @package   SugarCommerce\Money
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Money\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SugarCommerce\Money\Money;

final class DecimalAtTest extends TestCase {

	/**
	 * Amounts, currencies, places and what they are written as.
	 *
	 * @return array<string, array{0: int, 1: string, 2: int, 3: string}>
	 */
	public static function written(): array {
		return array(
			'own places'                => array( 4900, 'USD', 2, '49.00' ),
			'own places, negative'      => array( -500, 'EUR', 2, '-5.00' ),
			'own places, pennies'       => array( 5, 'GBP', 2, '0.05' ),
			'none, yen'                 => array( 1000, 'JPY', 0, '1000' ),
			'fewer, whole'              => array( 150000, 'HUF', 0, '1500' ),
			'fewer, rounded down'       => array( 150049, 'HUF', 0, '1500' ),
			'fewer, half rounds up'     => array( 150050, 'HUF', 0, '1501' ),
			'fewer, negative half'      => array( -150050, 'HUF', 0, '-1501' ),
			'fewer, under one'          => array( 49, 'ISK', 0, '0' ),
			'three into two'            => array( 1235, 'KWD', 2, '1.24' ),
			'more, yen at two'          => array( 1000, 'JPY', 2, '1000.00' ),
			'more, pounds at three'     => array( 4900, 'GBP', 3, '49.000' ),
			'large, no float'           => array( 9007199254740993, 'USD', 2, '90071992547409.93' ),
			'large, fewer, no float'    => array( 9007199254740993, 'USD', 0, '90071992547410' ),
			'negative places are none'  => array( 1000, 'JPY', -2, '1000' ),
		);
	}

	#[DataProvider( 'written' )]
	public function test_decimal_at( int $amount, string $code, int $places, string $expected ): void {
		$this->assertSame( $expected, Money::decimal_at( $amount, $code, $places ) );
	}

	/**
	 * Amounts, currencies, places and the whole number they are there.
	 *
	 * @return array<string, array{0: int, 1: string, 2: int, 3: int}>
	 */
	public static function counted(): array {
		return array(
			'own places'          => array( 4900, 'USD', 2, 4900 ),
			'pennies'             => array( 5, 'USD', 2, 5 ),
			'yen in hundredths'   => array( 1000, 'JPY', 2, 100000 ),
			'yen as they are'     => array( 1000, 'JPY', 0, 1000 ),
			'krónur whole'        => array( 123400, 'ISK', 0, 1234 ),
			'dinars at two'       => array( 1230, 'KWD', 2, 123 ),
			'negative'            => array( -1230, 'KWD', 2, -123 ),
			'large, no float'     => array( 9007199254740993, 'USD', 2, 9007199254740993 ),
		);
	}

	#[DataProvider( 'counted' )]
	public function test_units_at_and_back( int $amount, string $code, int $places, int $units ): void {
		$this->assertSame( $units, Money::units_at( $amount, $code, $places ) );
		$this->assertSame( $amount, Money::from_units_at( $units, $code, $places ) );
		$this->assertSame( $amount, Money::from_units_at( (string) $units, $code, $places ) );
	}

	public function test_from_units_at_takes_what_an_api_says(): void {
		$this->assertSame( 0, Money::from_units_at( null, 'USD', 2 ) );
		$this->assertSame( 0, Money::from_units_at( 'lots', 'USD', 2 ) );
		$this->assertSame( 0, Money::from_units_at( array( 5 ), 'USD', 2 ) );
		$this->assertSame( 1001, Money::from_units_at( 100050, 'JPY', 2 ) );
	}

	public function test_decimal_at_agrees_with_decimal_at_the_currencys_own_places(): void {
		foreach ( array( 'USD', 'JPY', 'KWD' ) as $code ) {
			foreach ( array( 0, 1, 99, 100, 12345, -12345 ) as $amount ) {
				$this->assertSame( Money::decimal( $amount, $code, false ), Money::decimal_at( $amount, $code, \SugarCommerce\Money\Currencies::decimals( $code ) ), $code . ' ' . $amount );
			}
		}
	}

	/**
	 * Decimals, currencies and what they read as.
	 *
	 * @return array<string, array{0: string, 1: string, 2: int|null}>
	 */
	public static function read(): array {
		return array(
			'pounds'                   => array( '49.00', 'GBP', 4900 ),
			'one place'                => array( '49.5', 'GBP', 4950 ),
			'no point'                 => array( '49', 'GBP', 4900 ),
			'negative'                 => array( '-5.00', 'EUR', -500 ),
			'leading point'            => array( '.50', 'USD', 50 ),
			'yen'                      => array( '1000', 'JPY', 1000 ),
			'yen with noughts'         => array( '1000.00', 'JPY', 1000 ),
			'forints whole'            => array( '1501', 'HUF', 150100 ),
			'dinar'                    => array( '1.234', 'KWD', 1234 ),
			'padded'                   => array( ' 12.30 ', 'USD', 1230 ),
			'finer than the currency'  => array( '1.234', 'USD', null ),
			'yen with a fraction'      => array( '100.5', 'JPY', null ),
			'exponent'                 => array( '1e3', 'USD', null ),
			'symbol'                   => array( '$5', 'USD', null ),
			'separators'               => array( '1,000.00', 'USD', null ),
			'empty'                    => array( '', 'USD', null ),
			'a point alone'            => array( '.', 'USD', null ),
			'a minus alone'            => array( '-', 'USD', null ),
			'trailing point'           => array( '5.', 'USD', null ),
			'too large'                => array( '99999999999999999999', 'USD', null ),
		);
	}

	#[DataProvider( 'read' )]
	public function test_from_decimal( string $value, string $code, ?int $expected ): void {
		$this->assertSame( $expected, Money::from_decimal( $value, $code ) );
	}

	public function test_a_written_amount_reads_back(): void {
		foreach ( array( 'USD', 'JPY', 'KWD', 'HUF' ) as $code ) {
			foreach ( array( 0, 7, 4900, -12300, 9007199254740993 ) as $amount ) {
				$this->assertSame( $amount, Money::from_decimal( Money::decimal_at( $amount, $code, \SugarCommerce\Money\Currencies::decimals( $code ) ), $code ), $code . ' ' . $amount );
			}
		}
	}
}
