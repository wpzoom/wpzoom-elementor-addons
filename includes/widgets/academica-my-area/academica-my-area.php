<?php
/**
 * Academica: Members Area. Prints [academica_my_area] from Academica PRO, which renders the My Area block.
 * Base class: includes/academica-widget-base.php.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOMElementorWidgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

class Academica_My_Area extends Academica_Widget {

	public function get_name() {
		return 'wpzoom-elementor-addons-academica-my-area';
	}

	public function get_title() {
		return esc_html__( 'Members Area', 'wpzoom-elementor-addons' );
	}

	protected function widget_icon() {
		return 'eicon-folder';
	}

	protected function shortcode() {
		return 'academica_my_area';
	}
}
