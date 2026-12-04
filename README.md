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

## Offres : Wal+ et tourisme (types de contenu ACF)

Deux types de contenu configurés dans ACF, avec la logique commune dans `inc/offres.php` :

| | Wal+ (`offres_walplus`) | Tourisme (`offres_tourisme`) |
|---|---|---|
| Contenu | Offres des commerçants partenaires | Offres touristiques, parcs d'attractions compris |
| Liste / fiche | `/wal-plus/`, `/wal-plus/{offre}/` | `/tourisme/`, `/tourisme/{offre}/` |
| Thématiques | `thematiques` (hiérarchique) | `thematiques_tourisme` (hiérarchique) |
| Autres classements | `provinces` (partagée), `villes` | `provinces` (partagée) |
| Champs ACF | `adresse`, `localite`, `telephone`, `email`, `site_web`, `presentation`, `avantage`, `moyens_paiement` (« Paiement »), `comment_profiter`, `important` | `description` (texte et photos), `horaires`, `tarifs`, `adresse`, `localite`, `telephone`, `email`, `site_web`, `liens`, `acces`, `benefits` (oui/non), `benefits_lien` |

- **Listes** (`template-parts/offres-archive.php`, appelée par `archive-offres_*.php`) :
  - formulaire de recherche (`template-parts/offres-search.php`) : thématique (sous-thématiques en retrait), province, ville (Wal+), mots-clés, « uniquement Benefits at work » (tourisme), tri par nom ou par lieu (`localite`) ;
  - filtres en paramètres GET : `?thematique=…&province=…&ville=…&mots=…&benefits=1&tri=lieu` ;
  - les mots-clés sont cherchés dans le titre et les champs textes de l'offre (chaque mot doit être trouvé) ;
  - résultat : logo, nom, localité et badge « Benefits at work », sans date ni pagination.
- **Fiches** :
  - en-tête : logo (image mise en avant), titre, provinces et thématiques (liens vers la liste filtrée) ;
  - Wal+ : avantage mis en évidence avec la note « Important », « Pour profiter de cet avantage », présentation ; encadré coordonnées et paiement ;
  - tourisme : encadré Benefits at work (bouton vers l'offre si un lien est saisi), tarifs mis en évidence, présentation, horaires, accès ; encadré coordonnées et liens utiles ; date de mise à jour ;
  - coordonnées communes (`template-parts/offres-coordonnees.php`) : adresse, puis téléphone, e-mail protégé des robots et site web précédés d'une icône.
- Les pages d'un terme (`/thematiques/{terme}/`, `/provinces/{terme}/`, `/villes/{terme}/`, `/thematiques-tourisme/{terme}/`) redirigent vers la liste filtrée (les provinces vers Wal+).

## Walcome (type de contenu ACF `walcome`)

Archives du Walcome, le magazine papier envoyé aux agents.

- **`/walcome/`** (`archive-walcome.php`) : numéros regroupés par année de parution, les plus récents d'abord ; titre de chaque numéro vers sa page, dans la même liste à flèche que `[ssrw_liste_services]`.
- **`/walcome/{numero}/`** (`single-walcome.php`) : titre, numéro et mois de parution, contenu de la page (éditeur WordPress), couverture et liens vers les PDF (libellé, ou titre du fichier par défaut, et taille).
- Champs ACF : `parution` (date, obligatoire, sert au classement), `numero` (facultatif), `pdf_1` à `pdf_5` (groupes `fichier` + `libelle` : ACF gratuit n'a pas de répéteur ; augmenter `ASTRA_SSRW_WALCOME_MAX_PDF` dans `inc/walcome.php` après avoir ajouté des emplacements dans ACF).
- Les PDF de la médiathèque restent accessibles à quiconque connaît leur adresse, même si le site est fermé.

## Avis et actualités (type de contenu ACF `ssrw_avis`)

Tout passe par ce type : informations importantes et actualités. Il n'y a pas d'articles WordPress.

- **Champs ACF** (encadré latéral) :
  - `niveau` : `info`, `important` ou `urgent`. Il donne la couleur de l'encadré (classe `ssrw-avis--{niveau}`) et un badge texte avec icône pour Important et Urgent, pour que le niveau ne repose pas que sur la couleur (WCAG 1.4.1) ;
  - `date_fin` : facultative. C'est le dernier jour d'affichage ; l'avis disparaît ensuite partout. La date est comparée au jour donné par `current_time( 'mysql' )` ;
  - `visible_deconnectes` : « Visible pour les utilisateurs non authentifiés ». Un champ absent vaut non.
- **Image mise en avant et extrait** : tous deux facultatifs. Sans extrait, le texte est tronqué automatiquement.
- **Tri** : urgent, puis important, puis information ; à niveau égal, du plus récent au plus ancien. Une seule requête sert partout : `astra_ssrw_avis_actifs()` dans `inc/avis.php`.
- **`[ssrw_avis nombre="3"]`** (page de connexion) : avis actifs cochés « visible déconnecté », en encadrés, sans lien vers le détail.
- **`[ssrw_actus nombre="3"]`** (`inc/actus.php`, page « Espace agent ») :
  - « Informations importantes » : tous les avis Urgent et Important actifs, en encadrés avec lien ;
  - « Actualités » : les N derniers avis Information, en cartes (image, date, titre, extrait, lien) sur une grille de 3 colonnes, 1 sur mobile ;
  - lien « Toutes les actualités » vers la liste.

  Le shortcode ne rend rien pour un visiteur non connecté.
- **`/avis/`** (`archive-ssrw_avis.php`) : même présentation, avec toutes les actualités.
- **`/avis/{slug}/`** (`single-ssrw_avis.php`) : badge, titre, date, date de fin, image et contenu.
- **Accès** : la liste et les pages détaillées sont réservées aux connectés par le site fermé de SSRW Connector. Les avis sont exclus de la recherche.
- **Administration** : la liste des avis affiche le niveau, la date de fin (avec « échu » si elle est passée) et la visibilité pour les non connectés.
- **Page de connexion**, posée dans l'éditeur :
  - un titre H1 ;
  - des colonnes 58 % / 42 % avec la classe `ssrw-login` ;
  - à gauche, une colonne `ssrw-urgent` : H2 et `[ssrw_avis nombre="3"]` ;
  - à droite, une colonne `ssrw-login-card` : H2, `[ssrw_login liens="non"]`, petit texte (classe `ssrw-login-note`), `[ssrw_liens_connexion]`.

## Configuration ACF versionnée (`acf-json/`)

Les types de contenu, taxonomies et groupes de champs ACF sont enregistrés en JSON dans `acf-json/` (fonction « Local JSON » d'ACF, active dès que ce dossier existe dans le thème actif). C'est une sauvegarde de la configuration indépendante de la base de données.

- **Après une modification dans ACF** (site de dev) : ACF réécrit le fichier concerné sur le serveur. Le rapatrier dans le dépôt puis commiter :
  `ssh … 'tar cf - -C /var/www/ssrw-dev/wp-content/themes/astra-ssrw acf-json' | tar xf -`
- **Sur un autre site** (production, réinstallation) : déployer le thème avec `acf-json/`, puis ACF → Groupes de champs (et Types de publication, Taxonomies) → « Synchronisation disponible » pour importer la configuration en base.
- **Droits sur le serveur** : le dossier doit rester modifiable par le serveur web (`www-data`), sinon ACF ne peut plus réécrire les fichiers. Ne pas l'écraser lors d'un déploiement du thème par archive (ne pas y inclure `acf-json/`, ou le rapatrier d'abord).
- Les termes (thématiques, provinces, villes…) et les contenus ne sont pas dans ces fichiers.
