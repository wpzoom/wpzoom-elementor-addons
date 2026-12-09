<?php
/**
 * Academica: Noticeboard. Prints [academica_notices] from Academica PRO, which renders the Notices block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_Notices extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-notices';
	}

	public function get_title() {
		return esc_html__( 'Noticeboard', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-bullet-list';
	}

	protected function shortcode() {
		return 'academica_notices';
	}

	protected function fields() {
		return array(
			'group'   => array(
				'att'     => 'group',
				'label'   => esc_html__( 'Group', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => self::term_options( 'academica_notice_group', esc_html__( 'All groups', 'wpzoom-elementor-addons' ) ),
			),
			'count'   => array(
				'att'     => 'count',
				'label'   => esc_html__( 'Number of notices', 'wpzoom-elementor-addons' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 5,
				'min'     => 1,
				'max'     => 50,
			),
			'compact' => self::switch_field( 'compact', esc_html__( 'Compact list', 'wpzoom-elementor-addons' ), false ),
			'all_url' => array(
				'att'         => 'all_url',
				'label'       => esc_html__( '"All notices" link', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => esc_html__( 'https://your-site.com/noticeboard/', 'wpzoom-elementor-addons' ),
				'options'     => false,
			),
			'heading' => self::heading_field( 3 ),
		);
	}
}
