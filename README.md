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

## Fiches « Contacts » (ACF)

`single-contacts.php` affiche une fiche du type de contenu ACF `contacts` :

- le titre de la fiche en `h1` ;
- les champs `nom`, `fonctions`, `telephone` et `fax` ;
- dessous, un formulaire de contact (`template-parts/contact-form.php`, traité par `inc/contact-form.php`).

Le message est envoyé à l'adresse du champ ACF `email`. Cette adresse n'est **jamais affichée**, ni présente dans la page. Le message part en texte brut, avec en « Répondre à » l'adresse de l'expéditeur.

- **Champs obligatoires** : nom, e-mail et message. Les coordonnées sont facultatives.
- **Pré-remplissage** : pour un agent connecté, ses coordonnées sont reprises de son dossier (SSRW Connector).
- **Pays et organismes** : listes du webservice ; champs libres si elles sont indisponibles.
- **Erreurs** : le formulaire est réaffiché avec la saisie, sans rien stocker. Après un envoi réussi, la page affiche une confirmation.
- **Anti-spam** :
  - nonce ;
  - champ piège invisible ;
  - 5 messages par heure et par personne au maximum (filtre `astra_ssrw_contact_max_per_hour`).
- **Mentions légales** : le lien pointe vers la page « Politique de confidentialité » de WordPress, si elle est publiée (filtre `astra_ssrw_legal_url`). Sinon, le texte s'affiche sans lien.
- **Filtre `astra_ssrw_contact_email`** : permet d'ajuster le message (destinataire, sujet, corps). Il ne doit jamais servir à journaliser son contenu.

## Services (taxonomie ACF `services`)

- **`/services/{service}/`** (`taxonomy-services.php`) : liste de toutes les fiches contact du service, triées par nom et sans pagination.
  - Chaque ligne affiche le nom, la fonction, le téléphone et le fax ; les lignes vides sont masquées.
  - Elle se termine par un bouton « Contacter par email ».
  - Le nom et le bouton mènent à la fiche individuelle ; le bouton ouvre directement son formulaire (`#contact`).
  - La taxonomie pourra aussi classer des pages, mais la page d'un service ne liste que les contacts (`inc/services.php`).
- **`/services/`** : page WordPress ordinaire (slug `services`). Elle contient le texte d'introduction, modifiable dans l'éditeur, et le shortcode `[ssrw_liste_services]`.
  - Le shortcode liste les services qui ont au moins un contact.
  - `[ssrw_liste_services vides="oui"]` inclut aussi les services vides.
  - `format="liste"` (par défaut) affiche une ligne par service ; `format="grille"` affiche des cartes côte à côte. Exemple : `[ssrw_liste_services format="grille"]`.
