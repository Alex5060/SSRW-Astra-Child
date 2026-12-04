<?php
/**
 * Archives du Walcome, le magazine papier envoyé aux agents (type de contenu ACF « walcome ») :
 * fiche d'un numéro avec contenu et PDF, liste par année de parution, les plus récents d'abord.
 *
 * - /walcome/ : archive-walcome.php (couverture, titre, mois de parution) ;
 * - /walcome/{numero}/ : single-walcome.php.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

const ASTRA_SSRW_WALCOME_POST_TYPE = 'walcome';
const ASTRA_SSRW_WALCOME_MAX_PDF   = 5;

/**
 * Liste des numéros : tous sur une page, par date de parution décroissante (date de
 * publication à défaut de date de parution).
 *
 * @param WP_Query $query Requête.
 */
function astra_ssrw_walcome_query( $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( ASTRA_SSRW_WALCOME_POST_TYPE ) ) {
		return;
	}

	$query->set( 'posts_per_page', -1 );
	// Clause nommée pour trier sans exclure les numéros sans date de parution (classés en dernier).
	$query->set(
		'meta_query', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Tri des archives.
		array(
			'relation'            => 'OR',
			'astra_ssrw_parution' => array(
				'key'     => 'parution',
				'compare' => 'EXISTS',
			),
			array(
				'key'     => 'parution',
				'compare' => 'NOT EXISTS',
			),
		)
	);
	$query->set(
		'orderby',
		array(
			'astra_ssrw_parution' => 'DESC',
			'date'                => 'DESC',
		)
	);
}
add_action( 'pre_get_posts', 'astra_ssrw_walcome_query' );

/**
 * Horodatage de parution d'un numéro (champ « parution », sinon date de publication).
 *
 * @param int $post_id Numéro du Walcome.
 */
function astra_ssrw_walcome_timestamp( int $post_id ): int {
	$parution = function_exists( 'get_field' ) ? (string) get_field( 'parution', $post_id, false ) : '';
	$date     = preg_match( '/^\d{8}$/', $parution ) ? DateTimeImmutable::createFromFormat( '!Ymd', $parution, wp_timezone() ) : false;

	return $date ? $date->getTimestamp() : (int) get_post_timestamp( $post_id );
}

/**
 * PDF d'un numéro, dans l'ordre des emplacements : url, libellé et taille lisible.
 *
 * @param int $post_id Numéro du Walcome.
 * @return array<int, array{url: string, label: string, size: string}>
 */
function astra_ssrw_walcome_pdfs( int $post_id ): array {
	if ( ! function_exists( 'get_field' ) ) {
		return array();
	}

	$pdfs = array();
	for ( $i = 1; $i <= ASTRA_SSRW_WALCOME_MAX_PDF; $i++ ) {
		$slot = get_field( 'pdf_' . $i, $post_id );
		$file = is_array( $slot ) ? ( $slot['fichier'] ?? null ) : null;
		if ( ! is_array( $file ) || empty( $file['url'] ) ) {
			continue;
		}

		$label  = trim( (string) ( $slot['libelle'] ?? '' ) );
		$pdfs[] = array(
			'url'   => (string) $file['url'],
			'label' => '' !== $label ? $label : (string) ( $file['title'] ?? $file['filename'] ?? '' ),
			'size'  => ! empty( $file['filesize'] ) ? (string) size_format( (int) $file['filesize'], 1 ) : '',
		);
	}

	return $pdfs;
}

/**
 * Icône document (décorative).
 */
function astra_ssrw_document_icon(): string {
	return '<svg class="ssrw-icon" aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/></svg>';
}
