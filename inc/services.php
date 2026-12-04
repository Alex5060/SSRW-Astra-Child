<?php
/**
 * Taxonomie « services » : page d'un service (liste de ses contacts) et liste des services.
 *
 * - /services/{service}/ : taxonomy-services.php liste toutes les fiches contact du service,
 *   triées par nom, sans pagination.
 * - /services/ : page WordPress ordinaire (slug « services ») contenant le texte d'introduction
 *   et le shortcode [ssrw_liste_services].
 *
 * Multilingue (Polylang) : les services sont traduits, les fiches contact sont communes aux
 * langues et restent classées dans les services français. La page d'un service et la liste
 * tiennent donc compte des contacts de toutes les traductions du service.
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

	// Service traduit : contacts classés dans l'une ou l'autre de ses traductions. Le service
	// affiché (titre, langue) reste celui demandé, déjà fixé comme objet de la requête.
	$term = $query->get_queried_object();
	$ids  = $term instanceof WP_Term ? astra_ssrw_term_translation_ids( $term ) : array();
	if ( count( $ids ) > 1 ) {
		$query->set( ASTRA_SSRW_SERVICES_TAXONOMY, '' );
		$query->set( 'lang', '' );
		$query->set(
			'tax_query', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Requête de la page du service.
			array(
				array(
					'taxonomy'         => ASTRA_SSRW_SERVICES_TAXONOMY,
					'field'            => 'term_id',
					'terms'            => $ids,
					'include_children' => false,
				),
			)
		);
	}
}
add_action( 'pre_get_posts', 'astra_ssrw_services_query' );

/**
 * Identifiants d'un terme et de ses traductions Polylang (le terme lui-même en premier).
 *
 * @param WP_Term $term Terme.
 * @return int[]
 */
function astra_ssrw_term_translation_ids( WP_Term $term ): array {
	$ids = array( (int) $term->term_id );
	if ( function_exists( 'pll_get_term_translations' ) ) {
		$ids = array_merge( $ids, array_map( 'intval', array_values( (array) pll_get_term_translations( $term->term_id ) ) ) );
	}

	return array_values( array_unique( $ids ) );
}

/**
 * Indique si un service (ou l'une de ses traductions) a au moins une fiche contact publiée.
 *
 * @param WP_Term $term Service.
 */
function astra_ssrw_service_has_contacts( WP_Term $term ): bool {
	foreach ( astra_ssrw_term_translation_ids( $term ) as $id ) {
		$translation = get_term( $id, ASTRA_SSRW_SERVICES_TAXONOMY );
		if ( $translation instanceof WP_Term && $translation->count > 0 ) {
			return true;
		}
	}

	return false;
}

/**
 * Traduction d'une page dans la langue courante (Polylang), sinon la page elle-même.
 *
 * @param WP_Post $page Page.
 */
function astra_ssrw_translated_page( WP_Post $page ): WP_Post {
	$id          = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $page->ID ) : 0;
	$translation = $id ? get_post( $id ) : null;

	return $translation instanceof WP_Post && 'publish' === $translation->post_status ? $translation : $page;
}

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
			'hide_empty' => false, // Les contacts peuvent être classés dans une autre traduction.
			'orderby'    => 'name',
		)
	);
	if ( ! is_wp_error( $terms ) && 'oui' !== $atts['vides'] ) {
		$terms = array_filter( $terms, 'astra_ssrw_service_has_contacts' );
	}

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
