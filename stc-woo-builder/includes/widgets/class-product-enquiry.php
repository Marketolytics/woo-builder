<?php
/**
 * STC Product Enquiry widget — the "Enquire Now" button replacing Add To Cart.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Widgets;

use Elementor\Controls_Manager;
use STCWB\Core\Settings;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders an "Enquire Now" button that opens the global enquiry popup.
 */
class Product_Enquiry extends Base_Widget {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'stc-product-enquiry';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return __( 'STC Product Enquiry', 'stc-woo-builder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-mail';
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
			'section_enquiry',
			array(
				'label' => __( 'Enquiry', 'stc-woo-builder' ),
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
				'default' => Settings::get( 'button_text', __( 'Enquire Now', 'stc-woo-builder' ) ),
			)
		);

		$this->add_control(
			'full_width',
			array(
				'label'        => __( 'Full Width', 'stc-woo-builder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'selectors'    => array( '{{WRAPPER}} .stcwb-enquire-btn' => 'width: 100%;' ),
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

		$product = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product instanceof WC_Product ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Set a Product ID or place this on a single product page.', 'stc-woo-builder' ) . '</p>';
			}
			return;
		}

		$label = (string) ( $settings['button_text'] ?? Settings::get( 'button_text', __( 'Enquire Now', 'stc-woo-builder' ) ) );

		printf(
			'<button type="button" class="stcwb-enquire-btn" data-stcwb-enquire="1" data-product-id="%1$d" data-product-name="%2$s" data-product-sku="%3$s" data-product-url="%4$s">%5$s</button>',
			(int) $product->get_id(),
			esc_attr( $product->get_name() ),
			esc_attr( (string) $product->get_sku() ),
			esc_url( get_permalink( $product->get_id() ) ),
			esc_html( $label )
		);
	}
}
