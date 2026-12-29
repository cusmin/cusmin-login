<?php
/**
 * wp-login.php: assets/login.css with this site's values, the logo link and the hidden links.
 * The form itself is never replaced, so captcha, 2FA and security plugins keep working. With no
 * settings nothing is added and the page stays exactly as WordPress draws it.
 *
 * @package Cusmin\Login
 */

namespace Cusmin\Login;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Login {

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
		$settings = Settings::get();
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
		$style = self::style( Settings::get() );
		if ( ! $style['classes'] ) {
			return;
		}
		wp_enqueue_style( 'cusmin-login', plugins_url( 'assets/login.css', CUSMIN_LOGIN_FILE ), array( 'login' ), CUSMIN_LOGIN_VERSION );
		if ( $style['vars'] ) {
			wp_add_inline_style( 'cusmin-login', self::declare( $style['vars'] ) );
		}
	}

	/** Turns on the blocks of assets/login.css for the settings that are set. */
	public static function body_class( $classes ) {
		return array_merge( (array) $classes, self::classes( Settings::get() ) );
	}

	public static function header_url( $url ) {
		$settings = Settings::get();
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
		$settings = Settings::get();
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
	 * @param array $s Settings::sanitize() output.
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

		if ( '' !== $s['corners'] && isset( Settings::CORNERS[ $s['corners'] ] ) ) {
			$on[]           = 'corners';
			$vars['radius'] = (int) Settings::CORNERS[ $s['corners'] ] . 'px';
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
	 * @param array $s Settings::sanitize() output.
	 * @return string[]
	 */
	public static function classes( $s ) {
		return self::style( $s )['classes'];
	}

	/**
	 * The values line for these settings, e.g. body.login{--cusmin-button:#E75E3B;--cusmin-on:#1d2327},
	 * '' when no setting has a value.
	 *
	 * @param array $s Settings::sanitize() output.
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
