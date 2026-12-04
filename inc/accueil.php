<?php
/**
 * Accueil des membres connectés (page « Espace agent ») :
 *
 * - [ssrw_walplus nombre="4"] : offres temporaires en cours, complétées par les dernières offres Wal+ ;
 * - [ssrw_walcome] : dernier numéro du Walcome.
 *
 * Les CPT Wal+ et Walcome sont seulement lus. Ces shortcodes ne rendent rien pour un visiteur
 * non connecté.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Texte brut court (pour l'avantage d'une offre).
 *
 * @param string $html  Contenu (éventuellement HTML).
 * @param int    $words Nombre de mots.
 */
function astra_ssrw_short_text( string $html, int $words = 20 ): string {
	return wp_trim_words( wp_strip_all_tags( $html ), $words );
}

/**
 * Carte d'offre de l'accueil.
 *
 * @param array{url: string, title: string, image: int, text: string, temp: bool, until: string, logo: bool} $offer Offre.
 */
function astra_ssrw_walplus_card( array $offer ): string {
	$image = $offer['image']
		? '<div class="ssrw-offre-home__image' . ( $offer['logo'] ? ' ssrw-offre-home__image--logo' : '' ) . '">' . wp_get_attachment_image( $offer['image'], 'medium_large', false, array( 'alt' => '' ) ) . '</div>'
		: '';

	$meta = $offer['temp']
		? '<p class="ssrw-offre-home__meta">' . astra_ssrw_offre_temp_badge() . ( '' !== $offer['until'] ? ' <span>' . esc_html( $offer['until'] ) . '</span>' : '' ) . '</p>'
		: '';

	return sprintf(
		'<article class="ssrw-actu ssrw-offre-home%1$s">%2$s<div class="ssrw-actu__body">%3$s<h3 class="ssrw-actu__title"><a href="%4$s">%5$s</a></h3>%6$s<a class="ssrw-avis__more" href="%4$s">%7$s<span class="screen-reader-text"> : %5$s</span></a></div></article>',
		$offer['temp'] ? ' ssrw-offre-home--temp' : '',
		$image,
		$meta,
		esc_url( $offer['url'] ),
		esc_html( $offer['title'] ),
		'' !== $offer['text'] ? '<p class="ssrw-actu__excerpt">' . esc_html( $offer['text'] ) . '</p>' : '',
		esc_html__( 'Voir l\'offre', 'astra-ssrw' )
	);
}

/**
 * [ssrw_walplus nombre="4"] : offres temporaires en cours (fin la plus proche d'abord), puis
 * dernières offres Wal+ publiées pour compléter.
 *
 * @param array|string $atts Attributs : nombre (4 par défaut).
 */
function astra_ssrw_walplus_shortcode( $atts ): string {
	if ( ! is_user_logged_in() ) {
		return '';
	}

	$atts   = shortcode_atts( array( 'nombre' => 4 ), is_array( $atts ) ? $atts : array(), 'ssrw_walplus' );
	$number = max( 1, absint( $atts['nombre'] ) );
	$offers = array();

	foreach ( astra_ssrw_offres_temp_actives( $number ) as $post ) {
		$offers[] = array(
			'url'   => (string) get_permalink( $post ),
			'title' => get_the_title( $post ),
			'image' => (int) get_post_thumbnail_id( $post ),
			'text'  => astra_ssrw_short_text( (string) get_post_meta( $post->ID, 'avantage', true ) ),
			'temp'  => true,
			'until' => astra_ssrw_offre_temp_until( $post->ID ),
			'logo'  => false,
		);
	}

	$missing = $number - count( $offers );
	if ( $missing > 0 ) {
		$walplus = get_posts(
			array(
				'post_type'        => ASTRA_SSRW_WALPLUS_POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => $missing,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		foreach ( $walplus as $post ) {
			$offers[] = array(
				'url'   => (string) get_permalink( $post ),
				'title' => get_the_title( $post ),
				'image' => (int) get_post_thumbnail_id( $post ),
				'text'  => astra_ssrw_short_text( (string) get_post_meta( $post->ID, 'avantage', true ) ),
				'temp'  => false,
				'until' => '',
				'logo'  => true,
			);
		}
	}

	if ( ! $offers ) {
		return '';
	}

	$all_url = get_post_type_archive_link( ASTRA_SSRW_WALPLUS_POST_TYPE );

	return '<section class="ssrw-offres-home">'
		. '<h2>' . esc_html__( 'Offres WAL+ du moment', 'astra-ssrw' ) . '</h2>'
		. '<div class="ssrw-offres-home__grid">' . implode( '', array_map( 'astra_ssrw_walplus_card', $offers ) ) . '</div>'
		. ( $all_url ? '<p class="ssrw-actus__all"><a href="' . esc_url( $all_url ) . '">' . esc_html__( 'Toutes les offres', 'astra-ssrw' ) . '</a></p>' : '' )
		. '</section>';
}
add_shortcode( 'ssrw_walplus', 'astra_ssrw_walplus_shortcode' );

/**
 * [ssrw_walcome] : dernier numéro (date de parution la plus récente).
 */
function astra_ssrw_walcome_shortcode(): string {
	if ( ! is_user_logged_in() ) {
		return '';
	}

	$latest = get_posts(
		array(
			'post_type'        => ASTRA_SSRW_WALCOME_POST_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'meta_key'         => 'parution', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Un seul numéro.
			'orderby'          => array(
				'meta_value' => 'DESC', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Un seul numéro, tri sur parution.
				'date'       => 'DESC',
			),
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);
	if ( ! $latest ) {
		return '';
	}

	$post   = $latest[0];
	$numero = function_exists( 'get_field' ) ? trim( (string) get_field( 'numero', $post->ID ) ) : '';
	$pdf    = astra_ssrw_walcome_pdfs( $post->ID )[0] ?? null;
	$title  = '' !== $numero
		/* translators: %s: numéro du Walcome. */
		? sprintf( __( 'Walcome n° %s', 'astra-ssrw' ), $numero )
		: get_the_title( $post );

	if ( $pdf ) {
		$button = sprintf(
			'<a class="ssrw-button-link" href="%1$s" target="_blank" rel="noopener">%2$s%3$s<span class="screen-reader-text"> %4$s</span></a>',
			esc_url( $pdf['url'] ),
			astra_ssrw_document_icon(),
			esc_html__( 'Lire (PDF)', 'astra-ssrw' ),
			esc_html( trim( $pdf['size'] . ' ' . __( '(nouvel onglet)', 'astra-ssrw' ) ) )
		);
	} else {
		$button = '<a class="ssrw-button-link" href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html__( 'Voir le numéro', 'astra-ssrw' ) . '</a>';
	}

	return '<section class="ssrw-walcome-home">'
		. '<h2>' . esc_html__( 'Dernier Walcome', 'astra-ssrw' ) . '</h2>'
		. '<div class="ssrw-walcome-home__body">'
		. ( has_post_thumbnail( $post )
			? '<div class="ssrw-walcome-home__cover">' . get_the_post_thumbnail( $post, 'medium', array( 'alt' => '' ) ) . '</div>'
			: '<div class="ssrw-walcome-home__cover ssrw-walcome-home__cover--placeholder">' . astra_ssrw_document_icon() . '</div>' )
		. '<div class="ssrw-walcome-home__text">'
		. '<p class="ssrw-walcome-home__title">' . esc_html( $title ) . '</p>'
		. '<p class="ssrw-walcome-home__period">' . esc_html( wp_date( 'F Y', astra_ssrw_walcome_timestamp( $post->ID ) ) ) . '</p>'
		. $button
		. '<p class="ssrw-actus__all"><a href="' . esc_url( (string) get_post_type_archive_link( ASTRA_SSRW_WALCOME_POST_TYPE ) ) . '">' . esc_html__( 'Tous les numéros du Walcome', 'astra-ssrw' ) . '</a></p>'
		. '</div></div></section>';
}
add_shortcode( 'ssrw_walcome', 'astra_ssrw_walcome_shortcode' );
