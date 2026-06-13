<?php
/**
 * STC Product Quick View widget — renders a trigger button; popup is global.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Widgets;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Quick view trigger button for a chosen / current product.
 */
class Product_Quick_View extends Base_Widget {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'stc-product-quick-view';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return __( 'STC Product Quick View', 'stc-woo-builder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-preview-medium';
	}

	/**
	 * Scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'stcwb-frontend' );
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'section_qv',
			array(
				'label' => __( 'Quick View', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product ID', 'stc-woo-builder' ),
				'type'        => Controls_Manager::NUMBER,
				'description' => __( 'Leave empty to use the current product (on a single product page).', 'stc-woo-builder' ),
			)
		);

		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button Text', 'stc-woo-builder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Quick View', 'stc-woo-builder' ),
			)
		);

		$this->end_controls_section();

		$this->register_button_style_section();
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render(): void {
		$settings   = $this->get_settings_for_display();
		$product_id = absint( $settings['product_id'] ?? 0 );

		if ( ! $product_id && function_exists( 'is_product' ) && is_product() ) {
			$product_id = get_queried_object_id();
		}

		if ( ! $product_id ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Set a Product ID or place this on a single product page.', 'stc-woo-builder' ) . '</p>';
			}
			return;
		}

		printf(
			'<button type="button" class="stcwb-quickview-btn" data-stcwb-quickview="1" data-product-id="%1$d">%2$s</button>',
			(int) $product_id,
			esc_html( (string) ( $settings['button_text'] ?? __( 'Quick View', 'stc-woo-builder' ) ) )
		);
	}
}
