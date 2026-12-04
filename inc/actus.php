<?php
/**
 * Accueil des membres connectés (page « Espace agent ») :
 *
 * - [ssrw_notifications] : tous les avis actifs « Urgent » et « Important », en notifications
 *   compactes, sans titre de section ; rien s'il n'y en a pas.
 * - [ssrw_actus nombre="3"] : les N derniers avis actifs « Information » en cartes, puis le lien
 *   « Toutes les actualités » vers /avis/.
 *
 * Tous les avis sont affichés, qu'ils soient visibles ou non pour les non connectés : ces
 * shortcodes ne rendent donc rien pour un visiteur non connecté, même placés sur une page publique.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendu de [ssrw_notifications].
 */
function astra_ssrw_notifications_shortcode(): string {
	if ( ! is_user_logged_in() ) {
		return '';
	}

	$important = astra_ssrw_avis_actifs( false, array( 'urgent', 'important' ) );

	return $important ? '<div class="ssrw-notifications">' . astra_ssrw_avis_render_list( $important, true, 0 ) . '</div>' : '';
}
add_shortcode( 'ssrw_notifications', 'astra_ssrw_notifications_shortcode' );

/**
 * Rendu de [ssrw_actus].
 *
 * @param array|string $atts Attributs : nombre (actualités affichées, 3 par défaut).
 */
function astra_ssrw_actus_shortcode( $atts ): string {
	if ( ! is_user_logged_in() ) {
		return '';
	}

	$atts    = shortcode_atts( array( 'nombre' => 3 ), is_array( $atts ) ? $atts : array(), 'ssrw_actus' );
	$actus   = astra_ssrw_avis_actifs( false, array( 'info' ), max( 1, absint( $atts['nombre'] ) ) );
	$all_url = get_post_type_archive_link( ASTRA_SSRW_AVIS_POST_TYPE );

	$out = '<section class="ssrw-actus">'
		. '<h2>' . esc_html__( 'Actualités', 'astra-ssrw' ) . '</h2>'
		. ( $actus
			? astra_ssrw_avis_render_grid( $actus )
			: '<p class="ssrw-actus__empty">' . esc_html__( 'Aucune actualité pour le moment.', 'astra-ssrw' ) . '</p>' );

	if ( $all_url ) {
		$out .= '<p class="ssrw-actus__all"><a href="' . esc_url( $all_url ) . '">' . esc_html__( 'Toutes les actualités', 'astra-ssrw' ) . '</a></p>';
	}

	return $out . '</section>';
}
add_shortcode( 'ssrw_actus', 'astra_ssrw_actus_shortcode' );
