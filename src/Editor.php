<?php
/**
 * Appearance → Login screen. The settings on the left in subtabs, the real wp-login.php on the
 * right (Preview), fed the unsaved design by postMessage. Nothing on the live login page changes before
 * Save. Its own screen, not the Customizer.
 *
 * @package Cusmin\Login
 */

namespace Cusmin\Login;

use Cusmin\Core\V1\BrandScreen;
use Cusmin\Core\V1\Core;
use Cusmin\Core\V1\Documents;
use Cusmin\Core\V1\Migrations;
use Cusmin\Core\V1\Overview;
use Cusmin\Core\V1\Safety;
use Cusmin\Core\V1\Standard;
use Cusmin\Core\V1\Ui;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Editor {

	const SLUG = 'cusmin-login';

	/** @var string */
	private static $hook = '';

	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function menu() {
		self::$hook = (string) add_theme_page(
			__( 'Login screen', 'cusmin-login' ),
			__( 'Login screen', 'cusmin-login' ),
			Core::capability(),
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	public static function url() {
		return admin_url( 'themes.php?page=' . self::SLUG );
	}

	/** Hook suffix of the screen ('' before admin_menu). */
	public static function hook() {
		return self::$hook;
	}

	public static function render() {
		if ( ! Core::can() ) {
			wp_die( esc_html__( 'You cannot change the login screen.', 'cusmin-login' ) );
		}
		$styled = Standard::wp_look( Plugin::SLUG ) ? '' : ' cusmin-styled';
		echo '<div class="wrap cm-screen cm-login-wrap' . esc_attr( $styled ) . '">';
		$head = array(
			// The title, version, 'by Cusmin' and hint look the same on every Cusmin screen (core cusmin-ui.css).
			'after'   => ' <span class="cm-version">' . esc_html( CUSMIN_LOGIN_VERSION ) . '</span>',
			'by'      => __( 'by Cusmin', 'cusmin-login' ),
			'new_tab' => __( '(opens in a new tab)', 'cusmin-login' ),
			'hint'    => self::hints()['design'],
		);
		if ( Legacy::has( Standard::class, 'head' ) ) {
			Standard::head( __( 'Login screen', 'cusmin-login' ), $head );
		} else {
			// An older core copy won the load tie: the same heading, drawn here.
			$mark = '<svg class="cm-by-mark" xmlns="http://www.w3.org/2000/svg" viewBox="-9 0.5 99 99" width="18" height="18" aria-hidden="true" focusable="false"><path d="M71.23 15.22A40.75 40.75 0 1 0 71.23 84.78" fill="none" stroke="#5E3F31" stroke-width="16.5" stroke-linecap="round"/><path d="M35.77 45.24A15 15 0 1 0 64.23 45.24" fill="none" stroke="#C4552A" stroke-width="16.5" stroke-linecap="round"/></svg>';
			echo '<div class="cm-head"><h1 class="cm-title">' . esc_html__( 'Login screen', 'cusmin-login' ) . $head['after'] . '</h1>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the version is escaped above.
			echo '<a class="cm-by" href="https://cusmin.com/" target="_blank" rel="noopener">' . $mark . esc_html( $head['by'] ) . '<span class="screen-reader-text"> ' . esc_html( $head['new_tab'] ) . '</span></a></div><hr class="wp-header-end">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $mark is a fixed SVG, text escaped.
			echo '<div class="cm-notice-slot" role="status"><p class="cm-hint">' . esc_html( $head['hint'] ) . '</p></div>';
		}
		do_action( 'cusmin_login_editor_notices' );
		Migrations::notice( array( 'login' ) );

		// Design, History and Settings: every Cusmin screen has the last two. The tab is in the hash,
		// so core's History and Settings forms come back to the tab they were sent from.
		// With a Dashicon each, as ACOS (core's data-icon).
		$tabs = array(
			'design'   => array(
				'label' => __( 'Design', 'cusmin-login' ),
				'icon'  => '&#xf100;',
			),
			'history'  => array(
				'label' => __( 'History', 'cusmin-login' ),
				'icon'  => '&#xf321;',
			),
			'settings' => array(
				'label' => __( 'Settings', 'cusmin-login' ),
				'icon'  => '&#xf111;',
			),
		);
		$bar = array(
			'label' => __( 'Login screen sections', 'cusmin-login' ),
			'class' => 'cm-login-tabs',
			// Core 1.2 switches the panels (data-cm-panel), the hash and the line under the heading.
			'panels' => true,
			'hints'  => self::hints(),
		);
		if ( Legacy::has( Standard::class, 'tabs' ) ) {
			Standard::tabs( $tabs, 'design', $bar );
		} else {
			echo '<nav class="nav-tab-wrapper cm-tabs cm-login-tabs" aria-label="' . esc_attr( $bar['label'] ) . '">';
			foreach ( $tabs as $key => $tab ) {
				echo '<a href="#' . esc_attr( $key ) . '" class="nav-tab' . ( 'design' === $key ? ' nav-tab-active' : '' ) . '" data-tab="' . esc_attr( $key ) . '" data-icon="' . esc_attr( $tab['icon'] ) . '">' . esc_html( $tab['label'] ) . '</a>';
			}
			echo '</nav>';
		}

		echo '<div class="cm-login-panel" data-panel="design" data-cm-panel="design" data-cm-flush>';
		echo '<div id="cusmin-login-app" class="cm-login-editor"><p>' . esc_html__( 'Loading…', 'cusmin-login' ) . '</p>';
		echo '<noscript><p>' . esc_html__( 'The login screen editor needs JavaScript.', 'cusmin-login' ) . '</p></noscript></div>';
		echo '</div>';
		echo '<section class="cm-card cm-login-panel" data-panel="history" data-cm-panel="history" hidden>';
		Standard::history( Plugin::SLUG );
		echo '</section>';
		echo '<section class="cm-card cm-login-panel" data-panel="settings" data-cm-panel="settings" hidden>';
		Standard::settings( Plugin::SLUG, __( 'the login design and its history', 'cusmin-login' ) );
		echo '</section>';
		echo '</div>';
	}

	public static function enqueue( $hook ) {
		if ( '' === self::$hook || $hook !== self::$hook ) {
			return;
		}
		BrandScreen::enqueue_library();
		Ui::enqueue();
		// Core's color field (with the brand colors in its menu); an older core copy may not have it.
		if ( Legacy::has( Ui::class, 'enqueue_color' ) ) {
			Ui::enqueue_color();
		}
		// Core's editor toolkit (save, notices, subtabs, leave warning). An older core copy that won
		// the load may not have it; the copy bundled with this plugin is used then.
		if ( Legacy::has( Ui::class, 'enqueue_editor' ) ) {
			Ui::enqueue_editor();
		} elseif ( ! wp_script_is( 'cusmin-editor', 'registered' ) ) {
			wp_register_script( 'cusmin-editor', plugins_url( 'lib/cusmin-core/admin/cusmin-editor.js', CUSMIN_LOGIN_FILE ), wp_script_is( Ui::HANDLE, 'registered' ) ? array( Ui::HANDLE ) : array(), CUSMIN_LOGIN_VERSION, true );
		}
		wp_enqueue_media();
		$deps = array( 'cusmin-core', 'wp-api-fetch', 'wp-i18n', 'cusmin-editor' );
		foreach ( array( 'cusmin-views', Ui::HANDLE, 'cusmin-color' ) as $handle ) {
			if ( wp_script_is( $handle, 'registered' ) ) {
				$deps[] = $handle;
			}
		}
		wp_enqueue_style( 'cusmin-login-editor', plugins_url( 'admin/editor.css', CUSMIN_LOGIN_FILE ), wp_style_is( 'cusmin-color', 'registered' ) ? array( 'cusmin-color' ) : array(), CUSMIN_LOGIN_VERSION );
		wp_enqueue_script( 'cusmin-login-editor', plugins_url( 'admin/editor.js', CUSMIN_LOGIN_FILE ), $deps, CUSMIN_LOGIN_VERSION, true );
		Help::enqueue();
		wp_set_script_translations( 'cusmin-login-editor', 'cusmin-login', dirname( CUSMIN_LOGIN_FILE ) . '/languages' );
		wp_add_inline_script( 'cusmin-login-editor', 'window.CusminLoginEditor=' . wp_json_encode( self::config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
	}

	/** The line under the heading, per tab (the editor swaps it when the tab changes). */
	public static function hints() {
		return array(
			'design'   => __( 'Design the page your users log in on. You see each change in the preview.', 'cusmin-login' ),
			'history'  => __( 'Every save is kept here for a while, so you can go back.', 'cusmin-login' ),
			'settings' => __( 'Choices for this screen and for this plugin.', 'cusmin-login' ),
		);
	}

	/** Everything the editor needs: core's brand config plus the login document and the preview. */
	public static function config() {
		$cfg = BrandScreen::config();
		unset( $cfg['screens'] ); // The wall belongs to the Brand screen.
		$doc = Documents::document( 'login' );
		return array_merge(
			$cfg,
			array(
				'login'       => $doc,
				'loginEtag'   => Documents::etag( 'login' ),
				'loginStored' => null !== Documents::get( 'login' ),
				'loginAssets' => BrandScreen::assets_for( 'login', $doc ),
				'previewUrl'  => Preview::url(),
				'origin'      => Preview::origin( wp_login_url() ),
				'loginUrl'    => wp_login_url(),
				'brandUrl'    => BrandScreen::url(),
				// A pause has its own notice (Tools → Cusmin); this one is for safe mode and render errors.
				'safe'        => ( Safety::safe_mode() || Safety::disabled( 'login' ) ) && ! ( class_exists( 'Cusmin\\Core\\V1\\Overview' ) && Overview::paused() ),
				'registration' => (bool) get_option( 'users_can_register' ),
				'lookCss'      => Front::look_parts(),
				'hints'        => self::hints(),
			)
		);
	}
}
