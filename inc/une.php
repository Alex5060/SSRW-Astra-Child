<?php
/**
 * « À la une » (type de contenu ACF « ssrw_une », non public) : mises en avant de l'accueil des
 * membres, [ssrw_une].
 *
 * - Champs ACF : image (obligatoire), texte, bouton_libelle, lien, nouvel_onglet, ordre,
 *   date_debut, date_fin (facultatives).
 * - Une grande mise en avant et jusqu'à deux petites à droite (dessous sur mobile), sans carrousel.
 * - Rien n'est affiché s'il n'y a aucune entrée en cours, ni pour un visiteur non connecté.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

const ASTRA_SSRW_UNE_POST_TYPE = 'ssrw_une';
const ASTRA_SSRW_UNE_MAX       = 3;

/**
 * Entrées en cours, par ordre croissant puis de la plus récente à la plus ancienne.
 *
 * @param int $limit Nombre maximal ; aucun maximum si 0.
 * @return WP_Post[]
 */
function astra_ssrw_une_actives( int $limit = ASTRA_SSRW_UNE_MAX ): array {
	$posts = get_posts(
		array(
			'post_type'        => ASTRA_SSRW_UNE_POST_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => -1, // Quelques entrées en cours au plus : tri par ordre en PHP.
			'orderby'          => 'date',
			'order'            => 'DESC',
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_query'       => array( astra_ssrw_period_clause( 'date_debut', 'date_fin' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Peu d'entrées.
		)
	);

	usort(
		$posts,
		static function ( WP_Post $a, WP_Post $b ): int {
			$by_order = (int) get_post_meta( $a->ID, 'ordre', true ) <=> (int) get_post_meta( $b->ID, 'ordre', true );

			return 0 !== $by_order ? $by_order : strcmp( $b->post_date, $a->post_date );
		}
	);

	return $limit > 0 ? array_slice( $posts, 0, $limit ) : $posts;
}

/**
 * Carte d'une entrée.
 *
 * @param WP_Post $post Entrée.
 * @param bool    $main Grande mise en avant.
 */
function astra_ssrw_une_render_item( WP_Post $post, bool $main ): string {
	$image  = (int) get_post_meta( $post->ID, 'image', true );
	$text   = trim( (string) get_post_meta( $post->ID, 'texte', true ) );
	$url    = trim( (string) get_post_meta( $post->ID, 'lien', true ) );
	$label  = trim( (string) get_post_meta( $post->ID, 'bouton_libelle', true ) );
	$newtab = '1' === (string) get_post_meta( $post->ID, 'nouvel_onglet', true );

	$button = '';
	if ( '' !== $url ) {
		$button = sprintf(
			'<a class="ssrw-une__button" href="%1$s"%2$s>%3$s%4$s</a>',
			esc_url( $url ),
			$newtab ? ' target="_blank" rel="noopener"' : '',
			esc_html( '' !== $label ? $label : __( 'En savoir plus', 'astra-ssrw' ) ),
			$newtab ? '<span class="screen-reader-text"> ' . esc_html__( '(nouvel onglet)', 'astra-ssrw' ) . '</span>' : ''
		);
	}

	return sprintf(
		'<article class="ssrw-une__item ssrw-une__item--%1$s">%2$s<div class="ssrw-une__body"><h3 class="ssrw-une__title">%3$s</h3>%4$s%5$s</div></article>',
		$main ? 'main' : 'side',
		$image ? '<div class="ssrw-une__image">' . wp_get_attachment_image( $image, $main ? 'large' : 'medium_large', false, array( 'alt' => '' ) ) . '</div>' : '',
		esc_html( get_the_title( $post ) ),
		'' !== $text ? '<p class="ssrw-une__text">' . esc_html( $text ) . '</p>' : '',
		$button
	);
}

/**
 * [ssrw_une] : une grande mise en avant et jusqu'à deux petites.
 */
function astra_ssrw_une_shortcode(): string {
	if ( ! is_user_logged_in() ) {
		return '';
	}

	$items = astra_ssrw_une_actives();
	if ( ! $items ) {
		return '';
	}

	// Disposition selon le nombre d'entrées : 1 = bandeau, 2 = deux colonnes égales,
	// 3 = une grande à gauche et deux petites empilées à droite, sur la même hauteur.
	$count = count( $items );
	$out   = '<section class="ssrw-une ssrw-une--count-' . $count . '">'
		. '<h2>' . esc_html__( 'À la une', 'astra-ssrw' ) . '</h2>'
		. '<div class="ssrw-une__grid">';

	if ( 3 === $count ) {
		$main = array_shift( $items );
		$out .= astra_ssrw_une_render_item( $main, true )
			. '<div class="ssrw-une__side">' . implode( '', array_map( static fn( WP_Post $post ): string => astra_ssrw_une_render_item( $post, false ), $items ) ) . '</div>';
	} else {
		$out .= implode( '', array_map( static fn( WP_Post $post ): string => astra_ssrw_une_render_item( $post, 1 === $count ), $items ) );
	}

	return $out . '</div></section>';
}
add_shortcode( 'ssrw_une', 'astra_ssrw_une_shortcode' );

/**
 * Colonnes de la liste « À la une » : ordre, période, état.
 *
 * @param array<string, string> $columns Colonnes.
 */
function astra_ssrw_une_columns( $columns ): array {
	$date = $columns['date'] ?? null;
	unset( $columns['date'] );

	$columns['ssrw_ordre']   = __( 'Ordre', 'astra-ssrw' );
	$columns['ssrw_periode'] = __( 'Période', 'astra-ssrw' );
	$columns['ssrw_etat']    = __( 'État', 'astra-ssrw' );
	if ( null !== $date ) {
		$columns['date'] = $date;
	}

	return $columns;
}
add_filter( 'manage_' . ASTRA_SSRW_UNE_POST_TYPE . '_posts_columns', 'astra_ssrw_une_columns' );

/**
 * Contenu des colonnes de la liste « À la une ».
 *
 * @param string $column  Colonne.
 * @param int    $post_id Entrée.
 */
function astra_ssrw_une_column( $column, $post_id ): void {
	if ( 'ssrw_ordre' === $column ) {
		echo esc_html( (string) (int) get_post_meta( (int) $post_id, 'ordre', true ) );
		return;
	}

	astra_ssrw_period_admin_column( $column, $post_id );
}
add_action( 'manage_' . ASTRA_SSRW_UNE_POST_TYPE . '_posts_custom_column', 'astra_ssrw_une_column', 10, 2 );
