<?php
/**
 * Motifs de blocs du thème (catégorie « SSRW »), entièrement modifiables dans l'éditeur :
 * « Formulaires en ligne » et « Lettre d'informations » (accueil des membres).
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Encadré (classe ssrw-encadre) : titre H2, texte court, puis un bouton ou un bloc libre.
 *
 * @param string $modifier Classe propre au motif.
 * @param string $title    Titre.
 * @param string $text     Texte d'introduction.
 * @param string $button   Libellé du bouton (lien à remplacer dans l'éditeur).
 * @param string $inner    Balisage de blocs à la place du bouton (vide : bouton).
 */
function astra_ssrw_pattern_box( string $modifier, string $title, string $text, string $button, string $inner = '' ): string {
	if ( '' === $inner ) {
		$inner = '<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">' . esc_html( $button ) . '</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->';
	}

	return '<!-- wp:group {"className":"ssrw-encadre ' . esc_attr( $modifier ) . '","layout":{"type":"constrained"}} -->
<div class="wp-block-group ssrw-encadre ' . esc_attr( $modifier ) . '"><!-- wp:heading -->
<h2 class="wp-block-heading">' . esc_html( $title ) . '</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html( $text ) . '</p>
<!-- /wp:paragraph -->

' . $inner . '</div>
<!-- /wp:group -->';
}

/**
 * Enregistre la catégorie et les motifs.
 */
function astra_ssrw_register_patterns(): void {
	register_block_pattern_category( 'ssrw', array( 'label' => __( 'SSRW', 'astra-ssrw' ) ) );

	register_block_pattern(
		'astra-ssrw/formulaires-en-ligne',
		array(
			'title'       => __( 'SSRW – Formulaires en ligne', 'astra-ssrw' ),
			'description' => __( 'Encadré : titre, introduction et bouton vers les formulaires.', 'astra-ssrw' ),
			'categories'  => array( 'ssrw' ),
			'content'     => astra_ssrw_pattern_box(
				'ssrw-formulaires',
				__( 'Formulaires en ligne', 'astra-ssrw' ),
				__( 'Introduisez vos demandes directement en ligne, sans formulaire papier.', 'astra-ssrw' ),
				__( 'Accéder à mes formulaires', 'astra-ssrw' )
			),
		)
	);

	register_block_pattern(
		'astra-ssrw/lettre-informations',
		array(
			'title'       => __( 'SSRW – Lettre d\'informations', 'astra-ssrw' ),
			'description' => __( 'Encadré : titre, texte et formulaire d\'inscription [ssrw_newsletter] (avec le lien de désabonnement).', 'astra-ssrw' ),
			'categories'  => array( 'ssrw' ),
			'content'     => astra_ssrw_pattern_box(
				'ssrw-lettre',
				__( 'Lettre d\'informations', 'astra-ssrw' ),
				__( 'Recevez nos actualités et nos nouvelles offres par e-mail.', 'astra-ssrw' ),
				'',
				"<!-- wp:shortcode -->\n[ssrw_newsletter]\n<!-- /wp:shortcode -->"
			),
		)
	);
}
add_action( 'init', 'astra_ssrw_register_patterns' );
