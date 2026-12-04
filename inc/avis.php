<?php
/**
 * Avis (type de contenu ACF « ssrw_avis ») : informations importantes et actualités du site.
 *
 * - Champs ACF : niveau (info, important, urgent), date de fin (facultative : dernier jour
 *   d'affichage), visible_deconnectes (affiché aussi sur la page de connexion).
 * - [ssrw_avis nombre="3"] : page de connexion, avis visibles pour les non connectés, sans lien.
 * - [ssrw_actus] (inc/actus.php), /avis/ (archive-ssrw_avis.php) et /avis/{slug}/
 *   (single-ssrw_avis.php) : réservés aux connectés par le site fermé de SSRW Connector.
 * - Le niveau est indiqué par un badge texte en plus de la couleur (WCAG 1.4.1).
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

const ASTRA_SSRW_AVIS_POST_TYPE = 'ssrw_avis';

/**
 * Niveaux d'urgence (valeur ACF => libellé), du moins au plus urgent.
 *
 * @return array<string, string>
 */
function astra_ssrw_avis_levels(): array {
	return array(
		'info'      => __( 'Information', 'astra-ssrw' ),
		'important' => __( 'Important', 'astra-ssrw' ),
		'urgent'    => __( 'Urgent', 'astra-ssrw' ),
	);
}

/**
 * Niveau d'un avis ; « info » par défaut.
 *
 * @param int $post_id Avis.
 */
function astra_ssrw_avis_level( int $post_id ): string {
	$level = (string) get_post_meta( $post_id, 'niveau', true );

	return isset( astra_ssrw_avis_levels()[ $level ] ) ? $level : 'info';
}

/**
 * Jour courant au format de stockage ACF des dates (Ymd), dans le fuseau du site.
 */
function astra_ssrw_avis_today(): string {
	return str_replace( '-', '', substr( current_time( 'mysql' ), 0, 10 ) );
}

/**
 * Clause meta : avis sans date de fin, ou dont la date de fin n'est pas passée.
 *
 * @return array<int|string, mixed>
 */
function astra_ssrw_avis_active_clause(): array {
	return array(
		'relation' => 'OR',
		array(
			'key'     => 'date_fin',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'   => 'date_fin',
			'value' => '',
		),
		array(
			'key'     => 'date_fin',
			'value'   => astra_ssrw_avis_today(),
			'compare' => '>=',
			'type'    => 'NUMERIC',
		),
	);
}

/**
 * Avis actifs (publiés, non échus), du plus urgent au moins urgent, puis du plus récent au plus ancien.
 *
 * Requête unique de tous les affichages d'avis.
 *
 * @param bool     $deconnectes_only Seulement les avis « Visible pour les utilisateurs non authentifiés ».
 * @param string[] $levels           Niveaux retenus ; tous si vide.
 * @param int      $limit            Nombre maximal ; aucun maximum si 0.
 * @return WP_Post[]
 */
function astra_ssrw_avis_actifs( bool $deconnectes_only, array $levels = array(), int $limit = 0 ): array {
	$meta_query = array( astra_ssrw_avis_active_clause() );
	if ( $deconnectes_only ) {
		// Champ absent ou décoché : non visible.
		$meta_query[] = array(
			'key'   => 'visible_deconnectes',
			'value' => '1',
		);
	}

	$posts = get_posts(
		array(
			'post_type'        => ASTRA_SSRW_AVIS_POST_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => -1, // Au plus quelques dizaines d'avis actifs : tri par niveau en PHP.
			'orderby'          => 'date',
			'order'            => 'DESC',
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_query'       => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Peu d'avis.
		)
	);

	if ( $levels ) {
		$posts = array_filter( $posts, static fn( WP_Post $post ): bool => in_array( astra_ssrw_avis_level( $post->ID ), $levels, true ) );
	}

	$rank = array_flip( array_keys( astra_ssrw_avis_levels() ) );
	usort(
		$posts,
		static function ( WP_Post $a, WP_Post $b ) use ( $rank ): int {
			$by_level = $rank[ astra_ssrw_avis_level( $b->ID ) ] <=> $rank[ astra_ssrw_avis_level( $a->ID ) ];

			return 0 !== $by_level ? $by_level : strcmp( $b->post_date, $a->post_date );
		}
	);

	return $limit > 0 ? array_slice( $posts, 0, $limit ) : $posts;
}

/**
 * Badge texte du niveau (« Important », « Urgent ») ; vide pour « Information ».
 *
 * @param string $level Niveau.
 */
function astra_ssrw_avis_badge( string $level ): string {
	if ( 'info' === $level || ! isset( astra_ssrw_avis_levels()[ $level ] ) ) {
		return '';
	}

	return sprintf(
		'<span class="ssrw-avis__badge ssrw-avis__badge--%1$s">%2$s<span>%3$s</span></span> ',
		esc_attr( $level ),
		astra_ssrw_avis_icon( $level ),
		esc_html( astra_ssrw_avis_levels()[ $level ] )
	);
}

/**
 * Icône décorative du badge (le libellé texte suffit aux lecteurs d'écran).
 *
 * @param string $level important|urgent.
 */
function astra_ssrw_avis_icon( string $level ): string {
	$path = 'urgent' === $level
		? '<path d="M12 3 2 21h20L12 3z"/><path d="M12 10v5M12 18h.01"/>'
		: '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5h.01"/>';

	return '<svg class="ssrw-avis__icon" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
}

/**
 * Date de publication d'un avis, balisée.
 *
 * @param WP_Post $post Avis.
 */
function astra_ssrw_avis_time( WP_Post $post ): string {
	return sprintf(
		'<time class="ssrw-avis__date" datetime="%1$s">%2$s</time>',
		esc_attr( get_the_date( 'c', $post ) ),
		esc_html( get_the_date( '', $post ) )
	);
}

/**
 * Lien « Lire la suite » ; le titre complète le libellé pour les lecteurs d'écran.
 *
 * @param WP_Post $post Avis.
 */
function astra_ssrw_avis_more_link( WP_Post $post ): string {
	return sprintf(
		'<a class="ssrw-avis__more" href="%1$s">%2$s<span class="screen-reader-text"> : %3$s</span></a>',
		esc_url( get_permalink( $post ) ),
		esc_html__( 'Lire la suite', 'astra-ssrw' ),
		esc_html( get_the_title( $post ) )
	);
}

/**
 * Liste d'avis en encadrés (couleur et badge selon le niveau).
 *
 * @param WP_Post[] $avis      Avis.
 * @param bool      $with_link Lien vers la page de l'avis (réservée aux connectés).
 * @param int       $heading   Niveau du titre de chaque avis (2 à 6).
 */
function astra_ssrw_avis_render_list( array $avis, bool $with_link, int $heading = 3 ): string {
	if ( ! $avis ) {
		return '';
	}

	$tag = 'h' . max( 2, min( 6, $heading ) );
	$out = '<ul class="ssrw-avis-list">';
	foreach ( $avis as $post ) {
		$level = astra_ssrw_avis_level( $post->ID );
		$out  .= sprintf(
			'<li class="ssrw-avis ssrw-avis--%1$s"><%2$s class="ssrw-avis__title">%3$s%4$s</%2$s>%5$s<div class="ssrw-avis__text">%6$s</div>%7$s</li>',
			esc_attr( $level ),
			$tag,
			astra_ssrw_avis_badge( $level ),
			esc_html( get_the_title( $post ) ),
			astra_ssrw_avis_time( $post ),
			wp_kses_post( wpautop( get_the_excerpt( $post ) ) ),
			$with_link ? astra_ssrw_avis_more_link( $post ) : ''
		);
	}

	return $out . '</ul>';
}

/**
 * Carte d'un avis (actualités) : template-parts/avis-carte.php.
 *
 * @param WP_Post $post Avis.
 */
function astra_ssrw_avis_render_card( WP_Post $post ): string {
	ob_start();
	get_template_part( 'template-parts/avis-carte', null, array( 'post' => $post ) );

	return (string) ob_get_clean();
}

/**
 * Grille de cartes d'avis.
 *
 * @param WP_Post[] $avis Avis.
 */
function astra_ssrw_avis_render_grid( array $avis ): string {
	if ( ! $avis ) {
		return '';
	}

	return '<div class="ssrw-actus__grid">' . implode( '', array_map( 'astra_ssrw_avis_render_card', $avis ) ) . '</div>';
}

/**
 * [ssrw_avis nombre="3"] : avis actifs visibles pour les non connectés (page de connexion), sans lien.
 *
 * @param array|string $atts Attributs.
 */
function astra_ssrw_avis_shortcode( $atts ): string {
	$atts = shortcode_atts( array( 'nombre' => 3 ), is_array( $atts ) ? $atts : array(), 'ssrw_avis' );
	$avis = astra_ssrw_avis_actifs( true, array(), absint( $atts['nombre'] ) );

	if ( ! $avis ) {
		return '<p class="ssrw-avis-empty">' . esc_html__( 'Aucune information importante pour le moment.', 'astra-ssrw' ) . '</p>';
	}

	return astra_ssrw_avis_render_list( $avis, false );
}
add_shortcode( 'ssrw_avis', 'astra_ssrw_avis_shortcode' );

/**
 * Colonnes « Niveau », « Date de fin » et « Visible déconnecté » dans la liste des avis.
 *
 * @param array<string, string> $columns Colonnes.
 */
function astra_ssrw_avis_columns( $columns ): array {
	$date = $columns['date'] ?? null;
	unset( $columns['date'] );

	$columns['ssrw_niveau']      = __( 'Niveau', 'astra-ssrw' );
	$columns['ssrw_date_fin']    = __( 'Date de fin', 'astra-ssrw' );
	$columns['ssrw_deconnectes'] = __( 'Visible déconnecté', 'astra-ssrw' );
	if ( null !== $date ) {
		$columns['date'] = $date;
	}

	return $columns;
}
add_filter( 'manage_' . ASTRA_SSRW_AVIS_POST_TYPE . '_posts_columns', 'astra_ssrw_avis_columns' );

/**
 * Contenu des colonnes de la liste des avis.
 *
 * @param string $column  Colonne.
 * @param int    $post_id Avis.
 */
function astra_ssrw_avis_column( $column, $post_id ): void {
	$post_id = (int) $post_id;

	switch ( $column ) {
		case 'ssrw_niveau':
			echo esc_html( astra_ssrw_avis_levels()[ astra_ssrw_avis_level( $post_id ) ] );
			break;

		case 'ssrw_deconnectes':
			echo '1' === (string) get_post_meta( $post_id, 'visible_deconnectes', true ) ? esc_html__( 'Oui', 'astra-ssrw' ) : esc_html__( 'Non', 'astra-ssrw' );
			break;

		case 'ssrw_date_fin':
			$end = (string) get_post_meta( $post_id, 'date_fin', true );
			echo esc_html( '' !== $end ? astra_ssrw_avis_format_day( $end ) : __( 'Aucune', 'astra-ssrw' ) );
			if ( '' !== $end && $end < astra_ssrw_avis_today() ) {
				echo ' — ' . esc_html__( 'échu', 'astra-ssrw' );
			}
			break;
	}
}
add_action( 'manage_' . ASTRA_SSRW_AVIS_POST_TYPE . '_posts_custom_column', 'astra_ssrw_avis_column', 10, 2 );

/**
 * Date ACF (Ymd) au format de date du site ; la valeur brute si elle est invalide.
 *
 * @param string $ymd Date Ymd.
 */
function astra_ssrw_avis_format_day( string $ymd ): string {
	$date = DateTimeImmutable::createFromFormat( '!Ymd', $ymd, wp_timezone() );

	return $date ? wp_date( get_option( 'date_format' ), $date->getTimestamp() ) : $ymd;
}
