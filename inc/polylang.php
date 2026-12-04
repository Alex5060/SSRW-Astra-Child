<?php
/**
 * Compléments Polylang (langue définie par le contenu).
 *
 * Une archive (Wal+, tourisme, avis…) n'a pas de langue propre : sans ?lang= dans son lien,
 * Polylang l'affiche dans la langue par défaut. Les liens d'archive des types traduits
 * reçoivent donc la langue courante (menus, liens « Toutes les offres »…).
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ajoute la langue courante au lien d'archive d'un type de contenu traduit.
 *
 * @param string $link      Lien de l'archive.
 * @param string $post_type Type de contenu.
 */
function astra_ssrw_archive_link_language( $link, $post_type ): string {
	$link = (string) $link;
	if ( ! function_exists( 'PLL' ) || ! function_exists( 'pll_current_language' ) || ! pll_is_translated_post_type( (string) $post_type ) ) {
		return $link;
	}

	$language = PLL()->model->get_language( (string) pll_current_language() );

	return $language ? (string) PLL()->links_model->add_language_to_link( $link, $language ) : $link;
}
add_filter( 'post_type_archive_link', 'astra_ssrw_archive_link_language', 20, 2 );
