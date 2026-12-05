<?php
/**
 * An API's money object read, and an amount at another system's places.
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

final class FromAmountTest extends TestCase {

	/**
	 * Objects, fallbacks, keys and what they read as.
	 *
	 * @return array<string, array{0: mixed, 1: string, 2: string, 3: string, 4: int}>
	 */
	public static function objects(): array {
		return array(
			'mollie'                 => array(
				array(
					'currency' => 'EUR',
					'value' => '10.00',
				),
				'',
				'currency',
				'value',
				1000,
			),
			'lower case code'        => array(
				array(
					'currency' => 'eur',
					'value' => '10.00',
				),
				'',
				'currency',
				'value',
				1000,
			),
			'negative kept'          => array(
				array(
					'currency' => 'EUR',
					'value' => '-5.25',
				),
				'',
				'currency',
				'value',
				-525,
			),
			'plus sign'              => array(
				array(
					'currency' => 'EUR',
					'value' => '+5.25',
				),
				'',
				'currency',
				'value',
				525,
			),
			'yen'                    => array(
				array(
					'currency' => 'JPY',
					'value' => '1000',
				),
				'',
				'currency',
				'value',
				1000,
			),
			'forints whole'          => array(
				array(
					'currency' => 'HUF',
					'value' => '1501',
				),
				'',
				'currency',
				'value',
				150100,
			),
			'paypal names'           => array(
				array(
					'currency_code' => 'USD',
					'value' => '49.99',
				),
				'',
				'currency_code',
				'value',
				4999,
			),
			'paypal v1 names'        => array(
				array(
					'currency' => 'USD',
					'total' => '49.99',
				),
				'',
				'currency',
				'total',
				4999,
			),
			'an object'              => array(
				(object) array(
					'currency' => 'GBP',
					'value' => '0.05',
				),
				'',
				'currency',
				'value',
				5,
			),
			'currency from fallback' => array( array( 'value' => '12.30' ), 'usd', 'currency', 'value', 1230 ),
			'own currency first'     => array(
				array(
					'currency' => 'JPY',
					'value' => '100',
				),
				'USD',
				'currency',
				'value',
				100,
			),
			'no currency at all'     => array( array( 'value' => '12.30' ), '', 'currency', 'value', 0 ),
			'no value'               => array( array( 'currency' => 'EUR' ), '', 'currency', 'value', 0 ),
			'empty value'            => array(
				array(
					'currency' => 'EUR',
					'value' => '',
				),
				'',
				'currency',
				'value',
				0,
			),
			'value not scalar'       => array(
				array(
					'currency' => 'EUR',
					'value' => array( '1' ),
				),
				'',
				'currency',
				'value',
				0,
			),
			'finer than currency'    => array(
				array(
					'currency' => 'USD',
					'value' => '1.234',
				),
				'',
				'currency',
				'value',
				0,
			),
			'not a decimal'          => array(
				array(
					'currency' => 'USD',
					'value' => '1e3',
				),
				'',
				'currency',
				'value',
				0,
			),
			'empty array'            => array( array(), 'EUR', 'currency', 'value', 0 ),
			'null'                   => array( null, 'EUR', 'currency', 'value', 0 ),
			'large, no float'        => array(
				array(
					'currency' => 'USD',
					'value' => '90071992547409.93',
				),
				'',
				'currency',
				'value',
				9007199254740993,
			),
		);
	}

	#[DataProvider( 'objects' )]
	public function test_from_amount( mixed $money, string $currency, string $currency_key, string $value_key, int $expected ): void {
		$this->assertSame( $expected, Money::from_amount( $money, $currency, $currency_key, $value_key ) );
	}

	public function test_from_decimal_takes_a_leading_sign_either_way(): void {
		$this->assertSame( 500, Money::from_decimal( '+5.00', 'EUR' ) );
		$this->assertSame( -500, Money::from_decimal( '-5.00', 'EUR' ) );
		$this->assertNull( Money::from_decimal( '+', 'EUR' ) );
		$this->assertNull( Money::from_decimal( '--5', 'EUR' ) );
		$this->assertNull( Money::from_decimal( '+-5', 'EUR' ) );
	}

	/**
	 * Currencies, places and the step.
	 *
	 * @return array<string, array{0: string, 1: int, 2: int}>
	 */
	public static function steps(): array {
		return array(
			'own places'      => array( 'USD', 2, 1 ),
			'more places'     => array( 'JPY', 2, 1 ),
			'forints whole'   => array( 'HUF', 0, 100 ),
			'dinar at two'    => array( 'KWD', 2, 10 ),
			'dinar whole'     => array( 'KWD', 0, 1000 ),
			'yen whole'       => array( 'JPY', 0, 1 ),
			'negative places' => array( 'USD', -1, 100 ),
		);
	}

	#[DataProvider( 'steps' )]
	public function test_step_at( string $code, int $places, int $expected ): void {
		$this->assertSame( $expected, Money::step_at( $code, $places ) );
	}

	public function test_is_exact_at(): void {
		$this->assertTrue( Money::is_exact_at( 150000, 'HUF', 0 ) );
		$this->assertFalse( Money::is_exact_at( 150050, 'HUF', 0 ) );
		$this->assertTrue( Money::is_exact_at( -150000, 'HUF', 0 ) );
		$this->assertFalse( Money::is_exact_at( -1, 'HUF', 0 ) );
		$this->assertTrue( Money::is_exact_at( 0, 'ISK', 0 ) );
		$this->assertTrue( Money::is_exact_at( 4999, 'USD', 2 ) );
		$this->assertTrue( Money::is_exact_at( 1, 'JPY', 2 ) );
		$this->assertFalse( Money::is_exact_at( 1235, 'KWD', 2 ) );
	}

	public function test_an_exact_amount_writes_and_reads_back(): void {
		foreach ( array( array( 'HUF', 0 ), array( 'ISK', 0 ), array( 'USD', 2 ), array( 'KWD', 2 ) ) as [ $code, $places ] ) {
			foreach ( array( 0, 100, 4900, -12300, 150000 ) as $amount ) {
				if ( ! Money::is_exact_at( $amount, $code, $places ) ) {
					continue;
				}

				$written = Money::decimal_at( $amount, $code, $places );

				$this->assertSame( $amount, Money::from_amount( array(
					'currency' => $code,
					'value' => $written,
				) ), $code . ' ' . $amount );
			}
		}
	}
}
