<?php
/**
 * Thème enfant SSRW (Astra).
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/periodes.php';
require_once __DIR__ . '/inc/menus.php';
require_once __DIR__ . '/inc/en-tete.php';
require_once __DIR__ . '/inc/polylang.php';
require_once __DIR__ . '/inc/contacts.php';
require_once __DIR__ . '/inc/contact-form.php';
require_once __DIR__ . '/inc/services.php';
require_once __DIR__ . '/inc/offres.php';
require_once __DIR__ . '/inc/walcome.php';
require_once __DIR__ . '/inc/avis.php';
require_once __DIR__ . '/inc/actus.php';
require_once __DIR__ . '/inc/une.php';
require_once __DIR__ . '/inc/offres-temporaires.php';
require_once __DIR__ . '/inc/accueil.php';
require_once __DIR__ . '/inc/patterns.php';
require_once __DIR__ . '/inc/newsletter.php';

/**
 * Charge les traductions du thème enfant.
 */
function astra_ssrw_setup(): void {
	load_child_theme_textdomain( 'astra-ssrw', get_stylesheet_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'astra_ssrw_setup' );

/**
 * Charge la feuille de style du thème enfant après celles d'Astra et de SSRW Connector,
 * pour que les règles du thème priment.
 *
 * Astra charge déjà sa propre feuille (astra-theme-css) : inutile de la recharger ici.
 */
function astra_ssrw_enqueue_styles(): void {
	// Fiches contact, pages des services et formulaires de la lettre d'informations : styles des formulaires de SSRW Connector (notices, grilles, boutons).
	if ( ( is_singular( ASTRA_SSRW_CONTACT_POST_TYPE ) || is_tax( ASTRA_SSRW_SERVICES_TAXONOMY ) || astra_ssrw_newsletter_on_page() ) && class_exists( '\SSRW\Connector\Front\Shortcodes' ) && method_exists( '\SSRW\Connector\Front\Shortcodes', 'enqueue_style' ) ) {
		\SSRW\Connector\Front\Shortcodes::enqueue_style();
	}

	$deps = array( 'astra-theme-css' );
	if ( wp_style_is( 'ssrw-connector', 'enqueued' ) ) {
		$deps[] = 'ssrw-connector';
	}

	wp_enqueue_style(
		'astra-ssrw',
		get_stylesheet_uri(),
		$deps,
		wp_get_theme()->get( 'Version' ) . '.' . (int) filemtime( get_stylesheet_directory() . '/style.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'astra_ssrw_enqueue_styles', 15 );
