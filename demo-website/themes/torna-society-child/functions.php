<?php
/**
 * Torna Society Child theme setup.
 *
 * @package Torna_Society_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Enqueue shared site presentation assets and page-specific behavior. */
function torna_society_child_enqueue_assets() {
	$theme_version = wp_get_theme()->get( 'Version' );
	$theme_uri     = get_stylesheet_directory_uri();

	// This stylesheet includes the shared site header and footer styling.
	wp_enqueue_style(
		'torna-society-child-homepage',
		$theme_uri . '/assets/css/homepage.css',
		array(),
		$theme_version
	);

	if ( is_front_page() ) {
		wp_enqueue_script(
			'torna-society-child-homepage',
			$theme_uri . '/assets/js/homepage.js',
			array(),
			$theme_version,
			true
		);
	}

	if ( is_page( 'user-guide' ) ) {
		wp_enqueue_style(
			'torna-society-child-user-guide',
			$theme_uri . '/assets/css/user-guide.css',
			array( 'torna-society-child-homepage' ),
			$theme_version
		);
		wp_enqueue_script(
			'torna-society-child-user-guide',
			$theme_uri . '/assets/js/user-guide.js',
			array(),
			$theme_version,
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'torna_society_child_enqueue_assets' );