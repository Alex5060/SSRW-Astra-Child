<?php
/**
 * Type de contenu ACF « contacts » : adresse des fiches tirée du titre (/contact/prenom-nom/).
 *
 * Une fiche publiée avant d'avoir un titre reçoit son ID comme slug (/contact/49/). À chaque
 * enregistrement, un slug vide ou purement numérique est donc remplacé par celui du titre.
 * Un slug saisi à la main (non numérique) est conservé.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Slug d'une fiche contact dérivé de son titre si le slug actuel est vide ou numérique.
 *
 * @param array $data    Données du contenu (slashées).
 * @param array $postarr Données soumises.
 * @return array
 */
function astra_ssrw_contact_slug( $data, $postarr ): array {
	if ( 'contacts' !== ( $data['post_type'] ?? '' ) || in_array( $data['post_status'] ?? '', array( 'auto-draft', 'trash' ), true ) ) {
		return $data;
	}

	$slug  = (string) ( $data['post_name'] ?? '' );
	$title = wp_unslash( (string) ( $data['post_title'] ?? '' ) );
	if ( ( '' !== $slug && ! ctype_digit( $slug ) ) || '' === trim( $title ) ) {
		return $data;
	}

	$data['post_name'] = wp_unique_post_slug(
		sanitize_title( $title ),
		(int) ( $postarr['ID'] ?? 0 ),
		(string) $data['post_status'],
		'contacts',
		(int) ( $data['post_parent'] ?? 0 )
	);

	return $data;
}
add_filter( 'wp_insert_post_data', 'astra_ssrw_contact_slug', 10, 2 );
