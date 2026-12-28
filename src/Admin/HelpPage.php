<?php
/**
 * To-do → Help: answers to common questions, with links to the settings that fix them, and
 * what to include when asking for help.
 *
 * @package TodoHub
 */

declare(strict_types=1);

namespace TodoHub\Admin;

use TodoHub\App;
use TodoHub\Google\Client as Google;
use TodoHub\Settings;

final class HelpPage {

	public const SLUG = 'tdh-help';

	private const ISSUES = 'https://github.com/bignall/todo-hub/issues';

	/** What an answer may contain. */
	private const HTML = array(
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'span'   => array( 'class' => true ),
		'strong' => array(),
		'code'   => array(),
	);

	public static function init(): void {
		// Just before About, which is the last in the menu.
		add_action( 'admin_menu', array( self::class, 'menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function url(): string {
		return self::page( self::SLUG );
	}

	/** One of our pages in the To-do menu. */
	private static function page( string $slug ): string {
		return admin_url( 'admin.php?page=' . $slug );
	}

	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'To-do Hub Help', 'todo-hub' ), __( 'Help', 'todo-hub' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	public static function assets( string $hook ): void {
		if ( ! str_ends_with( $hook, '_page_' . self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'tdh-help', App::url( 'assets/help.css' ), array(), App::version() );
		wp_enqueue_script( 'tdh-help', App::url( 'assets/help.js' ), array(), App::version(), true );
		wp_localize_script(
			'tdh-help',
			'tdhHelp',
			array(
				'copied' => __( 'Copied.', 'todo-hub' ),
				'manual' => __( 'Selected. Press Ctrl+C (or ⌘C on a Mac) to copy.', 'todo-hub' ),
			)
		);
	}

	public static function render(): void {
		?>
		<div class="wrap tdh-help">
			<h1><?php esc_html_e( 'To-do Hub Help', 'todo-hub' ); ?></h1>
			<hr class="wp-header-end" />
			<p class="tdh-help__lead">
				<?php
				echo wp_kses(
					sprintf(
						/* translators: 1: link to the guides, 2: link to the "Still stuck?" section */
						__( 'Click a question to see the answer. For step-by-step instructions, %1$s. If your question isn’t here, see %2$s', 'todo-hub' ),
						AboutPage::anchor( AboutPage::GUIDE, __( 'read the guides', 'todo-hub' ) ),
						'<a href="#tdh-help-stuck">' . esc_html__( 'Still stuck?', 'todo-hub' ) . '</a>'
					),
					self::HTML
				);
				?>
			</p>
			<div class="tdh-help__groups">
				<?php foreach ( self::groups() as $title => $questions ) : ?>
					<section class="tdh-help__group">
						<h2><?php echo esc_html( $title ); ?></h2>
						<?php foreach ( $questions as $question => $paragraphs ) : ?>
							<details>
								<summary><?php echo esc_html( $question ); ?></summary>
								<div class="tdh-help__answer">
									<?php foreach ( $paragraphs as $paragraph ) : ?>
										<p><?php echo wp_kses( $paragraph, self::HTML ); ?></p>
									<?php endforeach; ?>
								</div>
							</details>
						<?php endforeach; ?>
					</section>
				<?php endforeach; ?>
			</div>
			<?php self::stuck(); ?>
		</div>
		<?php
	}

	/** @return array<string, array<string, list<string>>> Section title => question => the answer's paragraphs, as HTML. */
	private static function groups(): array {
		return array(
			__( 'Using the list', 'todo-hub' ) => array(
				__( 'What should I do first?', 'todo-hub' ) => array(
					/* translators: %s: link to "Setup Checklist" */
					sprintf( __( 'Follow the %s. It ticks off each step as you finish it.', 'todo-hub' ), self::to( Setup::url(), __( 'Setup Checklist', 'todo-hub' ) ) ),
				),
				__( 'How does the list decide what comes first?', 'todo-hub' ) => array(
					__( 'Overdue tasks are at the top, then tasks due today, then the rest by priority. Tasks move up as their due date gets close.', 'todo-hub' ),
					/* translators: 1: link to "Settings → Task list", 2: link to "See exactly how it’s sorted" */
					sprintf( __( 'You can change how soon that happens under %1$s. %2$s.', 'todo-hub' ), self::settings( 'tdh-list', __( 'Settings → Task list', 'todo-hub' ) ), self::guide( 'tasks.html#how-the-list-is-sorted', __( 'See exactly how it’s sorted', 'todo-hub' ) ) ),
				),
				__( 'How do I make a task repeat?', 'todo-hub' ) => array(
					__( 'Choose how often when you add it. For something like every 10 days, open the task and set it there.', 'todo-hub' ),
					__( 'When you tick it off, the next one is added with a new date. To stop it, open the task and set it not to repeat, or move it to the Trash.', 'todo-hub' ),
				),
				__( 'I ticked something off by mistake. How do I get it back?', 'todo-hub' ) => array(
					/* translators: %s: link to "Task List → Done" */
					sprintf( __( 'Click <strong>Undo</strong> right after, or find it under %s and click its tick.', 'todo-hub' ), self::to( Menu::url( array( 'view' => 'done' ) ), __( 'Task List → Done', 'todo-hub' ) ) ),
				),
				__( 'Why is a task due at the wrong time?', 'todo-hub' ) => array(
					/* translators: %s: link to "Settings → General" */
					sprintf( __( 'Dates and times use your site’s time zone. Check it in WordPress’s own %s.', 'todo-hub' ), self::to( admin_url( 'options-general.php' ), __( 'Settings → General', 'todo-hub' ) ) ),
				),
			),
			__( 'Tasks from plugins', 'todo-hub' ) => array(
				__( 'Which plugins add tasks?', 'todo-hub' ) => array(
					/* translators: %s: link to "See what each one adds" */
					sprintf( __( 'Pulse Question, Recommendation Shelf and Ad Network do, when something needs you. %s.', 'todo-hub' ), self::guide( 'works-with.html', __( 'See what each one adds', 'todo-hub' ) ) ),
					__( 'Each of their tasks says which plugin it’s from, and you can show only those with the filter above the list.', 'todo-hub' ),
				),
				__( 'How do I stop a plugin adding tasks?', 'todo-hub' ) => array(
					__( 'Turn it off in that plugin’s own settings, under <strong>To-do list</strong>.', 'todo-hub' ),
				),
				__( 'I ticked off a plugin’s task and it came back. Why?', 'todo-hub' ) => array(
					__( 'The plugin checked again and the problem was still there. Once it’s fixed, the plugin ticks the task off for you.', 'todo-hub' ),
				),
				__( 'Can my own plugin or script add tasks?', 'todo-hub' ) => array(
					/* translators: %s: link to "See how" */
					sprintf( __( 'Yes, with a line of PHP or through the REST API. %s.', 'todo-hub' ), self::guide( 'developers.html', __( 'See how', 'todo-hub' ) ) ),
				),
			),
			__( 'Several sites, one list', 'todo-hub' ) => array(
				__( 'How do I send another site’s tasks here?', 'todo-hub' ) => array(
					/* translators: 1: link to "Settings → This site", 2: link to "Follow the steps" */
					sprintf( __( 'Install To-do Hub on that site too, choose <strong>Connector</strong> there under %1$s, and give it a login for the site that keeps the list. %2$s.', 'todo-hub' ), self::settings( 'tdh-role', __( 'Settings → This site', 'todo-hub' ) ), self::guide( 'all-your-sites.html#setting-up', __( 'Follow the steps', 'todo-hub' ) ) ),
				),
				__( 'Why can’t I find Application Passwords in the user’s profile?', 'todo-hub' ) => array(
					__( 'WordPress only offers them on a site that uses https. Some security plugins also turn them off, so check the settings of yours.', 'todo-hub' ),
				),
				__( 'Why does it say it can’t reach the hub?', 'todo-hub' ) => array(
					__( 'Check that the address is the hub’s, with https, and that you used the application password, not the user’s normal password. The message after “Can’t reach the hub” says what the hub answered.', 'todo-hub' ),
					__( 'If those are right, a firewall or security plugin on the hub may be blocking the other site.', 'todo-hub' ),
				),
				__( 'Why isn’t a site’s task on the hub yet?', 'todo-hub' ) => array(
					__( 'If the hub couldn’t be reached, the change waits on the other site and is sent again every five minutes, for about two days. Open <strong>To-do</strong> on that site to see what’s waiting, and click <strong>Send now</strong>.', 'todo-hub' ),
				),
				__( 'I chose Connector and my tasks are gone. Where are they?', 'todo-hub' ) => array(
					/* translators: %s: link to "Settings → This site" */
					sprintf( __( 'They’re still on this site, but a connector shows only what it has sent to the hub. Choose <strong>Hub</strong> again under %s to see them.', 'todo-hub' ), self::settings( 'tdh-role', __( 'Settings → This site', 'todo-hub' ) ) ),
				),
			),
			__( 'Google Calendar', 'todo-hub' ) => array(
				__( 'Which tasks go on my calendar?', 'todo-hub' ) => array(
					__( 'Every task with a due date. Those with a time are at that time, and the others are all-day events. Tasks without a date have no event.', 'todo-hub' ),
				),
				__( 'Why did Google disconnect after a week?', 'todo-hub' ) => array(
					/* translators: %s: link to "Settings → Google Calendar" */
					sprintf( __( 'Your Google Cloud app is still set to “Testing”. Change its publishing status to <strong>In production</strong>, then connect again under %s.', 'todo-hub' ), self::settings( 'tdh-google', __( 'Settings → Google Calendar', 'todo-hub' ) ) ),
				),
				__( 'I moved an event in Google Calendar. Why didn’t the task change?', 'todo-hub' ) => array(
					__( 'It works one way only: the calendar follows the list. Change the date on the task, and the event moves.', 'todo-hub' ),
				),
				__( 'Can To-do Hub see my other calendars?', 'todo-hub' ) => array(
					__( 'No. Google only lets it use the “To-do” calendar it made.', 'todo-hub' ),
				),
			),
			__( 'Privacy, updating and removing', 'todo-hub' ) => array(
				__( 'Can visitors see my tasks?', 'todo-hub' ) => array(
					__( 'No. They’re only in the WordPress admin area, for administrators and users with the To-do Connector role.', 'todo-hub' ),
					/* translators: %s: link to "Settings → Private site" */
					sprintf( __( 'If the site does nothing but hold your list, you can also send every visitor to the login page with %s.', 'todo-hub' ), self::settings( 'tdh-private', __( 'Settings → Private site', 'todo-hub' ) ) ),
				),
				__( 'Can I share the list with someone who isn’t an administrator?', 'todo-hub' ) => array(
					__( 'Yes. Give them a user account with the <strong>To-do Connector</strong> role. They can see and change every task, and nothing else on the site.', 'todo-hub' ),
				),
				__( 'Will I lose my tasks if I deactivate or delete the plugin?', 'todo-hub' ) => array(
					/* translators: %s: link to "Settings → When deleting the plugin" */
					sprintf( __( 'No. They come back when you install it again. They’re only deleted if you delete the plugin after ticking <strong>Also delete all tasks, categories and settings</strong> under %s.', 'todo-hub' ), self::settings( 'tdh-remove', __( 'Settings → When deleting the plugin', 'todo-hub' ) ) ),
				),
			),
		);
	}

	/** Where to ask, and the details to include. */
	private static function stuck(): void {
		?>
		<section class="tdh-help__stuck" id="tdh-help-stuck" aria-labelledby="tdh-help-stuck-title">
			<div>
				<h2 id="tdh-help-stuck-title"><?php esc_html_e( 'Still stuck?', 'todo-hub' ); ?></h2>
				<p><?php esc_html_e( 'Ask on the plugin’s GitHub page (you need a free GitHub account). Click New issue, say what you expected, what happened instead, and which page it’s on, and include these details about your site.', 'todo-hub' ); ?></p>
				<p><?php esc_html_e( 'Everyone can read what’s posted there, so don’t include passwords, API keys or anything private.', 'todo-hub' ); ?></p>
				<p><?php echo wp_kses_post( AboutPage::anchor( self::ISSUES, __( 'Ask on GitHub', 'todo-hub' ), 'button button-primary' ) ); ?></p>
			</div>
			<div>
				<label for="tdh-help-details"><?php esc_html_e( 'Details to include', 'todo-hub' ); ?></label>
				<textarea id="tdh-help-details" rows="8" readonly><?php echo esc_textarea( self::details() ); ?></textarea>
				<p><button type="button" class="button" id="tdh-help-copy"><?php esc_html_e( 'Copy details', 'todo-hub' ); ?></button> <span id="tdh-help-copied" role="status"></span></p>
			</div>
		</section>
		<?php
	}

	/** Versions, the theme and how it's set up. In English, for GitHub, and without the site's address. */
	private static function details(): string {
		$theme = wp_get_theme();
		$lines = array(
			'To-do Hub: ' . App::version(),
			'WordPress: ' . get_bloginfo( 'version' ),
			'PHP: ' . PHP_VERSION,
			'Theme: ' . $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			'Role: ' . ( Settings::isConnector() ? 'Connector' : 'Hub' ),
			'https: ' . ( str_starts_with( home_url(), 'https://' ) ? 'yes' : 'no' ),
			'Scheduled tasks: ' . ( Setup::hasServerCron() ? 'server cron job' : ( Setup::cronDisabled() ? 'WP-Cron off, and not running' : 'WP-Cron' ) ),
			'Google Calendar: ' . ( Google::isConnected() ? 'connected' : 'not connected' ),
		);
		// Plugins it works with. Matched by main file, whatever their folder is called.
		$others = array( 'pulse-question.php', 'bignall-recommendation-shelf.php', 'ad-network.php' );
		foreach ( get_plugins() as $file => $plugin ) {
			if ( in_array( basename( $file ), $others, true ) && is_plugin_active( $file ) ) {
				$lines[] = $plugin['Name'] . ': ' . $plugin['Version'];
			}
		}
		return implode( "\n", $lines );
	}

	/** A link to another admin screen. */
	private static function to( string $url, string $text ): string {
		return '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	}

	/** A link to a section of Settings. */
	private static function settings( string $section, string $text ): string {
		return self::to( self::page( SettingsPage::SLUG ) . '#' . $section, $text );
	}

	/** A link to one of the guides. */
	private static function guide( string $page, string $text ): string {
		return AboutPage::anchor( AboutPage::GUIDE . $page, $text );
	}
}
