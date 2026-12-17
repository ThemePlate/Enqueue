<?php

/**
 * Helper for registered dependencies
 *
 * @package ThemePlate
 * @since   0.1.0
 */

namespace ThemePlate;

use ThemePlate\Enqueue\EnqueueManager;

class Enqueue {

	private static ?EnqueueManager $manager = null;

	/**
	 * @deprecated 3.0.0 Pass the priority to `Enqueue::instance()->register()`.
	 */
	public static int $priority = 10;


	public static function instance(): EnqueueManager {

		if ( ! self::$manager instanceof EnqueueManager ) {
			self::$manager = new EnqueueManager();
		}

		return self::$manager;

	}


	/**
	 * @deprecated 3.0.0 Use `Enqueue::instance()->register()`.
	 */
	public static function init(): void {

		self::instance()->register( self::$priority );

	}


	public static function asset( string $type, string $handle ): void {

		if ( ! in_array( $type, array( 'script', 'style' ), true ) ) {
			_doing_it_wrong( __METHOD__, esc_attr( 'Only "script" and "style" are known types' ), '2.0.0' );
			return;
		}

		_deprecated_function( __METHOD__, '2.0.0', esc_attr( self::class . '::' . $type ) );
		self::instance()->$type( $handle );

	}


	/**
	 * @deprecated 3.0.0 Use `Enqueue::instance()->script()`.
	 *
	 * @param array<string, mixed> $data
	 */
	public static function script( string $handle, string $src = '', array $data = array() ): void {

		self::instance()->script( $handle, $src, $data );

	}


	/**
	 * @deprecated 3.0.0 Use `Enqueue::instance()->style()`.
	 *
	 * @param array<string, mixed> $data
	 */
	public static function style( string $handle, string $src = '', array $data = array() ): void {

		self::instance()->style( $handle, $src, $data );

	}

}
