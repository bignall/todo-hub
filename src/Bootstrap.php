<?php
/**
 * Plugin definition: lifecycle handled by WP Foundation.
 *
 * @package TodoHub
 */

declare(strict_types=1);

namespace TodoHub;

use TodoHub\Vendor\Bignall\WPFoundation\Plugin;
use TodoHub\Vendor\Bignall\WPFoundation\Support\Handlers\RemoteRegistrationHandler;
use TodoHub\Vendor\Bignall\WPFoundation\Support\Support;

final class Bootstrap {

	public const PREFIX = 'tdh';

	public const SUPPORT_URL  = 'https://rbcreativesolutions.net/support/';
	public const PRIVACY_URL  = 'https://rbcreativesolutions.net/privacy-policy/';
	public const REGISTER_URL = 'https://rbcreativesolutions.net/wp-json/rb-registrations/v1/register';

	/** The support box on Settings and About, with free registration shared with RB Creative Solutions' other plugins. */
	public static function support(): Support {
		return Support::make( self::SUPPORT_URL )
			->author( 'RB Creative Solutions' )
			->group( 'rb-creative-solutions' )
			->withText(
				__( 'Help keep To-do Hub free', 'todo-hub' ),
				__( 'Every feature is free, with nothing locked away. If it keeps your sites on track, you can help pay for updates, fixes and new features, once or monthly.', 'todo-hub' )
			)
			->registration(
				new RemoteRegistrationHandler( self::REGISTER_URL ),
				perks: array(
					__( 'Priority email support', 'todo-hub' ),
					__( 'Early access to new versions', 'todo-hub' ),
				),
				privacyUrl: self::PRIVACY_URL,
				confirmByEmail: true
			)
			// Not on WordPress.org, so no review link in the footer.
			->reviewUrl( '' );
	}

	public static function plugin( string $file ): Plugin {
		return Plugin::create( $file, self::PREFIX )
			->requires( php: '8.1', wp: '6.4' )
			->options( array( Settings::OPTION => Settings::defaults() ), merge: true )
			// Created when used; listed so uninstall removes them.
			->options( array( Google\Client::OPTION => array(), Google\Calendar::RETRY_OPTION => array(), Admin\Setup::OPTION => array() ) )
			->capabilities( array( 'administrator' => array( Tasks::CAPABILITY ) ) )
			// A user for connected sites to log in as (with an application password).
			->role(
				'tdh_connector',
				'To-do Connector',
				array(
					'read'            => true,
					Tasks::CAPABILITY => true,
				)
			)
			->cronSchedule( 'tdh_five_minutes', 5 * MINUTE_IN_SECONDS, 'Every five minutes' )
			->cron( Connector\Outbox::CRON_HOOK, 'tdh_five_minutes' )
			->cron( Google\Calendar::RETRY_HOOK, 'tdh_five_minutes' )
			->cron( Google\Calendar::DAILY_HOOK, 'daily' )
			->postTypes( Tasks::POST_TYPE )
			->taxonomies( Tasks::TAXONOMY )
			->deactivationSurvey()
			->deleteDataOnUninstall( static fn (): bool => (bool) Settings::get( 'remove_data' ) )
			->onReady( static fn ( Plugin $plugin ) => App::boot( $plugin ) )
			->onReady(
				static function ( Plugin $plugin ): void {
					add_action( 'init', static fn () => $plugin->support( App::support() ) );
				}
			);
	}
}
