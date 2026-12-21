<?php
/**
 * Site Logo widget (Header & Footer builder).
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

defined( 'ABSPATH' ) || exit;

/**
 * The site logo from the Customizer, or an image, linked to the homepage.
 */
class Site_Logo extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wpzoom-elementor-addons-site-logo';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Site Logo', 'wpzoom-elementor-addons' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-site-logo';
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
		return array( 'logo', 'site', 'brand', 'header', 'identity' );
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
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_logo',
			array(
				'label' => esc_html__( 'Logo', 'wpzoom-elementor-addons' ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Logo', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'site',
				'options' => array(
					'site'   => esc_html__( 'Site logo (Customizer)', 'wpzoom-elementor-addons' ),
					'custom' => esc_html__( 'Choose an image', 'wpzoom-elementor-addons' ),
					'title'  => esc_html__( 'Site title as text', 'wpzoom-elementor-addons' ),
				),
			)
		);

		$this->add_control(
			'site_logo_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: link to the Site Identity section of the Customizer. */
					esc_html__( 'Set the site logo in %s. Without one, the site title is shown.', 'wpzoom-elementor-addons' ),
					'<a href="' . esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) ) . '" target="_blank">' . esc_html__( 'Customizer > Site Identity', 'wpzoom-elementor-addons' ) . '</a>'
				),
				'content_classes' => 'elementor-descriptor',
				'condition'       => array( 'source' => 'site' ),
			)
		);

		$this->add_control(
			'image',
			array(
				'label'     => esc_html__( 'Image', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => array( 'source' => 'custom' ),
			)
		);

		$this->add_control(
			'transparent_image',
			array(
				'label'       => esc_html__( 'Logo Over a Cover Image', 'wpzoom-elementor-addons' ),
				'description' => esc_html__( 'Optional. Shown instead while a transparent header sits over a cover image, for example a white version of the logo.', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => array( 'url' => '' ),
				'condition'   => array( 'source!' => 'title' ),
			)
		);

		$this->add_control(
			'link',
			array(
				'label'     => esc_html__( 'Link', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'home',
				'separator' => 'before',
				'options'   => array(
					'home'   => esc_html__( 'Homepage', 'wpzoom-elementor-addons' ),
					'custom' => esc_html__( 'Custom URL', 'wpzoom-elementor-addons' ),
					'none'   => esc_html__( 'None', 'wpzoom-elementor-addons' ),
				),
			)
		);

		$this->add_control(
			'link_url',
			array(
				'label'     => esc_html__( 'URL', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::URL,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'link' => 'custom' ),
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
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => esc_html__( 'Center', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => esc_html__( 'Right', 'wpzoom-elementor-addons' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .wpz-site-logo' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Logo', 'wpzoom-elementor-addons' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'width',
			array(
				'label'      => esc_html__( 'Width', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 600,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 160,
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-site-logo__link img' => 'width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array( 'source!' => 'title' ),
			)
		);

		$this->add_responsive_control(
			'max_height',
			array(
				'label'      => esc_html__( 'Max Height', 'wpzoom-elementor-addons' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 300,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .wpz-site-logo__link img' => 'max-height: {{SIZE}}{{UNIT}}; width: auto;',
				),
				'condition'  => array( 'source!' => 'title' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => esc_html__( 'Site Title', 'wpzoom-elementor-addons' ),
				'selector' => '{{WRAPPER}} .wpz-site-logo__title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => esc_html__( 'Site Title Color', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .wpz-site-logo__title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * An image tag for an attachment or URL.
	 *
	 * @param int    $id    Attachment ID.
	 * @param string $url   Image URL, when there is no attachment.
	 * @param string $class Class.
	 * @return string
	 */
	private function image_html( $id, $url, $class ) {
		$alt = get_bloginfo( 'name', 'display' );

		if ( $id && wp_attachment_is_image( $id ) ) {
			return wp_get_attachment_image(
				$id,
				'full',
				false,
				array(
					'class'    => $class,
					'alt'      => $alt,
					'loading'  => false,
					'decoding' => 'async',
				)
			);
		}

		// An SVG (or another file WordPress does not treat as an image) is printed from its URL.
		if ( ! $url && $id ) {
			$url = (string) wp_get_attachment_url( $id );
		}

		if ( $url ) {
			return sprintf( '<img src="%1$s" class="%2$s" alt="%3$s" decoding="async">', esc_url( $url ), esc_attr( $class ), esc_attr( $alt ) );
		}

		return '';
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$source   = isset( $settings['source'] ) ? $settings['source'] : 'site';

		$logo = '';
		if ( 'custom' === $source && ! empty( $settings['image']['url'] ) ) {
			$logo = $this->image_html( isset( $settings['image']['id'] ) ? (int) $settings['image']['id'] : 0, $settings['image']['url'], 'wpz-site-logo__img wpz-site-logo__img--default' );
		} elseif ( 'site' === $source && has_custom_logo() ) {
			$logo = $this->image_html( (int) get_theme_mod( 'custom_logo' ), '', 'wpz-site-logo__img wpz-site-logo__img--default' );
		}

		$transparent = '';
		if ( $logo && ! empty( $settings['transparent_image']['url'] ) ) {
			$transparent = $this->image_html( isset( $settings['transparent_image']['id'] ) ? (int) $settings['transparent_image']['id'] : 0, $settings['transparent_image']['url'], 'wpz-site-logo__img wpz-site-logo__img--transparent' );
		}

		if ( '' === $logo ) {
			$logo = '<span class="wpz-site-logo__title">' . esc_html( get_bloginfo( 'name', 'display' ) ) . '</span>';
		}

		$link = isset( $settings['link'] ) ? $settings['link'] : 'home';
		$tag  = 'span';
		if ( 'home' === $link ) {
			$tag = 'a';
			$this->add_render_attribute( 'link', 'href', esc_url( home_url( '/' ) ) );
			$this->add_render_attribute( 'link', 'rel', 'home' );
		} elseif ( 'custom' === $link && ! empty( $settings['link_url']['url'] ) ) {
			$tag = 'a';
			$this->add_link_attributes( 'link', $settings['link_url'] );
		}
		$this->add_render_attribute( 'link', 'class', 'wpz-site-logo__link' );
		if ( 'a' === $tag && is_front_page() ) {
			$this->add_render_attribute( 'link', 'aria-current', 'page' );
		}

		$classes = 'wpz-site-logo' . ( $transparent ? ' wpz-site-logo--has-transparent' : '' );

		printf(
			'<div class="%1$s"><%2$s %3$s>%4$s%5$s</%2$s></div>',
			esc_attr( $classes ),
			tag_escape( $tag ),
			$this->get_render_attribute_string( 'link' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$logo, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from wp_get_attachment_image() or escaped parts.
			$transparent // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Same.
		);
	}
}
