<?php
/**
 * Runs when the plugin is deleted.
 *
 * @package Inseamly
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-inseamly-connection.php';

/**
 * Disconnects one site and deletes what the plugin saved.
 *
 * @return void
 */
function inseamly_uninstall_site() {
	Inseamly_Connection::disconnect();
	delete_option( Inseamly_Connection::OPTION );
}

if ( is_multisite() ) {
	$inseamly_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $inseamly_sites as $inseamly_site ) {
		switch_to_blog( $inseamly_site );
		inseamly_uninstall_site();
		restore_current_blog();
	}
} else {
	inseamly_uninstall_site();
}
