<?php
/**
 * To-do → Settings.
 *
 * @package TodoHub
 */

declare(strict_types=1);

namespace TodoHub\Admin;

use TodoHub\App;
use TodoHub\Settings;
use TodoHub\Tasks;
use TodoHub\Vendor\Bignall\WPFoundation\Admin\Tabs;

final class SettingsPage {

	public const SLUG = 'tdh-settings';

	public static function init(): void {
		// Settings are registered in Settings::init().
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function assets( string $hook ): void {
		if ( str_ends_with( $hook, '_page_' . self::SLUG ) ) {
			wp_enqueue_script( 'tdh-settings', App::url( 'assets/settings.js' ), array( Tabs::enqueue() ), App::version(), true );
		}
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change these settings.', 'todo-hub' ) );
		}
		$tabs = ( new Tabs( 'tdh-settings-tabs', __( 'Settings sections', 'todo-hub' ) ) )
			->tab( 'tdh-tab-site', __( 'This site', 'todo-hub' ), array( self::class, 'renderSite' ) );
		if ( ! Settings::isConnector() ) {
			$tabs->tab( 'tdh-tab-google', __( 'Google Calendar', 'todo-hub' ), array( GooglePage::class, 'render' ) );
		}
		$tabs->tab( 'tdh-tab-list', __( 'Task list', 'todo-hub' ), array( self::class, 'renderList' ) )
			->tab( 'tdh-tab-uninstall', __( 'Uninstall', 'todo-hub' ), array( self::class, 'renderUninstall' ), attention: self::decidesUninstall() && (bool) Settings::get( 'remove_data' ) )
			->footer( static fn () => submit_button() )
			->warnOnLeave();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'To-do Settings', 'todo-hub' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php" id="tdh-settings-form">
				<?php settings_fields( 'tdh_settings' ); ?>
				<?php $tabs->render(); ?>
			</form>
			<?php self::uninstallWarning(); ?>
		</div>
		<?php
	}

	/** Hub or connector, the connection to the hub, and who can visit the site. */
	public static function renderSite(): void {
		$name = Settings::OPTION;
		?>
				<h2 id="tdh-role"><?php esc_html_e( 'This site', 'todo-hub' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Role', 'todo-hub' ); ?></th>
						<td>
							<fieldset>
								<label>
									<input type="radio" name="<?php echo esc_attr( $name ); ?>[mode]" value="hub" <?php checked( ! Settings::isConnector() ); ?> />
									<strong><?php esc_html_e( 'Hub', 'todo-hub' ); ?></strong> &mdash; <?php esc_html_e( 'keep the to-do list on this site.', 'todo-hub' ); ?>
								</label><br />
								<label>
									<input type="radio" name="<?php echo esc_attr( $name ); ?>[mode]" value="connector" <?php checked( Settings::isConnector() ); ?> />
									<strong><?php esc_html_e( 'Connector', 'todo-hub' ); ?></strong> &mdash; <?php esc_html_e( 'send this site\'s tasks to a hub on another site.', 'todo-hub' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>
				</table>

				<?php if ( Settings::isConnector() ) : ?>
					<h2 id="tdh-hub"><?php esc_html_e( 'Hub connection', 'todo-hub' ); ?></h2>
					<?php ConnectorPage::status( true ); ?>
					<p class="description">
						<?php esc_html_e( 'On the hub site: add a user with the "To-do Connector" role, then in that user\'s profile create an application password named after this site. Enter them here. The hub must use https.', 'todo-hub' ); ?>
					</p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="tdh-hub-url"><?php esc_html_e( 'Hub address', 'todo-hub' ); ?></label></th>
							<td><input id="tdh-hub-url" type="url" class="regular-text" placeholder="https://todo.example.com" name="<?php echo esc_attr( $name ); ?>[hub_url]" value="<?php echo esc_attr( (string) Settings::get( 'hub_url' ) ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="tdh-hub-user"><?php esc_html_e( 'User name on the hub', 'todo-hub' ); ?></label></th>
							<td><input id="tdh-hub-user" type="text" class="regular-text" autocomplete="off" name="<?php echo esc_attr( $name ); ?>[hub_user]" value="<?php echo esc_attr( (string) Settings::get( 'hub_user' ) ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="tdh-hub-password"><?php esc_html_e( 'Application password', 'todo-hub' ); ?></label></th>
							<td>
								<input id="tdh-hub-password" type="password" class="regular-text" autocomplete="new-password" name="<?php echo esc_attr( $name ); ?>[hub_password]" value="" placeholder="<?php echo esc_attr( '' !== (string) Settings::get( 'hub_password' ) ? __( 'Saved. Leave blank to keep it.', 'todo-hub' ) : 'xxxx xxxx xxxx xxxx xxxx xxxx' ); ?>" />
							</td>
						</tr>
					</table>
				<?php else : ?>
					<p class="description">
						<?php
						/* translators: %s: REST API address. */
						echo esc_html( sprintf( __( 'Other sites connect to this hub at %s.', 'todo-hub' ), home_url() ) );
						?>
					</p>
				<?php endif; ?>

				<table class="form-table" role="presentation">
					<tr id="tdh-private">
						<th scope="row"><?php esc_html_e( 'Private site', 'todo-hub' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[private_site]" value="1" <?php checked( (bool) Settings::get( 'private_site' ) ); ?> />
								<?php esc_html_e( 'Send visitors who aren\'t logged in to the login page', 'todo-hub' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'For a site that exists only to hold your to-do list. Don\'t turn this on for a public site.', 'todo-hub' ); ?></p>
						</td>
					</tr>
				</table>
		<?php
	}

	public static function renderList(): void {
		$name = Settings::OPTION;
		?>
				<h2 id="tdh-list"><?php esc_html_e( 'Task list', 'todo-hub' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Moving up the list', 'todo-hub' ); ?></th>
						<td>
							<p>
								<label>
									<?php esc_html_e( 'Tasks due within', 'todo-hub' ); ?>
									<input type="number" min="1" max="30" class="small-text" name="<?php echo esc_attr( $name ); ?>[soon_days]" value="<?php echo esc_attr( (string) Settings::get( 'soon_days' ) ); ?>" />
									<?php esc_html_e( 'days count as two priority levels higher.', 'todo-hub' ); ?>
								</label>
							</p>
							<p>
								<label>
									<?php esc_html_e( 'Tasks due within', 'todo-hub' ); ?>
									<input type="number" min="1" max="90" class="small-text" name="<?php echo esc_attr( $name ); ?>[week_days]" value="<?php echo esc_attr( (string) Settings::get( 'week_days' ) ); ?>" />
									<?php esc_html_e( 'days count as one priority level higher.', 'todo-hub' ); ?>
								</label>
							</p>
							<p class="description"><?php esc_html_e( 'Overdue tasks and tasks due today always come first. So with the defaults, a low-priority task due in 3 days sits alongside high-priority tasks with no due date.', 'todo-hub' ); ?></p>
						</td>
					</tr>
				</table>
		<?php
	}

	/** What deleting the plugin deletes. */
	public static function renderUninstall(): void {
		$name = Settings::OPTION;
		?>
				<h2 id="tdh-uninstall"><?php esc_html_e( 'Uninstall', 'todo-hub' ); ?></h2>
				<?php if ( ! self::decidesUninstall() ) : ?>
					<p><?php esc_html_e( 'On a network, this is set on the main site. If its box is ticked, deleting the plugin deletes the data of every site in the network, this one included.', 'todo-hub' ); ?></p>
				<?php else : ?>
					<table class="form-table" role="presentation">
						<tr id="tdh-remove">
							<th scope="row"><?php esc_html_e( 'When deleting the plugin', 'todo-hub' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[remove_data]" value="1" <?php checked( (bool) Settings::get( 'remove_data' ) ); ?> />
									<?php esc_html_e( 'Also delete all tasks, categories and settings', 'todo-hub' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Turning the plugin off always keeps everything. Deleting it does too, unless you tick this box.', 'todo-hub' ); ?></p>
							</td>
						</tr>
					</table>
				<?php endif; ?>
		<?php
	}

	/** Whether this site's box decides: on a network, deleting the plugin follows the main site's. */
	private static function decidesUninstall(): bool {
		return ! is_multisite() || is_main_site();
	}

	/** Asked by settings.js before saving with the uninstall box ticked. */
	private static function uninstallWarning(): void {
		if ( ! self::decidesUninstall() ) {
			return;
		}
		$count = array_sum( array_map( 'intval', array_diff_key( (array) wp_count_posts( Tasks::POST_TYPE ), array( 'auto-draft' => 0 ) ) ) );
		?>
		<dialog class="tdh-warning" aria-labelledby="tdh-warning-title" data-form="tdh-settings-form" data-field="<?php echo esc_attr( Settings::OPTION . '[remove_data]' ); ?>" data-tabs="tdh-settings-tabs" data-tab="tdh-tab-uninstall" data-mark="<?php esc_attr_e( 'Deleting the plugin will delete your tasks', 'todo-hub' ); ?>">
			<h2 id="tdh-warning-title"><?php esc_html_e( 'Are you sure you want your tasks deleted?', 'todo-hub' ); ?></h2>
			<p><?php esc_html_e( 'You ticked “Also delete all tasks, categories and settings”. If you save this and later delete To-do Hub, you’ll lose:', 'todo-hub' ); ?></p>
			<ul>
				<?php if ( $count ) : ?>
					<li>
						<?php
						/* translators: %s: number */
						echo esc_html( sprintf( _n( '%s task on this site, done or not, with its categories', 'All %s tasks on this site, done or not, with their categories', $count, 'todo-hub' ), number_format_i18n( $count ) ) );
						?>
					</li>
				<?php endif; ?>
				<li><?php esc_html_e( 'Your settings, including the connections to other sites and to Google Calendar', 'todo-hub' ); ?></li>
			</ul>
			<?php if ( is_multisite() ) : ?>
				<p><strong><?php esc_html_e( 'This site is the main site of a network, so this goes for every site in the network that uses the plugin, not just this one.', 'todo-hub' ); ?></strong></p>
			<?php endif; ?>
			<p><strong><?php esc_html_e( 'This can’t be undone.', 'todo-hub' ); ?></strong></p>
			<p><?php esc_html_e( 'Nothing is deleted today, and turning the plugin off never deletes anything. Events already on your Google calendar, and tasks already sent to a hub on another site, stay there.', 'todo-hub' ); ?></p>
			<p class="tdh-warning__buttons">
				<button type="button" class="button button-primary" data-answer="keep" autofocus><?php esc_html_e( 'Keep my data', 'todo-hub' ); ?></button>
				<button type="button" class="button tdh-warning__delete" data-answer="delete"><?php esc_html_e( 'Yes, delete it all with the plugin', 'todo-hub' ); ?></button>
				<button type="button" class="button-link" data-answer="back"><?php esc_html_e( 'Go back', 'todo-hub' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( '“Keep my data” unticks the box and saves your other changes. “Go back” saves nothing.', 'todo-hub' ); ?></p>
		</dialog>
		<?php
	}
}
