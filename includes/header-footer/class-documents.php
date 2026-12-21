<?php
/**
 * Elementor document types of the Header & Footer builder.
 *
 * With their own types, headers and footers are named "Header" and "Footer" in
 * Elementor (admin bar, editor), not "Post", and have no Hide Title or Page Layout.
 * Loaded on elementor/documents/register, once Elementor's classes exist.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOM_Elementor_Addons;

use Elementor\Core\DocumentTypes\Post;

defined( 'ABSPATH' ) || exit;

/**
 * A header built with the Header & Footer builder.
 */
class Header_Document extends Post {

	/**
	 * Properties.
	 *
	 * @return array
	 */
	public static function get_properties() {
		$properties = parent::get_properties();

		// Not the type of a whole post type: Header_Footer::document_type() picks it per post.
		$properties['cpt']                       = array();
		$properties['support_page_layout']       = false;
		$properties['support_wp_page_templates'] = false;
		// Elementor's Finder would create these as library templates (no post type of their
		// own); it already offers new headers and footers through the post type.
		$properties['show_in_finder']            = false;

		return $properties;
	}

	/**
	 * Type.
	 *
	 * @return string
	 */
	public static function get_type() {
		return 'wpzoom-header';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public static function get_title() {
		return esc_html__( 'Header', 'wpzoom-elementor-addons' );
	}

	/**
	 * Plural title.
	 *
	 * @return string
	 */
	public static function get_plural_title() {
		return esc_html__( 'Headers', 'wpzoom-elementor-addons' );
	}

	/**
	 * A header has no title to hide.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 * @return void
	 */
	public static function register_hide_title_control( $document ) {}
}

/**
 * A footer built with the Header & Footer builder.
 */
class Footer_Document extends Header_Document {

	/**
	 * Type.
	 *
	 * @return string
	 */
	public static function get_type() {
		return 'wpzoom-footer';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public static function get_title() {
		return esc_html__( 'Footer', 'wpzoom-elementor-addons' );
	}

	/**
	 * Plural title.
	 *
	 * @return string
	 */
	public static function get_plural_title() {
		return esc_html__( 'Footers', 'wpzoom-elementor-addons' );
	}
}
