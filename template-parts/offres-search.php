<?php
/**
 * Formulaire de recherche d'une liste d'offres (GET) : thématique (boutons radio, sous-thématiques
 * en retrait), province / ville (listes), mots-clés, Benefits at work (tourisme), tri.
 *
 * Arguments : type, config et request (voir inc/offres.php).
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

$astra_ssrw_type    = (string) $args['type'];
$astra_ssrw_config  = (array) $args['config'];
$astra_ssrw_request = (array) $args['request'];
$astra_ssrw_action  = (string) get_post_type_archive_link( $astra_ssrw_type );
$astra_ssrw_current = $astra_ssrw_request['thematique'] ? $astra_ssrw_request['thematique']->slug : '';

$astra_ssrw_select_labels = array(
	'province' => array( __( 'Province', 'astra-ssrw' ), __( 'Toutes les provinces', 'astra-ssrw' ) ),
	'ville'    => array( __( 'Ville', 'astra-ssrw' ), __( 'Toutes les villes', 'astra-ssrw' ) ),
);

// Thématiques : un groupe par thématique principale, avec ses sous-thématiques.
$astra_ssrw_terms  = get_terms(
	array(
		'taxonomy'   => $astra_ssrw_config['theme'],
		'hide_empty' => false,
		'orderby'    => 'name',
	)
);
$astra_ssrw_terms  = is_wp_error( $astra_ssrw_terms ) ? array() : $astra_ssrw_terms;
$astra_ssrw_groups = array();
foreach ( $astra_ssrw_terms as $astra_ssrw_term ) {
	if ( 0 === (int) $astra_ssrw_term->parent ) {
		$astra_ssrw_children = array();
		foreach ( $astra_ssrw_terms as $astra_ssrw_child ) {
			if ( (int) $astra_ssrw_child->parent === (int) $astra_ssrw_term->term_id ) {
				$astra_ssrw_children[] = $astra_ssrw_child;
			}
		}
		$astra_ssrw_groups[] = array( $astra_ssrw_term, $astra_ssrw_children );
	}
}

$astra_ssrw_radio = static function ( WP_Term $term, string $current, string $css_class = '' ): void {
	printf(
		'<label class="%1$s"><input type="radio" name="thematique" value="%2$s" %3$s> %4$s</label>',
		esc_attr( $css_class ),
		esc_attr( $term->slug ),
		checked( $term->slug, $current, false ),
		esc_html( $term->name )
	);
};

$astra_ssrw_active = $astra_ssrw_request['thematique'] || array_filter( $astra_ssrw_request['selects'] ) || '' !== $astra_ssrw_request['mots'] || $astra_ssrw_request['benefits'];
?>
<form class="ssrw-offres-search" method="get" action="<?php echo esc_url( $astra_ssrw_action ); ?>" role="search">
	<div class="ssrw-offres-search__row ssrw-offres-search__row--top" role="radiogroup" aria-labelledby="ssrw-offres-thematique">
		<span class="ssrw-offres-search__label" id="ssrw-offres-thematique"><?php esc_html_e( 'Thématiques', 'astra-ssrw' ); ?></span>
		<div class="ssrw-offres-search__themes">
			<div class="ssrw-offres-search__group">
				<label><input type="radio" name="thematique" value="" <?php checked( '', $astra_ssrw_current ); ?>> <?php esc_html_e( 'Toutes les thématiques', 'astra-ssrw' ); ?></label>
			</div>
			<?php foreach ( $astra_ssrw_groups as list( $astra_ssrw_term, $astra_ssrw_children ) ) : ?>
				<div class="ssrw-offres-search__group">
					<?php
					$astra_ssrw_radio( $astra_ssrw_term, $astra_ssrw_current );
					foreach ( $astra_ssrw_children as $astra_ssrw_child ) {
						$astra_ssrw_radio( $astra_ssrw_child, $astra_ssrw_current, 'ssrw-offres-search__child' );
					}
					?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<?php
	foreach ( $astra_ssrw_config['selects'] as $astra_ssrw_param => $astra_ssrw_taxonomy ) :
		$astra_ssrw_options = get_terms(
			array(
				'taxonomy'   => $astra_ssrw_taxonomy,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( is_wp_error( $astra_ssrw_options ) || array() === $astra_ssrw_options ) {
			continue;
		}
		$astra_ssrw_selected = $astra_ssrw_request['selects'][ $astra_ssrw_param ] ? $astra_ssrw_request['selects'][ $astra_ssrw_param ]->slug : '';
		$astra_ssrw_labels   = $astra_ssrw_select_labels[ $astra_ssrw_param ] ?? array( $astra_ssrw_param, '—' );
		$astra_ssrw_id       = 'ssrw-offres-' . $astra_ssrw_param;
		?>
		<div class="ssrw-offres-search__row">
			<label class="ssrw-offres-search__label" for="<?php echo esc_attr( $astra_ssrw_id ); ?>"><?php echo esc_html( $astra_ssrw_labels[0] ); ?></label>
			<select id="<?php echo esc_attr( $astra_ssrw_id ); ?>" name="<?php echo esc_attr( $astra_ssrw_param ); ?>">
				<option value=""><?php echo esc_html( $astra_ssrw_labels[1] ); ?></option>
				<?php foreach ( $astra_ssrw_options as $astra_ssrw_option ) : ?>
					<option value="<?php echo esc_attr( $astra_ssrw_option->slug ); ?>" <?php selected( $astra_ssrw_option->slug, $astra_ssrw_selected ); ?>><?php echo esc_html( $astra_ssrw_option->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	<?php endforeach; ?>

	<div class="ssrw-offres-search__row">
		<label class="ssrw-offres-search__label" for="ssrw-offres-mots"><?php esc_html_e( 'Mots-clés', 'astra-ssrw' ); ?></label>
		<input type="search" id="ssrw-offres-mots" name="mots" value="<?php echo esc_attr( $astra_ssrw_request['mots'] ); ?>" maxlength="100">
	</div>

	<?php if ( $astra_ssrw_config['benefits'] ) : ?>
		<div class="ssrw-offres-search__row">
			<span class="ssrw-offres-search__label"><?php esc_html_e( 'Benefits at work', 'astra-ssrw' ); ?></span>
			<label class="ssrw-offres-search__check"><input type="checkbox" name="benefits" value="1" <?php checked( $astra_ssrw_request['benefits'] ); ?>> <?php esc_html_e( 'Uniquement les offres disponibles sur Benefits at work', 'astra-ssrw' ); ?></label>
		</div>
	<?php endif; ?>

	<div class="ssrw-offres-search__row">
		<label class="ssrw-offres-search__label" for="ssrw-offres-tri"><?php esc_html_e( 'Trier les résultats par', 'astra-ssrw' ); ?></label>
		<select id="ssrw-offres-tri" name="tri">
			<option value="nom" <?php selected( 'nom', $astra_ssrw_request['tri'] ); ?>><?php esc_html_e( 'Nom', 'astra-ssrw' ); ?></option>
			<option value="lieu" <?php selected( 'lieu', $astra_ssrw_request['tri'] ); ?>><?php esc_html_e( 'Lieu', 'astra-ssrw' ); ?></option>
		</select>
	</div>

	<div class="ssrw-offres-search__actions">
		<button type="submit" class="ssrw-button"><?php esc_html_e( 'Rechercher', 'astra-ssrw' ); ?></button>
		<?php if ( $astra_ssrw_active ) : ?>
			<a href="<?php echo esc_url( $astra_ssrw_action ); ?>"><?php esc_html_e( 'Réinitialiser', 'astra-ssrw' ); ?></a>
		<?php endif; ?>
	</div>
</form>
