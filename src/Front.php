<?php
/**
 * wp-login.php: styles from the compiled cache and a few wrappers through hooks. The form itself is
 * never replaced, so captcha, 2FA, SSO and security plugins keep working. No JavaScript is added.
 *
 * Until a design is saved, and when the compiled CSS is empty (safe mode, cusmin_render_disabled,
 * a render error), every hook leaves WordPress's output untouched: the stock login page is always
 * the fallback.
 *
 * @package Cusmin\Login
 */

namespace Cusmin\Login;

use Cusmin\Core\V1\Core;
use Cusmin\Core\V1\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Front {

	/** @var string|null Compiled CSS for this request. */
	private static $css = null;

	public static function hooks() {
		add_action( 'login_init', array( __CLASS__, 'init' ), 5 );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'styles' ), 20 );
		add_action( 'login_head', array( __CLASS__, 'preload' ), 1 );
		add_filter( 'login_headerurl', array( __CLASS__, 'header_url' ), 20 );
		add_filter( 'login_headertext', array( __CLASS__, 'header_text' ), 20 );
		add_filter( 'login_body_class', array( __CLASS__, 'body_class' ), 20, 2 );
	}

	/** Forgets the per-request state (tests). */
	public static function reset() {
		self::$css = null;
		Plugin::reset();
	}

	/** The compiled CSS, '' when the login must stay stock (nothing saved yet, safe mode, an error). */
	public static function css() {
		if ( null === self::$css ) {
			self::$css = Plugin::stored() || Preview::active() ? (string) Core::instance()->css( 'login' ) : '';
			if ( '' !== self::$css ) {
				self::$css .= self::extra_css( (array) Plugin::get( 'logo', array() ) ) . self::look_css( Plugin::content(), self::$css );
			}
		}
		return self::$css;
	}

	/**
	 * What this edition adds to the compiled CSS: the logo rounded like the box. The same rule as
	 * extraCss() in admin/editor.js, so the preview matches.
	 *
	 * @param array $logo content.logo.
	 */
	public static function extra_css( $logo ) {
		return ! empty( $logo['round'] ) ? '#login h1 a{border-radius:var(--cm-radius-lg)}' : '';
	}

	/**
	 * Where a site that moved from 1.0 left a setting empty, WordPress showed its own look there; the
	 * move records those settings in content.look_1_0_wp (Slim::plan()). With the Classic layout they
	 * keep the WordPress look: links, the button focus ring, the form border and the corners. Same as
	 * lookCss() in admin/editor.js, which gets these parts from Editor::config(). Since 2.0 there is
	 * no separate 1.0 look any more: content.look_1_0 in a stored design is kept but not used.
	 *
	 * @param array  $content Login content.
	 * @param string $css     The compiled CSS (for the background color).
	 */
	public static function look_css( $content, $css ) {
		$wp = isset( $content['look_1_0_wp'] ) && is_array( $content['look_1_0_wp'] ) ? $content['look_1_0_wp'] : array();
		if ( ! $wp || 'classic' !== ( isset( $content['layout'] ) ? $content['layout'] : '' ) ) {
			return '';
		}
		$parts = self::look_parts();
		$out   = '';
		$bg    = isset( $content['background'] ) && is_array( $content['background'] ) ? $content['background'] : array();
		$image = isset( $bg['source'], $bg['type'] ) && 'own' === $bg['source'] && 'image' === $bg['type'];
		$color = preg_match( '/--cm-color-background:(#[0-9a-f]{6})/i', $css, $m ) ? $m[1] : '#f0f0f1';
		// Only while the design still has what the move saved: a later edit shows as it is set.
		$out .= ! $image && in_array( 'background', $wp, true ) && 0 === strcasecmp( $color, '#f0f0f1' ) ? $parts['wp_links'] : '';
		$out .= in_array( 'button', $wp, true ) ? $parts['wp_button'] : '';
		$out .= in_array( 'form', $wp, true ) ? $parts['wp_form'] : '';
		$out .= in_array( 'corners', $wp, true ) && preg_match( '/--cm-radius-sm:0[;}]/', $css ) ? $parts['wp_corners'] : '';
		return $out;
	}

	/** The WordPress look for the settings a site that moved from 1.0 left empty (content.look_1_0_wp). */
	public static function look_parts() {
		$b = '.cm-login.cm-layout-classic';
		$i = ' #login :is(.input,input[type=text],input[type=password],input[type=email])';
		return array(
			'wp_links'   => $b . ' #login #nav#nav{color:#3c434a}' . $b . ' #login :is(#nav,#backtoblog) a{color:#50575e}' . $b . ' #login .privacy-policy-page-link a{color:var(--wp-admin-theme-color-darker-10)}',
			'wp_button'  => $b . $i . ':focus{box-shadow:0 0 0 2px var(--cm-color-primary)}',
			'wp_form'    => $b . ' #login form{border-color:#c3c4c7}',
			'wp_corners' => $b . ' #login form{border-radius:0}' . $b . $i . ',' . $b . ' #login :is(.wp-hide-pw,.button-primary),' . $b . ' .language-switcher .button{border-radius:2px}',
		);
	}

	public static function active() {
		return '' !== self::css() || Preview::active();
	}

	/**
	 * Whether this plugin owns the login page: a design is saved (or previewed). Paused or in safe mode
	 * it still owns it, and the page is the WordPress default; other plugins (AGCA) step aside.
	 */
	public static function owns() {
		return Plugin::stored() || Preview::active();
	}

	/** The wp-login.php action of this request, as WordPress reads it. */
	public static function action() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
		return '' === $action ? 'login' : $action;
	}

	/** Filters that only make sense on wp-login.php, added once WordPress is serving it. */
	public static function init() {
		if ( ! self::active() ) {
			return;
		}
		if ( Preview::active() ) {
			return; // In the preview the links and the "Back to" words change live (assets/preview.js).
		}
		add_filter( 'login_site_html_link', array( __CLASS__, 'back_link' ), 20 );
		$links = (array) Plugin::get( 'links', array() );
		$url   = isset( $links['register_url'] ) && is_string( $links['register_url'] ) ? trim( $links['register_url'] ) : '';
		if ( '' !== $url ) {
			add_filter( 'register_url', array( __CLASS__, 'register_url' ), 20 );
		}
		if ( isset( $links['back_to_site'] ) && ! $links['back_to_site'] ) {
			add_filter( 'login_site_html_link', '__return_empty_string', 30 );
		}
		$no_lost     = isset( $links['lost_password'] ) && ! $links['lost_password'];
		$no_register = isset( $links['register'] ) && ! $links['register'];
		if ( $no_lost ) {
			add_filter( 'lost_password_html_link', '__return_empty_string', 20 );
		}
		if ( $no_register ) {
			add_filter( 'register', '__return_empty_string', 20 );
		}
		// The nav has one separator between two links. Drop it when either side is hidden:
		// log in = Register | Lost password, register = Log in | Lost password, the rest = Log in | Register.
		$action = self::action();
		$hidden = 'login' === $action ? ( $no_lost || $no_register ) : ( 'register' === $action ? $no_lost : $no_register );
		if ( $hidden ) {
			add_filter( 'login_link_separator', '__return_empty_string', 20 );
		}
	}

	/** "← Go to Site" with the owner's words, when they wrote any. */
	public static function back_link( $html ) {
		$text = Plugin::text( 'back_to_site' );
		if ( '' === $text ) {
			return $html;
		}
		return '<a href="' . esc_url( home_url( '/' ) ) . '">&larr; ' . esc_html( $text ) . '</a>';
	}

	/** The owner's registration page: a full address or a path on this site. */
	public static function register_url( $url ) {
		$own = trim( (string) Plugin::get( 'links.register_url', '' ) );
		if ( '' === $own ) {
			return $url;
		}
		if ( '/' === substr( $own, 0, 1 ) && '/' !== substr( $own, 1, 1 ) ) {
			return home_url( $own );
		}
		$own = esc_url_raw( $own, array( 'http', 'https' ) );
		return '' !== $own ? $own : $url;
	}

	public static function styles() {
		$css = self::css();
		if ( '' !== $css ) {
			wp_add_inline_style( 'login', $css );
		}
	}

	/** Preloads the first one or two font files the compiled CSS uses (the logo font and the text font). */
	public static function preload() {
		foreach ( self::font_urls( self::css(), 2 ) as $url ) {
			echo '<link rel="preload" href="' . esc_url( $url ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	}

	/** The first $max unique woff2 URLs of the @font-face rules in $css. */
	public static function font_urls( $css, $max = 2 ) {
		$out = array();
		if ( '' === $css || ! preg_match_all( '/@font-face\s*\{[^}]*?url\(\s*["\']?([^"\')\s]+\.woff2)["\']?\s*\)/i', $css, $m ) ) {
			return $out;
		}
		foreach ( $m[1] as $url ) {
			if ( ! in_array( $url, $out, true ) ) {
				$out[] = $url;
			}
			if ( count( $out ) >= $max ) {
				break;
			}
		}
		return $out;
	}

	public static function header_url( $url ) {
		if ( ! self::active() ) {
			return $url;
		}
		$link = (string) Plugin::get( 'logo.link', 'home' );
		if ( 'home' === $link ) {
			return home_url( '/' );
		}
		if ( 'none' === $link ) {
			return '#';
		}
		if ( '/' === substr( $link, 0, 1 ) ) {
			return home_url( $link );
		}
		return esc_url_raw( $link );
	}

	/**
	 * Text of the logo link instead of "Powered by WordPress": the brand's name, else the site title.
	 * With no logo image it is what shows (the "Brand kit" choice: logo, else name, else site title);
	 * with one it names the link for screen readers.
	 */
	public static function header_text( $text ) {
		// The preview always carries the name: the logo choice changes there live.
		if ( ! self::active() || ( 'wordpress' === Plugin::get( 'logo.source', 'brand' ) && ! Preview::active() ) ) {
			return $text;
		}
		$brand = Documents::document( 'brand' );
		$name  = isset( $brand['identity']['name'] ) && is_string( $brand['identity']['name'] ) ? trim( $brand['identity']['name'] ) : '';
		return esc_html( '' !== $name ? $name : get_bloginfo( 'name' ) ); // wp-login.php prints this value as it is.
	}

	public static function body_class( $classes, $action = '' ) {
		if ( ! self::active() ) {
			return $classes;
		}
		$classes[] = 'cm-login';
		$classes[] = 'cm-layout-' . sanitize_html_class( (string) Plugin::get( 'layout', 'centered' ) );
		return $classes;
	}
}
