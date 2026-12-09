<?php
/**
 * Academica widgets: the shared base.
 *
 * Each Academica widget prints one of the shortcodes that Academica PRO and the free
 * Academica Companion plugin register, and each shortcode renders its block. So a widget
 * gives the same markup, styles and scripts as the block in the block editor, and the
 * design and accessibility stay in those plugins. These widgets only add Elementor
 * controls in front of the shortcode attributes.
 *
 * Shown in the "Academica" panel group while the Academica theme is active. A PRO widget
 * without Academica PRO shows a lock and a link to Academica PRO; a Companion widget
 * without Companion asks for the free plugin.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

abstract class Academica_Widget extends Widget_Base {

	/**
	 * Where Academica PRO is sold.
	 */
	const PRO_URL = 'https://www.wpzoom.com/themes/academica/?utm_source=wpadmin&utm_medium=wpzoom-elementor-addons&utm_campaign=academica-widget';

	/**
	 * The shortcode this widget prints.
	 *
	 * @return string
	 */
	abstract protected function shortcode();

	/**
	 * The plugin that registers the shortcode: "pro" or "companion".
	 *
	 * @return string
	 */
	protected function plugin() {
		return 'pro';
	}

	/**
	 * The controls, as setting key => Elementor control arguments plus "att", the
	 * shortcode attribute the setting fills.
	 *
	 * @return array[]
	 */
	protected function fields() {
		return array();
	}

	/**
	 * The icon while the widget can be used.
	 *
	 * @return string
	 */
	protected function widget_icon() {
		return 'eicon-post-list';
	}

	public function get_icon() {
		return $this->is_available() || 'pro' !== $this->plugin() ? $this->widget_icon() : 'eicon-lock';
	}

	public function get_categories() {
		return array( 'wpzoom-elementor-addons-academica' );
	}

	public function get_keywords() {
		return array( 'academica', 'school', 'education', 'university', 'college' );
	}

	public function show_in_panel() {
		return WPZOOM_Elementor_Widgets::is_supported_theme( 'academica' );
	}

	/**
	 * Whether the plugin behind this widget is active.
	 *
	 * @return bool
	 */
	protected function is_available() {
		return shortcode_exists( $this->shortcode() );
	}

	/**
	 * What to say when the plugin is missing. HTML.
	 *
	 * @return string
	 */
	protected function missing_message() {
		if ( 'companion' === $this->plugin() ) {
			return sprintf(
				/* translators: %s: link to install the Academica Companion plugin. */
				__( 'This widget needs the free Academica Companion plugin. %s', 'wpzoom-elementor-addons' ),
				'<a href="' . esc_url( admin_url( 'plugin-install.php?s=academica+companion&tab=search&type=term' ) ) . '" target="_blank">' . esc_html__( 'Install Academica Companion', 'wpzoom-elementor-addons' ) . '</a>'
			);
		}
		return sprintf(
			/* translators: %s: link to Academica PRO. */
			__( 'This widget is part of %s, the plugin that adds courses, documents, a noticeboard and member areas to the Academica theme.', 'wpzoom-elementor-addons' ),
			'<a href="' . esc_url( self::PRO_URL ) . '" target="_blank">Academica PRO</a>'
		);
	}

	protected function register_controls() {
		if ( ! $this->is_available() ) {
			$this->start_controls_section(
				'section_academica_missing',
				array( 'label' => 'pro' === $this->plugin() ? esc_html__( 'Academica PRO', 'wpzoom-elementor-addons' ) : esc_html__( 'Academica Companion', 'wpzoom-elementor-addons' ) )
			);
			$this->add_control(
				'academica_missing_text',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => wp_kses_post( $this->missing_message() ),
					'content_classes' => 'elementor-descriptor',
				)
			);
			$this->end_controls_section();
			return;
		}

		$this->start_controls_section(
			'section_academica_content',
			array( 'label' => esc_html__( 'Content', 'wpzoom-elementor-addons' ) )
		);
		$fields = $this->fields();
		if ( ! $fields ) {
			$this->add_control(
				'academica_no_settings',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'This widget has no settings. It looks the same as its block in the block editor.', 'wpzoom-elementor-addons' ),
					'content_classes' => 'elementor-descriptor',
				)
			);
		}
		foreach ( $fields as $key => $args ) {
			unset( $args['att'] );
			$this->add_control( $key, $args );
		}
		$this->end_controls_section();
	}

	/**
	 * The shortcode attributes from the widget's settings.
	 *
	 * @param array $settings Widget settings.
	 * @return array
	 */
	protected function shortcode_atts( $settings ) {
		$atts = array();
		foreach ( $this->fields() as $key => $args ) {
			if ( empty( $args['att'] ) ) {
				continue;
			}
			$value = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
			switch ( $args['type'] ) {
				case Controls_Manager::SWITCHER:
					$value = 'yes' === $value ? 'yes' : 'no';
					break;
				case Controls_Manager::URL:
					$value = is_array( $value ) && ! empty( $value['url'] ) ? $value['url'] : '';
					break;
				default:
					$value = is_array( $value ) ? implode( ',', $value ) : (string) $value;
			}
			$atts[ $args['att'] ] = $value;
		}
		return $atts;
	}

	protected function render() {
		if ( ! $this->is_available() ) {
			if ( current_user_can( 'edit_posts' ) ) {
				echo '<p class="wpzoom-academica-missing">' . wp_kses_post( $this->missing_message() ) . '</p>';
			}
			return;
		}

		global $shortcode_tags;
		$tag = $this->shortcode();
		// Call the shortcode's own callback with the attributes, so no value is parsed twice.
		echo call_user_func( $shortcode_tags[ $tag ], $this->shortcode_atts( $this->get_settings_for_display() ), '', $tag ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the block's own rendered markup.
	}

	/**
	 * Select options for a taxonomy: "" for all, then each term by slug.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param string $all      Label of the "all" option.
	 * @return array
	 */
	protected static function term_options( $taxonomy, $all ) {
		$options = array( '' => $all );
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return $options;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ $term->slug ] = $term->name;
			}
		}
		return $options;
	}

	/**
	 * The heading level control, shared by most widgets.
	 *
	 * @param int $default Default level.
	 * @return array
	 */
	protected static function heading_field( $default ) {
		return array(
			'att'     => 'heading',
			'label'   => esc_html__( 'Heading level', 'wpzoom-elementor-addons' ),
			'type'    => Controls_Manager::SELECT,
			'default' => (string) $default,
			'options' => array(
				'2' => 'H2',
				'3' => 'H3',
				'4' => 'H4',
			),
		);
	}

	/**
	 * A yes/no control.
	 *
	 * @param string $att     Shortcode attribute.
	 * @param string $label   Label.
	 * @param bool   $default On by default.
	 * @return array
	 */
	protected static function switch_field( $att, $label, $default ) {
		return array(
			'att'     => $att,
			'label'   => $label,
			'type'    => Controls_Manager::SWITCHER,
			'default' => $default ? 'yes' : '',
		);
	}
}
