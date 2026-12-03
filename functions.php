<?php
/**
 * Thème enfant SSRW (Astra).
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/menus.php';

/**
 * Charge les traductions du thème enfant.
 */
function astra_ssrw_setup(): void {
	load_child_theme_textdomain( 'astra-ssrw', get_stylesheet_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'astra_ssrw_setup' );

/**
 * Charge la feuille de style du thème enfant après celle d'Astra.
 *
 * Astra charge déjà sa propre feuille (astra-theme-css) : inutile de la recharger ici.
 */
function astra_ssrw_enqueue_styles(): void {
	wp_enqueue_style(
		'astra-ssrw',
		get_stylesheet_uri(),
		array( 'astra-theme-css' ),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'astra_ssrw_enqueue_styles', 15 );
