<?php
/**
 * Academica: Hero Slideshow. Prints [academica_slideshow] from Academica PRO, which renders the Slideshow block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_Slideshow extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-slideshow';
	}

	public function get_title() {
		return esc_html__( 'Hero Slideshow', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-slides';
	}

	protected function shortcode() {
		return 'academica_slideshow';
	}

	protected function fields() {
		$options = array( '' => esc_html__( 'The front page slideshow', 'wpzoom-elementor-addons' ) );
		$patterns = get_posts(
			array(
				'post_type'      => 'wp_block',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				's'              => 'academica-pro/slideshow',
				'search_columns' => array( 'post_content' ),
			)
		);
		foreach ( $patterns as $pattern ) {
			if ( has_block( 'academica-pro/slideshow', $pattern ) ) {
				$options[ (string) $pattern->ID ] = $pattern->post_title;
			}
		}
		return array(
			'id' => array(
				'att'         => 'id',
				'label'       => esc_html__( 'Slideshow', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => $options,
				'description' => esc_html__( 'Slideshows are synced patterns with a Slideshow block. Make and edit them in the block editor.', 'wpzoom-elementor-addons' ),
			),
		);
	}

	protected function shortcode_atts( $settings ) {
		// No id: the shortcode shows the slideshow chosen for the front page.
		return empty( $settings['id'] ) ? array() : array( 'id' => $settings['id'] );
	}
}
