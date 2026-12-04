<?php
/**
 * Offres temporaires (type de contenu ACF « ssrw_offre_temp ») : promotions limitées dans le
 * temps, séparées du moteur de recherche Wal+.
 *
 * - Champs ACF : avantage (texte court), date_debut (facultative), date_fin (obligatoire),
 *   fiche_walplus (fiche Wal+ liée, facultative), lien_externe (facultatif).
 * - Page détaillée /offres-temporaires/{slug}/ (single-ssrw_offre_temp.php), réservée aux
 *   connectés par le site fermé ; pas d'archive.
 * - Affichées en tête de [ssrw_walplus] (inc/accueil.php) pendant leur période.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

const ASTRA_SSRW_OFFRE_TEMP_POST_TYPE = 'ssrw_offre_temp';

/**
 * Offres temporaires en cours, celles qui se terminent le plus tôt d'abord.
 *
 * @param int $limit Nombre maximal ; aucun maximum si 0.
 * @return WP_Post[]
 */
function astra_ssrw_offres_temp_actives( int $limit = 0 ): array {
	$posts = get_posts(
		array(
			'post_type'        => ASTRA_SSRW_OFFRE_TEMP_POST_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => -1, // Quelques offres en cours au plus : tri par date de fin en PHP.
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_query'       => array( astra_ssrw_period_clause( 'date_debut', 'date_fin' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Peu d'offres.
		)
	);

	usort(
		$posts,
		static function ( WP_Post $a, WP_Post $b ): int {
			// Sans date de fin (saisie incomplète) : en dernier.
			$end_a = (string) get_post_meta( $a->ID, 'date_fin', true );
			$end_b = (string) get_post_meta( $b->ID, 'date_fin', true );

			return ( '' !== $end_a ? $end_a : '99999999' ) <=> ( '' !== $end_b ? $end_b : '99999999' );
		}
	);

	return $limit > 0 ? array_slice( $posts, 0, $limit ) : $posts;
}

/**
 * Mention « Jusqu'au … » d'une offre temporaire ; vide sans date de fin.
 *
 * @param int $post_id Offre.
 */
function astra_ssrw_offre_temp_until( int $post_id ): string {
	$end = (string) get_post_meta( $post_id, 'date_fin', true );

	/* translators: %s: dernier jour de l'offre. */
	return '' !== $end ? sprintf( __( 'Jusqu\'au %s', 'astra-ssrw' ), astra_ssrw_format_ymd( $end ) ) : '';
}

/**
 * Badge « Offre temporaire » (texte, même forme que les badges des avis).
 */
function astra_ssrw_offre_temp_badge(): string {
	return '<span class="ssrw-avis__badge ssrw-avis__badge--important"><span>' . esc_html__( 'Offre temporaire', 'astra-ssrw' ) . '</span></span>';
}

/**
 * Colonnes de la liste des offres temporaires : période et état.
 *
 * @param array<string, string> $columns Colonnes.
 */
function astra_ssrw_offre_temp_columns( $columns ): array {
	$date = $columns['date'] ?? null;
	unset( $columns['date'] );

	$columns['ssrw_periode'] = __( 'Période', 'astra-ssrw' );
	$columns['ssrw_etat']    = __( 'État', 'astra-ssrw' );
	if ( null !== $date ) {
		$columns['date'] = $date;
	}

	return $columns;
}
add_filter( 'manage_' . ASTRA_SSRW_OFFRE_TEMP_POST_TYPE . '_posts_columns', 'astra_ssrw_offre_temp_columns' );

// Contenu des colonnes : inc/periodes.php.
add_action( 'manage_' . ASTRA_SSRW_OFFRE_TEMP_POST_TYPE . '_posts_custom_column', 'astra_ssrw_period_admin_column', 10, 2 );
