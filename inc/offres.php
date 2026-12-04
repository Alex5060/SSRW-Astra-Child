<?php
/**
 * Offres Wal+ (« offres_walplus ») et offres touristiques (« offres_tourisme »), types de
 * contenu ACF : listes avec formulaire de recherche, fiches.
 *
 * - /wal-plus/ et /tourisme/ (template-parts/offres-archive.php) : logo, nom et localité des
 *   offres, filtrables par thématique, province (et ville pour Wal+), mots-clés et, pour le
 *   tourisme, disponibilité sur Benefits at work ; tri par nom ou par lieu ; sans pagination.
 *   Les filtres sont des paramètres GET (?thematique=…&province=…&mots=…&tri=lieu).
 * - Les pages d'un terme (/thematiques/{terme}/, /provinces/{terme}/…) redirigent vers la liste
 *   filtrée correspondante.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

const ASTRA_SSRW_WALPLUS_POST_TYPE  = 'offres_walplus';
const ASTRA_SSRW_TOURISME_POST_TYPE = 'offres_tourisme';

/**
 * Configuration des types d'offres.
 *
 * - theme   : taxonomie des thématiques (boutons radio du formulaire) ;
 * - selects : autres filtres (paramètre GET => taxonomie), en listes déroulantes ;
 * - search  : champs ACF parcourus par la recherche par mots-clés (en plus du titre) ;
 * - benefits: case « Disponible sur Benefits at work » présente.
 *
 * @return array<string, array{theme: string, selects: array<string, string>, search: string[], benefits: bool}>
 */
function astra_ssrw_offres_types(): array {
	return array(
		ASTRA_SSRW_WALPLUS_POST_TYPE  => array(
			'theme'    => 'thematiques',
			'selects'  => array(
				'province' => 'provinces',
				'ville'    => 'villes',
			),
			'search'   => array( 'localite', 'adresse', 'presentation', 'avantage', 'comment_profiter', 'important' ),
			'benefits' => false,
		),
		ASTRA_SSRW_TOURISME_POST_TYPE => array(
			'theme'    => 'thematiques_tourisme',
			'selects'  => array( 'province' => 'provinces' ),
			'search'   => array( 'localite', 'adresse', 'description', 'horaires', 'tarifs', 'acces' ),
			'benefits' => true,
		),
	);
}

/**
 * Type d'offres de la liste affichée, ou chaîne vide hors des listes d'offres.
 */
function astra_ssrw_offres_current_type(): string {
	foreach ( array_keys( astra_ssrw_offres_types() ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			return $type;
		}
	}

	return '';
}

/**
 * Filtres demandés pour un type d'offres, nettoyés : un terme inconnu est ignoré.
 *
 * @param string $type Type d'offres.
 * @return array{thematique: ?WP_Term, selects: array<string, ?WP_Term>, mots: string, tri: string, benefits: bool}
 */
function astra_ssrw_offres_request( string $type ): array {
	$config = astra_ssrw_offres_types()[ $type ];
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Recherche publique en lecture seule (GET).
	$term = static function ( string $param, string $taxonomy ): ?WP_Term {
		$slug = isset( $_GET[ $param ] ) ? sanitize_title( wp_unslash( (string) $_GET[ $param ] ) ) : '';
		$term = '' !== $slug ? get_term_by( 'slug', $slug, $taxonomy ) : false;
		return $term instanceof WP_Term ? $term : null;
	};

	$selects = array();
	foreach ( $config['selects'] as $param => $taxonomy ) {
		$selects[ $param ] = $term( $param, $taxonomy );
	}

	$mots = isset( $_GET['mots'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['mots'] ) ) : '';
	$tri  = isset( $_GET['tri'] ) && 'lieu' === $_GET['tri'] ? 'lieu' : 'nom';

	$request = array(
		'thematique' => $term( 'thematique', $config['theme'] ),
		'selects'    => $selects,
		'mots'       => mb_substr( $mots, 0, 100 ),
		'tri'        => $tri,
		'benefits'   => $config['benefits'] && ! empty( $_GET['benefits'] ),
	);
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	return $request;
}

/**
 * Listes des offres : filtres, tri, toutes les offres sur une page.
 *
 * @param WP_Query $query Requête.
 */
function astra_ssrw_offres_query( $query ): void {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$type = '';
	foreach ( array_keys( astra_ssrw_offres_types() ) as $candidate ) {
		if ( $query->is_post_type_archive( $candidate ) ) {
			$type = $candidate;
		}
	}
	if ( '' === $type ) {
		return;
	}

	$config  = astra_ssrw_offres_types()[ $type ];
	$request = astra_ssrw_offres_request( $type );

	$query->set( 'posts_per_page', -1 );

	$tax_query = array();
	if ( $request['thematique'] ) {
		$tax_query[] = array(
			'taxonomy' => $config['theme'],
			'terms'    => $request['thematique']->term_id,
		);
	}
	foreach ( $config['selects'] as $param => $taxonomy ) {
		if ( $request['selects'][ $param ] ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'terms'    => $request['selects'][ $param ]->term_id,
			);
		}
	}
	if ( $tax_query ) {
		$query->set( 'tax_query', $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Filtres de la recherche.
	}

	$meta_query = array();
	if ( $request['benefits'] ) {
		$meta_query[] = array(
			'key'   => 'benefits',
			'value' => '1',
		);
	}
	if ( 'lieu' === $request['tri'] ) {
		// Clause nommée pour trier par localité sans exclure les offres qui n'en ont pas.
		$meta_query['astra_ssrw_localite'] = array(
			'relation'        => 'OR',
			'astra_ssrw_avec' => array(
				'key'     => 'localite',
				'compare' => 'EXISTS',
			),
			array(
				'key'     => 'localite',
				'compare' => 'NOT EXISTS',
			),
		);
		$query->set(
			'orderby',
			array(
				'astra_ssrw_avec' => 'ASC',
				'title'           => 'ASC',
			)
		);
	} else {
		$query->set( 'orderby', 'title' );
		$query->set( 'order', 'ASC' );
	}
	if ( $meta_query ) {
		$query->set( 'meta_query', $meta_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Filtres et tri de la recherche.
	}

	if ( '' !== $request['mots'] ) {
		$query->set( 'astra_ssrw_mots', $request['mots'] );
		$query->set( 'astra_ssrw_champs', $config['search'] );
	}
}
add_action( 'pre_get_posts', 'astra_ssrw_offres_query' );

/**
 * Recherche par mots-clés : chaque mot doit figurer dans le titre ou l'un des champs ACF du type.
 *
 * @param array    $clauses Clauses SQL.
 * @param WP_Query $query   Requête.
 */
function astra_ssrw_offres_search( $clauses, $query ): array {
	$mots = (string) $query->get( 'astra_ssrw_mots' );
	if ( '' === $mots ) {
		return $clauses;
	}

	global $wpdb;
	$fields       = (array) $query->get( 'astra_ssrw_champs' );
	$placeholders = implode( ', ', array_fill( 0, count( $fields ), '%s' ) );
	$words        = array_slice( array_filter( preg_split( '/\s+/u', $mots ) ), 0, 5 );

	foreach ( $words as $word ) {
		$like = '%' . $wpdb->esc_like( $word ) . '%';
		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Noms de tables WordPress et autant de %s que de champs.
		$clauses['where'] .= $wpdb->prepare(
			" AND ( {$wpdb->posts}.post_title LIKE %s OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} astra_ssrw_m WHERE astra_ssrw_m.post_id = {$wpdb->posts}.ID AND astra_ssrw_m.meta_key IN ( $placeholders ) AND astra_ssrw_m.meta_value LIKE %s ) )",
			array_merge( array( $like ), $fields, array( $like ) )
		);
		// phpcs:enable
	}

	return $clauses;
}
add_filter( 'posts_clauses', 'astra_ssrw_offres_search', 10, 2 );

/**
 * Page d'un terme d'offres (/thematiques/{terme}/…) : redirige vers la liste filtrée.
 */
function astra_ssrw_offres_term_redirect(): void {
	foreach ( astra_ssrw_offres_types() as $type => $config ) {
		$params = array_merge( array( 'thematique' => $config['theme'] ), $config['selects'] );
		foreach ( $params as $param => $taxonomy ) {
			if ( is_tax( $taxonomy ) ) {
				$term = get_queried_object();
				wp_safe_redirect( add_query_arg( $param, $term->slug, get_post_type_archive_link( $type ) ), 301 );
				exit;
			}
		}
	}
}
add_action( 'template_redirect', 'astra_ssrw_offres_term_redirect' );

/**
 * URL de la liste d'un type d'offres filtrée sur un terme.
 *
 * @param string  $type Type d'offres.
 * @param WP_Term $term Terme.
 */
function astra_ssrw_offres_term_url( string $type, WP_Term $term ): string {
	$config = astra_ssrw_offres_types()[ $type ];
	$param  = $config['theme'] === $term->taxonomy ? 'thematique' : array_search( $term->taxonomy, $config['selects'], true );

	return (string) add_query_arg( (string) $param, $term->slug, get_post_type_archive_link( $type ) );
}

/**
 * Liens vers la liste filtrée pour chaque terme d'une offre, séparés par des virgules.
 *
 * @param int    $post_id  Offre.
 * @param string $taxonomy Taxonomie.
 */
function astra_ssrw_offres_terms( int $post_id, string $taxonomy ): string {
	$terms = get_the_terms( $post_id, $taxonomy );
	if ( ! is_array( $terms ) ) {
		return '';
	}

	$type  = get_post_type( $post_id );
	$links = array();
	foreach ( $terms as $term ) {
		$links[] = '<a href="' . esc_url( astra_ssrw_offres_term_url( $type, $term ) ) . '">' . esc_html( $term->name ) . '</a>';
	}

	return implode( ', ', $links );
}

/**
 * Icône décorative des coordonnées d'une offre : « telephone », « email » ou « site ».
 *
 * @param string $name Nom de l'icône.
 */
function astra_ssrw_offres_icon( string $name ): string {
	if ( 'email' === $name ) {
		return astra_ssrw_envelope_icon();
	}

	$paths = array(
		'telephone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
		'site'      => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return '<svg class="ssrw-icon" aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $name ] . '</svg>';
}
