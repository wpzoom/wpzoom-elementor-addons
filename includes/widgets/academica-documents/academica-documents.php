<?php
/**
 * Academica: Documents. Prints [academica_documents] from Academica PRO, which renders the Document List block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_Documents extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-documents';
	}

	public function get_title() {
		return esc_html__( 'Documents', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-document-file';
	}

	protected function shortcode() {
		return 'academica_documents';
	}

	protected function fields() {
		return array(
			'category'  => array(
				'att'     => 'category',
				'label'   => esc_html__( 'Category', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => self::term_options( 'academica_document_category', esc_html__( 'All categories', 'wpzoom-elementor-addons' ) ),
			),
			'layout'    => array(
				'att'     => 'layout',
				'label'   => esc_html__( 'Layout', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'list',
				'options' => array(
					'list'         => esc_html__( 'List', 'wpzoom-elementor-addons' ),
					'reading-list' => esc_html__( 'Reading list', 'wpzoom-elementor-addons' ),
				),
			),
			'group_by'  => array(
				'att'     => 'group_by',
				'label'   => esc_html__( 'Group by', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''         => esc_html__( 'No groups', 'wpzoom-elementor-addons' ),
					'category' => esc_html__( 'Category', 'wpzoom-elementor-addons' ),
				),
			),
			'order_by'  => array(
				'att'     => 'order_by',
				'label'   => esc_html__( 'Order by', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'title',
				'options' => array(
					'title'  => esc_html__( 'Title', 'wpzoom-elementor-addons' ),
					'author' => esc_html__( 'Author', 'wpzoom-elementor-addons' ),
					'year'   => esc_html__( 'Year', 'wpzoom-elementor-addons' ),
					'custom' => esc_html__( 'Custom order', 'wpzoom-elementor-addons' ),
				),
			),
			'statutory' => self::switch_field( 'statutory', esc_html__( 'Statutory documents only', 'wpzoom-elementor-addons' ), false ),
			'filters'   => self::switch_field( 'filters', esc_html__( 'Show search and filters', 'wpzoom-elementor-addons' ), true ),
			'details'   => self::switch_field( 'details', esc_html__( 'Show file type and size', 'wpzoom-elementor-addons' ), true ),
			'heading'   => self::heading_field( 2 ),
		);
	}
}
