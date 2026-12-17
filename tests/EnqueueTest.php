<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use Brain\Monkey;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use ThemePlate\Enqueue;
use PHPUnit\Framework\TestCase;
use ThemePlate\Enqueue\CustomData;
use ThemePlate\Enqueue\Dynamic;
use ThemePlate\Enqueue\EnqueueManager;
use function Brain\Monkey\Actions\expectAdded;
use function Brain\Monkey\Functions\expect;
use function Brain\Monkey\Functions\stubEscapeFunctions;

class EnqueueTest extends TestCase {
	use MockeryPHPUnitIntegration;

	/** @var array<int, array{object, string, int}> */
	private array $added = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->reset_facade();

		$this->added = array();

		expectAdded( 'wp_enqueue_scripts' )->zeroOrMoreTimes()->whenHappen(
			function ( array $callback, int $priority ): void {
				$this->added[] = array( $callback[0], $callback[1], $priority );
			}
		);
	}

	protected function tearDown(): void {
		$this->reset_facade();
		Monkey\tearDown();
		parent::tearDown();
	}

	private function reset_facade(): void {
		( new ReflectionProperty( Enqueue::class, 'manager' ) )->setValue( null, null );

		Enqueue::$priority = 10;
	}

	private function run_enqueue_callback(): void {
		$dynamic = $this->added[2][0];

		$this->assertInstanceOf( Dynamic::class, $dynamic );
		$this->assertSame( 'action', $this->added[2][1] );
		$dynamic->action();
	}

	public function test_instance_is_one_manager_and_adds_no_hooks(): void {
		$manager = Enqueue::instance();

		$this->assertInstanceOf( EnqueueManager::class, $manager );
		$this->assertSame( $manager, Enqueue::instance() );
		$this->assertSame( array(), $this->added );
	}

	public function test_init_registers_the_instance_with_the_priority_set_before_it(): void {
		Enqueue::$priority = 20;
		Enqueue::init();

		$this->assertCount( 3, $this->added );
		$this->assertInstanceOf( CustomData::class, $this->added[0][0] );
		$this->assertSame( array( 'init', PHP_INT_MAX ), array_slice( $this->added[0], 1 ) );
		$this->assertSame( $this->added[0][0], $this->added[1][0] );
		$this->assertSame( array( 'action', PHP_INT_MAX ), array_slice( $this->added[1], 1 ) );
		$this->assertInstanceOf( Dynamic::class, $this->added[2][0] );
		$this->assertSame( array( 'action', 20 ), array_slice( $this->added[2], 1 ) );

		Enqueue::instance()->script( 'from-instance', 'instance.js' );
		expect( 'wp_enqueue_script' )->once()->with( 'from-instance', 'instance.js' );
		$this->run_enqueue_callback();
	}

	public function test_init_again_adds_nothing_and_keeps_the_first_priority(): void {
		Enqueue::init();
		Enqueue::$priority = 20;
		Enqueue::init();

		$this->assertCount( 3, $this->added );
		$this->assertSame( 10, $this->added[2][2] );
	}

	public function test_init_after_registering_the_instance_adds_nothing(): void {
		Enqueue::instance()->register( 5 );
		Enqueue::$priority = 20;
		Enqueue::init();

		$this->assertCount( 3, $this->added );
		$this->assertSame( 5, $this->added[2][2] );
	}

	public function test_static_calls_queue_on_the_instance(): void {
		Enqueue::script( 'before-init', 'before.js' );
		Enqueue::init();
		Enqueue::style( handle: 'named', data: array( 'media' => 'print' ) );

		expect( 'wp_enqueue_script' )->once()->with( 'before-init', 'before.js' );
		expect( 'wp_enqueue_style' )->once()->with( 'named', '' );
		expect( 'wp_style_add_data' )->once()->with( 'named', 'media', 'print' );
		$this->run_enqueue_callback();
	}

	public function test_static_calls_match_the_manager_and_are_deprecated(): void {
		$facade = new ReflectionClass( Enqueue::class );

		foreach ( array( 'script', 'style' ) as $name ) {
			$wrapper = $facade->getMethod( $name );
			$manager = new ReflectionMethod( EnqueueManager::class, $name );

			$this->assertTrue( $wrapper->isPublic() && $wrapper->isStatic(), $name );
			$this->assertSame( $this->signature_of( $manager ), $this->signature_of( $wrapper ), $name );
			$this->assertStringContainsString( '@deprecated 3.0.0', (string) $wrapper->getDocComment(), $name );
		}

		$this->assertStringContainsString( '@deprecated 3.0.0', (string) $facade->getMethod( 'init' )->getDocComment() );
		$this->assertStringContainsString( '@deprecated 3.0.0', (string) $facade->getProperty( 'priority' )->getDocComment() );
		$this->assertStringNotContainsString( '@deprecated', (string) $facade->getMethod( 'instance' )->getDocComment() );
		$this->assertStringNotContainsString( '@deprecated', (string) $facade->getDocComment() );
	}

	/**
	 * @return array<int, mixed>
	 */
	private function signature_of( ReflectionMethod $method ): array {
		$parameters = array();

		foreach ( $method->getParameters() as $parameter ) {
			$parameters[] = array(
				$parameter->getName(),
				(string) $parameter->getType(),
				$parameter->isOptional() ? $parameter->getDefaultValue() : 'required',
			);
		}

		return array( $parameters, (string) $method->getReturnType() );
	}

	/** @return array<string, array{string}> */
	public function for_old_method_asset_triggers_an_error_on_unwanted_type(): array {
		return array(
			'with unknown type passed'   => array( 'try' ),
			'with incorrect type passed' => array( 'StYlE' ),
		);
	}

	/**
	 * @dataProvider for_old_method_asset_triggers_an_error_on_unwanted_type
	 */
	public function test_old_method_asset_triggers_an_error_on_unwanted_type( string $type ): void {
		stubEscapeFunctions();
		expect( '_doing_it_wrong' )->withAnyArgs()->once();

		Enqueue::asset( $type, 'test' );
	}

	public function test_old_method_asset_is_firing_deprecated_function(): void {
		stubEscapeFunctions();
		expect( '_deprecated_function' )->withAnyArgs()->twice();

		Enqueue::asset( 'script', 'test' );
		Enqueue::asset( 'style', 'test' );
	}

	public function test_old_method_asset_queues_on_the_instance(): void {
		stubEscapeFunctions();
		expect( '_deprecated_function' )->withAnyArgs()->twice();

		Enqueue::init();
		Enqueue::asset( 'script', 'old-script' );
		Enqueue::asset( 'style', 'old-style' );

		expect( 'wp_enqueue_script' )->once()->with( 'old-script', '' );
		expect( 'wp_enqueue_style' )->once()->with( 'old-style', '' );
		$this->run_enqueue_callback();
	}
}
