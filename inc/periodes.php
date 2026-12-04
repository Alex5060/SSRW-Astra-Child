<?php
/**
 * Périodes d'affichage communes (avis, À la une, offres temporaires) : champs ACF date_picker,
 * stockés au format Ymd.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Jour courant au format de stockage ACF (Ymd), dans le fuseau du site.
 */
function astra_ssrw_today_ymd(): string {
	return str_replace( '-', '', substr( current_time( 'mysql' ), 0, 10 ) );
}

/**
 * Clause meta « en cours » : début vide ou passé, et fin vide ou pas encore passée.
 *
 * @param string|null $start_key Champ de date de début, ou null s'il n'y en a pas.
 * @param string      $end_key   Champ de date de fin (dernier jour d'affichage).
 * @return array<int|string, mixed>
 */
function astra_ssrw_period_clause( ?string $start_key, string $end_key ): array {
	$today  = astra_ssrw_today_ymd();
	$bounds = array(
		array( $end_key, '>=' ),
	);
	if ( null !== $start_key ) {
		$bounds[] = array( $start_key, '<=' );
	}

	$clause = array( 'relation' => 'AND' );
	foreach ( $bounds as list( $key, $compare ) ) {
		$clause[] = array(
			'relation' => 'OR',
			array(
				'key'     => $key,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'   => $key,
				'value' => '',
			),
			array(
				'key'     => $key,
				'value'   => $today,
				'compare' => $compare,
				'type'    => 'NUMERIC',
			),
		);
	}

	return $clause;
}

/**
 * Date ACF (Ymd) au format de date du site ; la valeur brute si elle est invalide.
 *
 * @param string $ymd Date Ymd.
 */
function astra_ssrw_format_ymd( string $ymd ): string {
	$date = DateTimeImmutable::createFromFormat( '!Ymd', $ymd, wp_timezone() );

	return $date ? wp_date( get_option( 'date_format' ), $date->getTimestamp() ) : $ymd;
}

/**
 * Colonnes « Période » et « État » des listes de l'administration (types à date_debut / date_fin).
 *
 * @param string $column  Colonne (ssrw_periode ou ssrw_etat ; les autres sont ignorées).
 * @param int    $post_id Contenu.
 */
function astra_ssrw_period_admin_column( $column, $post_id ): void {
	$post_id = (int) $post_id;
	$start   = (string) get_post_meta( $post_id, 'date_debut', true );
	$end     = (string) get_post_meta( $post_id, 'date_fin', true );

	if ( 'ssrw_periode' === $column ) {
		echo esc_html(
			sprintf(
				/* translators: 1: date de début, 2: date de fin. */
				__( '%1$s → %2$s', 'astra-ssrw' ),
				'' !== $start ? astra_ssrw_format_ymd( $start ) : __( 'dès publication', 'astra-ssrw' ),
				'' !== $end ? astra_ssrw_format_ymd( $end ) : __( 'sans fin', 'astra-ssrw' )
			)
		);
		return;
	}

	if ( 'ssrw_etat' !== $column ) {
		return;
	}

	$today = astra_ssrw_today_ymd();
	if ( '' !== $end && $end < $today ) {
		esc_html_e( 'Échu', 'astra-ssrw' );
	} elseif ( '' !== $start && $start > $today ) {
		esc_html_e( 'Programmé', 'astra-ssrw' );
	} else {
		esc_html_e( 'En cours', 'astra-ssrw' );
	}
}
