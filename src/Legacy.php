<?php
/**
 * The 1.0 login page, kept for one case: another Cusmin plugin bundles an older copy of the shared
 * core that cannot load this plugin's login screen (no cusmin_screen_folders filter), and that copy
 * won. Then the 1.0 settings are not moved (the move would fail), wp-login.php keeps its 1.0 look
 * from the old option (assets/login-1.0.css, as version 1.0 drew it), and admins see a notice
 * asking them to update the other Cusmin plugins. Once a current core loads, 2.0 takes over and the
 * move runs as usual.
 *
 * @package Cusmin\Login
 */

namespace Cusmin\Login;

use Cusmin\Core\V1\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Legacy {

	/** Corner styles of version 1.0: key => radius of the form in pixels. */
	const CORNERS = array(
		''       => null,
		'square' => 0,
		'soft'   => 8,
		'round'  => 16,
	);

	/** True when the loaded core can load this plugin's login screen. */
	public static function core_ok() {
		return method_exists( Data::class, 'folders' ) && isset( Data::folders()['login'] );
	}

	/**
	 * True when the loaded core has $method on $class. An older 1.2.0 copy can win the load tie
	 * and lack helpers added later (Standard::head, Standard::tabs); callers then draw their own.
	 */
	public static function has( $class, $method ) {
		return class_exists( $class ) && method_exists( $class, $method );
	}

	/** Starts the 1.0 look (only when 1.0 settings are there) and the admin notice. */
	public static function start() {
		if ( is_array( get_option( Slim::OPTION, null ) ) ) {
			self::hooks();
		}
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'network_admin_notices', array( __CLASS__, 'notice' ) );
	}

	public static function notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Cusmin Login needs a newer version of your other Cusmin plugins (for example Admin Color Scheme) to show its designer. Please update them. Until then, your login page keeps the look it had.', 'cusmin-login' ) . '</p></div>';
	}

	/** The 1.0 settings, cleaned on read as version 1.0 did. */
	public static function settings() {
		$input = get_option( Slim::OPTION, array() );
		$input = is_array( $input ) ? $input : array();
		$out   = array(
			'logo_id'             => 0,
			'logo_height'         => 84,
			'logo_link'           => '',
			'background_color'    => '',
			'background_image_id' => 0,
			'form_color'          => '',
			'button_color'        => '',
			'text_color'          => '',
			'corners'             => '',
			'hide_back_to_site'   => false,
			'hide_lost_password'  => false,
		);
		foreach ( array( 'logo_id', 'background_image_id' ) as $key ) {
			$id          = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? absint( $input[ $key ] ) : 0;
			$out[ $key ] = $id && wp_attachment_is_image( $id ) ? $id : 0;
		}
		if ( isset( $input['logo_height'] ) && is_scalar( $input['logo_height'] ) && '' !== $input['logo_height'] ) {
			$out['logo_height'] = min( 160, max( 24, absint( $input['logo_height'] ) ) );
		}
		if ( isset( $input['logo_link'] ) && is_string( $input['logo_link'] ) ) {
			$link             = esc_url_raw( trim( $input['logo_link'] ), array( 'http', 'https' ) );
			$out['logo_link'] = strlen( $link ) <= 500 ? $link : '';
		}
		foreach ( array( 'background_color', 'form_color', 'button_color', 'text_color' ) as $key ) {
			$color       = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_hex_color( trim( $input[ $key ] ) ) : '';
			$out[ $key ] = $color ? $color : '';
		}
		if ( isset( $input['corners'] ) && is_string( $input['corners'] ) && array_key_exists( $input['corners'], self::CORNERS ) ) {
			$out['corners'] = $input['corners'];
		}
		foreach ( array( 'hide_back_to_site', 'hide_lost_password' ) as $key ) {
			$out[ $key ] = ! empty( $input[ $key ] );
		}
		return $out;
	}

	public static function hooks() {
		add_action( 'login_init', array( __CLASS__, 'init' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'styles' ), 20 );
		add_filter( 'login_body_class', array( __CLASS__, 'body_class' ), 20 );
		add_filter( 'login_headerurl', array( __CLASS__, 'header_url' ), 20 );
		add_filter( 'login_headertext', array( __CLASS__, 'header_text' ), 20 );
	}

	/** The wp-login.php action of this request, as WordPress reads it. */
	public static function action() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login';
		return '' === $action ? 'login' : $action;
	}

	/** Hides the links turned off in the settings. */
	public static function init() {
		$settings = self::settings();
		if ( $settings['hide_back_to_site'] ) {
			add_filter( 'login_site_html_link', '__return_empty_string', 20 );
		}
		if ( $settings['hide_lost_password'] ) {
			add_filter( 'lost_password_html_link', '__return_empty_string', 20 );
			// The nav has one separator between two links. It joins "Lost your password?" with
			// "Register" on the log in page and with "Log in" on the register page.
			if ( in_array( self::action(), array( 'login', 'register' ), true ) ) {
				add_filter( 'login_link_separator', '__return_empty_string', 20 );
			}
		}
	}

	/** The stylesheet and this site's values, only when a setting is set. */
	public static function styles() {
		$style = self::style( self::settings() );
		if ( ! $style['classes'] ) {
			return;
		}
		wp_enqueue_style( 'cusmin-login-1', plugins_url( 'assets/login-1.0.css', CUSMIN_LOGIN_FILE ), array( 'login' ), CUSMIN_LOGIN_VERSION );
		if ( $style['vars'] ) {
			wp_add_inline_style( 'cusmin-login-1', self::declare( $style['vars'] ) );
		}
	}

	/** Turns on the blocks of assets/login.css for the settings that are set. */
	public static function body_class( $classes ) {
		return array_merge( (array) $classes, self::classes( self::settings() ) );
	}

	public static function header_url( $url ) {
		$settings = self::settings();
		if ( '' !== $settings['logo_link'] ) {
			return $settings['logo_link'];
		}
		return $settings['logo_id'] ? home_url( '/' ) : $url;
	}

	/**
	 * With the site's own logo, the link names the site instead of "Powered by WordPress".
	 * wp-login.php prints this value as it is, so it is escaped here.
	 */
	public static function header_text( $text ) {
		$settings = self::settings();
		if ( ! $settings['logo_id'] ) {
			return $text;
		}
		$alt = trim( (string) get_post_meta( $settings['logo_id'], '_wp_attachment_image_alt', true ) );
		return esc_html( '' !== $alt ? $alt : get_bloginfo( 'name' ) );
	}

	/**
	 * What the settings turn on: body classes for assets/login.css and the --cusmin-* values it
	 * reads. Colors are #RRGGBB (checked again here), image addresses go through css_url() and
	 * sizes are whole numbers, so no value can end a rule or the style element.
	 *
	 * @param array $s self::settings() output.
	 * @return array{classes: string[], vars: array<string, string>}
	 */
	public static function style( $s ) {
		$on    = array();
		$vars  = array();
		$color = static function ( $value ) {
			$value = sanitize_hex_color( (string) $value );
			return $value ? $value : '';
		};

		$logo = $s['logo_id'] ? self::css_url( wp_get_attachment_image_url( $s['logo_id'], 'full' ) ) : '';
		if ( '' !== $logo ) {
			$on[]                = 'logo';
			$vars['logo']        = $logo;
			$vars['logo-height'] = min( 160, max( 24, (int) $s['logo_height'] ) ) . 'px';
		}

		$background = $color( $s['background_color'] );
		if ( '' !== $background ) {
			$on[]         = 'bg';
			$vars['bg']   = $background;
			$vars['link'] = self::readable( $background );
		}
		$photo = $s['background_image_id'] ? self::css_url( wp_get_attachment_image_url( $s['background_image_id'], 'full' ) ) : '';
		if ( '' !== $photo ) {
			$on[]          = 'photo';
			$vars['photo'] = $photo;
		}

		if ( $s['hide_back_to_site'] ) {
			$on[] = 'hide-site';
		}
		if ( $s['hide_lost_password'] ) {
			$on[] = 'hide-lost';
		}

		$form = $color( $s['form_color'] );
		if ( '' !== $form ) {
			$on[]         = 'form';
			$vars['form'] = $form;
		}
		$text = $color( $s['text_color'] );
		if ( '' !== $text ) {
			$on[]         = 'text';
			$vars['text'] = $text;
		}

		$button = $color( $s['button_color'] );
		if ( '' !== $button ) {
			$on[]           = 'button';
			$vars['button'] = $button;
			$vars['on']     = self::readable( $button );
		}

		if ( '' !== $s['corners'] && isset( self::CORNERS[ $s['corners'] ] ) ) {
			$on[]           = 'corners';
			$vars['radius'] = (int) self::CORNERS[ $s['corners'] ] . 'px';
		}

		return array(
			'classes' => array_map(
				static function ( $name ) {
					return 'cusmin-' . $name;
				},
				$on
			),
			'vars'    => $vars,
		);
	}

	/**
	 * Body classes for these settings, none when nothing is set.
	 *
	 * @param array $s self::settings() output.
	 * @return string[]
	 */
	public static function classes( $s ) {
		return self::style( $s )['classes'];
	}

	/**
	 * The values line for these settings, e.g. body.login{--cusmin-button:#E75E3B;--cusmin-on:#1d2327},
	 * '' when no setting has a value.
	 *
	 * @param array $s self::settings() output.
	 * @return string
	 */
	public static function css( $s ) {
		$vars = self::style( $s )['vars'];
		return $vars ? self::declare( $vars ) : '';
	}

	/** body.login{--cusmin-name:value;…} for values style() already checked. */
	private static function declare( $vars ) {
		$css = '';
		foreach ( $vars as $name => $value ) {
			$css .= '--cusmin-' . $name . ':' . $value . ';';
		}
		return 'body.login{' . $css . '}';
	}

	/**
	 * url("…") for an image address, '' when it is not an http(s) address. Characters that could
	 * end the string, the url() or the rule are percent-encoded.
	 *
	 * @param string|false $url Image address.
	 * @return string
	 */
	public static function css_url( $url ) {
		$url = is_string( $url ) ? esc_url_raw( $url, array( 'http', 'https' ) ) : '';
		if ( '' === $url ) {
			return '';
		}
		$url = str_replace(
			array( '\\', '"', "'", '(', ')', ' ', "\n", "\r", "\t", '<', '>', ';', '{', '}' ),
			array( '%5C', '%22', '%27', '%28', '%29', '%20', '', '', '', '%3C', '%3E', '%3B', '%7B', '%7D' ),
			$url
		);
		return 'url("' . $url . '")';
	}

	/** Dark or white text, whichever reads better on $hex (#RRGGBB). */
	public static function readable( $hex ) {
		$dark  = '#1d2327';
		$light = '#ffffff';
		return self::contrast( $hex, $dark ) >= self::contrast( $hex, $light ) ? $dark : $light;
	}

	/** WCAG contrast ratio of two #RRGGBB colors. */
	public static function contrast( $a, $b ) {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	private static function luminance( $hex ) {
		$hex = ltrim( (string) sanitize_hex_color( $hex ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return 1.0;
		}
		$channels = array();
		foreach ( str_split( $hex, 2 ) as $part ) {
			$c          = hexdec( $part ) / 255;
			$channels[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}
}
