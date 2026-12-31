<?php
/**
 * Plugin Name:       Cusmin Login
 * Plugin URI:        https://cusmin.com/login
 * Description:       Design your login page from your brand: your logo, colors and background, six layouts, the links you want, a live preview and history.
 * Version:           2.0.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            Cusmin
 * Author URI:        https://cusmin.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cusmin-login
 *
 * @package Cusmin\Login
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CUSMIN_LOGIN_VERSION', '2.0.0' );
define( 'CUSMIN_LOGIN_FILE', __FILE__ );

// The login screen's templates, defaults, schema and preview markup live in this plugin (screen/).
add_filter(
	'cusmin_screen_folders',
	static function ( $folders ) {
		$folders          = is_array( $folders ) ? $folders : array();
		$folders['login'] = __DIR__ . '/screen';
		return $folders;
	}
);

// The shared core (brand kit, documents, renderer). The newest bundled copy of any Cusmin plugin loads.
require_once __DIR__ . '/lib/cusmin-core/cusmin-core.php';

require_once __DIR__ . '/src/Plugin.php';

// Core loads on plugins_loaded; when this plugin is activated later in a request, it may already have.
if ( did_action( 'cusmin_core_loaded' ) && class_exists( 'Cusmin\\Core\\V1\\Core' ) ) {
	Cusmin\Login\Plugin::boot( Cusmin\Core\V1\Core::instance() );
} else {
	add_action( 'cusmin_core_loaded', array( 'Cusmin\\Login\\Plugin', 'boot' ) );
}
