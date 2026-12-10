<?php
/**
 * The plugin's own screen (Elementor > WPZOOM Addons) with the "Manage with AI" section, and the
 * "Manage with AI" link on the Plugins screen.
 *
 * Loaded only when Elementor is active, so the screen never shows without its parent menu.
 *
 * @package WPZOOM_Elementor_Addons
 */

namespace WPZOOM_Elementor_Addons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screen and plugin action link.
 */
final class AI_Screen {

	/** The screen's slug: admin.php?page=wpzoom-elementor-addons. */
	const PAGE = 'wpzoom-elementor-addons';

	/** Who sees the screen. */
	const CAPABILITY = 'manage_options';

	/** Source slug recorded by AI Connect when it is installed from here. */
	const SOURCE = 'wpzoom-elementor-addons';

	/** Public page about AI Connect (no UTM: public link). */
	const LEARN_MORE_URL = 'https://www.wpzoom.com/plugins/ai-connect/';

	/**
	 * The screen's hook suffix, set when the page is registered.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks the menu, the assets and the Plugins screen link.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ), 99 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . WPZOOM_EL_ADDONS_PLUGIN_BASE, array( __CLASS__, 'action_links' ) );
	}

	/**
	 * The screen's URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * Adds the screen under Elementor's menu, or under Appearance when an Elementor version has no "elementor" menu.
	 */
	public static function register_page() {
		global $admin_page_hooks, $submenu;

		$parent = ( isset( $admin_page_hooks['elementor'] ) || isset( $submenu['elementor'] ) ) ? 'elementor' : 'themes.php';

		self::$hook = (string) add_submenu_page(
			$parent,
			__( 'WPZOOM Addons', 'wpzoom-elementor-addons' ),
			__( 'WPZOOM Addons', 'wpzoom-elementor-addons' ),
			self::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Loads the screen's stylesheet on the screen only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public static function enqueue( $hook_suffix ) {
		if ( '' === self::$hook || $hook_suffix !== self::$hook ) {
			return;
		}
		wp_enqueue_style(
			'wpzoom-elementor-addons-admin-ai',
			WPZOOM_EL_ADDONS_URL . 'assets/css/admin-ai.css',
			array(),
			WPZOOM_EL_ADDONS_VER
		);
	}

	/**
	 * Adds "Manage with AI" to the plugin's own row on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public static function action_links( $links ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return $links;
		}
		$link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( self::url() ),
			esc_html__( 'Manage with AI', 'wpzoom-elementor-addons' )
		);
		return array_merge( array( 'wpzoom-ai' => $link ), (array) $links );
	}

	/**
	 * Labels for the shared AI Connect button, in this plugin's text domain.
	 *
	 * @return array
	 */
	public static function labels() {
		return array(
			'install'           => __( 'Install AI Connect', 'wpzoom-elementor-addons' ),
			'activate'          => __( 'Activate AI Connect', 'wpzoom-elementor-addons' ),
			'open'              => __( 'Connect your AI', 'wpzoom-elementor-addons' ),
			'installing'        => __( 'Installing AI Connect…', 'wpzoom-elementor-addons' ),
			'activating'        => __( 'Activating…', 'wpzoom-elementor-addons' ),
			'done'              => __( 'Done. Opening AI Connect…', 'wpzoom-elementor-addons' ),
			'failed'            => __( 'That did not work:', 'wpzoom-elementor-addons' ),
			'fallback'          => __( 'Install it from WordPress instead', 'wpzoom-elementor-addons' ),
			'error_unsupported' => __( 'WPZOOM AI Connect needs WordPress 6.9 or newer.', 'wpzoom-elementor-addons' ),
			'error_install'     => __( 'You are not allowed to install plugins on this site.', 'wpzoom-elementor-addons' ),
			'error_activate'    => __( 'You are not allowed to activate plugins on this site.', 'wpzoom-elementor-addons' ),
			'error_files'       => __( 'WordPress could not write the plugin files here.', 'wpzoom-elementor-addons' ),
		);
	}

	/**
	 * Example prompts that the abilities (this plugin's and AI Connect's) can carry out.
	 *
	 * @return string[]
	 */
	public static function prompts() {
		return array(
			__( 'Which pages on my site use the WPZOOM Posts Grid widget?', 'wpzoom-elementor-addons' ),
			__( 'Change the names, roles and photos in the Team Members widget on my About page.', 'wpzoom-elementor-addons' ),
			__( 'Show me the free page templates in the WPZOOM library for a food blog.', 'wpzoom-elementor-addons' ),
		);
	}

	/**
	 * Prints the screen.
	 */
	public static function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$has_installer = class_exists( '\WPZOOM_AI_Connect_Installer' );
		$state         = $has_installer ? \WPZOOM_AI_Connect_Installer::state() : ( function_exists( 'wp_register_ability' ) ? 'missing' : 'unsupported' );
		?>
		<div class="wrap wpzoom-elementor-addons-screen">
			<h1><?php esc_html_e( 'WPZOOM Addons', 'wpzoom-elementor-addons' ); ?></h1>

			<div class="card wpzoom-elementor-addons-ai">
				<h2><?php esc_html_e( 'Manage your Elementor pages with AI', 'wpzoom-elementor-addons' ); ?></h2>

				<?php if ( 'unsupported' === $state ) : ?>
					<p><?php esc_html_e( 'AI features need WordPress 6.9 or newer.', 'wpzoom-elementor-addons' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Connect Claude or ChatGPT to this site with the free WPZOOM AI Connect plugin and ask in plain words. It asks before it changes anything.', 'wpzoom-elementor-addons' ); ?></p>

					<p><strong><?php esc_html_e( 'Try asking:', 'wpzoom-elementor-addons' ); ?></strong></p>
					<ul class="wpzoom-elementor-addons-ai-prompts">
						<?php foreach ( self::prompts() as $prompt ) : ?>
							<li><?php echo esc_html( $prompt ); ?></li>
						<?php endforeach; ?>
					</ul>

					<?php if ( $has_installer ) : ?>
						<p class="wpzoom-elementor-addons-ai-action">
							<?php
							\WPZOOM_AI_Connect_Installer::button(
								array(
									'source' => self::SOURCE,
									'class'  => 'button button-primary',
									'labels' => self::labels(),
								)
							);
							?>
						</p>
					<?php endif; ?>
				<?php endif; ?>

				<p>
					<a href="<?php echo esc_url( self::LEARN_MORE_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more about WPZOOM AI Connect', 'wpzoom-elementor-addons' ); ?></a>
				</p>
			</div>
		</div>
		<?php
	}
}

AI_Screen::init();
