<?php
/**
 * Taxonomie « services » : page d'un service (liste de ses contacts) et liste des services.
 *
 * - /services/{service}/ : taxonomy-services.php liste toutes les fiches contact du service,
 *   triées par nom, sans pagination.
 * - /services/ : page WordPress ordinaire (slug « services ») contenant le texte d'introduction
 *   et le shortcode [ssrw_liste_services].
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

const ASTRA_SSRW_SERVICES_TAXONOMY = 'services';

/**
 * Page d'un service : uniquement les fiches contact (la taxonomie pourra aussi classer des pages),
 * toutes sur une page, par ordre alphabétique.
 *
 * @param WP_Query $query Requête.
 */
function astra_ssrw_services_query( $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_tax( ASTRA_SSRW_SERVICES_TAXONOMY ) ) {
		return;
	}

	$query->set( 'post_type', ASTRA_SSRW_CONTACT_POST_TYPE );
	$query->set( 'posts_per_page', -1 );
	$query->set( 'orderby', 'title' );
	$query->set( 'order', 'ASC' );
}
add_action( 'pre_get_posts', 'astra_ssrw_services_query' );

/**
 * Shortcode [ssrw_liste_services] : liste des services ayant au moins une fiche contact.
 *
 * Attributs :
 * - format="liste" (défaut) : liste verticale ; format="grille" : cartes côte à côte ;
 * - vides="oui" : inclure aussi les services sans contact.
 *
 * @param array|string $atts Attributs.
 */
function astra_ssrw_services_list( $atts ): string {
	$atts   = shortcode_atts(
		array(
			'format' => 'liste',
			'vides'  => 'non',
		),
		(array) $atts,
		'ssrw_liste_services'
	);
	$format = in_array( $atts['format'], array( 'liste', 'grille' ), true ) ? $atts['format'] : 'liste';
	$terms  = get_terms(
		array(
			'taxonomy'   => ASTRA_SSRW_SERVICES_TAXONOMY,
			'hide_empty' => 'oui' !== $atts['vides'],
			'orderby'    => 'name',
		)
	);

	if ( is_wp_error( $terms ) || array() === $terms ) {
		return '<p>' . esc_html__( 'Aucun service pour le moment.', 'astra-ssrw' ) . '</p>';
	}

	$html = '<ul class="ssrw-services ssrw-services--' . esc_attr( $format ) . '">';
	foreach ( $terms as $term ) {
		$html .= '<li class="ssrw-services__item"><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a></li>';
	}

	return $html . '</ul>';
}
add_shortcode( 'ssrw_liste_services', 'astra_ssrw_services_list' );

/**
 * Icône enveloppe (décorative).
 */
function astra_ssrw_envelope_icon(): string {
	return '<svg class="ssrw-icon" aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>';
}
