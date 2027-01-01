<?php
/**
 * Deleting Cusmin Login removes its own settings and the compiled login CSS, on every site of a
 * network. The login design itself (a Cusmin document with its history) stays, so installing the
 * plugin again brings it back, unless "Delete my designs too" is ticked under Plugin settings on
 * that site, or CUSMIN_LOGIN_DELETE_DESIGN is true in wp-config.php. When this is the last Cusmin
 * plugin and the design goes, the brand kit goes too. While AGCA 8 is installed (active or not) the login
 * design is AGCA's too, so it stays either way. The rule is shared: lib/cusmin-core/src/Uninstall.php.
 *
 * @package Cusmin\Login
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! is_readable( __DIR__ . '/lib/cusmin-core/src/Uninstall.php' ) ) {
	return; // The shared library is missing, so there is nothing to tidy with it.
}
require_once __DIR__ . '/lib/cusmin-core/src/Uninstall.php';

// An active plugin with an older core (before 1.2.0) may have loaded its Uninstall first; that one does
// not know AGCA 8 shares the login design, so while AGCA 8 is installed the design is left out here.
$cusmin_login_documents = array( 'login' );
if ( ! method_exists( '\Cusmin\Core\V1\Uninstall', 'used_by' ) ) {
	foreach ( (array) glob( trailingslashit( WP_PLUGIN_DIR ) . '*/src/LoginDesign.php' ) as $cusmin_login_user ) {
		if ( $cusmin_login_user && dirname( dirname( $cusmin_login_user ) ) !== __DIR__ ) {
			$cusmin_login_documents = array();
		}
	}
}

\Cusmin\Core\V1\Uninstall::run(
	'cusmin-login',
	$cusmin_login_documents,
	static function () {
		delete_option( 'cusmin_wp_look_cusmin-login' );

		// The 1.0 settings (if 2.0 never took them over) and their backup are the design too: they go
		// only with it, so a site that keeps its designs gets its 1.0 look back on a reinstall.
		delete_option( 'cusmin_login_slim_lock' );
		if ( \Cusmin\Core\V1\Uninstall::wants_designs_deleted( 'cusmin-login' ) ) {
			delete_option( 'cusmin_login_settings' );
			delete_option( 'cusmin_login_settings_backup' );
		}
	}
);
