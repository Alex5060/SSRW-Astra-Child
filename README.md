# SSRW-Astra-Child — SSRW (Astra enfant)

Thème enfant d'[Astra](https://wpastra.com/) pour le site SSRW.

- Dossier d'installation : `wp-content/themes/astra-ssrw/`, à côté du thème parent `astra`.
- CSS du site : `style.css`, chargé après la feuille d'Astra.
- PHP du site : `functions.php`, avec des fonctions préfixées `astra_ssrw_`.
- Gabarits de l'extension SSRW Connector : copier un fichier de `wp-content/plugins/ssrw-connector/templates/` dans `ssrw-connector/` ici, puis l'adapter (`login.php`, `demande-compte.php`, `mot-de-passe.php`).
- Les réglages d'Astra (Personnaliser) sont stockés dans l'option `astra-settings`, communs au parent et à l'enfant.

## Menus selon la connexion (`inc/menus.php`)

- Emplacement **Menu principal (agent connecté)** : remplace le menu principal et le menu mobile dès qu'un utilisateur est connecté.
- Menu mobile (« Off-Canvas ») sans menu assigné : il reprend le menu principal.
- Le menu connecté reçoit automatiquement **Bienvenue {nom}**, avec un sous-menu *Modifier ses informations* (filtre `astra_ssrw_profile_url`, par défaut l'espace agent de SSRW Connector) et *Se déconnecter*.
- Multilingue : la bascule passe par les emplacements de menu (compatibles Polylang / WPML) ; les libellés sont traduisibles (domaine `astra-ssrw`).

## Couleurs des notifications SSRW Connector

Surcharger les variables CSS dans `style.css`, par exemple :

```css
:root {
	--ssrw-notice-error-bg: #fdecea;
	--ssrw-notice-error-color: #a1131a;
}
```
