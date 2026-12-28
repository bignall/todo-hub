<?php
/**
 * The line at the bottom of every To-do Hub screen, where WordPress says "Thank you for
 * creating with WordPress", and this plugin's version.
 *
 * @package TodoHub
 */

declare(strict_types=1);

namespace TodoHub\Admin;

use TodoHub\App;
use TodoHub\Tasks;

final class Footer {

	public static function init(): void {
		// After the shared support box's own footer line.
		add_filter( 'admin_footer_text', array( self::class, 'text' ), 20 );
		add_filter( 'update_footer', array( self::class, 'version' ), 20 );
	}

	/** Whether this is one of our screens: tasks, their categories, and every page in our menu. */
	public static function isOurs(): bool {
		$screen = get_current_screen();
		if ( null === $screen ) {
			return false;
		}
		// The first part of a page's screen id is the menu's title, which has the number of tasks due in it.
		return Tasks::POST_TYPE === $screen->post_type || Tasks::TAXONOMY === $screen->taxonomy
			|| 'toplevel_page_' . Menu::SLUG === $screen->id || str_contains( $screen->id, '_page_tdh-' );
	}

	/**
	 * A thank-you. (It can ask for a review once the plugin is on WordPress.org.)
	 *
	 * @param mixed $text Footer text.
	 * @return mixed
	 */
	public static function text( $text ) {
		if ( ! self::isOurs() ) {
			return $text;
		}
		$line = sprintf(
			/* translators: 1: To-do Hub, 2: link to RB Creative Solutions */
			esc_html__( 'Thank you for using %1$s, from %2$s!', 'todo-hub' ),
			'<strong>To-do Hub</strong>',
			AboutPage::anchor( AboutPage::SITE, 'RB Creative Solutions' )
		);
		// Someone who hid the support box gets "Show the support box" in the line this replaces, and
		// nowhere else: keep it.
		if ( is_string( $text ) && preg_match( '#<a [^>]*admin-post\.php\?action=[^>]*>.*?</a>#s', $text, $show ) ) {
			$line .= ' ' . $show[0];
		}
		return $line;
	}

	/**
	 * This plugin's version, where WordPress shows its own.
	 *
	 * @param mixed $text Footer text.
	 * @return mixed
	 */
	public static function version( $text ) {
		return self::isOurs() ? esc_html( 'To-do Hub ' . App::version() ) : $text;
	}
}
