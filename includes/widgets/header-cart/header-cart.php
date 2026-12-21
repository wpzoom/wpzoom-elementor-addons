<?php
/**
 * Cart widget (Header & Footer builder).
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce cart icon with the number of items, linked to the cart.
 */
class Header_Cart extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wpzoom-elementor-addons-header-cart';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Cart', 'wpzoom-elementor-addons' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cart';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'wpzoom-elementor-addons-header-footer' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'cart', 'woocommerce', 'shop', 'basket', 'header' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'wpzoom-elementor-hf' );
	}

	/**
	 * Script dependencies: WooCommerce refreshes the count after an AJAX add to cart.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return class_exists( 'WooCommerce' ) ? array( 'wc-cart-fragments' ) : array();
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_cart',
			array(
				'label' => esc_html__( 'Cart', 'wpzoom-elementor-addons' ),
			)
		);

		if ( ! class_exists( 'WooCommerce' ) ) {
			$this->add_control(
				'woocommerce_missing',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'The Cart shows when WooCommerce is active.', 'wpzoom-elementor-addons' ),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				)
			);
		}

		$this->add_control(
			'icon',
			array(
				'label'   => esc_html__( 'Icon', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bag',
				'options' => array(
					'bag'    => esc_html__( 'Bag', 'wpzoom-elementor-addons' ),
					'cart'   => esc_html__( 'Cart', 'wpzoom-elementor-addons' ),
					'basket' => esc_html__( 'Basket', 'wpzoom-elementor-addons' ),
				),
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'   => esc_html__( 'Number of Items', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);

		$this->add_control(
			'hide_empty',
			array(
				'label'     => esc_html__( 'Hide the Number When Empty', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'show_subtotal',
			array(
				'label' => esc_html__( 'Subtotal', 'wpzoom-elementor-addons' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => esc_html__( 'Alignment', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => esc_html__( 'Left', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => esc_html__( 'Center', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => esc_html__( 'Right', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .wpz-cart' => '--wpz-cart-justify: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Cart', 'wpzoom-elementor-addons' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'color',
			array(
				'label'     => esc_html__( 'Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-cart__link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'color_hover',
			array(
				'label'     => esc_html__( 'Hover Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-cart__link:hover, {{WRAPPER}} .wpz-cart__link:focus-visible' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => esc_html__( 'Icon Size', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 12,
						'max' => 48,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-cart__icon' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'count_bg',
			array(
				'label'     => esc_html__( 'Number Background', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .wpz-cart__count' => 'background-color: {{VALUE}};',
				),
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_control(
			'count_color',
			array(
				'label'     => esc_html__( 'Number Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-cart__count' => 'color: {{VALUE}};',
				),
				'condition' => array( 'show_count' => 'yes' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'subtotal_typography',
				'label'     => esc_html__( 'Subtotal', 'wpzoom-elementor-addons' ),
				'selector'  => '{{WRAPPER}} .wpz-cart__subtotal',
				'condition' => array( 'show_subtotal' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Cart icon.
	 *
	 * @param string $name bag|cart|basket.
	 * @return string
	 */
	private static function icon( $name ) {
		$paths = array(
			'bag'    => '<path d="M6 7h12l1 14H5L6 7z"/><path d="M9 7V6a3 3 0 0 1 6 0v1"/>',
			'cart'   => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.2a1 1 0 0 0 1 .8h9.7a1 1 0 0 0 1-.8L21 7H6"/>',
			'basket' => '<path d="M3 10h18l-2 10H5L3 10z"/><path d="M8 10l3-6M16 10l-3-6"/>',
		);
		$path = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['bag'];
		return '<svg class="wpz-hf-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render() {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
			if ( Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="wpz-cart__notice">' . esc_html__( 'Cart: WooCommerce is not active.', 'wpzoom-elementor-addons' ) . '</div>';
			}
			return;
		}

		$settings = $this->get_settings_for_display();
		$count    = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
		$subtotal = WC()->cart ? WC()->cart->get_cart_subtotal() : '';
		$classes  = 'wpz-cart' . ( isset( $settings['hide_empty'] ) && 'yes' === $settings['hide_empty'] ? ' wpz-cart--hide-empty' : '' );

		?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<a class="wpz-cart__link" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
				<span class="wpz-cart__icon">
					<?php echo self::icon( isset( $settings['icon'] ) ? $settings['icon'] : 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php if ( isset( $settings['show_count'] ) && 'yes' === $settings['show_count'] ) : ?>
						<span class="wpz-cart__count" data-count="<?php echo esc_attr( $count ); ?>"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
					<?php endif; ?>
				</span>
				<?php if ( isset( $settings['show_subtotal'] ) && 'yes' === $settings['show_subtotal'] ) : ?>
					<span class="wpz-cart__subtotal"><?php echo wp_kses_post( $subtotal ); ?></span>
				<?php endif; ?>
				<span class="wpz-hf-sr-only">
					<?php
					/* translators: %s: number of items in the cart. */
					echo esc_html( sprintf( _n( 'Cart, %s item', 'Cart, %s items', $count, 'wpzoom-elementor-addons' ), number_format_i18n( $count ) ) );
					?>
				</span>
			</a>
		</div>
		<?php
	}
}
