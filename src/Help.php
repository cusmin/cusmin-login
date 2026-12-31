<?php
/**
 * The "?" notes on the login editor: what each setting does, checked against core's login templates
 * (screen/templates/login/*.css.tpl).
 *
 * @package CusminLogin
 */

namespace Cusmin\Login;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Help {

	/** Adds the notes to the editor screen, when the bundled core has the help (core 1.0 and later). */
	public static function enqueue() {
		if ( ! class_exists( '\\Cusmin\\Core\\V1\\Help' ) ) {
			return;
		}
		\Cusmin\Core\V1\Help::enqueue(
			self::notes(),
			plugin_dir_path( CUSMIN_LOGIN_FILE ) . 'assets/help/',
			plugins_url( 'assets/help/', CUSMIN_LOGIN_FILE ),
			'login-',
			CUSMIN_LOGIN_VERSION
		);
	}

	/** Setting path (its data-path in the editor) => note. Array( note, true ): wide pictures. */
	public static function notes() {
		return array(
			'layout'                  => array( __( 'How the login page is arranged. Centered puts the card in the middle of your background. Split gives part of the screen to a picture or color and the form to the rest. Full adds more room around the card and uses a gradient when there is no picture. Minimal drops the card and shows the form on a plain surface. Side panel puts the form in a full-height panel at one edge. Classic keeps the WordPress arrangement in your colors: the logo above, the form in its box, the links below.', 'cusmin-login' ), true ),
			'logo.source'             => __( '"Brand kit logo" uses the logo of your brand kit, so it stays the same everywhere. "Your own image" picks one for the login page only. "WordPress logo" keeps the usual W; "No logo" hides it.', 'cusmin-login' ),
			'logo.height'             => __( 'The height of the logo above the form. The width follows, so the logo is never stretched.', 'cusmin-login' ),
			'background.source'       => __( '"From your brand" uses the background of your brand kit, the same as on your other screens. A color or a picture is for the login page only.', 'cusmin-login' ),
			'background.image_id'     => __( 'Pick a picture from the media library. A wide one, about 1920 pixels across, looks sharp on most screens.', 'cusmin-login' ),
			'token:colors.primary'    => __( 'The color of buttons and links. It comes from your brand kit; a color set here is for the login page only.', 'cusmin-login' ),
			'token:colors.on_primary' => __( 'The text on buttons. Keep it light on a dark primary and dark on a light one; the contrast check below tells you if it is hard to read.', 'cusmin-login' ),
			'token:colors.background' => __( 'The color behind the box.', 'cusmin-login' ),
			'token:colors.surface'    => __( 'The color of the box around the form.', 'cusmin-login' ),
			'token:colors.text'       => __( 'The main text color in the box.', 'cusmin-login' ),
			'token:colors.muted'      => __( 'Small print, such as the "Remember Me" label.', 'cusmin-login' ),
			'token:shape.radius'      => __( 'How round the corners of the box, the fields and the button are.', 'cusmin-login' ),
			'logo.round'              => __( 'Gives the logo the same rounded corners as the box. Leave it off for a logo with a see-through background.', 'cusmin-login' ),
			'logo.link'               => __( 'Where a click on the logo goes: your homepage, nowhere, or another address.', 'cusmin-login' ),
			'links.back_to_site'      => __( 'The "← Go to …" link under the form that takes visitors back to your site.', 'cusmin-login' ),
			'texts.back_to_site'      => __( 'Your own words for the "Back to" link, for example "Back to Talvora Café". The arrow is added for you.', 'cusmin-login' ),
			'links.register_url'      => __( 'Send "Register" to your own sign-up page instead of the WordPress one. The WordPress page keeps working.', 'cusmin-login' ),
			'links.lost_password'     => __( 'The link to reset a forgotten password. Hiding it only hides the link; the reset page still works.', 'cusmin-login' ),
			'links.register'          => __( 'The sign-up link. WordPress shows it only when anyone can register.', 'cusmin-login' ),
		);
	}
}
