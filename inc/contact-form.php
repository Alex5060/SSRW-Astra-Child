<?php
/**
 * Formulaire de contact des fiches « Contacts » (type de contenu ACF « contacts »).
 *
 * - Le message est envoyé à l'adresse du champ ACF « email » de la fiche : elle n'est jamais
 *   affichée ni transmise au navigateur (le formulaire n'envoie que l'ID de la fiche, implicite).
 * - Traitement sur la page elle-même : en cas d'erreur, le formulaire est réaffiché avec la saisie
 *   (rien n'est stocké) ; en cas de succès, redirection (Post/Redirect/Get).
 * - Agent connecté : coordonnées pré-remplies depuis son dossier (SSRW Connector, si actif).
 * - Pays et organismes : listes du webservice (SSRW Connector), sinon champs libres.
 * - Protection : nonce, champ piège anti-robots, limite d'envois par heure.
 * - Données personnelles : ni stockées, ni journalisées, ni mises en cache.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

const ASTRA_SSRW_CONTACT_POST_TYPE = 'contacts';
const ASTRA_SSRW_CONTACT_FIELD     = 'astra_ssrw_contact';
const ASTRA_SSRW_CONTACT_NONCE     = 'astra_ssrw_contact_nonce';
const ASTRA_SSRW_CONTACT_HONEYPOT  = 'astra_ssrw_site_web';
const ASTRA_SSRW_CONTACT_SENT_ARG  = 'contact_envoi';
const ASTRA_SSRW_CONTACT_MAX_TEXT  = 5000;

/**
 * État du formulaire pour la requête en cours (erreurs et saisie à réafficher).
 *
 * @param array|null $set Nouvel état.
 * @return array{errors: string[], values: array<string, string>|null}
 */
function astra_ssrw_contact_state( ?array $set = null ): array {
	static $state = array(
		'errors' => array(),
		'values' => null,
	);

	if ( null !== $set ) {
		$state = array_merge( $state, $set );
	}

	return $state;
}

/**
 * Civilités proposées.
 *
 * @return array<string, string>
 */
function astra_ssrw_contact_civilites(): array {
	return array(
		'm'   => __( 'Monsieur', 'astra-ssrw' ),
		'mme' => __( 'Madame', 'astra-ssrw' ),
	);
}

/**
 * Types de bénéficiaire.
 *
 * @return array<string, string>
 */
function astra_ssrw_contact_beneficiaires(): array {
	return array(
		'agent'    => __( 'Agent', 'astra-ssrw' ),
		'conjoint' => __( 'Conjoint', 'astra-ssrw' ),
		'enfant'   => __( 'Enfant', 'astra-ssrw' ),
	);
}

/**
 * Listes du webservice (pays, organismes) ; tableaux vides si indisponibles (champs libres).
 *
 * @return array{pays: array<string, string>, organismes: array<string, string>}
 */
function astra_ssrw_contact_lists(): array {
	static $lists = null;
	if ( null !== $lists ) {
		return $lists;
	}

	$lists  = array(
		'pays'       => array(),
		'organismes' => array(),
	);
	$plugin = class_exists( '\SSRW\Connector\Plugin' ) ? \SSRW\Connector\Plugin::instance() : null;
	if ( null === $plugin || ! method_exists( $plugin, 'references' ) ) {
		return $lists;
	}

	try {
		$lists['pays']       = $plugin->references()->pays();
		$lists['organismes'] = $plugin->references()->organismes();
	} catch ( \Throwable $e ) {
		$lists = array(
			'pays'       => array(),
			'organismes' => array(),
		);
	}

	return $lists;
}

/**
 * Valeurs initiales : coordonnées de l'agent connecté si SSRW Connector est actif.
 *
 * @return array<string, string>
 */
function astra_ssrw_contact_prefill(): array {
	$values = array_fill_keys( array( 'civilite', 'nom', 'prenom', 'beneficiaire', 'rue', 'numero', 'localite', 'cp', 'pays', 'email', 'telephone', 'organisme', 'message' ), '' );

	if ( ! class_exists( '\SSRW\Connector\Auth\CurrentAgent' ) || null === \SSRW\Connector\Plugin::instance() ) {
		return $values;
	}

	$num = \SSRW\Connector\Auth\CurrentAgent::num();
	if ( null === $num ) {
		return $values;
	}

	try {
		$agent = \SSRW\Connector\Plugin::instance()->agents()->profile( $num )->agent;
	} catch ( \Throwable $e ) {
		return $values;
	}

	$values['beneficiaire'] = 'agent';
	foreach ( array(
		'civilite'  => 'sexe',
		'nom'       => 'nom',
		'prenom'    => 'prenom',
		'rue'       => 'rue',
		'numero'    => 'numero',
		'localite'  => 'localite',
		'cp'        => 'cp',
		'pays'      => 'pays',
		'email'     => 'email',
		'organisme' => 'service',
	) as $field => $key ) {
		$values[ $field ] = (string) ( $agent[ $key ] ?? '' );
	}
	$values['telephone'] = '' !== (string) ( $agent['gsm'] ?? '' ) ? (string) $agent['gsm'] : (string) ( $agent['tel'] ?? '' );

	return $values;
}

/**
 * Page « Contact » : pas de cache (nonce, coordonnées de l'agent) et traitement de l'envoi.
 */
function astra_ssrw_contact_handle(): void {
	if ( ! is_singular( ASTRA_SSRW_CONTACT_POST_TYPE ) ) {
		return;
	}

	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Constante standard des extensions de cache.
	}
	nocache_headers();

	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( 'POST' !== $method || ! isset( $_POST[ ASTRA_SSRW_CONTACT_FIELD ] ) ) {
		return;
	}

	$post_id = (int) get_queried_object_id();
	$nonce   = isset( $_POST[ ASTRA_SSRW_CONTACT_NONCE ] ) ? sanitize_text_field( wp_unslash( $_POST[ ASTRA_SSRW_CONTACT_NONCE ] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'astra_ssrw_contact_' . $post_id ) ) {
		astra_ssrw_contact_state( array( 'errors' => array( __( 'La session du formulaire a expiré. Veuillez réessayer.', 'astra-ssrw' ) ) ) );
		return;
	}

	$success_url = add_query_arg( ASTRA_SSRW_CONTACT_SENT_ARG, 'envoye', get_permalink( $post_id ) ) . '#contact';

	// Champ piège rempli : robot. Réponse identique à un succès, rien n'est envoyé.
	if ( ! empty( $_POST[ ASTRA_SSRW_CONTACT_HONEYPOT ] ) ) {
		wp_safe_redirect( $success_url );
		exit;
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Chaque champ est nettoyé dans astra_ssrw_contact_clean().
	$raw    = is_array( $_POST[ ASTRA_SSRW_CONTACT_FIELD ] ) ? wp_unslash( $_POST[ ASTRA_SSRW_CONTACT_FIELD ] ) : array();
	$values = astra_ssrw_contact_clean( $raw );
	$errors = astra_ssrw_contact_validate( $values );

	$recipient = function_exists( 'get_field' ) ? sanitize_email( (string) get_field( 'email', $post_id, false ) ) : '';
	if ( ! is_email( $recipient ) ) {
		$errors[] = __( 'Ce contact ne peut pas recevoir de message pour le moment. Veuillez utiliser un autre moyen de contact.', 'astra-ssrw' );
	}

	if ( array() === $errors && ! astra_ssrw_contact_throttle() ) {
		$errors[] = __( 'Vous avez envoyé plusieurs messages en peu de temps. Veuillez réessayer plus tard.', 'astra-ssrw' );
	}

	if ( array() === $errors && ! astra_ssrw_contact_send( $recipient, $post_id, $values ) ) {
		$errors[] = __( 'Votre message n\'a pas pu être envoyé. Veuillez réessayer dans quelques instants.', 'astra-ssrw' );
	}

	if ( array() !== $errors ) {
		astra_ssrw_contact_state(
			array(
				'errors' => $errors,
				'values' => $values,
			)
		);
		return;
	}

	wp_safe_redirect( $success_url );
	exit;
}
add_action( 'template_redirect', 'astra_ssrw_contact_handle' );

/**
 * Nettoie la saisie.
 *
 * @param array $raw Données soumises (déjà « unslashées »).
 * @return array<string, string>
 */
function astra_ssrw_contact_clean( array $raw ): array {
	$text = static function ( string $key, int $max = 100 ) use ( $raw ): string {
		$value = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_text_field( (string) $raw[ $key ] ) : '';
		return mb_substr( $value, 0, $max );
	};

	$values = array(
		'civilite'     => $text( 'civilite', 5 ),
		'nom'          => $text( 'nom' ),
		'prenom'       => $text( 'prenom' ),
		'beneficiaire' => $text( 'beneficiaire', 10 ),
		'rue'          => $text( 'rue' ),
		'numero'       => $text( 'numero', 10 ),
		'localite'     => $text( 'localite' ),
		'cp'           => $text( 'cp', 10 ),
		'pays'         => $text( 'pays' ),
		'email'        => sanitize_email( $text( 'email', 254 ) ),
		'telephone'    => trim( (string) preg_replace( '/[^0-9+\/.() -]/', '', $text( 'telephone', 30 ) ) ),
		'organisme'    => $text( 'organisme' ),
		'message'      => isset( $raw['message'] ) && is_scalar( $raw['message'] ) ? mb_substr( sanitize_textarea_field( (string) $raw['message'] ), 0, ASTRA_SSRW_CONTACT_MAX_TEXT ) : '',
	);

	$lists = astra_ssrw_contact_lists();
	if ( ! isset( astra_ssrw_contact_civilites()[ $values['civilite'] ] ) ) {
		$values['civilite'] = '';
	}
	if ( ! isset( astra_ssrw_contact_beneficiaires()[ $values['beneficiaire'] ] ) ) {
		$values['beneficiaire'] = '';
	}
	if ( array() !== $lists['pays'] && ! isset( $lists['pays'][ $values['pays'] ] ) ) {
		$values['pays'] = '';
	}
	if ( array() !== $lists['organismes'] && ! isset( $lists['organismes'][ $values['organisme'] ] ) ) {
		$values['organisme'] = '';
	}

	return $values;
}

/**
 * Champs obligatoires : nom, e-mail (pour la réponse) et message.
 *
 * @param array<string, string> $values Saisie nettoyée.
 * @return string[] Erreurs.
 */
function astra_ssrw_contact_validate( array $values ): array {
	$errors = array();

	if ( '' === $values['nom'] ) {
		$errors[] = __( 'Veuillez indiquer votre nom.', 'astra-ssrw' );
	}
	if ( ! is_email( $values['email'] ) ) {
		$errors[] = __( 'Veuillez indiquer une adresse e-mail valide, afin que nous puissions vous répondre.', 'astra-ssrw' );
	}
	if ( '' === trim( $values['message'] ) ) {
		$errors[] = __( 'Veuillez écrire votre message.', 'astra-ssrw' );
	}

	return $errors;
}

/**
 * Limite les envois : 5 messages par heure par utilisateur connecté (ou par adresse IP).
 * Seul un compteur est stocké, sous une clé hachée.
 *
 * @return bool Envoi autorisé (le compteur est alors incrémenté).
 */
function astra_ssrw_contact_throttle(): bool {
	$who = is_user_logged_in() ? 'u' . get_current_user_id() : 'ip' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	$key = 'astra_ssrw_contact_' . substr( hash_hmac( 'sha256', $who, wp_salt( 'nonce' ) ), 0, 24 );

	/**
	 * Nombre maximal de messages de contact par heure et par personne.
	 *
	 * @param int $max Maximum.
	 */
	$max   = (int) apply_filters( 'astra_ssrw_contact_max_per_hour', 5 );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return false;
	}

	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	return true;
}

/**
 * Envoie le message (texte brut) au destinataire de la fiche.
 *
 * @param string                $recipient Adresse du champ ACF « email ».
 * @param int                   $post_id   Fiche contact.
 * @param array<string, string> $values    Saisie validée.
 */
function astra_ssrw_contact_send( string $recipient, int $post_id, array $values ): bool {
	$lists   = astra_ssrw_contact_lists();
	$label   = static fn( array $labels, string $value ): string => '' === $value ? '' : ( $labels[ $value ] ?? $value );
	$sender  = trim( $values['prenom'] . ' ' . $values['nom'] );
	$no_crlf = static fn( string $value ): string => str_replace( array( "\r", "\n", '<', '>', ',', '"' ), '', $value );

	$lines = array(
		__( 'Civilité', 'astra-ssrw' )             => $label( astra_ssrw_contact_civilites(), $values['civilite'] ),
		__( 'Nom', 'astra-ssrw' )                  => $values['nom'],
		__( 'Prénom', 'astra-ssrw' )               => $values['prenom'],
		__( 'Type de bénéficiaire', 'astra-ssrw' ) => $label( astra_ssrw_contact_beneficiaires(), $values['beneficiaire'] ),
		__( 'Rue', 'astra-ssrw' )                  => $values['rue'],
		__( 'Numéro', 'astra-ssrw' )               => $values['numero'],
		__( 'Code postal', 'astra-ssrw' )          => $values['cp'],
		__( 'Localité', 'astra-ssrw' )             => $values['localite'],
		__( 'Pays', 'astra-ssrw' )                 => $label( $lists['pays'], $values['pays'] ),
		__( 'E-mail', 'astra-ssrw' )               => $values['email'],
		__( 'Téléphone', 'astra-ssrw' )            => $values['telephone'],
		__( 'Organisme', 'astra-ssrw' )            => $label( $lists['organismes'], $values['organisme'] ),
	);

	$body = sprintf(
		/* translators: 1: titre de la fiche contact, 2: nom du site. */
		__( 'Message envoyé depuis la fiche « %1$s » du site %2$s.', 'astra-ssrw' ),
		wp_strip_all_tags( get_the_title( $post_id ) ),
		wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
	) . "\n\n";
	foreach ( $lines as $name => $value ) {
		$body .= $name . ' : ' . ( '' !== $value ? $value : '—' ) . "\n";
	}
	$body .= "\n" . __( 'Message :', 'astra-ssrw' ) . "\n" . $values['message'] . "\n";

	/* translators: 1: nom de l'expéditeur, 2: titre de la fiche contact. */
	$subject = sprintf( __( 'Demande de contact de %1$s (%2$s)', 'astra-ssrw' ), $no_crlf( $sender ), wp_strip_all_tags( get_the_title( $post_id ) ) );
	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . $no_crlf( $sender ) . ' <' . $values['email'] . '>',
	);

	/**
	 * Ajuste le message de contact (destinataire, sujet, corps, en-têtes). Ne jamais journaliser son contenu.
	 *
	 * @param array $mail    Clés to, subject, message, headers.
	 * @param int   $post_id Fiche contact.
	 */
	$mail = (array) apply_filters(
		'astra_ssrw_contact_email',
		array(
			'to'      => $recipient,
			'subject' => $subject,
			'message' => $body,
			'headers' => $headers,
		),
		$post_id
	);

	return (bool) wp_mail( $mail['to'] ?? $recipient, (string) ( $mail['subject'] ?? $subject ), (string) ( $mail['message'] ?? $body ), $mail['headers'] ?? $headers );
}

/**
 * Lien « mentions légales » : page de politique de confidentialité de WordPress (si publiée).
 */
function astra_ssrw_contact_legal_url(): string {
	/**
	 * URL de la page des mentions légales.
	 *
	 * @param string $url URL (vide : texte sans lien).
	 */
	return (string) apply_filters( 'astra_ssrw_legal_url', get_privacy_policy_url() );
}
