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
- Les menus ne contiennent que leurs éléments : « Bienvenue {nom} » est un élément d'en-tête à part (ci-dessous).
- Multilingue : la bascule passe par les emplacements de menu (compatibles Polylang / WPML) ; les libellés sont traduisibles (domaine `astra-ssrw`).

## Éléments d'en-tête (`inc/en-tete.php`)

Deux éléments ajoutés au constructeur d'en-tête d'Astra (Apparence → Personnaliser → En-tête → « Insert elements », version gratuite comprise), à placer en bureau **et** en mobile (filtres `astra_header_desktop_items` / `astra_header_mobile_items`, rendu par l'action `astra_render_header_components`) :

- **SSRW – Bienvenue** : « Bienvenue {nom} » et un menu déroulant *Modifier ses informations* (filtre `astra_ssrw_profile_url`), *Modifier mon mot de passe* (agents SSRW, si la page est configurée dans SSRW Connector) et *Se déconnecter*. Rien pour un visiteur non connecté. Élément `<details>` : utilisable au clavier, refermé par Échap ou un clic en dehors.
- **SSRW – Langues** : liens « FR · DE … » vers la page dans chaque langue (Polylang ou WPML). Rien sans extension multilingue ou avec une seule langue.

## Traductions (`languages/`)

`{locale}.l10n.php` (format PHP de WordPress 6.5+, sans compilation `.mo`) : tableau `messages` « chaîne française => traduction ». Allemand (`de_DE`) : en-tête, accueil des membres, lettre d'informations, pages des services. Les menus se traduisent par langue dans Polylang (un menu par langue et par emplacement).

Réglages Polylang attendus :

- « La langue est définie par le contenu » : une page ou une fiche traduite porte sa langue ; un contenu commun s'affiche dans la dernière langue choisie par le visiteur (cookie).
- Traduits : pages, `offres_walplus`, `offres_tourisme`, `ssrw_avis`, `ssrw_une`, `ssrw_offre_temp`, taxonomie `services`.
- Communs aux langues : fiches `contacts`, `walcome`, taxonomies des offres (thématiques, provinces, villes).
- Services traduits et contacts communs : la page d'un service et `[ssrw_liste_services]` reprennent les contacts classés dans n'importe quelle traduction du service (les contacts restent classés dans les services français).
- `inc/polylang.php` : les liens d'archive des types traduits gardent la langue courante (`/de/wal-plus/`).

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
- **`[ssrw_notifications]`** (`inc/actus.php`, page « Espace agent ») : tous les avis Urgent et Important actifs, en notifications compactes, sans titre de section, avec un lien « Lire la suite ». Rien n'est affiché s'il n'y en a pas.
- **`[ssrw_actus nombre="3"]`** (`inc/actus.php`) :
  - « Actualités » : les N derniers avis Information, en cartes (image, date, titre, extrait, lien) sur une grille de 3 colonnes, 1 sur mobile ;
  - lien « Toutes les actualités » vers la liste.

  Ces deux shortcodes ne rendent rien pour un visiteur non connecté.
- **`/avis/`** (`archive-ssrw_avis.php`) : même présentation, avec toutes les actualités.
- **`/avis/{slug}/`** (`single-ssrw_avis.php`) : badge, titre, date, date de fin, image et contenu.
- **Accès** : la liste et les pages détaillées sont réservées aux connectés par le site fermé de SSRW Connector. Les avis sont exclus de la recherche.
- **Administration** : la liste des avis affiche le niveau, la date de fin (avec « échu » si elle est passée) et la visibilité pour les non connectés.
- **Page de connexion**, posée dans l'éditeur :
  - un titre H1 ;
  - des colonnes 58 % / 42 % avec la classe `ssrw-login` ;
  - à gauche, une colonne `ssrw-urgent` : H2 et `[ssrw_avis nombre="3"]` ;
  - à droite, une colonne `ssrw-login-card` : H2, `[ssrw_login liens="non"]`, petit texte (classe `ssrw-login-note`), `[ssrw_liens_connexion]`.

## Accueil des membres (page « Espace agent »)

Page composée dans l'éditeur, dans cet ordre :
1. un titre H1 ;
2. `[ssrw_notifications]` ;
3. `[ssrw_une]` ;
4. `[ssrw_actus nombre="3"]` ;
5. le motif « SSRW – Formulaires en ligne » ;
6. `[ssrw_walplus nombre="4"]` ;
7. un bloc Colonnes (classe `ssrw-accueil-duo`) : `[ssrw_walcome]` | motif « SSRW – Lettre d'informations ».

Ces shortcodes ne rendent rien pour un visiteur non connecté.

- **Périodes** (`inc/periodes.php`) : avis, À la une et offres temporaires partagent la même logique de dates.
  - `astra_ssrw_period_clause()` : début vide ou passé, fin vide ou pas encore passée. Les dates ACF sont stockées en `Ymd`, et le jour courant vient de `current_time( 'mysql' )`.
  - Colonnes « Période » et « État » de l'administration : « En cours », « Programmé », « Échu ».
- **À la une** (`inc/une.php`, type ACF `ssrw_une`) :
  - **Visibilité :** non public, sans page individuelle ni API REST, exclu de la recherche, des sitemaps et des flux.
  - **Champs :** `image` (obligatoire), `texte` (300 caractères), `bouton_libelle`, `lien`, `nouvel_onglet`, `ordre`, `date_debut`, `date_fin`.
  - **Affichage** (sans carrousel ; rien sans entrée en cours ; une colonne sur mobile) :
    - 1 entrée : bandeau peu haut ;
    - 2 entrées : deux colonnes égales ;
    - 3 entrées : une grande (la plus petite valeur d'`ordre`) à gauche et deux petites empilées à droite, sur la même hauteur.
  - **Hauteur des images :** plafonnée, pour que le bloc tienne dans l'écran avec la suite de la page.
- **Offres temporaires** (`inc/offres-temporaires.php`, type ACF `ssrw_offre_temp`) : promotions limitées dans le temps, séparées du moteur de recherche Wal+. Elles remplacent l'article de blog du site actuel.
  - **Champs :** `avantage` (obligatoire), `date_debut`, `date_fin` (obligatoire), `fiche_walplus` (fiche liée), `lien_externe`.
  - **Page :** `/offres-temporaires/{slug}/` (`single-ssrw_offre_temp.php`), sans archive.
- **`[ssrw_walplus nombre="4"]`** (`inc/accueil.php`) :
  - d'abord les offres temporaires en cours (la fin la plus proche en premier), avec un badge « Offre temporaire » et la mention « Jusqu'au … » ;
  - puis les dernières offres Wal+ publiées pour compléter, avec le logo en entier ;
  - un lien « Toutes les offres ».
  - Le CPT Wal+ est seulement lu.
- **`[ssrw_walcome]`** : dernier numéro par date de parution. Il affiche la couverture, le numéro et le mois, un bouton « Lire (PDF) » vers le premier PDF (ou « Voir le numéro » sans PDF), et le lien « Tous les numéros du Walcome ».
- **Motifs de blocs** (`inc/patterns.php`, catégorie « SSRW ») : « Formulaires en ligne » et « Lettre d'informations ».
  - Chacun est un encadré `ssrw-encadre` avec un titre et un texte.
  - « Formulaires en ligne » se termine par un bouton dont le lien vaut `#`, à remplacer dans l'éditeur.
  - « Lettre d'informations » se termine par le formulaire `[ssrw_newsletter]`.
- **Lettre d'informations** (`inc/newsletter.php`) :
  - `[ssrw_newsletter]` : nom, prénom, e-mail (sans pré-remplissage), case « J'ai pris connaissance de l'information relative à ce traitement de données à caractère personnel » et lien « Se désabonner de la lettre d'informations » ;
  - `[ssrw_newsletter_desabonnement]` : e-mail seul, sur la page `/desabonnement-lettre-informations/`. Le lien est trouvé automatiquement (première page publiée qui porte ce shortcode), ou indiqué par `[ssrw_newsletter desabonnement="ID"]` ;
  - la case renvoie vers la page de politique de confidentialité de WordPress (filtre `astra_ssrw_legal_url`) ; sans page publiée, le texte n'a pas de lien ;
  - contrôles côté serveur : nonce, champs obligatoires, e-mail valide, case cochée. En cas d'erreur, la saisie est réaffichée ;
  - **stockage à brancher** : la saisie validée passe par les filtres `astra_ssrw_newsletter_subscribe` (`nom`, `prenom`, `email`, `information`) et `astra_ssrw_newsletter_unsubscribe` (`email`), qui renvoient `true` ou un `WP_Error`. Tant qu'aucun traitement n'est branché, rien n'est enregistré et le message « Le service de la lettre d'informations n'est pas encore disponible » s'affiche ;
  - le thème ne stocke, ne journalise ni ne met en cache aucune donnée saisie. Le message de désabonnement est le même, que l'adresse soit inscrite ou non.

## Configuration ACF versionnée (`acf-json/`)

Les types de contenu, taxonomies et groupes de champs ACF sont enregistrés en JSON dans `acf-json/` (fonction « Local JSON » d'ACF, active dès que ce dossier existe dans le thème actif). C'est une sauvegarde de la configuration indépendante de la base de données.

- **Après une modification dans ACF** (site de dev) : ACF réécrit le fichier concerné sur le serveur. Le rapatrier dans le dépôt puis commiter :
  `ssh … 'tar cf - -C /var/www/ssrw-dev/wp-content/themes/astra-ssrw acf-json' | tar xf -`
- **Sur un autre site** (production, réinstallation) : déployer le thème avec `acf-json/`, puis ACF → Groupes de champs (et Types de publication, Taxonomies) → « Synchronisation disponible » pour importer la configuration en base.
- **Droits sur le serveur** : le dossier doit rester modifiable par le serveur web (`www-data`), sinon ACF ne peut plus réécrire les fichiers. Ne pas l'écraser lors d'un déploiement du thème par archive (ne pas y inclure `acf-json/`, ou le rapatrier d'abord).
- Les termes (thématiques, provinces, villes…) et les contenus ne sont pas dans ces fichiers.
