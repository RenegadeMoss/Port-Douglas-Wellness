<?php
/**
 * Port Douglas Wellness theme setup.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
} );

/** Load the brand fonts (Alegreya Sans for headings, Jost for body) and the theme stylesheet. */
function pdw_assets() {
	wp_enqueue_style( 'pdw-fonts', 'https://fonts.googleapis.com/css2?family=Alegreya+Sans:wght@300;400&family=Jost:wght@300;400;500&display=swap', array(), null );
	wp_enqueue_style( 'pdw-style', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'pdw_assets' );
add_action( 'enqueue_block_editor_assets', function () {
	wp_enqueue_style( 'pdw-fonts', 'https://fonts.googleapis.com/css2?family=Alegreya+Sans:wght@300;400&family=Jost:wght@300;400;500&display=swap', array(), null );
} );

/** Pattern category for the theme's own sections. */
add_action( 'init', function () {
	register_block_pattern_category( 'pdw', array( 'label' => __( 'Port Douglas Wellness', 'pdw' ) ) );
} );
