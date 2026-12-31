<?php
/**
 * Cusmin Login 1.0 kept a handful of settings in one option. When 2.0 updates over it, the settings become the login design once, on the
 * first request: the logo goes to the brand kit, colors become this screen's overrides, and the
 * 1.0 option is kept as a backup and removed. A login design that already exists is never touched.
 *
 * @package Cusmin\Login
 */

namespace Cusmin\Login;

use Cusmin\Core\V1\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Slim {

	/** The 1.0 option. */
	const OPTION = 'cusmin_login_settings';

	/** What it held, with the time and the outcome, after the move. Deleted on uninstall. */
	const BACKUP = 'cusmin_login_settings_backup';

	/** One request moves the settings; a lock older than this is left over from a failed one. */
	const LOCK  = 'cusmin_login_slim_lock';
	const STALE = 60;

	/** 1.0 corners → the shape.radius token. */
	const CORNERS = array(
		'square' => 'none',
		'soft'   => 'soft',
		'round'  => 'round',
	);

	/**
	 * What WordPress showed where 1.0 left a setting empty. The move saves these too, so a brand
	 * kit made later does not change the page (1.0 never read one).
	 */
	const WP_COLORS = array(
		'colors.background' => '#F0F0F1',
		'colors.surface'    => '#FFFFFF',
		'colors.primary'    => '#3858E9',
		'colors.text'       => '#3C434A',
	);

	/** 1.0 colors → this screen's color overrides. */
	const COLORS = array(
		'background_color' => 'colors.background',
		'form_color'       => 'colors.surface',
		'button_color'     => 'colors.primary',
		'text_color'       => 'colors.text',
	);

	public static function hooks() {
		// After core registers its documents (init, 10).
		add_action( 'init', array( __CLASS__, 'maybe_migrate' ), 20 );
	}

	/** On every request, one option read: the work happens once, when the 1.0 settings are there. */
	public static function maybe_migrate() {
		$settings = get_option( self::OPTION, null );
		if ( ! is_array( $settings ) || ! self::lock() ) {
			return;
		}
		$result = self::migrate( $settings );
		if ( ! is_wp_error( $result ) ) {
			delete_option( self::LOCK );
		}
		// On an error the lock stays: the next try comes when it is stale, not on every request.
	}

	/** True when this request may move the settings. */
	private static function lock() {
		if ( add_option( self::LOCK, time(), '', false ) ) {
			return true;
		}
		$since = (int) get_option( self::LOCK, 0 );
		if ( $since > time() - self::STALE ) {
			return false;
		}
		update_option( self::LOCK, time(), false );
		return true;
	}

	/**
	 * What the 1.0 settings become in the login document, without saving anything.
	 *
	 * @param array $s The 1.0 option.
	 * @return array { changes: array merged into the login document, logo: int attachment id or 0 }
	 */
	public static function plan( $s ) {
		$s       = is_array( $s ) ? $s : array();
		$changes = array(
			// Version 1.0 had no dark mode and kept the WordPress arrangement (logo above, the form in
			// its box, a button beside "Remember Me"): keep the page as it looked.
			'content' => array(
				'dark_mode' => 'off',
				'layout'    => 'classic',
				'card'      => array(
					'style' => 'flat',
					'width' => 320,
				),
				'button'    => array( 'width' => 'auto' ),
			),
		);

		$logo = isset( $s['logo_id'] ) ? absint( $s['logo_id'] ) : 0;
		$logo = $logo && wp_attachment_is_image( $logo ) ? $logo : 0;
		if ( $logo ) {
			$changes['content']['logo']['source'] = 'brand';
			$height                               = isset( $s['logo_height'] ) ? absint( $s['logo_height'] ) : 0;
			if ( $height >= 24 && $height <= 160 ) {
				$changes['content']['logo']['height'] = $height;
			}
		} else {
			$changes['content']['logo']['source'] = 'wordpress'; // Version 1.0 showed the WordPress logo.
		}

		$link = isset( $s['logo_link'] ) ? esc_url_raw( trim( (string) $s['logo_link'] ), array( 'http', 'https' ) ) : '';
		if ( '' === $link || untrailingslashit( $link ) === untrailingslashit( home_url( '/' ) ) ) {
			$changes['content']['logo']['link'] = 'home';
		} elseif ( strlen( $link ) <= 300 ) {
			$changes['content']['logo']['link'] = $link;
		}

		// Settings 1.0 left empty (WordPress showed its own look there): WordPress colors, not the brand
		// kit's, and Front::look_css() keeps the WordPress look for them.
		$wp = array();
		foreach ( self::COLORS as $key => $token ) {
			$hex = isset( $s[ $key ] ) ? self::hex( $s[ $key ] ) : '';
			if ( '' === $hex ) {
				$wp[] = substr( $key, 0, strpos( $key, '_' ) );
				$hex  = self::WP_COLORS[ $token ];
			}
			$changes['tokens'][ $token ] = $hex;
		}
		// Version 1.0 picked the button text by contrast; WordPress has white.
		$changes['tokens']['colors.on_primary'] = in_array( 'button', $wp, true ) ? '#FFFFFF' : self::readable( $changes['tokens']['colors.primary'] );

		$image = isset( $s['background_image_id'] ) ? absint( $s['background_image_id'] ) : 0;
		if ( $image && wp_attachment_is_image( $image ) ) {
			$changes['content']['background'] = array(
				'source'   => 'own',
				'type'     => 'image',
				'image_id' => $image,
				'overlay'  => 0,
			);
		} else {
			$changes['content']['background'] = array(
				'source' => 'own',
				'type'   => 'color',
			);
		}

		$corners = isset( $s['corners'] ) ? (string) $s['corners'] : '';
		if ( isset( self::CORNERS[ $corners ] ) ) {
			$changes['tokens']['shape.radius'] = self::CORNERS[ $corners ];
		} else {
			$changes['tokens']['shape.radius'] = 'none';
			$wp[]                             = 'corners';
		}
		$changes['content']['look_1_0_wp'] = $wp;
		// The rest of the 1.0 page was WordPress too: its fonts, shadow and spacing, whatever the kit says.
		$changes['tokens']['shape.shadow']       = 'subtle';
		$changes['tokens']['shape.density']      = 'comfortable';
		$changes['tokens']['fonts.body.family']    = 'system-sans';
		$changes['tokens']['fonts.heading.family'] = 'system-sans';

		if ( ! empty( $s['hide_back_to_site'] ) ) {
			$changes['content']['links']['back_to_site'] = false;
		}
		if ( ! empty( $s['hide_lost_password'] ) ) {
			$changes['content']['links']['lost_password'] = false;
		}

		return array(
			'changes' => $changes,
			'logo'    => $logo,
		);
	}

	/**
	 * Moves the 1.0 settings into the login design (unless one exists), then backs the option up
	 * and removes it.
	 *
	 * @param array $settings The 1.0 option.
	 * @return string|\WP_Error 'migrated' or 'kept' (a login design existed and stays as it is).
	 */
	public static function migrate( $settings ) {
		$outcome = 'kept';
		if ( null === Documents::get( 'login' ) ) {
			$plan    = self::plan( $settings );
			$changes = $plan['changes'];

			if ( $plan['logo'] ) {
				$brand = Documents::document( 'brand' );
				if ( ! isset( $brand['identity']['logo'] ) || ! is_array( $brand['identity']['logo'] ) ) {
					$brand['identity']['logo'] = array();
				}
				$kit = isset( $brand['identity']['logo']['id'] ) ? absint( $brand['identity']['logo']['id'] ) : 0;
				if ( $kit && $kit !== $plan['logo'] ) {
					// The brand kit keeps its own logo; only the login page keeps the 1.0 one.
					$changes['content']['logo']['image_id'] = $plan['logo'];
				} elseif ( ! $kit ) {
					$brand['identity']['logo']['id'] = $plan['logo'];
					if ( is_wp_error( Documents::save( 'brand', $brand, 'migration' ) ) ) {
						// The design still comes over; the logo can be chosen in the brand kit.
						$changes['content']['logo']['source'] = 'wordpress';
						unset( $changes['content']['logo']['height'] );
					}
				}
			}

			$doc   = Plugin::merge_design( Documents::document( 'login' ), $changes );
			$saved = Documents::save( 'login', $doc, 'migration' );
			if ( is_wp_error( $saved ) ) {
				return $saved; // The 1.0 option stays for the next try.
			}
			$outcome = 'migrated';
		}

		update_option(
			self::BACKUP,
			array(
				'settings' => $settings,
				'outcome'  => $outcome,
				'time'     => time(),
			),
			false
		);
		delete_option( self::OPTION );
		return $outcome;
	}

	/** #abc or #aabbcc as #AABBCC, anything else ''. */
	private static function hex( $color ) {
		$color = trim( (string) $color );
		if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $color, $m ) ) {
			$color = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
		}
		return preg_match( '/^#[0-9a-f]{6}$/i', $color ) ? strtoupper( $color ) : '';
	}

	/** Dark or white text, whichever reads better on $hex (WCAG contrast), as version 1.0 did. */
	private static function readable( $hex ) {
		$l     = self::luminance( $hex );
		$ratio = static function ( $a, $b ) {
			return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
		};
		return $ratio( $l, self::luminance( '#1D2327' ) ) >= $ratio( $l, 1.0 ) ? '#1D2327' : '#FFFFFF';
	}

	private static function luminance( $hex ) {
		$sum = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
			$c    = hexdec( substr( $hex, 1 + 2 * $i, 2 ) ) / 255;
			$c    = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
			$sum += $w * $c;
		}
		return $sum;
	}
}
