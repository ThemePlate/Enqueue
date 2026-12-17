<?php

/**
 * Helper for registered dependencies
 *
 * @package ThemePlate
 * @since   3.0.0
 */

namespace ThemePlate\Enqueue;

class EnqueueManager {

	private readonly Dynamic $dynamic;
	private readonly CustomData $custom_data;
	private bool $is_registered = false;


	public function __construct() {

		$this->dynamic     = new Dynamic();
		$this->custom_data = new CustomData();

	}


	public function register( int $priority = 10 ): void {

		if ( $this->is_registered ) {
			return;
		}

		$this->is_registered = true;

		add_action( 'wp_enqueue_scripts', array( $this->custom_data, 'init' ), PHP_INT_MAX );
		add_action( 'wp_enqueue_scripts', array( $this->custom_data, 'action' ), PHP_INT_MAX );
		add_action( 'wp_enqueue_scripts', array( $this->dynamic, 'action' ), $priority );

	}


	/** @param array<string, mixed> $data */
	public function script( string $handle, string $src = '', array $data = array() ): void {

		$this->dynamic->script( $handle, $src, $data );

	}


	/** @param array<string, mixed> $data */
	public function style( string $handle, string $src = '', array $data = array() ): void {

		$this->dynamic->style( $handle, $src, $data );

	}

}
