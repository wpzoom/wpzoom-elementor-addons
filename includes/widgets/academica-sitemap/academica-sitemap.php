<?php
/**
 * Academica: Sitemap. Prints [academica_sitemap] from Academica PRO, which renders the Sitemap block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_Sitemap extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-sitemap';
	}

	public function get_title() {
		return esc_html__( 'Sitemap', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-sitemap';
	}

	protected function shortcode() {
		return 'academica_sitemap';
	}

	protected function fields() {
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( ! in_array( $type->name, array( 'page', 'attachment', 'elementor_library', 'e-landing-page' ), true ) ) {
				$types[ $type->name ] = $type->labels->name;
			}
		}
		$pages = array();
		foreach ( get_pages( array( 'sort_column' => 'post_title' ) ) as $page ) {
			$pages[ (string) $page->ID ] = $page->post_title ? $page->post_title : '#' . $page->ID;
		}
		return array(
			'pages'   => self::switch_field( 'pages', esc_html__( 'Pages', 'wpzoom-elementor-addons' ), true ),
			'depth'   => array(
				'att'       => 'depth',
				'label'     => esc_html__( 'Page levels', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '0',
				'options'   => array(
					'0' => esc_html__( 'All levels', 'wpzoom-elementor-addons' ),
					'1' => esc_html__( 'Top-level pages only', 'wpzoom-elementor-addons' ),
					'2' => esc_html__( '2 levels', 'wpzoom-elementor-addons' ),
					'3' => esc_html__( '3 levels', 'wpzoom-elementor-addons' ),
				),
				'condition' => array( 'pages' => 'yes' ),
			),
			'types'   => array(
				'att'         => 'types',
				'label'       => esc_html__( 'Sections after the pages', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $types,
				'default'     => array_values( array_intersect( array( 'post', 'academica_course', 'academica_event' ), array_keys( $types ) ) ),
			),
			'count'   => array(
				'att'     => 'count',
				'label'   => esc_html__( 'Items in each section', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '10',
				'options' => array(
					'5'  => '5',
					'10' => '10',
					'20' => '20',
					'50' => '50',
					'0'  => esc_html__( 'All', 'wpzoom-elementor-addons' ),
				),
			),
			'exclude' => array(
				'att'         => 'exclude',
				'label'       => esc_html__( 'Pages to leave out', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $pages,
				'description' => esc_html__( 'Their child pages are left out too.', 'wpzoom-elementor-addons' ),
			),
			'heading' => self::heading_field( 2 ),
		);
	}
}
