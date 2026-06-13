<?php
/**
 * Elementor integration: registers the widget category and all widgets.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Integrations;

use Elementor\Widgets_Manager;
use Elementor\Elements_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks the plugin's widgets into Elementor.
 */
class Elementor_Integration {

	/**
	 * Category slug.
	 */
	public const CATEGORY = 'stc-woo-builder';

	/**
	 * Register Elementor hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
	}

	/**
	 * Register the widget panel category.
	 *
	 * @param Elements_Manager $elements_manager Elementor elements manager.
	 * @return void
	 */
	public function register_category( Elements_Manager $elements_manager ): void {
		$elements_manager->add_category(
			self::CATEGORY,
			array(
				'title' => __( 'Ganexa Woo Builder', 'stc-woo-builder' ),
				'icon'  => 'eicon-woocommerce',
			)
		);
	}

	/**
	 * Register all widgets.
	 *
	 * @param Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public function register_widgets( Widgets_Manager $widgets_manager ): void {
		$widgets = array(
			\STCWB\Widgets\Product_Grid::class,
			\STCWB\Widgets\Product_Carousel::class,
			\STCWB\Widgets\Product_Categories::class,
			\STCWB\Widgets\Product_Search::class,
			\STCWB\Widgets\Product_Filter::class,
			\STCWB\Widgets\Product_Quick_View::class,
			\STCWB\Widgets\Product_Enquiry::class,
		);

		foreach ( $widgets as $widget_class ) {
			if ( class_exists( $widget_class ) ) {
				$widgets_manager->register( new $widget_class() );
			}
		}
	}
}
