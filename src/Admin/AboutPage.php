<?php
/**
 * To-do → About: a welcome, registration and support, what the plugin can do, the free plugins
 * that work with it, and what else RB Creative Solutions makes.
 *
 * @package TodoHub
 */

declare(strict_types=1);

namespace TodoHub\Admin;

use TodoHub\App;
use TodoHub\Bootstrap;

final class AboutPage {

	public const SLUG = 'tdh-about';

	public const SITE = 'https://rbcreativesolutions.net/';

	private const GITHUB = 'https://github.com/bignall/';

	public const GUIDE = 'https://bignall.github.io/todo-hub/';

	public static function init(): void {
		// After the other pages, so it's the last in the menu.
		add_action( 'admin_menu', array( self::class, 'menu' ), 100 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'About To-do Hub', 'todo-hub' ), __( 'About', 'todo-hub' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	public static function assets( string $hook ): void {
		if ( str_ends_with( $hook, '_page_' . self::SLUG ) ) {
			wp_enqueue_style( 'tdh-about', App::url( 'assets/about.css' ), array(), App::version() );
		}
	}

	private static function settingsUrl(): string {
		return admin_url( 'admin.php?page=' . SettingsPage::SLUG );
	}

	public static function render(): void {
		?>
		<div class="wrap tdh-about">
			<header class="tdh-about__top">
				<div>
					<h1>
						<?php
						/* translators: %s: version number */
						echo esc_html( sprintf( __( 'To-do Hub %s', 'todo-hub' ), App::version() ) );
						?>
					</h1>
					<p class="tdh-about__lead"><?php esc_html_e( 'Thank you for choosing To-do Hub! I hope it keeps everything your sites need from you in one place, with what to do next at the top.', 'todo-hub' ); ?></p>
					<p class="tdh-about__actions">
						<a class="button button-primary" href="<?php echo esc_url( Menu::url() ); ?>"><?php esc_html_e( 'Open the task list', 'todo-hub' ); ?></a>
						<a class="button" href="<?php echo esc_url( self::settingsUrl() ); ?>"><?php esc_html_e( 'Open settings', 'todo-hub' ); ?></a>
						<a class="button" href="<?php echo esc_url( Setup::url() ); ?>"><?php esc_html_e( 'Setup checklist', 'todo-hub' ); ?></a>
						<?php self::link( self::GUIDE . 'getting-started.html', __( 'Read the guide', 'todo-hub' ), 'button' ); ?>
					</p>
				</div>
				<a class="tdh-about__logo" href="<?php echo esc_url( self::SITE . 'projects/todo-hub/' ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( App::url( 'assets/img/logo.svg' ) ); ?>" alt="<?php esc_attr_e( 'To-do Hub website (opens in a new tab)', 'todo-hub' ); ?>" width="120" height="120" /></a>
			</header>
			<hr class="wp-header-end" />

			<?php
			// Always here, even for someone who hid the box on the other screens.
			echo App::support()->render( App::plugin() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render().

			self::features();
			self::cards( __( 'Works well with', 'todo-hub' ), self::companions(), __( 'More plugins', 'todo-hub' ) );
			self::howToInstall();
			self::cards( __( 'More from RB Creative Solutions', 'todo-hub' ), self::more(), __( 'More projects', 'todo-hub' ) );
			self::madeBy();
			?>
		</div>
		<?php
	}

	/** The big panel: parts of the plugin that are easy to miss, each with its guide. */
	private static function features(): void {
		$features = array(
			array( __( 'A list that sorts itself', 'todo-hub' ), __( 'Overdue tasks come first, then today\'s, then the rest by priority. Tasks move up as their due date gets close.', 'todo-hub' ), 'tasks', 'how-the-list-is-sorted' ),
			array( __( 'Tasks that repeat', 'todo-hub' ), __( 'Daily, weekly, monthly, yearly or anything in between. Tick one off and the next is added, never already overdue.', 'todo-hub' ), 'tasks', 'repeating-tasks' ),
			array( __( 'Tasks from your plugins', 'todo-hub' ), __( 'Plugins add a task when something needs you, and tick it off themselves once it\'s sorted.', 'todo-hub' ), 'works-with' ),
			array( __( 'All your sites, one list', 'todo-hub' ), __( 'One site keeps the list, and your other sites send it their tasks. Each task says where it came from.', 'todo-hub' ), 'all-your-sites' ),
			array( __( 'On your Google Calendar', 'todo-hub' ), __( 'Tasks with a due date go on their own calendar in your Google account, and are ticked off there when they\'re done.', 'todo-hub' ), 'google-calendar' ),
			array( __( 'Open to other tools', 'todo-hub' ), __( 'Scripts and apps can add tasks through the REST API, and your own plugins with a line of PHP.', 'todo-hub' ), 'developers' ),
		);
		?>
		<section class="tdh-about__panel" aria-labelledby="tdh-about-features">
			<p class="tdh-about__tag"><?php esc_html_e( 'All included, all free', 'todo-hub' ); ?></p>
			<h2 id="tdh-about-features"><?php esc_html_e( 'Get more from your to-do list', 'todo-hub' ); ?></h2>
			<p class="tdh-about__intro"><?php esc_html_e( 'Use it as a simple list on one site, or bring in tasks from all of them. Turn on what suits you and leave the rest.', 'todo-hub' ); ?></p>
			<p>
				<a class="tdh-about__button" href="<?php echo esc_url( self::settingsUrl() ); ?>"><?php esc_html_e( 'Choose what to turn on', 'todo-hub' ); ?></a>
				<?php self::link( self::GUIDE, __( 'All the guides', 'todo-hub' ), 'tdh-about__plain' ); ?>
			</p>
			<ul class="tdh-about__features">
				<?php foreach ( $features as $feature ) : ?>
					<?php
					list( $title, $text, $guide ) = $feature;
					$anchor                       = isset( $feature[3] ) ? '#' . $feature[3] : '';
					?>
					<li>
						<h3><?php echo esc_html( $title ); ?></h3>
						<p><?php echo esc_html( $text ); ?></p>
						<p class="tdh-about__more"><?php self::link( self::GUIDE . $guide . '.html' . $anchor, __( 'How it works', 'todo-hub' ), '', $title ); ?></p>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	/** @return list<array{name: string, about: string, url: string, repo: string}> Plugins that add tasks to the list. */
	public static function companions(): array {
		return array(
			array(
				'name'  => __( 'Pulse Question', 'todo-hub' ),
				'about' => __( 'A new question on your site every day. It adds a task when questions run low, when something is waiting for your approval, or when an email or social post fails.', 'todo-hub' ),
				'url'   => self::SITE . 'pulse-question/',
				'repo'  => 'pulse-question',
			),
			array(
				'name'  => __( 'Recommendation Shelf', 'todo-hub' ),
				'about' => __( 'A home for the things you recommend. It adds a task when an item\'s store links don\'t show, and when items are waiting for your approval.', 'todo-hub' ),
				'url'   => self::SITE . 'bignall-recommendation-shelf/',
				'repo'  => 'bignall-recommendation-shelf',
			),
			array(
				'name'  => __( 'Ad Network', 'todo-hub' ),
				'about' => __( 'Runs your own ads on your site. It adds a task when an ad won\'t show or no longer pays, and when an ad slot is empty.', 'todo-hub' ),
				'url'   => self::SITE . 'projects/ad-network/',
				'repo'  => 'ad-network',
			),
		);
	}

	/** @return list<array{name: string, about: string, url: string, kind?: string, button?: string, repo?: string}> Things that don't need this plugin. */
	private static function more(): array {
		$course = __( 'Free email course', 'todo-hub' );
		return array(
			array(
				'name'   => __( 'The Honest Affiliate', 'todo-hub' ),
				'about'  => __( 'Ten days on affiliate marketing built on trust: choosing programs that fit your readers, disclosing clearly and writing honest reviews.', 'todo-hub' ),
				'url'    => self::SITE . 'honest-affiliate/',
				'kind'   => $course,
				'button' => __( 'Start the course', 'todo-hub' ),
			),
			array(
				'name'   => __( 'The Welcome List', 'todo-hub' ),
				'about'  => __( 'Ten days to an email list people are glad to be on, from your first form to a welcome sequence and selling without being pushy.', 'todo-hub' ),
				'url'    => self::SITE . 'welcome-list/',
				'kind'   => $course,
				'button' => __( 'Start the course', 'todo-hub' ),
			),
			array(
				'name'   => __( 'Find Your Power Niche', 'todo-hub' ),
				'about'  => __( 'Seven days to narrow a big market down to a corner you can own, and test it in two weeks.', 'todo-hub' ),
				'url'    => self::SITE . 'power-niches/',
				'kind'   => $course,
				'button' => __( 'Start the course', 'todo-hub' ),
			),
			array(
				'name'   => __( '$5 A Day', 'todo-hub' ),
				'about'  => __( 'Seven days on building one small online project that earns a little each day, then repeating what works.', 'todo-hub' ),
				'url'    => self::SITE . 'five-dollars-a-day/',
				'kind'   => $course,
				'button' => __( 'Start the course', 'todo-hub' ),
			),
			array(
				'name'   => __( 'Websites and custom software', 'todo-hub' ),
				'about'  => __( 'Need more than a plugin? I design and build simple, fast websites and custom tools for small businesses.', 'todo-hub' ),
				'url'    => self::SITE,
				'kind'   => __( 'Services', 'todo-hub' ),
				'button' => __( 'See services', 'todo-hub' ),
			),
		);
	}

	/**
	 * Where a plugin stands on this site.
	 *
	 * @param string $main Its main file's name, such as "todo-hub.php", whatever its folder is called.
	 * @return array{status: string, file: string} "active", "inactive" or "missing", and its plugin file.
	 */
	public static function pluginState( string $main ): array {
		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( basename( $file ) === $main ) {
				return array(
					'status' => is_plugin_active( $file ) ? 'active' : 'inactive',
					'file'   => $file,
				);
			}
		}
		return array(
			'status' => 'missing',
			'file'   => '',
		);
	}

	/** Its newest release on GitHub, with the zip to download. */
	public static function releaseUrl( string $repo ): string {
		return self::GITHUB . $repo . '/releases/latest';
	}

	/** How to install a downloaded plugin. WordPress can't fetch these itself: they're on GitHub. */
	public static function howToInstall(): void {
		if ( ! current_user_can( 'upload_plugins' ) ) {
			return;
		}
		printf(
			'<p class="tdh-about__how">%s</p>',
			sprintf(
				/* translators: %s: link to the Upload Plugin screen */
				esc_html__( 'To install a plugin you’ve downloaded, choose its zip file under %s.', 'todo-hub' ),
				'<a href="' . esc_url( admin_url( 'plugin-install.php?tab=upload' ) ) . '">' . esc_html__( 'Plugins → Add Plugin → Upload Plugin', 'todo-hub' ) . '</a>'
			)
		);
	}

	/** "Activate" for an installed plugin, or "" when this user can't. */
	public static function activateButton( string $file, string $name, string $css_class ): string {
		if ( ! current_user_can( 'activate_plugin', $file ) ) {
			return '';
		}
		return sprintf(
			'<a class="%1$s" href="%2$s">%3$s<span class="screen-reader-text"> %4$s</span></a>',
			esc_attr( $css_class ),
			esc_url( wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ) ),
			esc_html__( 'Activate', 'todo-hub' ),
			esc_html( $name )
		);
	}

	/**
	 * @param list<array{name: string, about: string, url: string, kind?: string, button?: string, repo?: string}> $cards Cards. A plugin's has its GitHub repo; others have what they are and the button's text.
	 * @param string $more Text of the link to all projects, after the cards.
	 */
	private static function cards( string $title, array $cards, string $more ): void {
		$labels = array(
			'active'   => __( 'Active', 'todo-hub' ),
			'inactive' => __( 'Installed, not active', 'todo-hub' ),
			'missing'  => __( 'Not installed', 'todo-hub' ),
		);
		?>
		<section class="tdh-about__section">
			<h2><?php echo esc_html( $title ); ?></h2>
			<ul class="tdh-about__cards">
				<?php
				foreach ( $cards as $card ) :
					$state = isset( $card['repo'] ) ? self::pluginState( $card['repo'] . '.php' ) : null;
					?>
					<li>
						<div class="tdh-about__body">
							<h3><?php echo esc_html( $card['name'] ); ?></h3>
							<p><?php echo esc_html( $card['about'] ); ?></p>
							<?php if ( null !== $state ) : ?>
								<p><?php self::link( $card['url'], __( 'Learn more', 'todo-hub' ), '', $card['name'] ); ?></p>
							<?php endif; ?>
						</div>
						<div class="tdh-about__foot">
							<?php if ( null === $state ) : ?>
								<span><?php echo esc_html( $card['kind'] ?? '' ); ?></span>
								<?php self::link( $card['url'], $card['button'] ?? '', 'button button-primary', $card['name'] ); ?>
							<?php else : ?>
								<span><strong><?php esc_html_e( 'Status:', 'todo-hub' ); ?></strong> <span class="tdh-about__status tdh-about__status--<?php echo esc_attr( $state['status'] ); ?>"><?php echo esc_html( $labels[ $state['status'] ] ); ?></span></span>
								<?php
								if ( 'missing' === $state['status'] ) {
									self::link( self::releaseUrl( $card['repo'] ), __( 'Download plugin', 'todo-hub' ), 'button button-primary', $card['name'] );
								} elseif ( 'inactive' === $state['status'] ) {
									echo self::activateButton( $state['file'], $card['name'], 'button button-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in activateButton().
								}
								?>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="tdh-about__all"><?php self::link( self::SITE . 'projects/', $more ); ?></p>
		</section>
		<?php
	}

	/** "Made with ♥", and the support, guide and plugins links. */
	public static function madeBy(): void {
		?>
		<footer class="tdh-about__made">
			<p class="tdh-about__love">
				<?php
				printf(
					/* translators: 1: a heart, 2: RB Creative Solutions */
					esc_html__( 'Made with %1$s by %2$s', 'todo-hub' ),
					'<span class="tdh-about__heart" aria-hidden="true">♥</span><span class="screen-reader-text">' . esc_html__( 'love', 'todo-hub' ) . '</span>',
					self::anchor( self::SITE, 'RB Creative Solutions' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in anchor().
				);
				?>
			</p>
			<ul>
				<li><a href="<?php echo esc_url( HelpPage::url() ); ?>"><?php esc_html_e( 'Help', 'todo-hub' ); ?></a></li>
				<li><?php self::link( Bootstrap::SUPPORT_URL, __( 'Support development', 'todo-hub' ) ); ?></li>
				<li><?php self::link( self::GUIDE, __( 'Guides', 'todo-hub' ) ); ?></li>
				<li><?php self::link( self::SITE . 'projects/', __( 'Free plugins', 'todo-hub' ) ); ?></li>
			</ul>
		</footer>
		<?php
	}

	/** Print a link that opens in a new tab. $about says what it's about, for screen readers. */
	private static function link( string $url, string $text, string $css_class = '', string $about = '' ): void {
		echo self::anchor( $url, $text, $css_class, $about ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in anchor().
	}

	/** A link that opens in a new tab. */
	public static function anchor( string $url, string $text, string $css_class = '', string $about = '' ): string {
		return sprintf(
			'<a href="%1$s"%2$s target="_blank" rel="noopener">%3$s<span class="screen-reader-text"> %4$s</span></a>',
			esc_url( $url ),
			'' !== $css_class ? ' class="' . esc_attr( $css_class ) . '"' : '',
			esc_html( $text ),
			esc_html( trim( $about . ' ' . __( '(opens in a new tab)', 'todo-hub' ) ) )
		);
	}
}
