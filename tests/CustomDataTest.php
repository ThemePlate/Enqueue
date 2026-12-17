<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use Brain\Monkey;
use PHPUnit\Framework\TestCase;
use ThemePlate\Enqueue\CustomData;
use ThemePlate\Enqueue\LoaderTag;
use ThemePlate\Enqueue\ScriptsTag;
use ThemePlate\Enqueue\StylesTag;

class CustomDataTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_removed_methods_are_gone(): void {
		$this->assertFalse( method_exists( CustomData::class, 'filter' ) );
		$this->assertFalse( method_exists( CustomData::class, 'add' ) );
	}

	/** @return array<string, array{class-string<LoaderTag>, array<string, mixed>, array<string, mixed>}> */
	public function for_filter_only_return_wanted_attributes(): array {
		return array(
			'with script and wanted attributes' => array(
				ScriptsTag::class,
				array(
					'async'       => true,
					'crossorigin' => 'anonymous',
					'my-attr'     => 'hello',
					'data-custom' => 'hello',
					'type'        => 'importmap',
				),
				array(
					'async'       => true,
					'crossorigin' => 'anonymous',
					'type'        => 'importmap',
					'data-custom' => 'hello',
				),
			),
			'with style and wanted attributes'  => array(
				StylesTag::class,
				array(
					'hreflang'       => 'en-tl',
					'referrerpolicy' => 'origin',
					'my-attr'        => 'hello',
					'data-custom'    => 'hello',
				),
				array(
					'hreflang'       => 'en-tl',
					'referrerpolicy' => 'origin',
					'data-custom'    => 'hello',
				),
			),
		);
	}
	/**
	 * @dataProvider for_filter_only_return_wanted_attributes
	 *
	 * @param class-string<LoaderTag> $tag
	 * @param array<string, mixed> $data
	 * @param array<string, mixed> $expected
	 */
	public function test_filter_only_return_wanted_attributes( string $tag, array $data, array $expected ): void {
		$this->assertSame( $expected, $tag::filter_attributes( $data ) );
	}

	/** @return array<string, array{string, bool}> */
	public function for_action_has_wanted_filter(): array {
		// phpcs:disable WordPress.Arrays.MultipleStatementAlignment
		return array(
			'with scripts and no custom data added to handles' => array(
				'script',
				false,
			),
			'with scripts and custom data added to handles'    => array(
				'script',
				true,
			),
			'with styles and no custom data added to handles'  => array(
				'style',
				false,
			),
			'with styles and custom data added to handles'     => array(
				'style',
				true,
			),
		);
		// phpcs:enable WordPress.Arrays.MultipleStatementAlignment
	}

	/**
	 * @dataProvider for_action_has_wanted_filter
	 */
	public function test_action_has_wanted_filter( string $type, bool $with_data ): void {
		$custom = new CustomData();

		if ( $with_data ) {
			$custom->$type( 'test', array( 'this' => 'please' ) );
		}

		$custom->action();

		$type_class = 'ThemePlate\Enqueue\\' . ucfirst( $type ) . 'sTag';
		$has_filter = has_filter( $type . '_loader_tag', $type_class . '->filter()' );

		if ( $with_data ) {
			$this->assertSame( 10, $has_filter );
		} else {
			$this->assertFalse( $has_filter );
		}
	}
}
