<?php
/**
 * Plugin Name: Torna Demo Protection
 * Description: Blocks standard WordPress capability checks for plugin activation/deactivation and theme switching on the academic demo.
 * Version: 1.0.0
 *
 * Install this file in wp-content/mu-plugins/. Remove it through the hosting
 * File Manager to restore the standard WordPress capabilities.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deny only the WordPress capabilities that can change active plugins/themes.
 * Torna application roles and capabilities are intentionally left untouched.
 *
 * @param string[] $caps    Primitive capabilities required for the request.
 * @param string   $cap     Capability being checked.
 * @param int      $user_id User whose capability is being checked.
 * @param array    $args    Additional capability-check arguments.
 * @return string[]
 */
function torna_demo_protection_map_meta_cap( $caps, $cap, $user_id, $args ) {
	$blocked_caps = array(
		'activate_plugins',
		'deactivate_plugins',
		'switch_themes',
	);

	if ( in_array( $cap, $blocked_caps, true ) ) {
		return array( 'do_not_allow' );
	}

	return $caps;
}

add_filter( 'map_meta_cap', 'torna_demo_protection_map_meta_cap', 9999, 4 );
