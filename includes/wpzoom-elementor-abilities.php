<?php
/**
 * Abilities (WordPress 6.9+ Abilities API) for WPZOOM Addons for Elementor, so an AI assistant connected through any
 * MCP connector that runs abilities (WPZOOM AI Connect, WordPress's MCP Adapter...) can see the plugin's widgets,
 * where they are used and what the template library holds.
 *
 * All read-only. The plugin has no setting of its own to change, and page content is edited through WPZOOM AI
 * Connect's wpzoom/get-elementor-page and wpzoom/update-elementor-page, so there is no write ability here.
 * Everything is read from the plugin's own files and the site's database: no remote requests.
 *
 * Loaded only when Elementor is active.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOM_Elementor_Addons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and runs the abilities.
 */
final class Abilities {

	/** Ability names start with this. */
	const PREFIX = 'wpzoom-elementor-addons/';

	/** Elementor widget names of this plugin start with this. */
	/** Most posts find-widget-usage looks at; a site with more Elementor pages than this gets the most recently edited ones. */
	const SCAN_LIMIT = 500;

	const WIDGET_PREFIX = 'wpzoom-elementor-addons-';

	/** Who may run the abilities: anyone who can open the Elementor editor, where the widgets and the library live. */
	const CAPABILITY = 'edit_posts';

	/** Template library themes that are free for everyone (same list as the library itself). */
	const FREE_THEMES = array( 'Foodica', 'Inspiro Lite', 'Academica' );

	/**
	 * Hooks the registration.
	 */
	public static function init() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers the shared "wpzoom" category unless another WPZOOM product did.
	 */
	public static function register_category() {
		if ( wp_has_ability_category( 'wpzoom' ) ) {
			return;
		}
		wp_register_ability_category(
			'wpzoom',
			array(
				'label'       => __( 'WPZOOM', 'wpzoom-elementor-addons' ),
				'description' => __( 'Understand and change WPZOOM themes and plugins: settings, widgets, templates and content.', 'wpzoom-elementor-addons' ),
			)
		);
	}

	/**
	 * Ability meta shared by all three.
	 *
	 * @return array
	 */
	private static function meta() {
		return array(
			'show_in_rest' => true,
			'annotations'  => array(
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			),
			'mcp'          => array( 'public' => true ),
		);
	}

	/**
	 * Permission callback.
	 *
	 * @return bool
	 */
	public static function can() {
		return current_user_can( self::CAPABILITY );
	}

	/**
	 * Registers the abilities.
	 */
	public static function register() {
		$string = array( 'type' => 'string' );
		$bool   = array( 'type' => 'boolean' );

		wp_register_ability(
			self::PREFIX . 'list-widgets',
			array(
				'label'               => __( 'List WPZOOM Elementor widgets', 'wpzoom-elementor-addons' ),
				'description'         => __( 'Lists the Elementor widgets added by WPZOOM Addons for Elementor: widget name (the Elementor widgetType), title, panel category, whether it is turned on in Elementor\'s Element Manager, whether it shows in the editor panel on this site, and what it needs when it does not (a WPZOOM theme or the PRO plugin). Use wpzoom-elementor-addons/find-widget-usage to see which pages use a widget, and wpzoom/get-elementor-page (WPZOOM AI Connect) to read or change its content on a page.', 'wpzoom-elementor-addons' ),
				'category'            => 'wpzoom',
				'input_schema'        => array(
					'type'                 => 'object',
					'default'              => array(), // So a call with no input runs with the defaults.
					'properties'           => array(
						'search' => array(
							'type'        => 'string',
							'description' => __( 'Only widgets whose name, title or keywords contain this text.', 'wpzoom-elementor-addons' ),
						),
					),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'total'          => array( 'type' => 'integer' ),
						'premium_access' => $bool,
						'widgets'        => array(
							'type'  => 'array',
							'items' => array(
								'type'                 => 'object',
								'properties'           => array(
									'name'           => $string,
									'title'          => $string,
									'category'       => $string,
									'category_title' => $string,
									'keywords'       => array(
										'type'  => 'array',
										'items' => $string,
									),
									'enabled'        => $bool,
									'in_panel'       => $bool,
									'requires'       => $string,
								),
								'additionalProperties' => true,
							),
						),
					),
					'additionalProperties' => true,
				),
				'execute_callback'    => array( __CLASS__, 'list_widgets' ),
				'permission_callback' => array( __CLASS__, 'can' ),
				'meta'                => self::meta(),
			)
		);

		wp_register_ability(
			self::PREFIX . 'find-widget-usage',
			array(
				'label'               => __( 'Find where WPZOOM widgets are used', 'wpzoom-elementor-addons' ),
				'description'         => __( 'Lists the pages, posts and Elementor templates that use WPZOOM Elementor widgets, with how many of each widget they hold and the link to edit them in Elementor. Pass "widget" (a name from wpzoom-elementor-addons/list-widgets, or its short form such as "posts-grid") to look for one widget only. Only posts the current user can edit are listed; trashed posts and revisions are left out.', 'wpzoom-elementor-addons' ),
				'category'            => 'wpzoom',
				'input_schema'        => array(
					'type'                 => 'object',
					'default'              => array(), // So a call with no input runs with the defaults.
					'properties'           => array(
						'widget' => array(
							'type'        => 'string',
							'description' => __( 'Widget name, e.g. "wpzoom-elementor-addons-posts-grid" or "posts-grid". Leave empty for all WPZOOM widgets.', 'wpzoom-elementor-addons' ),
						),
						'limit'  => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => 200,
							'default'     => 50,
							'description' => __( 'At most this many posts, newest first.', 'wpzoom-elementor-addons' ),
						),
					),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'widget' => $string,
						'total'  => array( 'type' => 'integer' ),
						'posts'  => array(
							'type'  => 'array',
							'items' => array(
								'type'                 => 'object',
								'properties'           => array(
									'post_id'  => array( 'type' => 'integer' ),
									'title'    => $string,
									'type'     => $string,
									'status'   => $string,
									'url'      => $string,
									'edit_url' => $string,
									'widgets'  => array(
										'type'                 => 'object',
										'additionalProperties' => array( 'type' => 'integer' ),
									),
								),
								'additionalProperties' => true,
							),
						),
					),
					'additionalProperties' => true,
				),
				'execute_callback'    => array( __CLASS__, 'find_widget_usage' ),
				'permission_callback' => array( __CLASS__, 'can' ),
				'meta'                => self::meta(),
			)
		);

		wp_register_ability(
			self::PREFIX . 'list-templates',
			array(
				'label'               => __( 'List WPZOOM template library items', 'wpzoom-elementor-addons' ),
				'description'         => __( 'Lists the WPZOOM template library that comes with the plugin: full page templates, sections (hero, features, pricing, contact...) and wireframes, each with its id, name, theme, category, a thumbnail and whether it is locked (PRO templates need WPZOOM Addons for Elementor PRO or a premium WPZOOM theme). Filter by type, theme, category or text. Templates are inserted by the user in the Elementor editor: the WPZOOM Library button opens the library on the Pages, Sections and Wireframes tabs.', 'wpzoom-elementor-addons' ),
				'category'            => 'wpzoom',
				'input_schema'        => array(
					'type'                 => 'object',
					'default'              => array(), // So a call with no input runs with the defaults.
					'properties'           => array(
						'type'      => array(
							'type'        => 'string',
							'enum'        => array( 'all', 'pages', 'sections', 'wireframes' ),
							'default'     => 'all',
							'description' => __( 'Which part of the library.', 'wpzoom-elementor-addons' ),
						),
						'theme'     => array(
							'type'        => 'string',
							'description' => __( 'Only items made for this theme, e.g. "Inspiro Lite" or "Foodica".', 'wpzoom-elementor-addons' ),
						),
						'category'  => array(
							'type'        => 'string',
							'description' => __( 'Only items in this category, e.g. "hero", "pricing" or "contact".', 'wpzoom-elementor-addons' ),
						),
						'search'    => array(
							'type'        => 'string',
							'description' => __( 'Only items whose id, name, theme or category contains this text.', 'wpzoom-elementor-addons' ),
						),
						'free_only' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Leave out items that are locked on this site.', 'wpzoom-elementor-addons' ),
						),
					),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'total'          => array( 'type' => 'integer' ),
						'premium_access' => $bool,
						'themes'         => array(
							'type'  => 'array',
							'items' => $string,
						),
						'categories'     => array(
							'type'  => 'array',
							'items' => $string,
						),
						'items'          => array(
							'type'  => 'array',
							'items' => array(
								'type'                 => 'object',
								'properties'           => array(
									'id'        => $string,
									'name'      => $string,
									'type'      => $string,
									'theme'     => $string,
									'category'  => $string,
									'new'       => $bool,
									'locked'    => $bool,
									'thumbnail' => $string,
								),
								'additionalProperties' => true,
							),
						),
						'how_to_insert'  => $string,
					),
					'additionalProperties' => true,
				),
				'execute_callback'    => array( __CLASS__, 'list_templates' ),
				'permission_callback' => array( __CLASS__, 'can' ),
				'meta'                => self::meta(),
			)
		);
	}

	/* ---------- helpers ---------- */

	/**
	 * Whether this site unlocks PRO templates and widgets (same check as the library and the widgets).
	 *
	 * @return bool
	 */
	private static function premium_access() {
		return class_exists( 'WPZOOM_Elementor_Addons_Pro' ) || class_exists( 'WPZOOM' );
	}

	/**
	 * Plain text from a translated, possibly HTML-escaped title.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function plain( $text ) {
		return trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Case-insensitive "contains".
	 *
	 * @param string $haystack Text searched.
	 * @param string $needle   Text looked for.
	 * @return bool
	 */
	private static function contains( $haystack, $needle ) {
		return '' === $needle || false !== stripos( (string) $haystack, $needle );
	}

	/**
	 * The plugin's widget categories: plain title, and what a widget needs when its category is not shown.
	 *
	 * @return array[] Category id => [ 'title' => string, 'requires' => string ].
	 */
	private static function categories() {
		$base = 'wpzoom-elementor-addons';
		return array(
			$base                => array(
				'title'    => __( 'WPZOOM', 'wpzoom-elementor-addons' ),
				'requires' => '',
			),
			$base . '-pro'       => array(
				'title'    => __( 'WPZOOM PRO', 'wpzoom-elementor-addons' ),
				'requires' => __( 'WPZOOM Addons for Elementor PRO or a premium WPZOOM theme', 'wpzoom-elementor-addons' ),
			),
			$base . '-inspiro'   => array(
				'title'    => __( 'Inspiro Widgets', 'wpzoom-elementor-addons' ),
				'requires' => __( 'the Inspiro Premium or Inspiro PRO theme', 'wpzoom-elementor-addons' ),
			),
			$base . '-foodica'   => array(
				'title'    => __( 'WPZOOM Foodica', 'wpzoom-elementor-addons' ),
				'requires' => __( 'the Foodica PRO theme', 'wpzoom-elementor-addons' ),
			),
			$base . '-cookbook'  => array(
				'title'    => __( 'WPZOOM CookBook', 'wpzoom-elementor-addons' ),
				'requires' => __( 'the CookBook theme', 'wpzoom-elementor-addons' ),
			),
			$base . '-academica' => array(
				'title'    => __( 'Academica', 'wpzoom-elementor-addons' ),
				'requires' => __( 'the Academica theme', 'wpzoom-elementor-addons' ),
			),
			$base . '-reel'      => array(
				'title'    => __( 'WPZOOM Reel', 'wpzoom-elementor-addons' ),
				'requires' => __( 'the Reel theme', 'wpzoom-elementor-addons' ),
			),
		);
	}

	/**
	 * Reads one of the library's index files.
	 *
	 * @param string $type pages, sections or wireframes.
	 * @return array[]
	 */
	private static function library_index( $type ) {
		$folders = array(
			'pages'      => 'templates',
			'sections'   => 'sections',
			'wireframes' => 'wireframes',
		);
		$file    = WPZOOM_EL_ADDONS_PATH . 'includes/data/' . $folders[ $type ] . '/json/info.json';
		if ( ! is_readable( $file ) ) {
			return array();
		}
		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the plugin's own file.
		return is_array( $data ) ? $data : array();
	}

	/* ---------- abilities ---------- */

	/**
	 * Ability: list the plugin's widgets.
	 *
	 * @param array|null $input Input.
	 * @return array|\WP_Error
	 */
	public static function list_widgets( $input = null ) {
		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::instance()->widgets_manager ) ) {
			return new \WP_Error( 'wpzoom_elementor_unavailable', __( 'Elementor is not loaded on this site.', 'wpzoom-elementor-addons' ) );
		}
		$input  = is_array( $input ) ? $input : array();
		$search = isset( $input['search'] ) ? trim( (string) $input['search'] ) : '';

		$elementor  = \Elementor\Plugin::instance();
		$registered = is_object( $elementor->elements_manager ) ? (array) $elementor->elements_manager->get_categories() : array();
		$categories = self::categories();
		$widgets    = array();

		// Registered widgets are the enabled ones. Elementor does not register a widget turned off in its Element
		// Manager, so those are built from the plugin's own classes (loaded by the registration that just ran).
		$found = array();
		foreach ( (array) $elementor->widgets_manager->get_widget_types() as $name => $widget ) {
			if ( 0 === strpos( (string) $name, self::WIDGET_PREFIX ) && is_object( $widget ) ) {
				$found[ $name ] = array( $widget, true );
			}
		}
		foreach ( (array) glob( WPZOOM_EL_ADDONS_PATH . 'includes/widgets/*', GLOB_ONLYDIR ) as $path ) {
			$slug  = basename( $path );
			$class = '\WPZOOMElementorWidgets\\' . ucwords( str_replace( '-', '_', $slug ), '_' );
			if ( isset( $found[ self::WIDGET_PREFIX . $slug ] ) || ! class_exists( $class ) ) {
				continue;
			}
			$widget = new $class();
			if ( ! isset( $found[ $widget->get_name() ] ) ) {
				$found[ $widget->get_name() ] = array( $widget, false );
			}
		}

		foreach ( $found as $name => $pair ) {
			list( $widget, $enabled ) = $pair;
			$cats     = (array) $widget->get_categories();
			$category = (string) reset( $cats );
			$keywords = method_exists( $widget, 'get_keywords' ) ? array_values( array_map( 'strval', (array) $widget->get_keywords() ) ) : array();
			$title    = self::plain( $widget->get_title() );
			if ( '' !== $search && ! self::contains( $name . ' ' . $title . ' ' . implode( ' ', $keywords ), $search ) ) {
				continue;
			}
			$shown = isset( $registered[ $category ] ) && $widget->show_in_panel();
			if ( $category === self::WIDGET_PREFIX . 'pro' && ! self::premium_access() ) {
				// Shown in the panel with a lock, but it does not work until PRO is active.
				$shown = false;
			}
			$widgets[] = array(
				'name'           => (string) $name,
				'title'          => $title,
				'category'       => $category,
				'category_title' => isset( $categories[ $category ] ) ? $categories[ $category ]['title'] : $category,
				'keywords'       => $keywords,
				'enabled'        => $enabled,
				'in_panel'       => $enabled && $shown,
				'requires'       => ( ! $shown && isset( $categories[ $category ] ) ) ? $categories[ $category ]['requires'] : '',
			);
		}

		usort(
			$widgets,
			static function ( $a, $b ) {
				return strcasecmp( $a['title'], $b['title'] );
			}
		);

		return array(
			'total'          => count( $widgets ),
			'premium_access' => self::premium_access(),
			'widgets'        => $widgets,
		);
	}

	/**
	 * Ability: the posts that use the plugin's widgets.
	 *
	 * @param array|null $input Input.
	 * @return array
	 */
	public static function find_widget_usage( $input = null ) {
		global $wpdb;

		$input  = is_array( $input ) ? $input : array();
		$widget = isset( $input['widget'] ) ? sanitize_key( (string) $input['widget'] ) : '';
		if ( '' !== $widget && 0 !== strpos( $widget, self::WIDGET_PREFIX ) ) {
			$widget = self::WIDGET_PREFIX . $widget;
		}
		$limit = isset( $input['limit'] ) ? max( 1, min( 200, (int) $input['limit'] ) ) : 50;

		$needle = '"widgetType":"' . ( '' !== $widget ? $widget . '"' : self::WIDGET_PREFIX );

		// Elementor keeps a page's layout as JSON in _elementor_data; look for the widget type in it. Only the post IDs
		// come back from the search (at most SCAN_LIMIT of them); a layout is read only for the posts returned.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a search across post meta that WP_Query cannot do; read-only.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT pm.post_id FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = '_elementor_data' AND pm.meta_value LIKE %s
				AND p.post_type <> 'revision' AND p.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )
				ORDER BY p.post_modified_gmt DESC
				LIMIT %d",
				'%' . $wpdb->esc_like( $needle ) . '%',
				self::SCAN_LIMIT
			)
		);

		$posts = array();
		$total = 0;
		foreach ( (array) $ids as $post_id ) {
			$post_id = (int) $post_id;
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}
			++$total;
			if ( count( $posts ) >= $limit ) {
				continue;
			}
			$data   = get_post_meta( $post_id, '_elementor_data', true );
			$data   = is_string( $data ) ? $data : wp_json_encode( $data );
			$counts = array();
			if ( preg_match_all( '/"widgetType":"(' . preg_quote( self::WIDGET_PREFIX, '/' ) . '[a-z0-9_-]+)"/', (string) $data, $matches ) ) {
				$counts = array_count_values( $matches[1] );
			}
			if ( '' !== $widget ) {
				$counts = array_intersect_key( $counts, array( $widget => true ) );
			}
			if ( empty( $counts ) ) {
				--$total;
				continue;
			}
			$post    = get_post( $post_id );
			$posts[] = array(
				'post_id'  => $post_id,
				'title'    => self::plain( get_the_title( $post ) ),
				'type'     => (string) $post->post_type,
				'status'   => (string) $post->post_status,
				'url'      => (string) get_permalink( $post ),
				'edit_url' => admin_url( 'post.php?post=' . $post_id . '&action=elementor' ),
				'widgets'  => $counts,
			);
		}

		return array(
			'widget' => $widget,
			'total'  => $total,
			'posts'  => $posts,
		);
	}

	/**
	 * Ability: the template library.
	 *
	 * @param array|null $input Input.
	 * @return array
	 */
	public static function list_templates( $input = null ) {
		$input     = is_array( $input ) ? $input : array();
		$type      = isset( $input['type'] ) && in_array( $input['type'], array( 'pages', 'sections', 'wireframes' ), true ) ? $input['type'] : 'all';
		$theme     = isset( $input['theme'] ) ? trim( (string) $input['theme'] ) : '';
		$category  = isset( $input['category'] ) ? trim( (string) $input['category'] ) : '';
		$search    = isset( $input['search'] ) ? trim( (string) $input['search'] ) : '';
		$free_only = ! empty( $input['free_only'] );
		$premium   = self::premium_access();

		// Thumbnails, as the library shows them.
		$thumbs = array(
			'pages'      => 'https://wpzoom.s3.us-east-1.amazonaws.com/elementor/templates/assets/thumbs/',
			'sections'   => 'https://wpzoom.s3.us-east-1.amazonaws.com/elementor/templates/assets/thumbs/inspiro/sections/',
			'wireframes' => 'https://wpzoom.s3.us-east-1.amazonaws.com/elementor/templates/assets/thumbs/inspiro/wireframes/',
		);

		$items      = array();
		$themes     = array();
		$categories = array();
		foreach ( 'all' === $type ? array_keys( $thumbs ) : array( $type ) as $part ) {
			foreach ( self::library_index( $part ) as $entry ) {
				if ( ! is_array( $entry ) || empty( $entry['id'] ) ) {
					continue;
				}
				$item_theme    = isset( $entry['theme'] ) ? (string) $entry['theme'] : '';
				$item_category = isset( $entry['category'] ) ? (string) $entry['category'] : '';
				$locked        = ! $premium && ! in_array( $item_theme, self::FREE_THEMES, true );

				$themes[ $item_theme ]                     = true;
				$categories[ strtolower( $item_category ) ] = true;

				if ( '' !== $theme && 0 !== strcasecmp( $theme, $item_theme ) ) {
					continue;
				}
				if ( '' !== $category && 0 !== strcasecmp( $category, $item_category ) ) {
					continue;
				}
				if ( $free_only && $locked ) {
					continue;
				}
				$name = isset( $entry['name'] ) ? (string) $entry['name'] : (string) $entry['id'];
				if ( '' !== $search && ! self::contains( $entry['id'] . ' ' . $name . ' ' . $item_theme . ' ' . $item_category, $search ) ) {
					continue;
				}
				$items[] = array(
					'id'        => (string) $entry['id'],
					'name'      => $name,
					'type'      => $part,
					'theme'     => $item_theme,
					'category'  => $item_category,
					'new'       => ! empty( $entry['badges'] ) && in_array( 'new', (array) $entry['badges'], true ),
					'locked'    => $locked,
					'thumbnail' => ! empty( $entry['thumbnail'] ) ? $thumbs[ $part ] . $entry['thumbnail'] . '-thumb.png' : '',
				);
			}
		}

		$themes     = array_values( array_filter( array_keys( $themes ), 'strlen' ) );
		$categories = array_values( array_filter( array_keys( $categories ), 'strlen' ) );
		sort( $themes );
		sort( $categories );

		return array(
			'total'          => count( $items ),
			'premium_access' => $premium,
			'themes'         => $themes,
			'categories'     => $categories,
			'items'          => $items,
			'how_to_insert'  => __( 'Open the page in the Elementor editor, click the WPZOOM Library button (the folder icon in the "Drag widget here" area), find the item by name on the Pages, Sections or Wireframes tab and click Insert.', 'wpzoom-elementor-addons' ),
		);
	}
}

Abilities::init();
