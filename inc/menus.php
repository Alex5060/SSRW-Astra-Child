<?php
/**
 * Menus selon l'état de connexion.
 *
 * - Emplacement « Menu principal (agent connecté) » : remplace le menu principal (et le menu
 *   mobile) dès qu'un utilisateur est connecté.
 * - Menu mobile sans menu assigné : reprend le menu principal (au lieu de la liste des pages).
 * - Menu connecté : ajoute « Bienvenue {nom} » avec un sous-menu (modifier ses informations,
 *   se déconnecter).
 *
 * Multilingue : tout passe par les emplacements (get_nav_menu_locations), que Polylang et WPML
 * traduisent par langue ; les libellés sont traduisibles (domaine astra-ssrw).
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

const ASTRA_SSRW_LOGGED_LOCATION = 'primary_logged';

/**
 * Emplacements d'Astra concernés par la bascule.
 */
const ASTRA_SSRW_SWITCHED_LOCATIONS = array( 'primary', 'mobile_menu' );

/**
 * Déclare l'emplacement du menu connecté.
 */
function astra_ssrw_register_menus(): void {
	register_nav_menus(
		array(
			ASTRA_SSRW_LOGGED_LOCATION => __( 'Menu principal (agent connecté)', 'astra-ssrw' ),
		)
	);
}
add_action( 'after_setup_theme', 'astra_ssrw_register_menus', 20 );

/**
 * ID du menu à afficher à la place de celui de l'emplacement, ou 0 pour ne rien changer.
 *
 * @param string $location Emplacement demandé.
 */
function astra_ssrw_replacement_menu( string $location ): int {
	if ( ! in_array( $location, ASTRA_SSRW_SWITCHED_LOCATIONS, true ) ) {
		return 0;
	}

	$locations = get_nav_menu_locations();

	if ( is_user_logged_in() && ! empty( $locations[ ASTRA_SSRW_LOGGED_LOCATION ] ) ) {
		return (int) $locations[ ASTRA_SSRW_LOGGED_LOCATION ];
	}

	if ( 'mobile_menu' === $location && empty( $locations['mobile_menu'] ) && ! empty( $locations['primary'] ) ) {
		return (int) $locations['primary'];
	}

	return 0;
}

/**
 * Astra n'appelle wp_nav_menu() que si l'emplacement a un menu : signale le remplacement.
 *
 * @param bool   $has      Un menu est assigné.
 * @param string $location Emplacement.
 */
function astra_ssrw_has_nav_menu( $has, $location ): bool {
	return $has || astra_ssrw_replacement_menu( (string) $location ) > 0;
}
add_filter( 'has_nav_menu', 'astra_ssrw_has_nav_menu', 10, 2 );

/**
 * Remplace le menu affiché, sans changer theme_location (styles et scripts d'Astra conservés).
 *
 * @param array $args Arguments de wp_nav_menu().
 */
function astra_ssrw_nav_menu_args( $args ): array {
	$location = isset( $args['theme_location'] ) ? (string) $args['theme_location'] : '';
	$menu_id  = astra_ssrw_replacement_menu( $location );

	if ( $menu_id > 0 ) {
		$args['menu'] = $menu_id;
	}

	$locations = get_nav_menu_locations();
	$logged_id = (int) ( $locations[ ASTRA_SSRW_LOGGED_LOCATION ] ?? 0 );

	$args['astra_ssrw_logged'] = is_user_logged_in() && $logged_id > 0 && $menu_id === $logged_id;

	return $args;
}
add_filter( 'wp_nav_menu_args', 'astra_ssrw_nav_menu_args' );

/**
 * Ajoute « Bienvenue {nom} » et son sous-menu à la fin du menu connecté.
 *
 * @param array    $items Éléments triés.
 * @param stdClass $args  Arguments de wp_nav_menu().
 */
function astra_ssrw_welcome_items( $items, $args ): array {
	if ( empty( $args->astra_ssrw_logged ) ) {
		return $items;
	}

	$user = wp_get_current_user();
	if ( ! $user->exists() ) {
		return $items;
	}

	$parent_id = 990001;
	$children  = array(
		array(
			'id'    => 990002,
			/**
			 * URL de « Modifier ses informations » (par défaut : l'espace agent de SSRW Connector).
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
		$children[] = array(
			'id'    => 990004,
			'url'   => $password_url,
			'title' => __( 'Modifier mon mot de passe', 'astra-ssrw' ),
		);
	}

	$children = array_merge(
		$children,
		array(
			array(
				'id'    => 990003,
				'url'   => wp_logout_url( home_url( '/' ) ),
				'title' => __( 'Se déconnecter', 'astra-ssrw' ),
			),
		)
	);

	/* translators: %s: nom complet de l'utilisateur connecté. */
	$items[] = astra_ssrw_menu_item( $parent_id, 0, sprintf( __( 'Bienvenue %s', 'astra-ssrw' ), $user->display_name ), '#', array( 'menu-item-has-children', 'astra-ssrw-welcome' ) );

	foreach ( $children as $child ) {
		$items[] = astra_ssrw_menu_item( $child['id'], $parent_id, $child['title'], $child['url'] );
	}

	return $items;
}
add_filter( 'wp_nav_menu_objects', 'astra_ssrw_welcome_items', 10, 2 );

/**
 * Élément de menu virtuel (non enregistré en base).
 *
 * @param int      $id          Identifiant unique (non utilisé par un vrai élément).
 * @param int      $parent_item Identifiant du parent, 0 pour le premier niveau.
 * @param string   $title       Libellé (échappé par le walker).
 * @param string   $url         URL.
 * @param string[] $classes     Classes CSS supplémentaires.
 */
function astra_ssrw_menu_item( int $id, int $parent_item, string $title, string $url, array $classes = array() ): WP_Post {
	$current = '#' !== $url && untrailingslashit( $url ) === untrailingslashit( home_url( add_query_arg( array() ) ) );

	$item = new WP_Post(
		(object) array(
			'ID'        => $id,
			'post_type' => 'nav_menu_item',
			'filter'    => 'raw',
		)
	);

	$item->db_id            = $id;
	$item->menu_item_parent = $parent_item;
	$item->object_id        = $id;
	$item->object           = 'custom';
	$item->type             = 'custom';
	$item->type_label       = '';
	$item->title            = $title;
	$item->url              = $url;
	$item->target           = '';
	$item->attr_title       = '';
	$item->description      = '';
	$item->xfn              = '';
	$item->current          = $current;
	$item->classes          = array_merge( array( 'menu-item', 'menu-item-type-custom' ), $classes, $current ? array( 'current-menu-item' ) : array() );

	return $item;
}

/**
 * URL de l'espace agent configurée dans SSRW Connector, sinon l'accueil.
 */
function astra_ssrw_espace_url(): string {
	if ( class_exists( '\SSRW\Connector\Plugin' ) && null !== \SSRW\Connector\Plugin::instance() ) {
		$page = \SSRW\Connector\Plugin::instance()->settings()->get_espace_page_id();
		$url  = $page ? get_permalink( $page ) : false;
		if ( $url ) {
			return $url;
		}
	}

	return home_url( '/' );
}

/**
 * URL de la page « Mes informations personnelles » configurée dans SSRW Connector,
 * sinon celle de l'espace agent.
 */
function astra_ssrw_profile_url(): string {
	if ( class_exists( '\SSRW\Connector\Plugin' ) && null !== \SSRW\Connector\Plugin::instance() ) {
		$settings = \SSRW\Connector\Plugin::instance()->settings();
		$page     = method_exists( $settings, 'get_profile_page_id' ) ? $settings->get_profile_page_id() : 0;
		$url      = $page ? get_permalink( $page ) : false;
		if ( $url ) {
			return $url;
		}
	}

	return astra_ssrw_espace_url();
}

/**
 * URL de la page « Modifier mon mot de passe » configurée dans SSRW Connector, pour un agent
 * connecté ; chaîne vide sinon (administrateur WordPress, page non configurée).
 */
function astra_ssrw_password_url(): string {
	if ( ! class_exists( '\SSRW\Connector\Plugin' ) || null === \SSRW\Connector\Plugin::instance() || ! class_exists( '\SSRW\Connector\Auth\CurrentAgent' ) ) {
		return '';
	}
	if ( null === \SSRW\Connector\Auth\CurrentAgent::num() ) {
		return '';
	}

	$settings = \SSRW\Connector\Plugin::instance()->settings();
	$page     = method_exists( $settings, 'get_password_page_id' ) ? $settings->get_password_page_id() : 0;
	$url      = $page ? get_permalink( $page ) : false;

	return $url ? (string) $url : '';
}
