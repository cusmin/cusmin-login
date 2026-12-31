<?php
/**
 * Cusmin Login: wiring. Registers the login screen with the core library and starts the parts:
 * the front end (wp-login.php), the live preview, the editor and the 1.0 move.
 *
 * @package Cusmin\Login
 */

namespace Cusmin\Login;

use Cusmin\Core\V1\Core;
use Cusmin\Core\V1\Documents;
use Cusmin\Core\V1\Features;
use Cusmin\Core\V1\Util;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	const SLUG = 'cusmin-login';

	/** @var bool */
	private static $booted = false;

	/** @var array|null Merged login content for this request. */
	private static $content = null;

	/** @var bool|null Whether a login design was ever saved (read once per request). */
	private static $stored = null;

	/**
	 * Whether the owner saved a login design. Until the first save the login page stays the
	 * WordPress default, even though the defaults would compile to a design.
	 */
	public static function stored() {
		if ( null === self::$stored ) {
			self::$stored = null !== Documents::get( 'login' );
		}
		return self::$stored;
	}

	/** One line for Tools → Cusmin: what visitors of the login page get now. */
	public static function status() {
		if ( self::stored() && '' !== (string) Core::instance()->css( 'login' ) ) {
			return array( __( 'Your login design is live.', 'cusmin-login' ), 'changed' );
		}
		return array( __( 'The login page shows the WordPress default.', 'cusmin-login' ), 'default' );
	}

	/**
	 * Starts the plugin once core has loaded.
	 *
	 * @param mixed $core The core instance passed by cusmin_core_loaded.
	 */
	public static function boot( $core ) {
		if ( self::$booted || ! ( $core instanceof Core ) ) {
			return;
		}
		self::$booted = true;
		foreach ( array( 'Front', 'Preview', 'Editor', 'Help', 'Slim', 'Legacy' ) as $class ) {
			require_once __DIR__ . '/' . $class . '.php';
		}
		if ( ! Legacy::core_ok() ) {
			// An older core copy from another Cusmin plugin won: nothing is moved or saved. A design
			// saved earlier still shows; otherwise the 1.0 look stays (src/Legacy.php).
			if ( ! is_array( get_option( Slim::OPTION, null ) ) ) {
				Front::hooks();
			}
			Legacy::start();
			return;
		}
		$core->register_plugin(
			self::SLUG,
			array(
				'name'    => 'Cusmin Login',
				'version' => CUSMIN_LOGIN_VERSION,
				'screens' => array( 'login' ),
				'file'    => CUSMIN_LOGIN_FILE,
				'editor'  => admin_url( 'themes.php?page=' . self::SLUG ),
				'status'  => array( __CLASS__, 'status' ),
				// The Settings tab's export, import and reset, and the History tab's list.
				'transfer' => array(
					'documents' => array( 'login' ),
					'back'      => admin_url( 'themes.php?page=' . self::SLUG ) . '#settings',
				),
			)
		);
		// features.json lists what this release has, all stable (no switches). Core puts the pause and
		// "Delete my designs too" on the Settings tab only for a plugin that registered one.
		if ( class_exists( Features::class ) ) {
			Features::register( self::SLUG, dirname( CUSMIN_LOGIN_FILE ) . '/features.json' );
		}
		Front::hooks();
		Preview::hooks();
		Editor::hooks();
		Slim::hooks();
		add_filter( 'plugin_action_links_' . plugin_basename( CUSMIN_LOGIN_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'cusmin_document_saved', array( __CLASS__, 'saved' ), 10, 2 );
		add_filter( 'cusmin_compile_document', array( __CLASS__, 'compile_document' ), 10, 2 );
		add_filter( 'cusmin_brand_from_site', array( __CLASS__, 'site_fonts' ) );
		add_filter( 'cusmin_image_paths', array( __CLASS__, 'image_paths' ) );
		add_filter( 'cusmin_tokens', array( __CLASS__, 'own_logo' ), 10, 2 );
	}

	/** The logo kept from version 1.0 is an image of the login design (exports, previews). */
	public static function image_paths( $paths ) {
		$paths          = is_array( $paths ) ? $paths : array();
		$paths['login'] = array_merge( isset( $paths['login'] ) ? (array) $paths['login'] : array(), array( 'content.logo.image_id' ) );
		return $paths;
	}

	/**
	 * When the brand kit already had another logo, the 1.0 move keeps the old one for the login page
	 * (content.logo.image_id): it replaces the kit's logo in this screen's CSS, as editor.js does.
	 */
	public static function own_logo( $t, $doc ) {
		$id = is_array( $doc ) && isset( $doc['content']['logo']['image_id'] ) ? absint( $doc['content']['logo']['image_id'] ) : 0;
		if ( ! $id || ! is_array( $t ) || ! isset( $t['vars'], $t['dark'] ) ) {
			return $t;
		}
		$url = wp_get_attachment_image_url( $id, 'full' );
		if ( ! $url ) {
			return $t;
		}
		$css = Core::instance()->compiler()->css_url( $url );
		foreach ( $t['vars'] as $i => $v ) {
			if ( isset( $v['name'] ) && 'logo' === $v['name'] ) {
				$t['vars'][ $i ]['value'] = $css;
			}
		}
		$t['dark'] = array_values(
			array_filter(
				$t['dark'],
				static function ( $v ) {
					return ! isset( $v['name'] ) || 'logo' !== $v['name'];
				}
			)
		);
		return $t;
	}

	/**
	 * We ship no font files: when the loaded core copy has none either, the theme's fonts stay the
	 * site's own (served by the theme or the Font Library) and anything else falls back to system fonts.
	 */
	public static function site_fonts( $brand ) {
		if ( ! is_array( $brand ) || empty( $brand['fonts'] ) || ! is_array( $brand['fonts'] ) || is_dir( Core::instance()->path() . '/fonts' ) ) {
			return $brand;
		}
		$site = array();
		foreach ( \Cusmin\Core\V1\Fonts::site_families() as $f ) {
			if ( $f['faces'] ) {
				$site[ strtolower( $f['name'] ) ] = $f['name'];
			}
		}
		foreach ( $brand['fonts'] as $role => $spec ) {
			if ( ! is_array( $spec ) || ! isset( $spec['source'] ) || 'bundled' !== $spec['source'] ) {
				continue;
			}
			$key                     = strtolower( isset( $spec['family'] ) ? (string) $spec['family'] : '' );
			$brand['fonts'][ $role ] = isset( $site[ $key ] )
				? array_merge( $spec, array( 'family' => $site[ $key ], 'source' => 'library' ) )
				: array_merge( $spec, array( 'family' => 'system-sans', 'source' => 'system' ) );
		}
		return $brand;
	}

	/**
	 * This edition has no dark mode and no custom CSS: they are left out of the compiled page.
	 * The stored design keeps whatever it holds, so the full edition shows it again.
	 */
	public static function compile_document( $doc, $name ) {
		if ( 'login' !== $name || ! is_array( $doc ) ) {
			return $doc;
		}
		$doc['css'] = '';
		if ( isset( $doc['content'] ) && is_array( $doc['content'] ) ) {
			$doc['content']['dark_mode'] = 'off';
		}
		return $doc;
	}

	/** "Design" next to Deactivate on the Plugins screen. */
	public static function action_links( $links ) {
		if ( Core::can() ) {
			array_unshift( $links, '<a href="' . esc_url( Editor::url() ) . '">' . esc_html__( 'Design', 'cusmin-login' ) . '</a>' );
		}
		return $links;
	}

	/**
	 * The login content (merged with defaults) as compiled, read once per request.
	 *
	 * @return array
	 */
	public static function content() {
		if ( null === self::$content ) {
			$entry         = Documents::compiled( 'login' );
			$content       = isset( $entry['content'] ) && is_array( $entry['content'] ) ? $entry['content'] : array();
			self::$content = $content ? $content : self::defaults_content();
		}
		return self::$content;
	}

	/** Content of the default login document (used when compiling failed). */
	private static function defaults_content() {
		$doc = Documents::initial( 'login' );
		return isset( $doc['content'] ) && is_array( $doc['content'] ) ? $doc['content'] : array();
	}

	/** A value from the login content by dotted path. */
	public static function get( $path, $fallback = null ) {
		$value = self::content();
		foreach ( explode( '.', $path ) as $key ) {
			if ( ! is_array( $value ) || ! array_key_exists( $key, $value ) ) {
				return $fallback;
			}
			$value = $value[ $key ];
		}
		return $value;
	}

	/**
	 * A text the owner wrote (this edition has one: "back_to_site"), or '' to keep the WordPress
	 * text. Translatable through WPML and Polylang (string package "Cusmin Login"), and filterable.
	 */
	public static function text( $key ) {
		$text = 'back_to_site' === $key ? self::get( 'texts.' . $key, '' ) : '';
		$text = is_string( $text ) ? trim( $text ) : '';
		if ( '' !== $text ) {
			$text = (string) apply_filters( 'wpml_translate_single_string', $text, 'Cusmin Login', $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's documented hook.
		}
		return (string) apply_filters( 'cusmin_login_text', $text, $key );
	}

	/** After a save: forget this request's content and register texts for translation plugins. */
	public static function saved( $name, $doc ) {
		if ( 'login' !== $name && 'brand' !== $name ) {
			return;
		}
		self::$content = null;
		self::$stored  = null;
		$text          = isset( $doc['content']['texts']['back_to_site'] ) ? $doc['content']['texts']['back_to_site'] : '';
		if ( 'login' === $name && is_string( $text ) && '' !== trim( $text ) ) {
			do_action( 'wpml_register_single_string', 'Cusmin Login', 'back_to_site', $text ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's documented hook.
		}
	}

	/** Forgets the cached content (tests, preview). */
	public static function reset() {
		self::$content = null;
		self::$stored  = null;
	}

	/**
	 * $current with $changes merged in (objects merge, other values replace). A token set to null
	 * is removed, so the brand value applies again.
	 */
	public static function merge_design( $current, $changes ) {
		$doc = Util::merge( $current, $changes );
		if ( isset( $doc['tokens'] ) && is_array( $doc['tokens'] ) ) {
			$doc['tokens'] = array_filter(
				$doc['tokens'],
				static function ( $v ) {
					return null !== $v;
				}
			);
		}
		return $doc;
	}
}
