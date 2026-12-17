<?php

/**
 * Helper for registered dependencies
 *
 * @package ThemePlate
 * @since   0.1.0
 */

namespace ThemePlate\Enqueue;

use WP_Dependencies;

class CustomData {

	/** @var array<string, array<string, mixed>> */
	private array $scripts = array();

	/** @var array<string, array<string, mixed>> */
	private array $styles = array();


	/** @param array<string, mixed> $data */
	public function script( string $handle, array $data ): void {

		$this->scripts[ $handle ] = $data;

	}


	/** @param array<string, mixed> $data */
	public function style( string $handle, array $data ): void {

		$this->styles[ $handle ] = $data;

	}


	public function init(): void {

		global $wp_scripts, $wp_styles;

		/** @var WP_Dependencies $dependencies */
		foreach ( array( $wp_scripts, $wp_styles ) as $dependencies ) {
			if ( empty( $dependencies->queue ) ) {
				continue;
			}

			$type = get_class( $dependencies );
			$type = strtolower( substr( $type, 3 ) );

			foreach ( $dependencies->registered as $dependency ) {
				$specified = ( 'scripts' === $type ? ScriptsTag::filter_attributes( $dependency->extra ) : StylesTag::filter_attributes( $dependency->extra ) );

				if ( array() !== $specified ) {
					$this->{$type}[ $dependency->handle ] = $specified;
				}
			}
		}

	}


	public function action(): void {

		if ( array() !== $this->scripts ) {
			$script_tag = new ScriptsTag( $this->scripts );

			add_filter( 'script_loader_tag', array( $script_tag, 'filter' ), 10, 2 );
		}

		if ( array() !== $this->styles ) {
			$style_tag = new StylesTag( $this->styles );

			add_filter( 'style_loader_tag', array( $style_tag, 'filter' ), 10, 2 );
		}

	}

}
