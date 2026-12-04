<?php
/**
 * Éléments propres au constructeur d'en-tête d'Astra (Apparence → Personnaliser → En-tête,
 * « Insert elements »), en bureau comme en mobile :
 *
 * - « SSRW – Bienvenue » : « Bienvenue {nom} » et son sous-menu (modifier ses informations, son
 *   mot de passe, se déconnecter), pour un utilisateur connecté uniquement.
 * - « SSRW – Langues » : sélecteur de langue (Polylang ou WPML) ; rien sans extension multilingue
 *   ou avec une seule langue.
 *
 * Astra (version gratuite comprise) les liste via les filtres astra_header_desktop_items et
 * astra_header_mobile_items, et délègue leur rendu à l'action astra_render_header_components.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

/**
 * Éléments d'en-tête : identifiant => libellé, icône (Dashicons), aide, fonction de rendu.
 *
 * @return array<string, array{name: string, icon: string, help: string, render: callable}>
 */
function astra_ssrw_header_components(): array {
	return array(
		'ssrw-bienvenue' => array(
			'name'   => __( 'SSRW – Bienvenue', 'astra-ssrw' ),
			'icon'   => 'admin-users',
			'help'   => __( 'Affiche « Bienvenue {nom} » et un menu déroulant : Modifier ses informations, Modifier mon mot de passe (agents SSRW) et Se déconnecter. Rien pour un visiteur non connecté. Les pages viennent des réglages de SSRW Connector.', 'astra-ssrw' ),
			'render' => 'astra_ssrw_welcome_markup',
		),
		'ssrw-langues'   => array(
			'name'   => __( 'SSRW – Langues', 'astra-ssrw' ),
			'icon'   => 'translation',
			'help'   => __( 'Liens vers la page dans chaque langue (FR · DE…), fournis par Polylang ou WPML. Rien tant que le site n\'a qu\'une langue.', 'astra-ssrw' ),
			'render' => 'astra_ssrw_languages_markup',
		),
	);
}

/**
 * Ajoute les éléments à la liste « Insert elements » d'Astra.
 *
 * @param array $items Éléments d'Astra.
 */
function astra_ssrw_header_items( $items ): array {
	$items = is_array( $items ) ? $items : array();

	foreach ( astra_ssrw_header_components() as $slug => $component ) {
		$items[ $slug ] = array(
			'name'    => $component['name'],
			'icon'    => $component['icon'],
			'section' => 'section-' . $slug,
		);
	}

	return $items;
}
add_filter( 'astra_header_desktop_items', 'astra_ssrw_header_items' );
add_filter( 'astra_header_mobile_items', 'astra_ssrw_header_items' );

/**
 * Rendu d'un élément placé dans l'en-tête (même enveloppe que les éléments d'Astra).
 *
 * @param string $slug Identifiant de l'élément.
 */
function astra_ssrw_render_header_component( $slug ): void {
	$components = astra_ssrw_header_components();
	if ( ! isset( $components[ $slug ] ) ) {
		return;
	}

	$html = (string) call_user_func( $components[ $slug ]['render'] );
	if ( '' === $html && ! is_customize_preview() ) {
		return;
	}

	printf(
		'<div class="ast-builder-layout-element ast-flex site-header-focus-item ast-header-%1$s" data-section="section-%1$s">%2$s</div>',
		esc_attr( $slug ),
		$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Balisage échappé par les fonctions de rendu.
	);
}
add_action( 'astra_render_header_components', 'astra_ssrw_render_header_component' );

/**
 * Section du Personnalisateur ouverte par la roue dentée de l'élément : simple aide.
 *
 * @param WP_Customize_Manager $wp_customize Personnalisateur.
 */
function astra_ssrw_header_customize( $wp_customize ): void {
	$panel = $wp_customize->get_panel( 'panel-header-builder-group' ) ? 'panel-header-builder-group' : '';

	foreach ( astra_ssrw_header_components() as $slug => $component ) {
		$wp_customize->add_section(
			'section-' . $slug,
			array(
				'title'    => $component['name'],
				'panel'    => $panel,
				'priority' => 200,
			)
		);
		$wp_customize->add_control(
			'astra-ssrw-help-' . $slug,
			array(
				'section'     => 'section-' . $slug,
				'settings'    => array(),
				'type'        => 'hidden',
				'description' => $component['help'],
			)
		);
	}
}
add_action( 'customize_register', 'astra_ssrw_header_customize', 1000 );

/**
 * Indique si une URL est celle de la page affichée.
 *
 * @param string $url URL.
 */
function astra_ssrw_is_current_url( string $url ): bool {
	return untrailingslashit( $url ) === untrailingslashit( home_url( add_query_arg( array() ) ) );
}

/**
 * Liens du sous-menu « Bienvenue ».
 *
 * @return array<int, array{url: string, title: string}>
 */
function astra_ssrw_welcome_links(): array {
	$links = array(
		array(
			/**
			 * URL de « Modifier ses informations » (par défaut : la page « Mes informations
			 * personnelles » de SSRW Connector, sinon l'espace agent).
			 *
			 * @param string $url URL.
			 */
			'url'   => (string) apply_filters( 'astra_ssrw_profile_url', astra_ssrw_profile_url() ),
			'title' => __( 'Modifier ses informations', 'astra-ssrw' ),
		),
	);

	// Agents SSRW uniquement (le mot de passe est celui du webservice), si la page est configurée.
	$password_url = astra_ssrw_password_url();
	if ( '' !== $password_url ) {
		$links[] = array(
			'url'   => $password_url,
			'title' => __( 'Modifier mon mot de passe', 'astra-ssrw' ),
		);
	}

	$links[] = array(
		'url'   => wp_logout_url( home_url( '/' ) ),
		'title' => __( 'Se déconnecter', 'astra-ssrw' ),
	);

	return $links;
}

/**
 * « Bienvenue {nom} » : menu déroulant (élément <details>, utilisable au clavier sans script).
 */
function astra_ssrw_welcome_markup(): string {
	if ( ! is_user_logged_in() ) {
		return '';
	}

	$user = wp_get_current_user();
	if ( ! $user->exists() ) {
		return '';
	}

	astra_ssrw_enqueue_welcome_script();

	$items = '';
	foreach ( astra_ssrw_welcome_links() as $link ) {
		$items .= sprintf(
			'<li><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $link['url'] ),
			astra_ssrw_is_current_url( $link['url'] ) ? ' aria-current="page"' : '',
			esc_html( $link['title'] )
		);
	}

	return sprintf(
		'<details class="ssrw-bienvenue"><summary class="ssrw-bienvenue__toggle">%1$s</summary><ul class="ssrw-bienvenue__menu">%2$s</ul></details>',
		/* translators: %s: nom complet de l'utilisateur connecté. */
		esc_html( sprintf( __( 'Bienvenue %s', 'astra-ssrw' ), $user->display_name ) ),
		$items
	);
}

/**
 * Referme le menu « Bienvenue » au clic en dehors et avec Échap (le focus revient sur le bouton).
 */
function astra_ssrw_enqueue_welcome_script(): void {
	if ( wp_script_is( 'astra-ssrw-bienvenue', 'enqueued' ) ) {
		return;
	}

	wp_register_script( 'astra-ssrw-bienvenue', false, array(), wp_get_theme()->get( 'Version' ), true );
	wp_enqueue_script( 'astra-ssrw-bienvenue' );
	wp_add_inline_script(
		'astra-ssrw-bienvenue',
		"(function(){var s='details.ssrw-bienvenue[open]';"
		. "document.addEventListener('click',function(e){document.querySelectorAll(s).forEach(function(d){if(!d.contains(e.target)){d.open=false;}});});"
		. "document.addEventListener('keydown',function(e){if('Escape'!==e.key){return;}document.querySelectorAll(s).forEach(function(d){var f=d.contains(document.activeElement);d.open=false;if(f){d.querySelector('summary').focus();}});});"
		. '})();'
	);
}

/**
 * Langues du site, depuis Polylang ou WPML.
 *
 * @return array<int, array{code: string, name: string, url: string, current: bool}>
 */
function astra_ssrw_languages(): array {
	$languages = array();

	if ( function_exists( 'pll_the_languages' ) ) {
		$raw = pll_the_languages(
			array(
				'raw'           => 1,
				'hide_if_empty' => 0,
			)
		);
		foreach ( is_array( $raw ) ? $raw : array() as $lang ) {
			$languages[] = array(
				'code'    => (string) ( $lang['slug'] ?? '' ),
				'name'    => (string) ( $lang['name'] ?? '' ),
				'url'     => (string) ( $lang['url'] ?? '' ),
				'current' => ! empty( $lang['current_lang'] ),
			);
		}
	} elseif ( has_filter( 'wpml_active_languages' ) ) {
		$raw = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		foreach ( is_array( $raw ) ? $raw : array() as $lang ) {
			$languages[] = array(
				'code'    => (string) ( $lang['code'] ?? '' ),
				'name'    => (string) ( $lang['native_name'] ?? '' ),
				'url'     => (string) ( $lang['url'] ?? '' ),
				'current' => ! empty( $lang['active'] ),
			);
		}
	}

	return array_values( array_filter( $languages, static fn( array $lang ): bool => '' !== $lang['code'] && '' !== $lang['url'] ) );
}

/**
 * Liens « FR · DE » vers la page dans chaque langue.
 */
function astra_ssrw_languages_markup(): string {
	$languages = astra_ssrw_languages();
	if ( count( $languages ) < 2 ) {
		return '';
	}

	$items = '';
	foreach ( $languages as $lang ) {
		$items .= sprintf(
			'<li><a href="%1$s" lang="%2$s" hreflang="%2$s"%3$s><span aria-hidden="true">%4$s</span><span class="screen-reader-text">%5$s</span></a></li>',
			esc_url( $lang['url'] ),
			esc_attr( $lang['code'] ),
			$lang['current'] ? ' aria-current="true"' : '',
			esc_html( strtoupper( $lang['code'] ) ),
			esc_html( '' !== $lang['name'] ? $lang['name'] : $lang['code'] )
		);
	}

	return '<nav class="ssrw-langues" aria-label="' . esc_attr__( 'Langue', 'astra-ssrw' ) . '"><ul>' . $items . '</ul></nav>';
}
