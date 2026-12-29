<?php
/**
 * Deleting Cusmin Login removes its settings, on every site of a network. Images stay in the
 * media library.
 *
 * @package Cusmin\Login
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! is_multisite() ) {
	delete_option( 'cusmin_login_settings' );
	return;
}

$cusmin_login_sites = get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
);
foreach ( $cusmin_login_sites as $cusmin_login_site ) {
	switch_to_blog( $cusmin_login_site );
	delete_option( 'cusmin_login_settings' );
	restore_current_blog();
}
