<?php
/**
 * The editor's live preview: the real wp-login.php in an iframe, opened with
 * ?cusmin_preview={nonce}. Only a logged-in user who may change the design gets it; for everyone
 * else the parameter does nothing. The editor sends the unsaved design to the page by postMessage
 * (assets/preview.js), so plugins that add fields (captcha, 2FA, SSO buttons) show up as they are.
 *
 * @package Cusmin\Login
 */

namespace Cusmin\Login;

use Cusmin\Core\V1\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Preview {

	const NONCE = 'cusmin_login_preview';

	/** @var bool|null */
	private static $active = null;

	public static function hooks() {
		add_action( 'login_init', array( __CLASS__, 'init' ), 0 );
	}

	/** URL of the preview for the current user. */
	public static function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'cusmin_preview' => wp_create_nonce( self::NONCE ) ), $args ), wp_login_url() );
	}

	/** Whether this request is a preview for a user who may see it. */
	public static function active() {
		if ( null !== self::$active ) {
			return self::$active;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the value is the nonce.
		$nonce = isset( $_GET['cusmin_preview'] ) && is_string( $_GET['cusmin_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['cusmin_preview'] ) ) : '';
		if ( '' === $nonce || ! did_action( 'init' ) ) {
			return false; // Not decided before the user is known.
		}
		self::$active = is_user_logged_in() && Core::can() && false !== wp_verify_nonce( $nonce, self::NONCE );
		return self::$active;
	}

	/** Forgets the decision (tests). */
	public static function reset() {
		self::$active = null;
	}

	public static function init() {
		if ( ! self::active() ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		// The editor swaps the design in <style id="login-inline-css">; concatenated styles have no
		// such element, and the saved design would keep applying under the unsaved one.
		$GLOBALS['concatenate_scripts'] = false;
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'script' ), 30 );
		add_filter( 'login_body_class', array( __CLASS__, 'body_class' ), 30 );
	}

	public static function body_class( $classes ) {
		$classes[] = 'cm-preview';
		return $classes;
	}

	/**
	 * The preview script, and an empty style element when nothing is compiled (safe mode) so the
	 * editor's CSS always has a place to go.
	 */
	public static function script() {
		wp_enqueue_script( 'cusmin-login-preview', plugins_url( 'assets/preview.js', CUSMIN_LOGIN_FILE ), array(), CUSMIN_LOGIN_VERSION, true );
		wp_add_inline_script( 'cusmin-login-preview', 'window.CusminLoginPreview=' . wp_json_encode( array( 'origin' => self::origin( admin_url() ) ) ) . ';', 'before' );
		if ( '' === Front::css() ) {
			wp_add_inline_style( 'login', '/* cusmin */' );
		}
	}

	/** scheme://host[:port] of a URL. */
	public static function origin( $url ) {
		$p = wp_parse_url( $url );
		if ( ! is_array( $p ) || empty( $p['host'] ) ) {
			return '';
		}
		return ( isset( $p['scheme'] ) ? $p['scheme'] : 'http' ) . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	}
}
