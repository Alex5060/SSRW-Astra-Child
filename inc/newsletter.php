<?php
/**
 * Lettre d'informations : formulaires d'inscription et de désabonnement.
 *
 * - [ssrw_newsletter] : nom, prénom, e-mail et case d'information sur le
 *   traitement des données, puis le lien « Se désabonner de la lettre d'informations » vers la
 *   page qui porte [ssrw_newsletter_desabonnement] (ou la page desabonnement="ID").
 * - [ssrw_newsletter_desabonnement] : e-mail seul.
 *
 * Le stockage n'est pas encore choisi : la saisie validée est transmise aux filtres
 * astra_ssrw_newsletter_subscribe et astra_ssrw_newsletter_unsubscribe. Sans callback, rien n'est
 * enregistré et l'utilisateur est averti que le service n'est pas encore disponible.
 * Le thème ne stocke, ne journalise ni ne met en cache aucune donnée saisie.
 *
 * Traitement sur la page elle-même : en cas d'erreur, le formulaire est réaffiché avec la saisie ;
 * en cas de succès, redirection (Post/Redirect/Get).
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

const ASTRA_SSRW_NL_FIELD  = 'astra_ssrw_lettre';
const ASTRA_SSRW_NL_NONCE  = 'astra_ssrw_lettre_nonce';
const ASTRA_SSRW_NL_ACTION = 'astra_ssrw_lettre_action';
const ASTRA_SSRW_NL_ARG    = 'lettre';

/**
 * Actions des formulaires (valeur du champ caché => filtre de traitement).
 *
 * @return array<string, string>
 */
function astra_ssrw_newsletter_actions(): array {
	return array(
		'inscription'   => 'astra_ssrw_newsletter_subscribe',
		'desabonnement' => 'astra_ssrw_newsletter_unsubscribe',
	);
}

/**
 * État du formulaire pour la requête en cours (erreurs et saisie à réafficher).
 *
 * @param array|null $set Nouvel état.
 * @return array{action: string, errors: string[], values: array<string, string>}
 */
function astra_ssrw_newsletter_state( ?array $set = null ): array {
	static $state = array(
		'action' => '',
		'errors' => array(),
		'values' => array(),
	);

	if ( null !== $set ) {
		$state = array_merge( $state, $set );
	}

	return $state;
}

/**
 * La page affichée porte-t-elle un formulaire de la lettre d'informations ?
 */
function astra_ssrw_newsletter_on_page(): bool {
	$post = is_singular() ? get_post() : null;

	return $post instanceof WP_Post
		&& ( has_shortcode( $post->post_content, 'ssrw_newsletter' ) || has_shortcode( $post->post_content, 'ssrw_newsletter_desabonnement' ) );
}

/**
 * Traitement des envois (page portant un formulaire) ; pages sans cache (nonce).
 */
function astra_ssrw_newsletter_handle(): void {
	if ( ! astra_ssrw_newsletter_on_page() ) {
		return;
	}

	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Constante standard des extensions de cache.
	}
	nocache_headers();

	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	$action = isset( $_POST[ ASTRA_SSRW_NL_ACTION ] ) ? sanitize_key( wp_unslash( $_POST[ ASTRA_SSRW_NL_ACTION ] ) ) : '';
	if ( 'POST' !== $method || ! isset( astra_ssrw_newsletter_actions()[ $action ] ) ) {
		return;
	}

	$nonce = isset( $_POST[ ASTRA_SSRW_NL_NONCE ] ) ? sanitize_text_field( wp_unslash( $_POST[ ASTRA_SSRW_NL_NONCE ] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'astra_ssrw_lettre_' . $action ) ) {
		astra_ssrw_newsletter_state(
			array(
				'action' => $action,
				'errors' => array( __( 'La session du formulaire a expiré. Veuillez réessayer.', 'astra-ssrw' ) ),
			)
		);
		return;
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Chaque champ est nettoyé ci-dessous.
	$raw    = isset( $_POST[ ASTRA_SSRW_NL_FIELD ] ) && is_array( $_POST[ ASTRA_SSRW_NL_FIELD ] ) ? wp_unslash( $_POST[ ASTRA_SSRW_NL_FIELD ] ) : array();
	$values = array(
		'email' => sanitize_email( (string) ( $raw['email'] ?? '' ) ),
	);
	$errors = array();

	if ( 'inscription' === $action ) {
		$values['nom']    = mb_substr( sanitize_text_field( (string) ( $raw['nom'] ?? '' ) ), 0, 100 );
		$values['prenom'] = mb_substr( sanitize_text_field( (string) ( $raw['prenom'] ?? '' ) ), 0, 100 );
		if ( '' === $values['nom'] || '' === $values['prenom'] ) {
			$errors[] = __( 'Veuillez indiquer votre nom et votre prénom.', 'astra-ssrw' );
		}
	}

	if ( ! is_email( $values['email'] ) ) {
		$errors[] = __( 'Veuillez indiquer une adresse e-mail valide.', 'astra-ssrw' );
	}

	if ( 'inscription' === $action ) {
		$values['information'] = empty( $raw['information'] ) ? '' : '1';
	}

	if ( 'inscription' === $action && '' === $values['information'] ) {
		$errors[] = __( 'Veuillez confirmer avoir pris connaissance de l\'information relative au traitement de vos données.', 'astra-ssrw' );
	}

	if ( array() === $errors ) {
		/**
		 * Enregistre l'inscription ou le désabonnement (outil d'envoi à brancher).
		 *
		 * Inscription (astra_ssrw_newsletter_subscribe) : $values = nom, prenom, email,
		 * information (« 1 » : case cochée). Désabonnement (astra_ssrw_newsletter_unsubscribe) :
		 * $values = email. Ne jamais journaliser ces données.
		 *
		 * @param true|WP_Error|null $result null : aucun outil branché ; true : enregistré ; WP_Error : échec.
		 * @param array              $values Saisie validée.
		 */
		$result = apply_filters( astra_ssrw_newsletter_actions()[ $action ], null, $values );

		if ( null === $result ) {
			$errors[] = __( 'Le service de la lettre d\'informations n\'est pas encore disponible. Veuillez réessayer plus tard.', 'astra-ssrw' );
		} elseif ( true !== $result ) {
			$errors[] = __( 'Votre demande n\'a pas pu être enregistrée. Veuillez réessayer dans quelques instants.', 'astra-ssrw' );
		}
	}

	if ( array() !== $errors ) {
		astra_ssrw_newsletter_state(
			array(
				'action' => $action,
				'errors' => $errors,
				'values' => $values,
			)
		);
		return;
	}

	wp_safe_redirect( add_query_arg( ASTRA_SSRW_NL_ARG, $action, get_permalink( get_queried_object_id() ) ) . '#ssrw-lettre-' . $action );
	exit;
}
add_action( 'template_redirect', 'astra_ssrw_newsletter_handle' );

/**
 * Messages (succès après redirection, ou erreurs) d'un formulaire.
 *
 * @param string $action  inscription|desabonnement.
 * @param string $success Message de succès.
 */
function astra_ssrw_newsletter_notice( string $action, string $success ): string {
	$state = astra_ssrw_newsletter_state();
	if ( $action === $state['action'] && $state['errors'] ) {
		return '<div class="ssrw-notice ssrw-notice--error" role="alert"><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $state['errors'] ) ) . '</li></ul></div>';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Simple affichage du message après redirection.
	$done = isset( $_GET[ ASTRA_SSRW_NL_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ ASTRA_SSRW_NL_ARG ] ) ) : '';

	return $action === $done ? '<div class="ssrw-notice ssrw-notice--success" role="status">' . esc_html( $success ) . '</div>' : '';
}

/**
 * Champ de saisie (libellé au-dessus).
 *
 * @param string $action       Formulaire.
 * @param string $name         Nom du champ.
 * @param string $label        Libellé.
 * @param string $type         Type HTML.
 * @param string $autocomplete Jeton autocomplete.
 */
function astra_ssrw_newsletter_input( string $action, string $name, string $label, string $type, string $autocomplete ): string {
	$state = astra_ssrw_newsletter_state();
	$value = $action === $state['action'] ? (string) ( $state['values'][ $name ] ?? '' ) : '';
	$id    = 'ssrw-lettre-' . $action . '-' . $name;

	return sprintf(
		'<p class="ssrw-lettre-form__field"><label for="%1$s">%2$s</label><input type="%3$s" id="%1$s" name="%4$s[%5$s]" value="%6$s" autocomplete="%7$s" maxlength="%8$d" required></p>',
		esc_attr( $id ),
		esc_html( $label ),
		esc_attr( $type ),
		esc_attr( ASTRA_SSRW_NL_FIELD ),
		esc_attr( $name ),
		esc_attr( $value ),
		esc_attr( $autocomplete ),
		'email' === $type ? 254 : 100
	);
}

/**
 * Début commun des formulaires : ancre, message, champs cachés.
 *
 * @param string $action  Formulaire.
 * @param string $success Message de succès.
 */
function astra_ssrw_newsletter_form_open( string $action, string $success ): string {
	return '<div class="ssrw-lettre-form" id="ssrw-lettre-' . esc_attr( $action ) . '">'
		. astra_ssrw_newsletter_notice( $action, $success )
		. '<form method="post" action="' . esc_url( get_permalink() . '#ssrw-lettre-' . $action ) . '">'
		. '<input type="hidden" name="' . esc_attr( ASTRA_SSRW_NL_ACTION ) . '" value="' . esc_attr( $action ) . '">'
		. wp_nonce_field( 'astra_ssrw_lettre_' . $action, ASTRA_SSRW_NL_NONCE, false, false );
}

/**
 * Adresse de la page de désabonnement : la page indiquée, sinon la première page publiée qui
 * porte [ssrw_newsletter_desabonnement] ; vide si aucune.
 *
 * @param int $page_id Page indiquée dans le shortcode (0 : recherche automatique).
 */
function astra_ssrw_newsletter_unsubscribe_url( int $page_id ): string {
	if ( ! $page_id ) {
		$candidates = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				's'              => 'ssrw_newsletter_desabonnement',
				'posts_per_page' => 5,
				'no_found_rows'  => true,
			)
		);
		foreach ( $candidates as $candidate ) {
			if ( has_shortcode( $candidate->post_content, 'ssrw_newsletter_desabonnement' ) ) {
				$page_id = $candidate->ID;
				break;
			}
		}
	}

	return $page_id && 'publish' === get_post_status( $page_id ) ? (string) get_permalink( $page_id ) : '';
}

/**
 * [ssrw_newsletter] : formulaire d'inscription.
 *
 * @param array|string $atts Attributs : desabonnement (ID de la page de désabonnement).
 */
function astra_ssrw_newsletter_shortcode( $atts ): string {
	$atts  = shortcode_atts( array( 'desabonnement' => 0 ), is_array( $atts ) ? $atts : array(), 'ssrw_newsletter' );
	$legal = astra_ssrw_contact_legal_url();
	$info  = esc_html__( 'l\'information relative à ce traitement de données à caractère personnel', 'astra-ssrw' );
	if ( '' !== $legal ) {
		$info = '<a href="' . esc_url( $legal ) . '" target="_blank" rel="noopener">' . $info . '<span class="screen-reader-text"> ' . esc_html__( '(nouvel onglet)', 'astra-ssrw' ) . '</span></a>';
	}

	$state   = astra_ssrw_newsletter_state();
	$checked = 'inscription' === $state['action'] && ! empty( $state['values']['information'] );
	$unsub   = astra_ssrw_newsletter_unsubscribe_url( absint( $atts['desabonnement'] ) );

	return astra_ssrw_newsletter_form_open( 'inscription', __( 'Merci, votre inscription à la lettre d\'informations est enregistrée.', 'astra-ssrw' ) )
		. '<div class="ssrw-lettre-form__names">'
		. astra_ssrw_newsletter_input( 'inscription', 'nom', __( 'Nom', 'astra-ssrw' ), 'text', 'family-name' )
		. astra_ssrw_newsletter_input( 'inscription', 'prenom', __( 'Prénom', 'astra-ssrw' ), 'text', 'given-name' )
		. '</div>'
		. astra_ssrw_newsletter_input( 'inscription', 'email', __( 'E-mail', 'astra-ssrw' ), 'email', 'email' )
		. '<p class="ssrw-lettre-form__consent"><input type="checkbox" id="ssrw-lettre-information" name="' . esc_attr( ASTRA_SSRW_NL_FIELD ) . '[information]" value="1" required' . checked( $checked, true, false ) . '> '
		/* translators: %s: lien « l'information relative à ce traitement de données à caractère personnel ». */
		. '<label for="ssrw-lettre-information">' . sprintf( esc_html__( 'J\'ai pris connaissance de %s.', 'astra-ssrw' ), $info ) . '</label></p>'
		. '<p class="ssrw-lettre-form__submit"><button type="submit" class="ssrw-button-link">' . esc_html__( 'S\'inscrire', 'astra-ssrw' ) . '</button></p>'
		. '</form>'
		. ( '' !== $unsub ? '<p class="ssrw-lettre-form__unsubscribe"><a href="' . esc_url( $unsub ) . '">' . esc_html__( 'Se désabonner de la lettre d\'informations', 'astra-ssrw' ) . '</a></p>' : '' )
		. '</div>';
}
add_shortcode( 'ssrw_newsletter', 'astra_ssrw_newsletter_shortcode' );

/**
 * [ssrw_newsletter_desabonnement] : formulaire de désabonnement (e-mail seul).
 */
function astra_ssrw_newsletter_unsubscribe_shortcode(): string {
	// Message identique que l'adresse soit inscrite ou non.
	return astra_ssrw_newsletter_form_open( 'desabonnement', __( 'Votre demande est enregistrée : si cette adresse était inscrite, elle ne recevra plus la lettre d\'informations.', 'astra-ssrw' ) )
		. astra_ssrw_newsletter_input( 'desabonnement', 'email', __( 'E-mail', 'astra-ssrw' ), 'email', 'email' )
		. '<p class="ssrw-lettre-form__submit"><button type="submit" class="ssrw-button-link">' . esc_html__( 'Se désabonner', 'astra-ssrw' ) . '</button></p>'
		. '</form></div>';
}
add_shortcode( 'ssrw_newsletter_desabonnement', 'astra_ssrw_newsletter_unsubscribe_shortcode' );
