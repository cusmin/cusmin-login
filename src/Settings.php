<?php
/**
 * The settings: one option, the screen under Appearance → Login screen (Settings API, one form
 * shown in tabs), and the rules every value passes before it is stored.
 *
 * @package Cusmin\Login
 */

namespace Cusmin\Login;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings {

	const OPTION = 'cusmin_login_settings';
	const GROUP  = 'cusmin_login';
	const PAGE   = 'cusmin-login';

	/** Corner styles: key => radius of the form in pixels ('' keeps WordPress's). */
	const CORNERS = array(
		''       => null,
		'square' => 0,
		'soft'   => 8,
		'round'  => 16,
	);

	const COLORS = array( 'background_color', 'form_color', 'button_color', 'text_color' );

	/** Tab key => settings section. All tabs are one form, so Save keeps every field. */
	const TABS = array(
		'logo'   => 'cusmin_logo',
		'colors' => 'cusmin_look',
		'links'  => 'cusmin_links',
	);

	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CUSMIN_LOGIN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/** What a site starts with: everything off, the WordPress login page unchanged. */
	public static function defaults() {
		return array(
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
	}

	/** The stored settings, cleaned again on read (an option can be changed outside this screen). */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $stored ) ? $stored : array() );
	}

	/**
	 * Every value checked against its own rule; anything unknown is dropped.
	 *
	 * @param mixed $input Submitted or stored values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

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
		foreach ( self::COLORS as $key ) {
			$color = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_hex_color( trim( $input[ $key ] ) ) : '';
			if ( $color && 4 === strlen( $color ) ) {
				$color = '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3];
			}
			$out[ $key ] = $color ? strtoupper( $color ) : '';
		}
		if ( isset( $input['corners'] ) && is_string( $input['corners'] ) && array_key_exists( $input['corners'], self::CORNERS ) ) {
			$out['corners'] = $input['corners'];
		}
		foreach ( array( 'hide_back_to_site', 'hide_lost_password' ) as $key ) {
			$out[ $key ] = ! empty( $input[ $key ] );
		}
		return $out;
	}

	public static function menu() {
		add_theme_page(
			__( 'Login screen', 'cusmin-login' ),
			__( 'Login screen', 'cusmin-login' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	public static function url() {
		return admin_url( 'themes.php?page=' . self::PAGE );
	}

	/** "Settings" next to Deactivate on the Plugins screen. */
	public static function action_links( $links ) {
		if ( current_user_can( 'manage_options' ) ) {
			array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'cusmin-login' ) . '</a>' );
		}
		return $links;
	}

	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);

		add_settings_section( 'cusmin_logo', __( 'Logo', 'cusmin-login' ), '__return_false', self::PAGE );
		self::field( 'logo_id', __( 'Logo image', 'cusmin-login' ), 'image', 'cusmin_logo', __( 'Without one, the WordPress logo is shown.', 'cusmin-login' ) );
		self::field( 'logo_height', __( 'Logo height', 'cusmin-login' ), 'height', 'cusmin_logo' );
		self::field( 'logo_link', __( 'Logo link', 'cusmin-login' ), 'link', 'cusmin_logo', __( 'Leave empty to link to your site.', 'cusmin-login' ) );

		add_settings_section( 'cusmin_look', __( 'Colors and background', 'cusmin-login' ), '__return_false', self::PAGE );
		self::field( 'background_color', __( 'Background color', 'cusmin-login' ), 'color', 'cusmin_look' );
		self::field( 'background_image_id', __( 'Background image', 'cusmin-login' ), 'image', 'cusmin_look', __( 'Covers the whole page. A large, calm photo works best.', 'cusmin-login' ) );
		self::field( 'form_color', __( 'Form color', 'cusmin-login' ), 'color', 'cusmin_look' );
		self::field( 'text_color', __( 'Form text color', 'cusmin-login' ), 'color', 'cusmin_look' );
		self::field( 'button_color', __( 'Button color', 'cusmin-login' ), 'color', 'cusmin_look', __( 'The button text turns dark or light to stay readable.', 'cusmin-login' ) );
		self::field( 'corners', __( 'Corners', 'cusmin-login' ), 'corners', 'cusmin_look' );

		add_settings_section( 'cusmin_links', __( 'Links below the form', 'cusmin-login' ), '__return_false', self::PAGE );
		self::field( 'hide_back_to_site', __( 'Go to site', 'cusmin-login' ), 'hide', 'cusmin_links', __( 'Hide the “Go to site” link', 'cusmin-login' ) );
		self::field( 'hide_lost_password', __( 'Lost password', 'cusmin-login' ), 'hide', 'cusmin_links', __( 'Hide the “Lost your password?” link', 'cusmin-login' ) );
	}

	private static function field( $key, $label, $type, $section, $help = '' ) {
		add_settings_field(
			'cusmin_' . $key,
			$label,
			array( __CLASS__, 'render_field' ),
			self::PAGE,
			$section,
			array(
				'key'       => $key,
				'type'      => $type,
				'help'      => $help,
				'label_for' => in_array( $type, array( 'image', 'hide' ), true ) ? '' : 'cusmin_' . $key,
			)
		);
	}

	public static function assets( $hook ) {
		if ( 'appearance_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'cusmin-login-settings', plugins_url( 'admin/settings.css', CUSMIN_LOGIN_FILE ), array(), CUSMIN_LOGIN_VERSION );
		wp_enqueue_script( 'cusmin-login-settings', plugins_url( 'admin/settings.js', CUSMIN_LOGIN_FILE ), array( 'jquery', 'wp-color-picker' ), CUSMIN_LOGIN_VERSION, true );
		wp_localize_script(
			'cusmin-login-settings',
			'cusminLogin',
			array(
				'choose' => __( 'Choose image', 'cusmin-login' ),
				'use'    => __( 'Use this image', 'cusmin-login' ),
			)
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Login screen', 'cusmin-login' ) . '</h1>';
		settings_errors(); // Only Settings screens print "Settings saved." by themselves.
		echo '<p>' . esc_html__( 'Put your brand on the WordPress login page. Empty fields keep the WordPress look.', 'cusmin-login' ) . ' ';
		echo '<a href="' . esc_url( wp_login_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview login page', 'cusmin-login' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'cusmin-login' ) . '</span></a></p>';
		$tab = self::tab();
		// Without JavaScript the tabs stay hidden and every section shows, one after another.
		echo '<nav class="nav-tab-wrapper cusmin-tabs" aria-label="' . esc_attr__( 'Login screen sections', 'cusmin-login' ) . '">';
		foreach ( self::tab_labels() as $key => $label ) {
			$current = $key === $tab;
			echo '<a href="' . esc_url( add_query_arg( 'tab', $key, self::url() ) ) . '" class="nav-tab' . ( $current ? ' nav-tab-active' : '' ) . '" data-tab="' . esc_attr( $key ) . '"' . ( $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		echo '<form action="options.php" method="post" class="cusmin-form">';
		settings_fields( self::GROUP );
		foreach ( self::TABS as $key => $section ) {
			echo '<section class="cusmin-panel' . ( $key === $tab ? ' is-active' : '' ) . '" data-tab="' . esc_attr( $key ) . '">';
			echo '<h2 class="cusmin-panel-title">' . esc_html( self::tab_labels()[ $key ] ) . '</h2>';
			echo '<table class="form-table" role="presentation">';
			do_settings_fields( self::PAGE, $section );
			echo '</table></section>';
		}
		submit_button();
		echo '</form></div>';
	}

	private static function tab_labels() {
		return array(
			'logo'   => __( 'Logo', 'cusmin-login' ),
			'colors' => __( 'Colors and background', 'cusmin-login' ),
			'links'  => __( 'Links below the form', 'cusmin-login' ),
		);
	}

	/** The open tab: ?tab= (kept after Save), else the first. */
	private static function tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks which tab shows.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		return isset( self::TABS[ $tab ] ) ? $tab : 'logo';
	}

	/** One field, by type. Every value is escaped where it is printed. */
	public static function render_field( $args ) {
		$key      = $args['key'];
		$settings = self::get();
		$value    = $settings[ $key ];
		$name     = self::OPTION . '[' . $key . ']';
		$id       = 'cusmin_' . $key;
		$help     = $args['help'];

		switch ( $args['type'] ) {
			case 'image':
				$src = $value ? wp_get_attachment_image_url( $value, 'medium' ) : '';
				echo '<div class="cusmin-image">';
				echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ? $value : '' ) . '">';
				echo '<img' . ( $src ? ' src="' . esc_url( $src ) . '"' : '' ) . ' alt="" style="display:' . ( $src ? 'block' : 'none' ) . ';max-width:240px;max-height:120px;margin-bottom:8px;background:#f0f0f1">';
				echo '<button type="button" class="button cusmin-image-choose">' . esc_html__( 'Choose image', 'cusmin-login' ) . '</button> ';
				echo '<button type="button" class="button-link cusmin-image-remove"' . ( $value ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'cusmin-login' ) . '</button>';
				echo '</div>';
				break;
			case 'height':
				echo '<input type="number" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" min="24" max="160" step="1"> px';
				break;
			case 'link':
				echo '<input type="url" class="regular-text code" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( home_url( '/' ) ) . '">';
				break;
			case 'color':
				echo '<input type="text" class="cusmin-color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" maxlength="7">';
				break;
			case 'corners':
				$labels = array(
					''       => __( 'WordPress default', 'cusmin-login' ),
					'square' => __( 'Square', 'cusmin-login' ),
					'soft'   => __( 'Soft', 'cusmin-login' ),
					'round'  => __( 'Round', 'cusmin-login' ),
				);
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $labels as $option => $label ) {
					echo '<option value="' . esc_attr( $option ) . '"' . selected( $value, $option, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;
			case 'hide':
				echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( $value, true, false ) . '> ' . esc_html( $help ) . '</label>';
				return;
		}
		if ( '' !== $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
	}
}
