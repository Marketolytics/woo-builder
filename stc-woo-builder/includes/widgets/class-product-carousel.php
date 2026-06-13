<?php
/**
 * STC Product Carousel widget (SwiperJS powered).
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Widgets;

use Elementor\Controls_Manager;
use STCWB\Core\Product_Query;
use STCWB\Templates\Card_Renderer;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Responsive product carousel using Swiper.
 */
class Product_Carousel extends Base_Widget {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'stc-product-carousel';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return __( 'STC Product Carousel', 'stc-woo-builder' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-media-carousel';
	}

	/**
	 * Required scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'swiper', 'stcwb-frontend' );
	}

	/**
	 * Required styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'swiper' );
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls(): void {
		$this->register_query_controls();
		$this->register_card_controls( false );
		$this->register_carousel_controls();
		$this->register_style_controls();
	}

	/**
	 * Carousel-specific settings.
	 *
	 * @return void
	 */
	private function register_carousel_controls(): void {
		$this->start_controls_section(
			'section_carousel',
			array(
				'label' => __( 'Carousel', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'slides_per_view',
			array(
				'label'          => __( 'Slides Per View', 'stc-woo-builder' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 4,
				'tablet_default' => 2,
				'mobile_default' => 1,
			)
		);

		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'stc-woo-builder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'autoplay_delay',
			array(
				'label'     => __( 'Autoplay Delay (ms)', 'stc-woo-builder' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 3500,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);

		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'stc-woo-builder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_arrows',
			array(
				'label'        => __( 'Navigation Arrows', 'stc-woo-builder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_dots',
			array(
				'label'        => __( 'Pagination Dots', 'stc-woo-builder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render the carousel.
	 *
	 * @return void
	 */
	protected function render(): void {
		$settings      = $this->get_settings_for_display();
		$query_args    = $this->build_query_args( $settings, 1 );
		$card_settings = $this->build_card_settings( $settings );

		$query = ( new Product_Query() )->build( $query_args );

		if ( ! $query->have_posts() ) {
			echo '<p class="stcwb-empty">' . esc_html__( 'No products found.', 'stc-woo-builder' ) . '</p>';
			return;
		}

		$swiper_config = array(
			'slidesPerView'  => (int) ( $settings['slides_per_view_mobile'] ?? 1 ),
			'loop'           => 'yes' === ( $settings['loop'] ?? '' ),
			'autoplay'       => 'yes' === ( $settings['autoplay'] ?? '' ) ? array( 'delay' => (int) ( $settings['autoplay_delay'] ?? 3500 ) ) : false,
			'arrows'         => 'yes' === ( $settings['show_arrows'] ?? '' ),
			'dots'           => 'yes' === ( $settings['show_dots'] ?? '' ),
			'breakpoints'    => array(
				'768'  => array( 'slidesPerView' => (int) ( $settings['slides_per_view_tablet'] ?? 2 ) ),
				'1024' => array( 'slidesPerView' => (int) ( $settings['slides_per_view'] ?? 4 ) ),
			),
		);
		?>
		<div class="stcwb-carousel swiper" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>"
			data-stcwb-carousel="1"
			data-config="<?php echo esc_attr( (string) wp_json_encode( $swiper_config ) ); ?>">
			<div class="swiper-wrapper">
				<?php
				while ( $query->have_posts() ) {
					$query->the_post();
					$product = wc_get_product( get_the_ID() );
					if ( $product instanceof WC_Product ) {
						echo '<div class="swiper-slide">';
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						echo Card_Renderer::render( $product, $card_settings );
						echo '</div>';
					}
				}
				wp_reset_postdata();
				?>
			</div>

			<?php if ( 'yes' === ( $settings['show_dots'] ?? '' ) ) : ?>
				<div class="swiper-pagination"></div>
			<?php endif; ?>

			<?php if ( 'yes' === ( $settings['show_arrows'] ?? '' ) ) : ?>
				<div class="swiper-button-prev"></div>
				<div class="swiper-button-next"></div>
			<?php endif; ?>
		</div>
		<?php
	}
}
