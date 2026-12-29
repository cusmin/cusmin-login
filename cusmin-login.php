<?php
/**
 * Plugin Name:       Cusmin Login
 * Plugin URI:        https://cusmin.com/login
 * Description:       Your brand on the WordPress login page in a minute: logo, colors, background image and rounded corners.
 * Version:           1.0.0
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

// Another copy of Cusmin Login is already loaded: it handles the login page.
if ( defined( 'CUSMIN_LOGIN_FILE' ) ) {
	return;
}

define( 'CUSMIN_LOGIN_VERSION', '1.0.0' );
define( 'CUSMIN_LOGIN_FILE', __FILE__ );

require_once __DIR__ . '/src/Settings.php';
require_once __DIR__ . '/src/Login.php';

Cusmin\Login\Settings::hooks();
Cusmin\Login\Login::hooks();
