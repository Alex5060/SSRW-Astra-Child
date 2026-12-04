<?php
/**
 * Formulaire de contact affiché sous la fiche d'un contact (traitement : inc/contact-form.php).
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

$astra_ssrw_state  = astra_ssrw_contact_state();
$astra_ssrw_values = $astra_ssrw_state['values'] ?? astra_ssrw_contact_prefill();
$astra_ssrw_lists  = astra_ssrw_contact_lists();
$astra_ssrw_legal  = astra_ssrw_contact_legal_url();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Simple indicateur d'affichage après redirection.
$astra_ssrw_sent = isset( $_GET[ ASTRA_SSRW_CONTACT_SENT_ARG ] ) && 'envoye' === $_GET[ ASTRA_SSRW_CONTACT_SENT_ARG ];
$astra_ssrw_name = ASTRA_SSRW_CONTACT_FIELD;

$astra_ssrw_v = static function ( string $key ) use ( $astra_ssrw_values ): string {
	return (string) ( $astra_ssrw_values[ $key ] ?? '' );
};

/**
 * Champ texte simple.
 */
$astra_ssrw_input = static function ( string $key, string $label, string $type = 'text', string $extra = '' ) use ( $astra_ssrw_v, $astra_ssrw_name ): void {
	printf(
		'<p><label for="ssrw-contact-%1$s">%2$s</label><input type="%3$s" id="ssrw-contact-%1$s" name="%4$s[%1$s]" value="%5$s" %6$s></p>',
		esc_attr( $key ),
		esc_html( $label ),
		esc_attr( $type ),
		esc_attr( $astra_ssrw_name ),
		esc_attr( $astra_ssrw_v( $key ) ),
		$extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs constants définis dans ce fichier.
	);
};

/**
 * Liste déroulante, ou champ libre si la liste est vide (webservice indisponible).
 */
$astra_ssrw_select = static function ( string $key, string $label, array $options ) use ( $astra_ssrw_v, $astra_ssrw_name, $astra_ssrw_input ): void {
	if ( array() === $options ) {
		$astra_ssrw_input( $key, $label );
		return;
	}
	?>
	<p>
		<label for="ssrw-contact-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
		<select id="ssrw-contact-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $astra_ssrw_name . '[' . $key . ']' ); ?>">
			<option value=""><?php esc_html_e( 'Choisir dans la liste', 'astra-ssrw' ); ?></option>
			<?php foreach ( $options as $astra_ssrw_id => $astra_ssrw_label ) : ?>
				<option value="<?php echo esc_attr( (string) $astra_ssrw_id ); ?>" <?php selected( (string) $astra_ssrw_id, $astra_ssrw_v( $key ) ); ?>><?php echo esc_html( $astra_ssrw_label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<?php
};
?>
<section id="contact" class="ssrw-form ssrw-contact-form" aria-labelledby="ssrw-contact-title">
	<h2 id="ssrw-contact-title"><?php esc_html_e( 'Envoyer un message', 'astra-ssrw' ); ?></h2>

	<?php if ( $astra_ssrw_sent && array() === $astra_ssrw_state['errors'] ) : ?>
		<div class="ssrw-notice ssrw-notice--success" role="status">
			<?php esc_html_e( 'Votre message a bien été envoyé. Nous vous répondrons dans les meilleurs délais.', 'astra-ssrw' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( array() !== $astra_ssrw_state['errors'] ) : ?>
		<div class="ssrw-notice ssrw-notice--error" role="alert">
			<?php esc_html_e( 'Votre message n\'a pas été envoyé :', 'astra-ssrw' ); ?>
			<ul>
				<?php foreach ( $astra_ssrw_state['errors'] as $astra_ssrw_error ) : ?>
					<li><?php echo esc_html( $astra_ssrw_error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( get_permalink() . '#contact' ); ?>" autocomplete="on">
		<?php wp_nonce_field( 'astra_ssrw_contact_' . get_the_ID(), ASTRA_SSRW_CONTACT_NONCE ); ?>

		<p class="ssrw-hp" aria-hidden="true">
			<label for="ssrw-contact-hp"><?php esc_html_e( 'Ne pas remplir ce champ', 'astra-ssrw' ); ?></label>
			<input type="text" id="ssrw-contact-hp" name="<?php echo esc_attr( ASTRA_SSRW_CONTACT_HONEYPOT ); ?>" value="" tabindex="-1" autocomplete="off">
		</p>

		<div class="ssrw-row">
			<?php $astra_ssrw_select( 'civilite', __( 'Civilité', 'astra-ssrw' ), astra_ssrw_contact_civilites() ); ?>
			<?php $astra_ssrw_input( 'nom', __( 'Nom (obligatoire)', 'astra-ssrw' ), 'text', 'required autocomplete="family-name"' ); ?>
			<?php $astra_ssrw_input( 'prenom', __( 'Prénom', 'astra-ssrw' ), 'text', 'autocomplete="given-name"' ); ?>
		</div>

		<fieldset class="ssrw-choice">
			<legend><?php esc_html_e( 'Type de bénéficiaire', 'astra-ssrw' ); ?></legend>
			<?php foreach ( astra_ssrw_contact_beneficiaires() as $astra_ssrw_key => $astra_ssrw_label ) : ?>
				<label><input type="radio" name="<?php echo esc_attr( $astra_ssrw_name . '[beneficiaire]' ); ?>" value="<?php echo esc_attr( $astra_ssrw_key ); ?>" <?php checked( $astra_ssrw_key, $astra_ssrw_v( 'beneficiaire' ) ); ?>> <?php echo esc_html( $astra_ssrw_label ); ?></label>
			<?php endforeach; ?>
		</fieldset>

		<div class="ssrw-row">
			<div class="ssrw-col-wide"><?php $astra_ssrw_input( 'rue', __( 'Rue', 'astra-ssrw' ), 'text', 'autocomplete="address-line1"' ); ?></div>
			<?php $astra_ssrw_input( 'numero', __( 'Numéro', 'astra-ssrw' ), 'text', 'maxlength="10"' ); ?>
		</div>
		<div class="ssrw-row">
			<?php $astra_ssrw_input( 'cp', __( 'Code postal', 'astra-ssrw' ), 'text', 'maxlength="10" inputmode="numeric" autocomplete="postal-code"' ); ?>
			<div class="ssrw-col-wide"><?php $astra_ssrw_input( 'localite', __( 'Localité', 'astra-ssrw' ), 'text', 'autocomplete="address-level2"' ); ?></div>
		</div>
		<?php $astra_ssrw_select( 'pays', __( 'Pays', 'astra-ssrw' ), $astra_ssrw_lists['pays'] ); ?>

		<div class="ssrw-row">
			<?php $astra_ssrw_input( 'email', __( 'E-mail (obligatoire)', 'astra-ssrw' ), 'email', 'required autocomplete="email"' ); ?>
			<?php $astra_ssrw_input( 'telephone', __( 'Téléphone', 'astra-ssrw' ), 'tel', 'autocomplete="tel"' ); ?>
		</div>
		<?php $astra_ssrw_select( 'organisme', __( 'Organisme', 'astra-ssrw' ), $astra_ssrw_lists['organismes'] ); ?>

		<p>
			<label for="ssrw-contact-message"><?php esc_html_e( 'Votre message (obligatoire)', 'astra-ssrw' ); ?></label>
			<textarea id="ssrw-contact-message" name="<?php echo esc_attr( $astra_ssrw_name . '[message]' ); ?>" rows="8" maxlength="<?php echo esc_attr( (string) ASTRA_SSRW_CONTACT_MAX_TEXT ); ?>" required><?php echo esc_textarea( $astra_ssrw_v( 'message' ) ); ?></textarea>
		</p>

		<div class="ssrw-help">
			<p><?php esc_html_e( 'Il n\'est pas obligatoire de remplir l\'ensemble des coordonnées, mais cela est souhaitable afin de nous permettre d\'assurer une meilleure qualité de service.', 'astra-ssrw' ); ?></p>
			<p>
				<?php
				if ( '' !== $astra_ssrw_legal ) {
					printf(
						/* translators: %s: lien « mentions légales ». */
						esc_html__( 'Consultez les %s pour prendre connaissance de notre politique en matière de traitement de vos données à caractère personnel.', 'astra-ssrw' ),
						'<a href="' . esc_url( $astra_ssrw_legal ) . '">' . esc_html__( 'mentions légales', 'astra-ssrw' ) . '</a>'
					);
				} else {
					esc_html_e( 'Consultez les mentions légales pour prendre connaissance de notre politique en matière de traitement de vos données à caractère personnel.', 'astra-ssrw' );
				}
				?>
			</p>
		</div>

		<p class="ssrw-form__submit">
			<button type="submit" name="<?php echo esc_attr( $astra_ssrw_name . '[envoyer]' ); ?>" value="1" class="ssrw-button ssrw-button--primary"><?php esc_html_e( 'Envoyer', 'astra-ssrw' ); ?></button>
		</p>
	</form>
</section>
