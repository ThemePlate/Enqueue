<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use Brain\Monkey;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use ThemePlate\Enqueue\CustomData;
use ThemePlate\Enqueue\Dynamic;
use ThemePlate\Enqueue\EnqueueManager;
use function Brain\Monkey\Actions\expectAdded;
use function Brain\Monkey\Functions\expect;

class EnqueueManagerTest extends TestCase {
	use MockeryPHPUnitIntegration;

	/** @var array<int, array{object, string, int}> */
	private array $added = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->added = array();

		expectAdded( 'wp_enqueue_scripts' )->zeroOrMoreTimes()->whenHappen(
			function ( array $callback, int $priority ): void {
				$this->added[] = array( $callback[0], $callback[1], $priority );
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_register_adds_the_three_callbacks_in_order(): void {
		( new EnqueueManager() )->register( 20 );

		$this->assertCount( 3, $this->added );
		$this->assertInstanceOf( CustomData::class, $this->added[0][0] );
		$this->assertSame( array( 'init', PHP_INT_MAX ), array_slice( $this->added[0], 1 ) );
		$this->assertSame( $this->added[0][0], $this->added[1][0] );
		$this->assertSame( array( 'action', PHP_INT_MAX ), array_slice( $this->added[1], 1 ) );
		$this->assertInstanceOf( Dynamic::class, $this->added[2][0] );
		$this->assertSame( array( 'action', 20 ), array_slice( $this->added[2], 1 ) );
	}

	public function test_constructing_adds_no_hooks(): void {
		$this->assertInstanceOf( EnqueueManager::class, new EnqueueManager() );
		$this->assertSame( array(), $this->added );
	}

	public function test_register_defaults_to_priority_10(): void {
		( new EnqueueManager() )->register();

		$this->assertSame( 10, $this->added[2][2] );
	}

	public function test_register_again_adds_nothing_and_keeps_the_first_priority(): void {
		$manager = new EnqueueManager();

		$manager->register( 5 );
		$manager->register( 20 );
		$manager->register();

		$this->assertCount( 3, $this->added );
		$this->assertSame( 5, $this->added[2][2] );
	}

	public function test_queued_assets_are_enqueued_by_the_registered_callback(): void {
		$manager = new EnqueueManager();

		$manager->script( 'first', 'first.js', array( 'defer' => true ) );
		$manager->register();
		$manager->style( 'second', 'second.css' );
		$manager->script( handle: 'third' );

		expect( 'wp_enqueue_script' )->once()->with( 'first', 'first.js' );
		expect( 'wp_script_add_data' )->once()->with( 'first', 'defer', true );
		expect( 'wp_enqueue_script' )->once()->with( 'third', '' );
		expect( 'wp_enqueue_style' )->once()->with( 'second', 'second.css' );
		expect( 'wp_style_add_data' )->never();

		$dynamic = $this->added[2][0];

		$this->assertInstanceOf( Dynamic::class, $dynamic );
		$this->assertSame( 'action', $this->added[2][1] );
		$dynamic->action();
	}

	public function test_each_manager_registers_its_own_objects(): void {
		( new EnqueueManager() )->register();
		( new EnqueueManager() )->register();

		$this->assertCount( 6, $this->added );
		$this->assertNotSame( $this->added[0][0], $this->added[3][0] );
		$this->assertNotSame( $this->added[2][0], $this->added[5][0] );
	}
}
