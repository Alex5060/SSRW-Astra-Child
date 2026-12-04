<?php
/**
 * [ssrw_actus nombre="3"] : accueil des membres connectés (page « Espace agent »).
 *
 * 1. Informations importantes : tous les avis actifs « Urgent » et « Important », en encadrés.
 * 2. Actualités : les N derniers avis actifs « Information », en cartes.
 * 3. Lien « Toutes les actualités » vers /avis/.
 *
 * Tous les avis sont affichés, qu'ils soient visibles ou non pour les non connectés : le shortcode
 * ne rend donc rien pour un visiteur non connecté, même placé sur une page publique.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendu de [ssrw_actus].
 *
 * @param array|string $atts Attributs : nombre (actualités affichées, 3 par défaut).
 */
function astra_ssrw_actus_shortcode( $atts ): string {
	if ( ! is_user_logged_in() ) {
		return '';
	}

	$atts      = shortcode_atts( array( 'nombre' => 3 ), is_array( $atts ) ? $atts : array(), 'ssrw_actus' );
	$important = astra_ssrw_avis_actifs( false, array( 'urgent', 'important' ) );
	$actus     = astra_ssrw_avis_actifs( false, array( 'info' ), max( 1, absint( $atts['nombre'] ) ) );
	$all_url   = get_post_type_archive_link( ASTRA_SSRW_AVIS_POST_TYPE );

	$out = '<div class="ssrw-actus">';

	if ( $important ) {
		$out .= '<section class="ssrw-actus__section ssrw-actus__section--important">'
			. '<h2>' . esc_html__( 'Informations importantes', 'astra-ssrw' ) . '</h2>'
			. astra_ssrw_avis_render_list( $important, true )
			. '</section>';
	}

	$out .= '<section class="ssrw-actus__section">'
		. '<h2>' . esc_html__( 'Actualités', 'astra-ssrw' ) . '</h2>'
		. ( $actus
			? astra_ssrw_avis_render_grid( $actus )
			: '<p>' . esc_html__( 'Aucune actualité pour le moment.', 'astra-ssrw' ) . '</p>' );

	if ( $all_url ) {
		$out .= '<p class="ssrw-actus__all"><a href="' . esc_url( $all_url ) . '">' . esc_html__( 'Toutes les actualités', 'astra-ssrw' ) . '</a></p>';
	}

	return $out . '</section></div>';
}
add_shortcode( 'ssrw_actus', 'astra_ssrw_actus_shortcode' );
