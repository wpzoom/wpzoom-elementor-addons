<?php
/**
 * Header & Footer builder.
 *
 * Headers and footers are built with Elementor (free) as posts of their own type, shown
 * where their display rules match. A theme that declares support for
 * `wpzoom-elementor-header-footer` prints them in its own header.php and footer.php with
 * wpzoom_elementor_hf_render(). Other themes get the theme's header.php and footer.php
 * replaced while a header or footer applies.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOM_Elementor_Addons;

use Elementor\Controls_Manager;
use Elementor\Core\Base\Document;
use Elementor\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Header & Footer builder.
 */
final class Header_Footer {

	const POST_TYPE     = 'wpzoom_hf';
	const META_TYPE     = '_wpzoom_hf_type';
	const META_DISPLAY  = '_wpzoom_hf_display';
	const META_INCLUDE  = '_wpzoom_hf_include';
	const META_EXCLUDE  = '_wpzoom_hf_exclude';
	const THEME_SUPPORT = 'wpzoom-elementor-header-footer';
	const NONCE         = 'wpzoom_hf_settings';

	/**
	 * The admin menu the Header & Footer item is under.
	 *
	 * @var string
	 */
	private $menu_parent = '';

	/**
	 * Block themes: the template part areas (header, footer) our templates replace.
	 *
	 * @var string[]
	 */
	private $swap_parts = array();

	/**
	 * The single instance.
	 *
	 * @var Header_Footer|null
	 */
	private static $instance = null;

	/**
	 * Template ID per location for the current request, once resolved.
	 *
	 * @var array
	 */
	private $resolved = array();

	/**
	 * Locations already printed on this request.
	 *
	 * @var array
	 */
	private $printed = array();

	/**
	 * Instance.
	 *
	 * @return Header_Footer
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 100 );
		add_filter( 'parent_file', array( $this, 'menu_parent_file' ) );
		add_filter( 'plugin_action_links_' . WPZOOM_EL_ADDONS_PLUGIN_BASE, array( $this, 'plugin_action_links' ), 5 );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( $this, 'add_meta_box' ) );
		add_action( 'load-post-new.php', array( $this, 'new_footer_title' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_meta' ), 10, 2 );
		add_action( 'wp_after_insert_post', array( $this, 'replace_on_publish' ), 10, 4 );
		add_action( 'admin_notices', array( $this, 'replaced_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'wp_ajax_wpzoom_hf_search_content', array( $this, 'ajax_search_content' ) );
		add_action( 'wp_ajax_wpzoom_hf_template_settings', array( $this, 'ajax_template_settings' ) );
		add_action( 'wp_ajax_wpzoom_hf_save_draft_settings', array( $this, 'ajax_save_draft_settings' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'list_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'list_column_content' ), 10, 2 );

		add_filter( 'single_template', array( $this, 'canvas_template' ) );
		add_action( 'template_redirect', array( $this, 'block_public_view' ) );

		add_action( 'wp', array( $this, 'setup_theme_fallback' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ), 20 );
		add_filter( 'body_class', array( $this, 'body_class' ) );

		add_action( 'elementor/documents/register', array( $this, 'register_document_types' ) );
		add_filter( 'get_post_metadata', array( $this, 'document_type' ), 10, 4 );
		add_action( 'elementor/documents/register_controls', array( $this, 'register_document_controls' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'editor_assets' ) );
		add_action( 'elementor/app/init', array( $this, 'theme_builder_note' ) );

		// The cart count in the Cart widget follows the cart after an AJAX add to cart.
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'cart_fragments' ) );
	}

	/*
	 * ------------------------------------------------------------------
	 * Post type and admin
	 * ------------------------------------------------------------------
	 */

	/**
	 * Register the post type.
	 *
	 * @return void
	 */
	public function register_post_type() {
		$labels = array(
			'name'               => esc_html__( 'Headers & Footers', 'wpzoom-elementor-addons' ),
			'singular_name'      => esc_html__( 'Header or Footer', 'wpzoom-elementor-addons' ),
			'menu_name'          => esc_html__( 'Header & Footer', 'wpzoom-elementor-addons' ),
			'add_new'            => esc_html__( 'Add New Header', 'wpzoom-elementor-addons' ),
			'add_new_item'       => esc_html__( 'Add New Header', 'wpzoom-elementor-addons' ),
			'edit_item'          => esc_html__( 'Edit Header or Footer', 'wpzoom-elementor-addons' ),
			'new_item'           => esc_html__( 'New Header or Footer', 'wpzoom-elementor-addons' ),
			'view_item'          => esc_html__( 'View', 'wpzoom-elementor-addons' ),
			'all_items'          => esc_html__( 'Headers & Footers', 'wpzoom-elementor-addons' ),
			'search_items'       => esc_html__( 'Search Headers & Footers', 'wpzoom-elementor-addons' ),
			'not_found'          => esc_html__( 'No headers or footers yet.', 'wpzoom-elementor-addons' ),
			'not_found_in_trash' => esc_html__( 'No headers or footers in the Trash.', 'wpzoom-elementor-addons' ),
		);

		$cap = 'edit_theme_options';

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				// Not public (no sitemaps, no SEO plugin settings), but viewable so Elementor can
				// load its preview. Visitors get a 404 (block_public_view()).
				'public'              => false,
				'publicly_queryable'  => true,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'hierarchical'        => false,
				'supports'            => array( 'title', 'elementor' ),
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => 'read',
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_private_posts'   => $cap,
					'delete_published_posts' => $cap,
					'edit_private_posts'     => $cap,
					'edit_published_posts'   => $cap,
					'create_posts'           => $cap,
				),
				'map_meta_cap'        => false,
			)
		);
	}

	/**
	 * Styles and scripts of the header behavior and the header and footer widgets.
	 * The widgets list them as their dependencies.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style( 'wpzoom-elementor-hf', WPZOOM_EL_ADDONS_URL . 'includes/header-footer/assets/header-footer.css', array(), WPZOOM_EL_ADDONS_VER );
		wp_register_script( 'wpzoom-elementor-hf', WPZOOM_EL_ADDONS_URL . 'includes/header-footer/assets/header-footer.js', array(), WPZOOM_EL_ADDONS_VER, true );
	}

	/**
	 * Admin menu: Appearance > Header & Footer.
	 *
	 * @return void
	 */
	public function admin_menu() {
		global $admin_page_hooks;

		// Next to the theme's own settings: the WPZOOM menu of premium themes, the Inspiro
		// menu of free Inspiro, or Appearance for any other theme.
		$position = null;
		if ( isset( $admin_page_hooks['wpzoom_options'] ) ) {
			$this->menu_parent = 'wpzoom_options';
			$position          = 5;
		} elseif ( isset( $admin_page_hooks['inspiro'] ) ) {
			$this->menu_parent = 'inspiro';
		} else {
			$this->menu_parent = 'themes.php';
		}

		add_submenu_page(
			$this->menu_parent,
			esc_html__( 'Headers & Footers', 'wpzoom-elementor-addons' ),
			esc_html__( 'Header & Footer', 'wpzoom-elementor-addons' ),
			'edit_theme_options',
			'edit.php?post_type=' . self::POST_TYPE,
			'',
			$position
		);
	}

	/**
	 * Keeps that menu item open while a header or footer is listed or edited.
	 *
	 * @param string $parent_file Parent menu file.
	 * @return string
	 */
	public function menu_parent_file( $parent_file ) {
		global $submenu_file;

		$screen = get_current_screen();
		if ( $screen && self::POST_TYPE === $screen->post_type && $this->menu_parent ) {
			$submenu_file = 'edit.php?post_type=' . self::POST_TYPE; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			return $this->menu_parent;
		}
		return $parent_file;
	}

	/**
	 * A "Header & Footer" link in the plugin's row on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return $links;
		}
		// First (before Deactivate); "Manage with AI" goes in front of it later.
		$link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'edit.php?post_type=' . self::POST_TYPE ) ),
			esc_html__( 'Header & Footer', 'wpzoom-elementor-addons' )
		);
		return array_merge( array( 'wpzoom-hf' => $link ), (array) $links );
	}

	/**
	 * Display rule choices.
	 *
	 * @return array
	 */
	public static function display_options() {
		return array(
			'entire'   => esc_html__( 'Entire site', 'wpzoom-elementor-addons' ),
			'front'    => esc_html__( 'Front page only', 'wpzoom-elementor-addons' ),
			'pages'    => esc_html__( 'All pages', 'wpzoom-elementor-addons' ),
			'posts'    => esc_html__( 'All posts', 'wpzoom-elementor-addons' ),
			'archives' => esc_html__( 'Blog, archives and search', 'wpzoom-elementor-addons' ),
			'selected' => esc_html__( 'Selected pages and posts', 'wpzoom-elementor-addons' ),
		);
	}

	/**
	 * "Add New Footer" opens the new post screen titled for a footer.
	 *
	 * @return void
	 */
	public function new_footer_title() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['post_type'], $_GET['wpzoom_hf_type'] ) && self::POST_TYPE === $_GET['post_type'] && 'footer' === $_GET['wpzoom_hf_type'] ) {
			$object = get_post_type_object( self::POST_TYPE );
			if ( $object ) {
				$object->labels->add_new_item = esc_html__( 'Add New Footer', 'wpzoom-elementor-addons' );
			}
		}
	}

	/**
	 * Settings meta box.
	 *
	 * @return void
	 */
	public function add_meta_box() {
		// Page templates do not apply: headers and footers are edited on the blank canvas.
		remove_meta_box( 'pageparentdiv', self::POST_TYPE, 'side' );

		add_meta_box(
			'wpzoom-hf-settings',
			esc_html__( 'Header & Footer Settings', 'wpzoom-elementor-addons' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Settings meta box content.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		$type    = self::get_type( $post->ID );
		$display = self::get_display( $post->ID );
		$include = self::get_ids( $post->ID, self::META_INCLUDE );
		$exclude = self::get_ids( $post->ID, self::META_EXCLUDE );

		// "Add New Footer" opens a new post with Footer picked.
		if ( 'auto-draft' === $post->post_status && isset( $_GET['wpzoom_hf_type'] ) && 'footer' === $_GET['wpzoom_hf_type'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$type = 'footer';
		}

		wp_nonce_field( self::NONCE, self::NONCE );
		?>
		<ol class="wpzoom-hf-steps">
			<li><?php esc_html_e( 'Pick Header or Footer and where it is shown.', 'wpzoom-elementor-addons' ); ?></li>
			<li><?php esc_html_e( 'Click Edit with Elementor. The WPZOOM Library opens with ready-made headers or footers: pick one, or close it and build your own.', 'wpzoom-elementor-addons' ); ?></li>
			<li><?php esc_html_e( 'Edit the logo, menu and colors, then click Publish in Elementor. It replaces the theme\'s header or footer right away.', 'wpzoom-elementor-addons' ); ?></li>
		</ol>
		<table class="form-table wpzoom-hf-settings" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Type', 'wpzoom-elementor-addons' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Type', 'wpzoom-elementor-addons' ); ?></legend>
						<label><input type="radio" name="wpzoom_hf_type" value="header" <?php checked( 'header', $type ); ?>> <?php esc_html_e( 'Header', 'wpzoom-elementor-addons' ); ?></label>
						&nbsp;&nbsp;
						<label><input type="radio" name="wpzoom_hf_type" value="footer" <?php checked( 'footer', $type ); ?>> <?php esc_html_e( 'Footer', 'wpzoom-elementor-addons' ); ?></label>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="wpzoom-hf-display"><?php esc_html_e( 'Display on', 'wpzoom-elementor-addons' ); ?></label></th>
				<td>
					<select name="wpzoom_hf_display" id="wpzoom-hf-display">
						<?php foreach ( self::display_options() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $display ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr class="wpzoom-hf-include-row" <?php echo 'selected' === $display ? '' : 'hidden'; ?>>
				<th scope="row"><label for="wpzoom-hf-include"><?php esc_html_e( 'Pages and posts', 'wpzoom-elementor-addons' ); ?></label></th>
				<td>
					<?php $this->render_content_select( 'wpzoom_hf_include', 'wpzoom-hf-include', $include ); ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="wpzoom-hf-exclude"><?php esc_html_e( 'Hide on', 'wpzoom-elementor-addons' ); ?></label></th>
				<td>
					<?php $this->render_content_select( 'wpzoom_hf_exclude', 'wpzoom-hf-exclude', $exclude ); ?>
					<p class="description"><?php esc_html_e( 'Pages and posts where this one is not shown.', 'wpzoom-elementor-addons' ); ?></p>
				</td>
			</tr>
		</table>
		<p class="description">
			<?php esc_html_e( 'When more than one applies to a page, the most specific one is shown: selected pages first, then the front page, then pages, posts or archives, then the entire site.', 'wpzoom-elementor-addons' ); ?>
		</p>
		<?php
	}

	/**
	 * A multiple select of pages and posts, searched over AJAX.
	 *
	 * @param string $name     Field name.
	 * @param string $id       Field ID.
	 * @param int[]  $selected Selected post IDs.
	 * @return void
	 */
	private function render_content_select( $name, $id, $selected ) {
		?>
		<select name="<?php echo esc_attr( $name ); ?>[]" id="<?php echo esc_attr( $id ); ?>" class="wpzoom-hf-content-select" multiple style="width: 100%; max-width: 480px;">
			<?php foreach ( $selected as $post_id ) : ?>
				<option value="<?php echo esc_attr( $post_id ); ?>" selected><?php echo esc_html( self::content_label( $post_id ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Label of a post in the selects: title and post type.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private static function content_label( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			/* translators: %d: post ID. */
			return sprintf( esc_html__( 'Deleted (#%d)', 'wpzoom-elementor-addons' ), $post_id );
		}
		$type_object = get_post_type_object( $post->post_type );
		$title       = get_the_title( $post );
		if ( '' === $title ) {
			/* translators: %d: post ID. */
			$title = sprintf( esc_html__( '(no title) #%d', 'wpzoom-elementor-addons' ), $post_id );
		}
		return $type_object ? $title . ' (' . $type_object->labels->singular_name . ')' : $title;
	}

	/**
	 * AJAX search for the page and post selects.
	 *
	 * @return void
	 */
	public function ajax_search_content() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		$term       = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$post_types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment', self::POST_TYPE, 'elementor_library' ) );

		$query = new \WP_Query(
			array(
				'post_type'           => array_values( $post_types ),
				'post_status'         => array( 'publish', 'private', 'draft', 'future' ),
				's'                   => $term,
				'posts_per_page'      => 20,
				'orderby'             => '' === $term ? 'date' : 'relevance',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				'fields'              => 'ids',
			)
		);

		$results = array();
		foreach ( $query->posts as $post_id ) {
			$results[] = array(
				'id'   => $post_id,
				'text' => self::content_label( $post_id ),
			);
		}

		wp_send_json( array( 'results' => $results ) );
	}

	/**
	 * Save the settings meta box.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ self::NONCE ] ), self::NONCE ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_theme_options' ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		// Only the post this form is for: replacing others saves them in the same request.
		if ( ! isset( $_POST['post_ID'] ) || absint( $_POST['post_ID'] ) !== (int) $post_id ) {
			return;
		}

		$type_before    = self::get_type( $post_id );
		$display_before = self::get_display( $post_id );

		self::save_settings( $post_id, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.

		// A published one moved to other places (Update on the edit screen) takes them over.
		// One that becomes published is handled by replace_on_publish(), which runs after this.
		if ( 'publish' === $post->post_status && ( self::get_type( $post_id ) !== $type_before || self::get_display( $post_id ) !== $display_before ) ) {
			self::replace_same_place( $post_id );
		}
	}

	/**
	 * Save Type, Display on, the selected pages and the pages to hide on, from submitted fields.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $fields  Submitted fields ($_POST).
	 * @return void
	 */
	private static function save_settings( $post_id, $fields ) {
		$type    = isset( $fields['wpzoom_hf_type'] ) && 'footer' === $fields['wpzoom_hf_type'] ? 'footer' : 'header';
		$display = isset( $fields['wpzoom_hf_display'] ) ? sanitize_key( $fields['wpzoom_hf_display'] ) : 'entire';
		if ( ! array_key_exists( $display, self::display_options() ) ) {
			$display = 'entire';
		}

		update_post_meta( $post_id, self::META_TYPE, $type );
		update_post_meta( $post_id, self::META_DISPLAY, $display );

		foreach ( array( 'wpzoom_hf_include' => self::META_INCLUDE, 'wpzoom_hf_exclude' => self::META_EXCLUDE ) as $field => $meta ) {
			$ids = isset( $fields[ $field ] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $fields[ $field ] ) ) ) ) ) : array();
			update_post_meta( $post_id, $meta, $ids );
		}
	}

	/**
	 * Save the settings of a header or footer that is not published yet, as they change.
	 *
	 * Elementor's "Edit with Elementor" button saves a new post with an autosave, which
	 * leaves out the settings box, so they are saved here before it is clicked. Published
	 * ones wait for Update, so a change is not live before it is saved.
	 *
	 * @return void
	 */
	public function ajax_save_draft_settings() {
		check_ajax_referer( self::NONCE, 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$post    = $post_id ? get_post( $post_id ) : null;

		if ( ! $post || self::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( ! in_array( $post->post_status, array( 'auto-draft', 'draft' ), true ) ) {
			wp_send_json_error();
		}

		self::save_settings( $post_id, $_POST );
		wp_send_json_success();
	}

	/**
	 * Published headers (or footers) shown on the same places as this one: the same
	 * "Display on" rule. Selected pages are left out, since overlapping there can be meant.
	 *
	 * @param int         $post_id Post ID.
	 * @param string|null $type    Type to check, when it is not the saved one.
	 * @param string|null $display Display rule to check, when it is not the saved one.
	 * @return \WP_Post[]
	 */
	public static function same_place( $post_id, $type = null, $display = null ) {
		$type    = null === $type ? self::get_type( $post_id ) : $type;
		$display = null === $display ? self::get_display( $post_id ) : $display;

		if ( 'selected' === $display ) {
			return array();
		}

		$others = get_posts(
			array(
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'publish',
				'numberposts'      => 100,
				'exclude'          => array( (int) $post_id ),
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => false,
			)
		);

		return array_values(
			array_filter(
				$others,
				function ( $other ) use ( $type, $display ) {
					return self::get_type( $other->ID ) === $type && self::get_display( $other->ID ) === $display;
				}
			)
		);
	}

	/**
	 * The warning when another published header (or footer) is shown on the same places.
	 *
	 * @param int $post_id Post ID.
	 * @return string Empty when there is none.
	 */
	public static function clash_text( $post_id ) {
		$others = self::same_place( $post_id );
		if ( ! $others ) {
			return '';
		}
		$options = self::display_options();
		$title   = html_entity_decode( get_the_title( $others[0] ), ENT_QUOTES, 'UTF-8' );
		$place   = $options[ self::get_display( $post_id ) ];

		return sprintf(
			'footer' === self::get_type( $post_id )
				/* translators: 1: title of the footer shown there now. 2: where, e.g. "Entire site". */
				? __( '“%1$s” is the footer on %2$s now. Publishing this one replaces it, and “%1$s” is moved to drafts.', 'wpzoom-elementor-addons' )
				/* translators: 1: title of the header shown there now. 2: where, e.g. "Entire site". */
				: __( '“%1$s” is the header on %2$s now. Publishing this one replaces it, and “%1$s” is moved to drafts.', 'wpzoom-elementor-addons' ),
			$title,
			$place
		);
	}

	/**
	 * The other published headers and footers, for the clash warning on the edit screen.
	 *
	 * @param int $post_id The post being edited.
	 * @return array[] id, title, type, display.
	 */
	private static function published_list( $post_id ) {
		$list = array();
		foreach ( get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => 100, 'exclude' => array( $post_id ), 'orderby' => 'date', 'order' => 'DESC' ) ) as $other ) {
			$list[] = array(
				'id'      => $other->ID,
				'title'   => html_entity_decode( get_the_title( $other ), ENT_QUOTES, 'UTF-8' ),
				'type'    => self::get_type( $other->ID ),
				'display' => self::get_display( $other->ID ),
			);
		}
		return $list;
	}

	/**
	 * Only one published header (and one footer) per place: publishing one moves the others
	 * shown on the same places to drafts.
	 *
	 * @param int           $post_id     Post ID.
	 * @param \WP_Post      $post        Post.
	 * @param bool          $update      Whether it is an update.
	 * @param \WP_Post|null $post_before The post before this save.
	 * @return void
	 */
	public function replace_on_publish( $post_id, $post, $update, $post_before ) {
		if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return;
		}
		// Only when it becomes published: saving one that is already published replaces nothing.
		if ( $post_before && 'publish' === $post_before->post_status ) {
			return;
		}
		// Only with its Type and Display on saved: a post published from code before its
		// settings are set must not count as an "Entire site" header.
		if ( ! metadata_exists( 'post', $post_id, self::META_TYPE ) || ! metadata_exists( 'post', $post_id, self::META_DISPLAY ) ) {
			return;
		}

		self::replace_same_place( $post_id );
	}

	/**
	 * Move the others shown on the same places to drafts, and remember them for the notice.
	 *
	 * @param int $post_id The header or footer that takes their places.
	 * @return void
	 */
	private static function replace_same_place( $post_id ) {
		$post = get_post( $post_id );

		$replaced = array();
		foreach ( self::same_place( $post_id ) as $other ) {
			$done = wp_update_post(
				array(
					'ID'          => $other->ID,
					'post_status' => 'draft',
				),
				true
			);
			if ( ! is_wp_error( $done ) ) {
				$replaced[] = get_the_title( $other );
			}
		}

		if ( $replaced ) {
			$options = self::display_options();
			set_transient(
				'wpzoom_hf_replaced_' . get_current_user_id(),
				array(
					'title'    => get_the_title( $post ),
					'type'     => self::get_type( $post_id ),
					'place'    => $options[ self::get_display( $post_id ) ],
					'replaced' => $replaced,
				),
				10 * MINUTE_IN_SECONDS
			);
		}
	}

	/**
	 * After a publish replaced others: which ones went to drafts.
	 *
	 * @return void
	 */
	public function replaced_notice() {
		$key  = 'wpzoom_hf_replaced_' . get_current_user_id();
		$info = get_transient( $key );
		if ( ! is_array( $info ) || empty( $info['replaced'] ) ) {
			return;
		}
		delete_transient( $key );

		$names = implode( ', ', array_map( function ( $title ) {
			return '“' . $title . '”';
		}, $info['replaced'] ) );

		printf(
			'<div class="notice notice-info is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: 1: titles of the replaced headers or footers. 2: title of the new one. 3: where it is shown, e.g. "Entire site". */
					'footer' === $info['type'] ? __( '%1$s moved to drafts: “%2$s” is now the footer on %3$s.', 'wpzoom-elementor-addons' ) : __( '%1$s moved to drafts: “%2$s” is now the header on %3$s.', 'wpzoom-elementor-addons' ),
					$names,
					$info['title'],
					$info['place']
				)
			)
		);
	}

	/**
	 * Admin assets for the edit screen.
	 *
	 * @param string $hook Admin page.
	 * @return void
	 */
	public function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_style( 'select2', WPZOOM_EL_ADDONS_URL . 'assets/vendors/select2/select2.css', array(), WPZOOM_EL_ADDONS_VER );
			wp_enqueue_script( 'select2', WPZOOM_EL_ADDONS_URL . 'assets/vendors/select2/select2.full.min.js', array( 'jquery' ), WPZOOM_EL_ADDONS_VER, true );
			wp_enqueue_script( 'wpzoom-hf-admin', WPZOOM_EL_ADDONS_URL . 'includes/header-footer/assets/admin.js', array( 'jquery', 'select2' ), WPZOOM_EL_ADDONS_VER, true );
			wp_localize_script(
				'wpzoom-hf-admin',
				'wpzoomHFAdmin',
				array(
					'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
					'nonce'       => wp_create_nonce( self::NONCE ),
					'placeholder' => esc_html__( 'Search pages and posts', 'wpzoom-elementor-addons' ),
					'postId'      => (int) get_the_ID(),
					'saveDraft'   => in_array( get_post_status(), array( 'auto-draft', 'draft' ), true ),
					'isPublished' => 'publish' === get_post_status(),
					'published'   => self::published_list( (int) get_the_ID() ),
					'places'      => self::display_options(),
					'i18n'        => array(
						/* translators: 1: title of the header shown there now. 2: where, e.g. "Entire site". */
						'clashHeader' => __( '“%1$s” is the header on %2$s now. Publishing this one replaces it, and “%1$s” is moved to drafts.', 'wpzoom-elementor-addons' ),
						/* translators: 1: title of the footer shown there now. 2: where, e.g. "Entire site". */
						'clashFooter' => __( '“%1$s” is the footer on %2$s now. Publishing this one replaces it, and “%1$s” is moved to drafts.', 'wpzoom-elementor-addons' ),
						'confirm'     => __( 'Continue?', 'wpzoom-elementor-addons' ),
					),
				)
			);
		}

		wp_enqueue_style( 'wpzoom-hf-admin', WPZOOM_EL_ADDONS_URL . 'includes/header-footer/assets/admin.css', array(), WPZOOM_EL_ADDONS_VER );

		// The list screen: "Add New Footer" next to "Add New Header".
		if ( 'edit.php' === $hook ) {
			wp_add_inline_script(
				'jquery-core',
				sprintf(
					'jQuery(function($){var $a=$(".wrap .page-title-action").first();if($a.length){$a.after(" ", $("<a/>",{"class":"page-title-action",href:%1$s,text:%2$s}));}});',
					wp_json_encode( admin_url( 'post-new.php?post_type=' . self::POST_TYPE . '&wpzoom_hf_type=footer' ) ),
					wp_json_encode( __( 'Add New Footer', 'wpzoom-elementor-addons' ) )
				)
			);
		}
	}

	/**
	 * Columns of the list table.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function list_columns( $columns ) {
		$date = isset( $columns['date'] ) ? $columns['date'] : null;
		unset( $columns['date'] );
		$columns['wpzoom_hf_type']    = esc_html__( 'Type', 'wpzoom-elementor-addons' );
		$columns['wpzoom_hf_display'] = esc_html__( 'Display on', 'wpzoom-elementor-addons' );
		if ( null !== $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * Content of the list table columns.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function list_column_content( $column, $post_id ) {
		if ( 'wpzoom_hf_type' === $column ) {
			echo 'footer' === self::get_type( $post_id ) ? esc_html__( 'Footer', 'wpzoom-elementor-addons' ) : esc_html__( 'Header', 'wpzoom-elementor-addons' );
		} elseif ( 'wpzoom_hf_display' === $column ) {
			$options = self::display_options();
			$display = self::get_display( $post_id );
			echo esc_html( $options[ $display ] );
			if ( 'selected' === $display ) {
				echo ' (' . esc_html( count( self::get_ids( $post_id, self::META_INCLUDE ) ) ) . ')';
			} elseif ( 'publish' === get_post_status( $post_id ) ) {
				// Saved before one-per-place was enforced: the newest one is the one shown.
				$newer = array_filter(
					self::same_place( $post_id ),
					function ( $other ) use ( $post_id ) {
						return strtotime( $other->post_date_gmt ) > strtotime( get_post_field( 'post_date_gmt', $post_id ) );
					}
				);
				if ( $newer ) {
					printf(
						'<br><span class="wpzoom-hf-clash">%s</span>',
						/* translators: %s: title of the header or footer shown instead. */
						esc_html( sprintf( __( 'Not shown: “%s” takes its place.', 'wpzoom-elementor-addons' ), html_entity_decode( get_the_title( reset( $newer ) ), ENT_QUOTES, 'UTF-8' ) ) )
					);
				}
			}
		}
	}

	/**
	 * Headers and footers are edited on Elementor's blank canvas.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public function canvas_template( $template ) {
		if ( is_singular( self::POST_TYPE ) && defined( 'ELEMENTOR_PATH' ) ) {
			$canvas = ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php';
			if ( file_exists( $canvas ) ) {
				return $canvas;
			}
		}
		return $template;
	}

	/**
	 * A header or footer has no page of its own for visitors.
	 *
	 * @return void
	 */
	public function block_public_view() {
		if ( is_singular( self::POST_TYPE ) && ! current_user_can( 'edit_theme_options' ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/*
	 * ------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------
	 */

	/**
	 * Type of a header or footer.
	 *
	 * @param int $post_id Post ID.
	 * @return string header|footer
	 */
	public static function get_type( $post_id ) {
		return 'footer' === get_post_meta( $post_id, self::META_TYPE, true ) ? 'footer' : 'header';
	}

	/**
	 * Display rule of a header or footer.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function get_display( $post_id ) {
		$display = get_post_meta( $post_id, self::META_DISPLAY, true );
		return array_key_exists( $display, self::display_options() ) ? $display : 'entire';
	}

	/**
	 * Post IDs saved in a meta field.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $meta    Meta key.
	 * @return int[]
	 */
	public static function get_ids( $post_id, $meta ) {
		$ids = get_post_meta( $post_id, $meta, true );
		return is_array( $ids ) ? array_values( array_filter( array_map( 'absint', $ids ) ) ) : array();
	}

	/**
	 * A setting of the header or footer, from its Elementor document settings.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $name    Setting name.
	 * @return mixed
	 */
	private static function get_document_setting( $post_id, $name ) {
		$settings = get_post_meta( $post_id, '_elementor_page_settings', true );
		return is_array( $settings ) && isset( $settings[ $name ] ) ? $settings[ $name ] : null;
	}

	/*
	 * ------------------------------------------------------------------
	 * Resolving and rendering
	 * ------------------------------------------------------------------
	 */

	/**
	 * Whether Elementor is ready to render templates.
	 *
	 * @return bool
	 */
	private static function elementor_ready() {
		return did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' );
	}

	/**
	 * The ID of the queried page, post, blog page or shop page, if any.
	 *
	 * @return int
	 */
	private static function current_object_id() {
		if ( is_singular() ) {
			return (int) get_queried_object_id();
		}
		if ( is_home() && ! is_front_page() ) {
			return (int) get_option( 'page_for_posts' );
		}
		if ( function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() ) {
			return (int) wc_get_page_id( 'shop' );
		}
		return 0;
	}

	/**
	 * Whether a header or footer has Elementor content.
	 *
	 * @param int $template_id Header or footer ID.
	 * @return bool
	 */
	private static function has_content( $template_id ) {
		$data = get_post_meta( $template_id, '_elementor_data', true );
		if ( is_string( $data ) ) {
			$data = json_decode( $data, true );
		}
		return is_array( $data ) && ! empty( $data );
	}

	/**
	 * Whether a display rule matches the current request, and how specific it is.
	 *
	 * @param int $template_id Header or footer ID.
	 * @return int 0 when it does not apply, higher for a more specific rule.
	 */
	private static function match_score( $template_id ) {
		$object_id = self::current_object_id();

		if ( $object_id && in_array( $object_id, self::get_ids( $template_id, self::META_EXCLUDE ), true ) ) {
			return 0;
		}

		switch ( self::get_display( $template_id ) ) {
			case 'selected':
				return $object_id && in_array( $object_id, self::get_ids( $template_id, self::META_INCLUDE ), true ) ? 5 : 0;
			case 'front':
				return is_front_page() ? 4 : 0;
			case 'pages':
				return is_page() ? 3 : 0;
			case 'posts':
				return is_singular( 'post' ) ? 3 : 0;
			case 'archives':
				return ( is_home() || is_archive() || is_search() ) ? 3 : 0;
			case 'entire':
			default:
				return 1;
		}
	}

	/**
	 * The header or footer that applies to the current request.
	 *
	 * @param string $location header|footer.
	 * @return int Post ID, 0 when none applies.
	 */
	public function get_template_id( $location ) {
		if ( isset( $this->resolved[ $location ] ) ) {
			return $this->resolved[ $location ];
		}

		$id = 0;

		if ( self::elementor_ready() && ! is_singular( self::POST_TYPE ) && ! is_admin() ) {
			$ids = get_posts(
				array(
					'post_type'        => self::POST_TYPE,
					'post_status'      => 'publish',
					'numberposts'      => 50,
					'orderby'          => 'date',
					'order'            => 'DESC',
					'fields'           => 'ids',
					'meta_key'         => self::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'       => $location, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'suppress_filters' => false,
				)
			);

			// One query for the meta of all of them.
			update_meta_cache( 'post', $ids );

			$best = 0;
			foreach ( $ids as $template_id ) {
				$score = self::match_score( $template_id );
				// One never built in Elementor, or emptied, leaves the theme's own header or footer.
				if ( $score > $best && self::has_content( $template_id ) ) {
					$best = $score;
					$id   = (int) $template_id;
				}
			}

			// A translated copy (WPML), when there is one.
			$id = (int) apply_filters( 'wpml_object_id', $id, self::POST_TYPE, true );
		}

		/**
		 * Filters the header or footer shown on the current request.
		 *
		 * @param int    $id       Post ID, 0 for none.
		 * @param string $location header|footer.
		 */
		$this->resolved[ $location ] = (int) apply_filters( 'wpzoom_elementor_hf_template_id', $id, $location );

		return $this->resolved[ $location ];
	}

	/**
	 * Whether the header is transparent over the top of the page on this request.
	 *
	 * @param int $template_id Header ID.
	 * @return bool
	 */
	private function is_transparent( $template_id ) {
		$mode = self::get_document_setting( $template_id, 'wpz_hf_transparent' );

		switch ( $mode ) {
			case 'all':
				$transparent = true;
				break;
			case 'front':
				$transparent = is_front_page();
				break;
			case 'cover':
				/**
				 * Filters whether the page starts with a cover image or slideshow, under which
				 * a header set to "Over a cover image" is transparent. Themes that declare
				 * support for the builder hook in here; elsewhere it is the front page.
				 *
				 * @param bool $has_cover Whether the page has a cover.
				 */
				$transparent = (bool) apply_filters( 'wpzoom_elementor_hf_has_cover', is_front_page() );
				break;
			default:
				$transparent = false;
		}

		return $transparent;
	}

	/**
	 * Print the header or footer that applies to the current request.
	 *
	 * @param string $location header|footer.
	 * @return bool Whether one was printed.
	 */
	public function render( $location ) {
		$location = 'footer' === $location ? 'footer' : 'header';

		if ( isset( $this->printed[ $location ] ) ) {
			return true;
		}

		$id = $this->get_template_id( $location );
		if ( ! $id ) {
			return false;
		}

		$content = Plugin::instance()->frontend->get_builder_content_for_display( $id );
		if ( '' === trim( (string) $content ) && ! self::is_editing( $id ) ) {
			// An empty header or footer: leave the theme's own in place.
			return false;
		}

		$this->printed[ $location ] = true;

		if ( 'footer' === $location ) {
			printf(
				'<footer id="wpzoom-hf-footer" class="wpz-hf-footer" role="contentinfo">%s</footer>',
				$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builder output.
			);
			return true;
		}

		$classes = array( 'wpz-hf-header' );
		$styles  = array();

		$sticky = 'yes' === self::get_document_setting( $id, 'wpz_hf_sticky' );
		if ( $sticky ) {
			$classes[] = 'wpz-hf-sticky';
			if ( 'yes' === self::get_document_setting( $id, 'wpz_hf_sticky_mobile_off' ) ) {
				$classes[] = 'wpz-hf-sticky--no-mobile';
			}
			if ( 'yes' === self::get_document_setting( $id, 'wpz_hf_scrolled_shadow' ) ) {
				$classes[] = 'wpz-hf-scrolled-shadow';
			}
		}

		if ( $this->is_transparent( $id ) ) {
			$classes[] = 'wpz-hf-transparent';
			$text      = self::get_document_setting( $id, 'wpz_hf_transparent_color' );
			if ( is_string( $text ) && '' !== $text ) {
				$classes[] = 'wpz-hf-transparent--color';
				$styles[]  = '--wpz-hf-transparent-color:' . $text;
			}
		}

		$scrolled_bg = self::get_document_setting( $id, 'wpz_hf_scrolled_bg' );
		if ( $sticky && is_string( $scrolled_bg ) && '' !== $scrolled_bg ) {
			$classes[] = 'wpz-hf-scrolled-bg';
			$styles[]  = '--wpz-hf-scrolled-bg:' . $scrolled_bg;
		}
		$scrolled_text = self::get_document_setting( $id, 'wpz_hf_scrolled_color' );
		if ( $sticky && is_string( $scrolled_text ) && '' !== $scrolled_text ) {
			$classes[] = 'wpz-hf-scrolled-color';
			$styles[]  = '--wpz-hf-scrolled-color:' . $scrolled_text;
		}

		printf(
			'<header id="wpzoom-hf-header" class="%1$s"%2$s>%3$s</header>',
			esc_attr( implode( ' ', $classes ) ),
			$styles ? ' style="' . esc_attr( implode( ';', $styles ) ) . '"' : '',
			$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builder output.
		);

		return true;
	}

	/**
	 * Whether a header or footer is the document open in the Elementor editor.
	 *
	 * @param int $id Post ID.
	 * @return bool
	 */
	private static function is_editing( $id ) {
		$preview = Plugin::instance()->preview;
		return $preview && $preview->is_preview_mode() && (int) $preview->get_post_id() === (int) $id;
	}

	/**
	 * Styles and scripts on the front end.
	 *
	 * @return void
	 */
	public function enqueue_frontend() {
		$ids = array_filter( array( $this->get_template_id( 'header' ), $this->get_template_id( 'footer' ) ) );

		// The canvas page of a header or footer, in the editor.
		if ( is_singular( self::POST_TYPE ) ) {
			wp_enqueue_style( 'wpzoom-elementor-hf' );
			wp_enqueue_script( 'wpzoom-elementor-hf' );
			return;
		}

		if ( ! $ids ) {
			return;
		}

		wp_enqueue_style( 'wpzoom-elementor-hf' );
		wp_enqueue_script( 'wpzoom-elementor-hf' );

		$elementor = Plugin::instance();
		$elementor->frontend->enqueue_styles();

		// Print the template's CSS in the head, so the header does not flash unstyled.
		foreach ( $ids as $id ) {
			if ( self::is_editing( $id ) ) {
				continue;
			}
			$css_file = \Elementor\Core\Files\CSS\Post::create( $id );
			$css_file->enqueue();
		}
	}

	/**
	 * Body classes.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public function body_class( $classes ) {
		$header = $this->get_template_id( 'header' );
		if ( $header ) {
			$classes[] = 'wpz-hf-has-header';
			if ( $this->is_transparent( $header ) ) {
				$classes[] = 'wpz-hf-transparent-header';
			}
		}
		if ( $this->get_template_id( 'footer' ) ) {
			$classes[] = 'wpz-hf-has-footer';
		}
		if ( is_singular( self::POST_TYPE ) ) {
			$classes[] = 'wpz-hf-template';
			$classes[] = 'wpz-hf-template--' . self::get_type( get_queried_object_id() );
		}
		return $classes;
	}

	/*
	 * ------------------------------------------------------------------
	 * Themes without support
	 * ------------------------------------------------------------------
	 */

	/**
	 * Replace the theme's header.php and footer.php when the theme does not print ours.
	 *
	 * @return void
	 */
	public function setup_theme_fallback() {
		if ( current_theme_supports( self::THEME_SUPPORT ) || is_admin() || is_singular( self::POST_TYPE ) ) {
			return;
		}

		/**
		 * Filters whether the header.php and footer.php of a theme without support are
		 * replaced by the builder's header and footer.
		 *
		 * @param bool $replace Whether to replace them.
		 */
		if ( ! apply_filters( 'wpzoom_elementor_hf_replace_theme_templates', true ) ) {
			return;
		}

		// Elementor Pro's Theme Builder replaces the theme's header and footer the same way:
		// where it has a header or footer for the page, it keeps that location.
		$header = $this->get_template_id( 'header' ) && ! self::elementor_pro_location( 'header' );
		$footer = $this->get_template_id( 'footer' ) && ! self::elementor_pro_location( 'footer' );

		if ( wp_is_block_theme() ) {
			if ( $header || $footer ) {
				$this->swap_parts = array_keys( array_filter( array( 'header' => $header, 'footer' => $footer ) ) );
				add_filter( 'render_block', array( $this, 'swap_template_part' ), 10, 2 );
			}
			return;
		}

		if ( $header ) {
			add_action( 'get_header', array( $this, 'replace_header' ), 99, 2 );
		}
		if ( $footer ) {
			add_action( 'get_footer', array( $this, 'replace_footer' ), 99, 2 );
		}
	}

	/**
	 * Whether Elementor Pro's Theme Builder has a header or footer for the current page.
	 *
	 * @param string $location header|footer.
	 * @return bool
	 */
	private static function elementor_pro_location( $location ) {
		return function_exists( 'elementor_location_exits' ) && elementor_location_exits( $location, true );
	}

	/**
	 * Classic themes: print the theme's header.php with our header in place of the theme's
	 * header element. The rest of header.php (the head, the page wrappers it opens) stays,
	 * so the theme's layout still works.
	 *
	 * @param string|null $name Header name.
	 * @param array       $args Arguments passed to get_header().
	 * @return void
	 */
	public function replace_header( $name = null, $args = array() ) {
		$this->print_theme_template( 'header', $name ? array( "header-{$name}.php", 'header.php' ) : array( 'header.php' ), $args );
	}

	/**
	 * Classic themes: print the theme's footer.php with our footer in place of the theme's
	 * footer element.
	 *
	 * @param string|null $name Footer name.
	 * @param array       $args Arguments passed to get_footer().
	 * @return void
	 */
	public function replace_footer( $name = null, $args = array() ) {
		$this->print_theme_template( 'footer', $name ? array( "footer-{$name}.php", 'footer.php' ) : array( 'footer.php' ), $args );
	}

	/**
	 * Load a theme template once, with our header or footer swapped in. WordPress loads it
	 * with require_once right after the get_header/get_footer action, so it does not load
	 * it again.
	 *
	 * @param string   $location  header|footer.
	 * @param string[] $templates Template names.
	 * @param array    $args      Template arguments.
	 * @return void
	 */
	private function print_theme_template( $location, array $templates, $args ) {
		if ( ! locate_template( $templates ) ) {
			// No such template in the theme: WordPress falls back to its own, left as it is.
			return;
		}

		// Ours first: Elementor queues the styles of the widgets it renders, and the theme's
		// template prints them (wp_head in header.php, wp_footer in footer.php).
		ob_start();
		$this->render( $location );
		$ours = ob_get_clean();

		$level = ob_get_level();
		ob_start();
		locate_template( $templates, true, true, is_array( $args ) ? $args : array() );
		$html = '';
		while ( ob_get_level() > $level ) {
			$html = ob_get_clean() . $html;
		}

		echo self::swap_element( $html, $location, $ours ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The theme's template and Elementor output.
	}

	/**
	 * Replace the theme's header or footer element in a piece of HTML.
	 *
	 * The element is found by the usual markers, most specific first: id="masthead" /
	 * "colophon", the site-header / site-footer class, id="header" / "footer", the
	 * landmark role, then the first <header> / <footer> tag. When none is there, ours is
	 * added right after <body> (header) or at the start of the template (footer).
	 *
	 * @param string $html     The theme template's output.
	 * @param string $location header|footer.
	 * @param string $ours     Our header or footer; empty to leave the HTML as it is.
	 * @return string
	 */
	public static function swap_element( $html, $location, $ours ) {
		if ( '' === $ours ) {
			return $html;
		}

		// The header comes after <body>: skip the head, where scripts can hold tag-like text.
		$from = 0;
		if ( 'header' === $location && preg_match( '/<body\b[^>]*>/i', $html, $body, PREG_OFFSET_CAPTURE ) ) {
			$from = $body[0][1] + strlen( $body[0][0] );
		}

		$markers = 'header' === $location
			? array( array( 'id', 'masthead' ), array( 'class', 'site-header' ), array( 'id', 'site-header' ), array( 'id', 'header' ), array( 'class', 'ct-header' ), array( 'role', 'banner' ), array( 'tag', 'header' ) )
			: array( array( 'id', 'colophon' ), array( 'class', 'site-footer' ), array( 'id', 'site-footer' ), array( 'id', 'footer' ), array( 'class', 'ct-footer' ), array( 'role', 'contentinfo' ), array( 'tag', 'footer' ) );

		if ( preg_match_all( '/<(header|footer|div|section)\b([^>]*)>/i', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $from ) ) {
			foreach ( $markers as $marker ) {
				foreach ( $tags as $tag ) {
					if ( ! self::tag_matches( strtolower( $tag[1][0] ), $tag[2][0], $marker ) ) {
						continue;
					}
					$end = self::closing_tag_end( $html, strtolower( $tag[1][0] ), $tag[0][1] + strlen( $tag[0][0] ) );
					if ( false === $end ) {
						continue;
					}
					return substr( $html, 0, $tag[0][1] ) . $ours . substr( $html, $end );
				}
			}
		}

		return substr( $html, 0, $from ) . $ours . substr( $html, $from );
	}

	/**
	 * Whether an opening tag has a marker.
	 *
	 * @param string $name   Tag name.
	 * @param string $attrs  Its attributes.
	 * @param array  $marker [ kind, value ].
	 * @return bool
	 */
	private static function tag_matches( $name, $attrs, $marker ) {
		list( $kind, $value ) = $marker;

		if ( 'tag' === $kind ) {
			return $name === $value;
		}
		if ( ! preg_match( '/\s' . $kind . '\s*=\s*(["\'])(.*?)\1/is', $attrs, $attr ) ) {
			return false;
		}
		if ( 'class' === $kind ) {
			return in_array( $value, preg_split( '/\s+/', trim( $attr[2] ) ), true );
		}
		return trim( $attr[2] ) === $value;
	}

	/**
	 * Where the element whose content starts at an offset ends: past its matching closing tag.
	 *
	 * @param string $html   HTML.
	 * @param string $name   Tag name.
	 * @param int    $offset Offset just after the opening tag.
	 * @return int|false
	 */
	private static function closing_tag_end( $html, $name, $offset ) {
		$depth = 1;
		if ( preg_match_all( '#<(/?)' . $name . '\b[^>]*>#i', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $offset ) ) {
			foreach ( $tags as $tag ) {
				$depth += '/' === $tag[1][0] ? -1 : 1;
				if ( 0 === $depth ) {
					return $tag[0][1] + strlen( $tag[0][0] );
				}
			}
		}
		return false;
	}

	/**
	 * Block themes: our header and footer in place of the theme's Header and Footer
	 * template parts.
	 *
	 * @param string $content Block output.
	 * @param array  $block   Block.
	 * @return string
	 */
	public function swap_template_part( $content, $block ) {
		if ( empty( $block['blockName'] ) || 'core/template-part' !== $block['blockName'] ) {
			return $content;
		}

		$area = self::template_part_area( isset( $block['attrs'] ) ? (array) $block['attrs'] : array() );
		if ( ! in_array( $area, $this->swap_parts, true ) ) {
			return $content;
		}

		ob_start();
		$printed = $this->render( $area );
		$ours    = ob_get_clean();

		return $printed ? $ours : $content;
	}

	/**
	 * The area of a template part block: header, footer or another.
	 *
	 * @param array $attrs Block attributes.
	 * @return string
	 */
	private static function template_part_area( array $attrs ) {
		$slug = isset( $attrs['slug'] ) ? (string) $attrs['slug'] : '';
		if ( '' !== $slug ) {
			$theme    = isset( $attrs['theme'] ) ? (string) $attrs['theme'] : get_stylesheet();
			$template = get_block_template( $theme . '//' . $slug, 'wp_template_part' );
			if ( $template && ! empty( $template->area ) && 'uncategorized' !== $template->area ) {
				return $template->area;
			}
		}

		$tag = isset( $attrs['tagName'] ) ? (string) $attrs['tagName'] : '';
		foreach ( array( 'header', 'footer' ) as $area ) {
			if ( $area === $tag || 0 === strpos( $slug, $area ) ) {
				return $area;
			}
		}
		return '';
	}

	/*
	 * ------------------------------------------------------------------
	 * Elementor editor
	 * ------------------------------------------------------------------
	 */

	/**
	 * Register the Header and Footer document types with Elementor.
	 *
	 * @param \Elementor\Core\Documents_Manager $documents_manager Documents manager.
	 * @return void
	 */
	public function register_document_types( $documents_manager ) {
		require_once __DIR__ . '/class-documents.php';
		$documents_manager->register_document_type( Header_Document::get_type(), Header_Document::get_class_full_name() );
		$documents_manager->register_document_type( Footer_Document::get_type(), Footer_Document::get_class_full_name() );
	}

	/**
	 * Elementor's document type of a header or footer follows its Type, whatever type
	 * Elementor saved for it (posts saved before these types existed have "wp-post").
	 *
	 * @param mixed  $value     Meta value, null to read it from the database.
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @param bool   $single    Whether one value is asked for.
	 * @return mixed
	 */
	public function document_type( $value, $object_id, $meta_key, $single ) {
		if ( '_elementor_template_type' !== $meta_key || ! did_action( 'elementor/documents/register' ) || self::POST_TYPE !== get_post_type( $object_id ) ) {
			return $value;
		}

		$type = 'footer' === self::get_type( $object_id ) ? 'wpzoom-footer' : 'wpzoom-header';

		return $single ? $type : array( $type );
	}

	/**
	 * Header options in the document settings of a header.
	 *
	 * @param Document $document Document.
	 * @return void
	 */
	public function register_document_controls( $document ) {
		if ( ! $document instanceof Document ) {
			return;
		}

		$post_id = $document->get_main_id();
		if ( ! $post_id || self::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		// Where it is shown: set on the WordPress edit screen, repeated here so it is not a surprise.
		$options = self::display_options();
		$display = self::get_display( $post_id );
		$shown   = $options[ $display ];
		if ( 'selected' === $display ) {
			$count = count( self::get_ids( $post_id, self::META_INCLUDE ) );
			/* translators: %d: number of pages and posts. */
			$shown = sprintf( _n( '%d selected page or post', '%d selected pages and posts', $count, 'wpzoom-elementor-addons' ), $count );
		}

		$document->start_controls_section(
			'wpz_hf_section_display',
			array(
				'label' => esc_html__( 'Where It Is Shown', 'wpzoom-elementor-addons' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		$document->add_control(
			'wpz_hf_display_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: 1: where it is shown, e.g. "Entire site". 2: link to the edit screen. */
					esc_html__( 'Shown on: %1$s. Change it, or pick pages to hide it on, in %2$s.', 'wpzoom-elementor-addons' ),
					'<strong>' . esc_html( $shown ) . '</strong>',
					'<a href="' . esc_url( (string) get_edit_post_link( $post_id, 'raw' ) ) . '" target="_blank">' . esc_html__( 'its settings', 'wpzoom-elementor-addons' ) . '</a>'
				),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$clash = 'publish' !== get_post_status( $post_id ) ? self::clash_text( $post_id ) : '';
		if ( $clash ) {
			$document->add_control(
				'wpz_hf_display_clash',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html( $clash ),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				)
			);
		}

		$document->end_controls_section();

		if ( 'header' !== self::get_type( $post_id ) ) {
			return;
		}

		$document->start_controls_section(
			'wpz_hf_section_header',
			array(
				'label' => esc_html__( 'Header Behavior', 'wpzoom-elementor-addons' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);

		$document->add_control(
			'wpz_hf_transparent',
			array(
				'label'       => esc_html__( 'Transparent Header', 'wpzoom-elementor-addons' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''      => esc_html__( 'Off', 'wpzoom-elementor-addons' ),
					'cover' => esc_html__( 'Over a cover image', 'wpzoom-elementor-addons' ),
					'front' => esc_html__( 'On the front page', 'wpzoom-elementor-addons' ),
					'all'   => esc_html__( 'On every page', 'wpzoom-elementor-addons' ),
				),
				'description' => esc_html__( 'A transparent header sits over the top of the page. "Over a cover image" follows the theme: in Inspiro, pages with a cover image or the homepage slideshow.', 'wpzoom-elementor-addons' ),
			)
		);

		$document->add_control(
			'wpz_hf_transparent_color',
			array(
				'label'     => esc_html__( 'Text Color When Transparent', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'wpz_hf_transparent!' => '' ),
			)
		);

		$document->add_control(
			'wpz_hf_sticky',
			array(
				'label'     => esc_html__( 'Sticky Header', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::SWITCHER,
				'separator' => 'before',
			)
		);

		$document->add_control(
			'wpz_hf_sticky_mobile_off',
			array(
				'label'     => esc_html__( 'Not Sticky on Phones', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'wpz_hf_sticky' => 'yes' ),
			)
		);

		$document->add_control(
			'wpz_hf_scrolled_bg',
			array(
				'label'     => esc_html__( 'Background When Scrolled', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'wpz_hf_sticky' => 'yes' ),
			)
		);

		$document->add_control(
			'wpz_hf_scrolled_color',
			array(
				'label'     => esc_html__( 'Text Color When Scrolled', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'wpz_hf_sticky' => 'yes' ),
			)
		);

		$document->add_control(
			'wpz_hf_scrolled_shadow',
			array(
				'label'     => esc_html__( 'Shadow When Scrolled', 'wpzoom-elementor-addons' ),
				'type'      => Controls_Manager::SWITCHER,
				'condition' => array( 'wpz_hf_sticky' => 'yes' ),
			)
		);

		$document->add_control(
			'wpz_hf_behavior_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Save, then view the site to see these options at work. The editor shows the header as it looks at the top of the page.', 'wpzoom-elementor-addons' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$document->end_controls_section();
	}

	/**
	 * Editor script: an empty header or footer opens the WPZOOM library on its templates.
	 *
	 * @return void
	 */
	public function editor_assets() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $post_id || self::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		wp_enqueue_script( 'wpzoom-hf-editor', WPZOOM_EL_ADDONS_URL . 'includes/header-footer/assets/editor.js', array( 'jquery' ), WPZOOM_EL_ADDONS_VER, true );

		wp_localize_script(
			'wpzoom-hf-editor',
			'wpzoomHFEditor',
			array(
				'type'    => self::get_type( $post_id ),
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				// Not published yet, with another one on the same places: Publish asks first.
				'clash'   => 'publish' !== get_post_status( $post_id ) ? self::clash_text( $post_id ) : '',
				'i18n'    => array(
					'confirm'           => __( 'Continue?', 'wpzoom-elementor-addons' ),
					'libraryHintHeader' => __( 'Pick a header to start from: the logo, menu and colors can all be changed after you insert it. To build your own instead, close this window. The W button in the editor opens the library again.', 'wpzoom-elementor-addons' ),
					'libraryHintFooter' => __( 'Pick a footer to start from: the text, menus and colors can all be changed after you insert it. To build your own instead, close this window. The W button in the editor opens the library again.', 'wpzoom-elementor-addons' ),
					'tipHeader'         => __( 'Header added. Click any part of it to edit it. Sticky and transparent options are in Settings, under Header Behavior. Publish puts it on your site.', 'wpzoom-elementor-addons' ),
					'tipFooter'         => __( 'Footer added. Click any part of it to edit it. Publish puts it on your site.', 'wpzoom-elementor-addons' ),
					'tipButtonOptions'  => __( 'Header options', 'wpzoom-elementor-addons' ),
					'tipButtonClose'    => __( 'Got it', 'wpzoom-elementor-addons' ),
				),
			)
		);
	}

	/**
	 * The header options a library template comes with (its wpz_hf_* page settings).
	 *
	 * @return void
	 */
	public function ajax_template_settings() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		$filename = isset( $_GET['filename'] ) ? sanitize_file_name( wp_unslash( $_GET['filename'] ) ) : '';
		if ( ! preg_match( '/^[a-zA-Z0-9\-_]+\.json$/', $filename ) ) {
			wp_send_json_error();
		}

		$file     = WPZOOM_EL_ADDONS_PATH . 'includes/data/sections/json/' . $filename;
		$settings = array();
		if ( is_readable( $file ) ) {
			$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( is_array( $data ) && ! empty( $data['page_settings'] ) && is_array( $data['page_settings'] ) ) {
				foreach ( $data['page_settings'] as $key => $value ) {
					if ( 0 === strpos( (string) $key, 'wpz_hf_' ) ) {
						$settings[ $key ] = $value;
					}
				}
			}
		}

		wp_send_json_success( (object) $settings );
	}

	/**
	 * Elementor free sends its Theme Builder to a Pro promotion screen. With a theme that
	 * prints the builder's header and footer (Inspiro), a note there points to them.
	 *
	 * @return void
	 */
	public function theme_builder_note() {
		// elementor/app/init only fires inside Elementor, so its Utils class is loaded.
		if ( \Elementor\Utils::has_pro() || ! current_theme_supports( self::THEME_SUPPORT ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		wp_enqueue_style( 'wpzoom-hf-theme-builder-note', WPZOOM_EL_ADDONS_URL . 'includes/header-footer/assets/theme-builder-note.css', array(), WPZOOM_EL_ADDONS_VER );
		wp_enqueue_script( 'wpzoom-hf-theme-builder-note', WPZOOM_EL_ADDONS_URL . 'includes/header-footer/assets/theme-builder-note.js', array(), WPZOOM_EL_ADDONS_VER, true );
		wp_localize_script(
			'wpzoom-hf-theme-builder-note',
			'wpzoomHFNote',
			array(
				'label'           => __( 'Header & Footer builder', 'wpzoom-elementor-addons' ),
				/* translators: %s: theme name. */
				'text'            => sprintf( __( 'With %s you can build your header and footer in Elementor without Pro: WPZOOM Elementor Addons has a free Header & Footer builder with ready-made templates.', 'wpzoom-elementor-addons' ), wp_get_theme()->get( 'Name' ) ),
				'createHeader'    => __( 'Create a header', 'wpzoom-elementor-addons' ),
				'createFooter'    => __( 'Create a footer', 'wpzoom-elementor-addons' ),
				'viewAll'         => __( 'View all', 'wpzoom-elementor-addons' ),
				'close'           => __( 'Close', 'wpzoom-elementor-addons' ),
				'createHeaderUrl' => admin_url( 'post-new.php?post_type=' . self::POST_TYPE ),
				'createFooterUrl' => admin_url( 'post-new.php?post_type=' . self::POST_TYPE . '&wpzoom_hf_type=footer' ),
				'listUrl'         => admin_url( 'edit.php?post_type=' . self::POST_TYPE ),
				'logoUrl'         => WPZOOM_EL_ADDONS_URL . 'assets/images/logo.svg',
			)
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * WooCommerce
	 * ------------------------------------------------------------------
	 */

	/**
	 * Cart count of the Cart widget, refreshed after an AJAX add to cart.
	 *
	 * @param array $fragments Fragments.
	 * @return array
	 */
	public function cart_fragments( $fragments ) {
		if ( function_exists( 'WC' ) && WC()->cart ) {
			$count = WC()->cart->get_cart_contents_count();
			$fragments['span.wpz-cart__count'] = sprintf(
				'<span class="wpz-cart__count" data-count="%1$d">%2$s</span>',
				absint( $count ),
				esc_html( number_format_i18n( $count ) )
			);
			$fragments['span.wpz-cart__subtotal'] = '<span class="wpz-cart__subtotal">' . wp_kses_post( WC()->cart->get_cart_subtotal() ) . '</span>';
		}
		return $fragments;
	}
}
