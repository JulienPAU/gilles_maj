# gilles_maj — site gillesbraye.fr

Client : Gilles Brayé, photographe ET graphiste (sport, hospitalité, corporate, culture, mariage ; affiches, événementiel, réseaux sociaux, édition, illustration). Julien et Gilles se tutoient.

Ce dépôt contient la copie du site WordPress en production (récupérée par FTP), pour analyse et modifications.

## Règles de travail

- `main` = état du site en production. Toute modification se fait sur une branche dédiée ; Julien teste puis merge lui-même. Exception : ce CLAUDE.md peut aller directement sur `main`. **13/12/2026 : à la demande de Julien, les branches `fix/php-fluxus`, `chore/extensions`, `feat/galerie-privee` et `feat/accueil-graphisme` ont été fusionnées dans `main`, qui est donc en avance sur la production jusqu'à la mise en ligne (après les tests sur le staging).**
- Tests sur le sous-domaine de staging créé chez Ionos, jamais directement en production. Le staging a **sa propre base de données** : ne jamais changer le mot de passe de la base de production (utilisateur Click & Build du site), sinon le site tombe (« Error establishing a database connection », arrivé le 13/12/2026, réparé en remettant le mot de passe dans le `wp-config.php` de prod).
- Avant de modifier du code : lire en entier les fichiers concernés, faire valider le plan, livrer une version vérifiée (dire ce qui n'a pas pu être vérifié).
- Solution minimale : pas d'extension lourde si quelques lignes suffisent.
- Ne jamais committer : `wp-config.php`, `wp-content/uploads/`, les sauvegardes, l'export SQL (données personnelles).
- Commits signés avec l'e-mail GitHub de Julien : julienpaulus1@gmail.com.

## Site actuel

- WordPress, thème **Fluxus** (ancien thème ThemeForest). Choix validé : garder Fluxus corrigé, pas de refonte du thème dans cette mission.
- Hébergement : IONOS Hébergement Web Essential (contrat 86974035), environ 3,3 Go utilisés sur 50 Go.
- Tous les domaines (gillesbraye.fr, gillesbraye.com, gillesbraye.live-website.com, s865069164.onlinehome.fr) sont en **PHP 8.1 avec le « Support prolongé PHP » payant** actif depuis le 04/03/2026 (environ 7,81 £ HT/mois sur le site UK d'Ionos ; montant FR à relever sur la facture).
- Menu : Photographie (Sports, Hospitalité, Corporate, Mariage, Culture) / Graphisme (Affiches, Événementiel, Réseaux sociaux, Édition, Illustration) / Qui suis-je ? / Contact.
- Accueil : diaporama de 10 visuels avec libellés (l'un dit « graphiste (un peu) »). Ordre enregistré en base : les 5 graphisme d'abord (Gribouilleur, Metteur en page, Travailleur du pixel, graphiste (un peu), Affichiste), puis les 5 photo ; à confirmer à l'écran.
- Incohérence : « Édition » pointe vers `/courir-en-alsace/` au lieu d'une page de portfolio.
- Sauvegardes Updraft : hors périmètre, on n'y touche pas.

## Analyse technique (12/12/2026)

Sources : ce dépôt et l'export SQL du 12/12/2026 (hors dépôt, préfixe des tables `EXmtdzeF`). Aucun PHP local : compatibilité vérifiée par lecture du code, à confirmer sur le staging.

- **Versions** : WordPress 7.1.5 (à jour ; le `.metadata` « 5.7 » date de l'installation Ionos). Fluxus 1.8.3 utilisé directement, **sans thème enfant** ; `user.css` vide, pas de code ajouté dans `functions.php`.
- **Extensions actives (12)** : Solid Security (better-wp-security), Catch Gallery, Catch IDs, Catch Infinite Scroll, Catch Instagram Feed (testée seulement jusqu'à WP 6.3, probablement abandonnée), Catch Web Tools, Contact Form 7, Essential Content Types, Essential Widgets, To Top, UpdraftPlus, WordPress Importer (inutile).
- **Installées mais inactives** : Wordfence, `ionos-assistant-disabled` → à supprimer.
- **PHP 8.3/8.4** :
  - Bloquant (déjà en PHP 8.1) : `fluxus/lib/lessc.inc.php` utilise `$name{0}` (3 occurrences), rejeté par PHP 8. Chargé uniquement à l'enregistrement dans Apparence > Personnaliser (`inc/customize/class-fluxus-customize.php:291`). Le CSS de personnalisation n'a pas été régénéré depuis le 28/09/2021 (`fluxus_customize_css_version`). Correctif : `{0}` → `[0]`, plus les 2 `${var}` (dépréciés en 8.2).
  - Dépréciations sans blocage : propriétés dynamiques dans `admin/options-meta-box/class-options-meta-box-input.php` et `admin/media-meta-box/class-media-meta-box.php` ; paramètre optionnel avant un obligatoire dans `lib/intheme-menu-walker.php:117`.
  - Bug sans rapport avec PHP : `if ( $value = $this->value )` (affectation au lieu d'une comparaison) dans `class-options-meta-box-input.php`, d'où une sélection fausse dans les listes déroulantes.
- **Portfolios** : type de contenu `fluxus_portfolio` (19 publiés, 4 brouillons d'illustration), taxonomie `fluxus-project-type` : Photographie (enfants : Sport, Hospitalité, Autres), Graphisme, Illustration. Corporate, Mariage et Culture sont des projets directement sous Photographie, pas des sous-catégories ; Graphisme n'a aucune sous-catégorie. Les photos sont dans la méta `project-media-meta-box-data` (12 à 52 images par projet).
- **Couverture (besoin 4)** : Fluxus prend l'image marquée « featured » dans la boîte média, sinon la première (`get_featured_item()`, `admin/project-media-meta-box/class-project-media-meta-box.php:132`). Aucun projet n'en a de marquée : montrer ce réglage à Gilles suffit sans doute, à vérifier sur le staging.
- **Menu** : tous les liens sont des URL saisies à la main (fragiles). « Édition » ouvre le projet « Courir en Alsace » et « Illustration » le projet « Gribouillages » (des projets, pas des listes). « Culture » et le bouton du diaporama « épris de musique » pointent vers l'ancienne adresse `/photographie/musique/` (le projet est maintenant `/culture/`, ça marche grâce à une redirection).
- **À nettoyer** : 12 pages de démonstration du thème publiées et indexables (Features, Accordion, Alerts, Buttons, Columns, Full Width, Gallery, Lists, Services, Social Icons, Table, Tabs, Typography), plus Video Slideshow, une page Blog vide, « Les martmots » et un contenu « tiroir » sans titre (Essential Content Types). Réglages de 5 anciens thèmes restés en base, sans conséquence.
- Contrat séparé « IONOS MyWebsite Now Plus » (108481274) depuis le 30/09/2025, renouvellement le 28/09/2027 : doublon probable avec WordPress, à vérifier avec Gilles.

## Environnement local

- Site Local « Gilles » : http://gilles.local, PHP 8.4.28, Apache, MariaDB 10.11 (port 10010, base `local`, root/root). Dossier : `F:\local_sites\gilles`.
- `app/public` est un clone de ce dépôt. `wp-config.php` est celui de Local (préfixe `EXmtdzeF`, `WP_DEBUG_LOG` activé, journal dans `wp-content/debug.log`). Les fichiers d'origine de Local sont gardés dans `app/public-local-origine`.
- Base : export de production du 12/12/2026, avec l'adresse remplacée par `http://gilles.local`. UpdraftPlus est désactivée en local (pour qu'elle n'envoie rien au stockage distant).
- Le `.htaccess` de production empêche l'Apache de Local d'exécuter PHP. En local, il est remplacé par le `.htaccess` WordPress standard, avec `git update-index --skip-worktree .htaccess` : ne jamais committer ce fichier depuis le local.
- WordPress a été mis à jour en 7.2 en local (fichiers du cœur modifiés, thème `ipsum` ajouté) : ne pas committer ces fichiers, la production se met à jour depuis son administration.
- Pas de WP-CLI. Le PHP de Local est `C:\Users\W10-PC\AppData\Roaming\Local\lightning-services\php-8.4.28+4\bin\win64\php.exe`, à lancer avec `-c C:\Users\W10-PC\AppData\Roaming\Local\run\Nf2l9DZYV\conf\php\php.ini` pour qu'il trouve la base.

## Correctifs appliqués à Fluxus (à refaire si le thème est mis à jour)

Branche `fix/php-fluxus` :
- `lib/lessc.inc.php` : `{0}` → `[0]` (4 fois, erreur fatale en PHP 8), `${var}` → `{$var}` (2 fois), `#[\AllowDynamicProperties]` sur `lessc`, `lessc_parser` et `lessc_formatter_classic`, `preg_match(..., 0, ...)` au lieu de `null`, division entière explicite dans `coerceColor()`. Le CSS produit est identique.
- `admin/media-meta-box/class-media-meta-box.php` et `admin/options-meta-box/class-options-meta-box-input.php` : propriétés déclarées.
- `admin/options-meta-box/class-options-meta-box-input.php` : la liste déroulante utilise `selected()` (avant, `if ( $value = $this->value )` donnait la même valeur à toutes les options, donc le choix n'était jamais enregistré).
- `lib/intheme-menu-walker.php` : `display_element()` sans valeur par défaut pour `$depth`, comme la méthode parente.

**Couleur d'accent** : le CSS de production (`wp-content/uploads/fluxus-customize.css`, généré le 28/09/2021) utilise `#222e40`, alors que le réglage enregistré est `#001849`. Le changement n'a jamais été appliqué à cause de l'erreur PHP 8. **Décision (13/12/2026) : on garde la couleur actuelle `#222e40`.** En production, avant tout clic sur Publier dans Apparence > Personnaliser, remettre « Couleur d'accent » à `#222e40` (fait en local : le CSS régénéré est alors identique octet pour octet à celui de la production).

## Tri des extensions (13/12/2026, branche `chore/extensions`, partie de `fix/php-fluxus`)

- **Gardées et mises à jour** : Contact Form 7 6.2.6, Solid Security 10.0.8, UpdraftPlus 1.26.17, To Top 3.3 (bouton « remonter en haut »).
- **Supprimées** : Catch Instagram Feed (retirée de WordPress.org, widget placé nulle part), Wordfence (inactive), `ionos-assistant-disabled`, WordPress Importer, Catch IDs, Catch Infinite Scroll, Catch Web Tools (aucun réglage), Essential Widgets (aucun widget placé), Essential Content Types (0 contenu), Catch Gallery (la galerie de « Les martmots » s'affiche avec la mise en page standard de WordPress).
- **Contact Form 7 6.2.6 exige PHP 8.3** : en production, passer PHP en 8.4 **avant** de mettre CF7 à jour.
- Solid Security 10.0.8 génère encore des dépréciations PHP 8.4 (paramètres implicitement nullables), sans effet sur le fonctionnement ; attendre une prochaine version.
- Contenus mis à la corbeille en local (à refaire en production depuis l'administration) : les pages de démonstration Features et ses 12 sous-pages, Video Slideshow, le brouillon Hello, le contenu « tiroir » sans titre (type `portfolio` de l'ancienne extension Visual Portfolio). La page Blog est gardée : elle est déclarée comme page des articles.
- Ordre de mise en production : PHP 8.4 → branche `fix/php-fluxus` → suppressions et mises à jour des extensions → couleur d'accent `#222e40` avant tout clic sur Publier → résiliation du support prolongé.

## Module « Galerie privée » (branche `feat/galerie-privee`, partie de `chore/extensions`)

Extension maison `wp-content/plugins/gb-galeries-privees/` (indépendante du thème) :
- Type de contenu `galerie_privee` (menu « Galeries privées »), adresse `/galerie/<code>/`. Le code (8 caractères sans 0/O/1/I/L, affiché `K7M2-XQ9P`) est l'identifiant de l'adresse, attribué au premier enregistrement et jamais dérivé du titre. Mot de passe propre à chaque galerie (protection native de WordPress) : 10 caractères tirés par `random_int` (générateur cryptographique) parmi 31 lettres et chiffres sans ambiguïté, pré-rempli dès « Ajouter », modifiable, bouton « Générer un autre » ; régénéré s'il est vide à la publication.
- Écran d'édition simplifié (pas d'éditeur de blocs, pas de bloc à ajouter) : un titre, une boîte « Photos » (bouton « Ajouter des photos » → médiathèque, glisser-déposer pour l'ordre, la première sert de couverture ; une photo non rattachée choisie dans la médiathèque est rattachée à la galerie pour profiter des protections) et une boîte « Livraison » : lien du ZIP HiDrive (https uniquement), e-mail(s) du client, mot de passe, date « Disponible jusqu'au » (6 mois par défaut), puis une fois publiée : code, adresse, aperçu de l'e-mail, boutons « Envoyer l'e-mail au client » et « Copier », date du dernier envoi. La « Visibilité » native de WordPress est masquée ; « Enregistrer le brouillon » et « Prévisualiser » remis sur une ligne (boutons plus larges en WP 7.2). Conseil affiché : environ 40 photos maximum (avertissement au-delà, sans blocage).
- Envoi de l'e-mail : à la première publication, si un e-mail client est renseigné, une confirmation propose de l'envoyer tout de suite ; sinon bouton dans la boîte Livraison (renvoi possible). `wp_mail`, un e-mail par adresse, expéditeur « Gilles Brayé <wordpress@gillesbraye.fr> » (même adresse que Contact Form 7), réponses vers l'e-mail d'administration (`gilles.braye@gmail.com`). **À vérifier sur le staging** : arrivée en boîte de réception (pas en spam) sur une adresse Gmail ; sinon passer par une boîte Ionos en SMTP.
- Affichage : modèles propres, pleine largeur centrée, sans barre latérale (`templates/galerie.php`, `templates/code.php`). Avant le mot de passe : carte centrée « Galerie privée », ni couverture ni photos, `og:image` de Fluxus coupé. Après : barre avec le titre et le bouton « Télécharger toutes les photos (ZIP) », puis visionneuse sur toute la largeur à la hauteur de l'écran (pas de défilement de la page) : photo en grand à gauche (flèches, clavier, glisser du doigt), miniatures à droite dans une colonne qui défile ; sur téléphone, photo puis bande de miniatures (`assets/galerie.js`). Les galeries sans le champ Photos affichent encore leur contenu (ancien format bloc).
- Page « Galerie privée » (`/galerie-privee/`, créée à l'activation) avec le shortcode `[gb_code_galerie]` : code → redirection vers la galerie. Ajoutée en local au menu de droite (« Secondary Menu »), avant « Contact » : **à refaire en production** (Apparence > Menus).
- Limite de tentatives : 5 échecs (mot de passe ou code) par adresse IP → blocage 15 minutes (réponse 429). Les échecs sont comptés côté galerie (cookie de mot de passe faux), ce qui couvre aussi les cookies forgés sans passer par le formulaire. Les simples rechargements ne comptent pas.
- Expiration : 404 dès le lendemain de la date, et une tâche quotidienne (3 h) repasse la galerie en brouillon.
- Discrétion : `noindex`, hors sitemap, hors recherche et hors flux. API REST des galeries réservée aux personnes qui peuvent modifier le site. Photos des galeries exclues de l'API médias (y compris `?parent=`, `?include=`, `?search=`). Pages de pièce jointe des photos en 404.
- **Limite connue** : l'adresse directe d'un fichier image (`/wp-content/uploads/AAAA/MM/fichier.jpg`) reste accessible à qui la connaît, comme pour tout WordPress. Ce sont des photos en taille web, et le ZIP HD reste sur HiDrive.
- En local : une galerie de test « Mariage Test & Exemple » (#2052) avec 6 photos `galerie-test-*.jpg` dans `uploads/2026/12/`, à supprimer quand on n'en a plus besoin.

## Besoin

1. Remplacer WeTransfer pour livrer les photos aux clients (image peu pro, liens qui expirent vite). Certains clients partagent tout en bloc avec des partenaires.
2. Volume : environ 70 Go/an, 100 Go max. Disponibilité 6 mois maximum par livraison. Coûts minimaux.
3. Mettre le graphisme au même niveau que la photo (les deux casquettes).
4. Photo de couverture de galerie choisie par Gilles.
5. Mettre à jour PHP et résilier le support prolongé.

## Architecture retenue

- **Pas de fichiers HD dans WordPress** : limite Ionos de 262 144 fichiers, miniatures générées par WP, sauvegardes qui gonflent.
- **ZIP HD sur HiDrive** : lien de partage avec date d'expiration (6 mois), fonctionnalité confirmée sur HiDrive Next. Deux HiDrive sont rattachés aux contrats existants : vérifier capacité et gratuité avant d'activer, utiliser celui du contrat Essential. Sinon : HiDrive Next Starter 100 Go à 1,50 € HT/mois. Éviter Next Plus (0,70 € la 1re année puis 7 € HT/mois).
- **WordPress = vitrine + galeries privées** :
  - type de contenu « Galerie privée » (petit module sur mesure) : titre, mot de passe (protection native WP), image mise en avant = couverture, 10 à 30 photos en taille web, champ « lien ZIP HiDrive », bouton « Télécharger tout (ZIP) » ;
  - onglet de menu « Galerie privée » : page avec un champ « code galerie » qui redirige vers la bonne galerie, puis demande le mot de passe.
- **Parcours client** : lien dans l'e-mail OU menu > code → mot de passe → galerie → téléchargement du ZIP.
- **Parcours Gilles** (environ 10 min) : 1) dépose le ZIP sur HiDrive, partage, date d'expiration, copie le lien ; 2) WP > Galeries privées > Ajouter (titre, mot de passe, couverture, photos web, lien) ; 3) envoie le modèle d'e-mail.
- **Graphisme** : la structure du menu est déjà au même niveau ; le problème est le discours. Pistes : alterner photo et graphisme dans le diaporama, accroche « Photographe & graphiste », revoir « graphiste (un peu) », mettre en avant les projets combinés photo + graphisme.
- **Mise de côté pour l'instant** : bloc « Dernières réalisations » sur l'accueil. S'il revient : alimenté uniquement par les photos que Gilles marque publiques (droit à l'image / RGPD).
- Alternatives non retenues (prix non vérifiés) : Pixieset, Pic-Time. Extension PhotoProof seulement si Gilles veut que ses clients sélectionnent leurs photos (récente, aucun avis).

## Prochaines étapes

Fait (12-13/12/2026, en local) : analyse du dépôt et de l'export SQL, correctifs PHP 8.4 de Fluxus, tri des extensions, module « Galerie privée » (admin simplifiée, visionneuse, envoi de l'e-mail, page code, entrée de menu).

Reste, dans l'ordre :
1. ~~Menu~~ (fait en local le 13/12/2026, **à refaire en prod** dans Apparence > Menus) : les 13 liens saisis à la main du « Menu principal » sont devenus de vrais liens. Photographie, Sports, Hospitalité et Graphisme sont des catégories de projets (`fluxus-project-type`). Corporate, Mariage, Culture, Affiches, Événementiel, Réseaux sociaux, Édition (= projet « Courir en Alsace ») et Illustration (= projet « Gribouillages ») sont des **projets**, pas des catégories. « Culture » et la diapositive « épris de musique » de l'accueil pointaient vers l'ancienne adresse `/portfolios/photographie/musique/` (redirection 301) : remplacées par `/portfolios/photographie/culture/`. Reste la décision de Gilles sur « Édition » (un seul projet).
2. ~~Graphisme au même niveau que la photo~~ (fait en local le 13/12/2026, branche `feat/accueil-graphisme`, **à valider avec Gilles**). Maquette de départ : `http://gilles.local/maquettes/accueil-graphisme.html` (hors git, exclue via `.git/info/exclude`). Appliqué :
   - extension maison `wp-content/plugins/gb-habillage/` (à activer en prod) : accroche permanente en bas du diaporama de l'accueil, tirée de « Qui suis-je ? » (« Photographe, graphiste et illustrateur » + « Spécialisé dans la création de visuels destinés à la promotion. » + liens Photographie / Graphisme ; textes dans `gbh_pitch()`), badge de thème sur chaque diapositive (filtre `fluxus_slider_slide_content_attributes`, voir plus bas), menu plus visible sur ordinateur (rubriques foncées et grasses, trait au survol ; « Galerie privée » encadrée avec cadenas et « Contact » en bouton plein, repérées par le slug de leur page). La rubrique en cours garde le repère de Fluxus (fond bleu foncé, texte blanc). Le trait utilise `a::before` car Fluxus met la flèche des sous-menus dans `a::after`.
   - diaporama (en base, **à refaire en prod** dans l'admin de la page d'accueil) : Fluxus affiche la plus grande valeur « ordre » en premier ; nouvel ordre alterné Sportif passionné, Affichiste, Sentimental professionnel, Travailleur du pixel, Entrepreneur enthousiaste, Metteur en page, épris de musique, Gribouilleur, épicurien vorace, graphiste (beaucoup). « graphiste (un peu) » → « graphiste (beaucoup) » (autre piste : « Photographiste »).
   - Étiquette des diapositives (l'ancienne « bulle » blanche au centre) : déplacée en haut à gauche, badge du thème (Photographie / Graphisme / Illustration, déduit de l'adresse du lien) puis les mots de Gilles en grand avec une flèche, coin légèrement assombri pour la lisibilité. Le script de Fluxus repositionne la bulle selon la largeur de l'écran (classes `out-of-bounds--*` en `!important`, jusqu'à 5 classes) : la bulle prend toute la largeur avec un sélecteur à 6 classes, et le texte est placé par une marge intérieure (44 px, 18 px sous 768 px). Vérifié à 375, 500, 800 et 1280 px.
3. **Fichier de tests** (liste de vérifications à cocher) pour tout valider, puis tests sur le staging Ionos. Y inclure :
   - HiDrive (Julien teste avec l'offre HiDrive 5 Go déjà activée) : **tester les deux cas avant de décider** : lien de partage d'un fichier ZIP et lien de partage d'un dossier (ce que voit le client dans une fenêtre privée, téléchargement de tout le dossier possible ?). Adapter ensuite le texte d'aide de la boîte Livraison.
   - E-mail de livraison : arrivée en boîte de réception (pas en spam) sur une adresse Gmail ; sinon SMTP via une boîte Ionos.
   - Écrans d'administration non testés en local (projet Fluxus / media box, options du diaporama, Personnaliser > Publier avec la couleur `#222e40`).
4. Mise en production, dans l'ordre : PHP 8.4 → merge des branches → suppressions et mises à jour d'extensions (CF7 seulement après PHP ≥ 8.3) → couleur d'accent `#222e40` avant tout « Publier » → refaire en prod le ménage des contenus et l'entrée de menu « Galerie privée » → résilier le support PHP prolongé.
5. Récupérer la facture Ionos pour montrer l'économie à Gilles.
6. Ménage : supprimer la galerie de test locale, et `F:\gilles_maj` (doublon du dépôt, demander avant).
7. **À la toute fin** : nouveau template du site façon « Bento ». D'abord les maquettes ensemble (Julien + Claude), puis une version que Gilles peut **seulement prévisualiser**, pas utiliser ni installer, tant que ce travail n'est pas payé. **13/12/2026 : première série de maquettes faite** dans `maquettes/refonte/` (hors Git, exclu via `.git/info/exclude`), sommaire sur http://gilles.local/maquettes/refonte/ : accueil (A Bento, B Deux métiers, C Index), page métier avec filtres à la place des sous-menus (A Grille, B Rangées, C Mur), projet (A Mosaïque, B Grand format, C Visionneuse), qui suis-je (A Récit, B fusion avec contact), contact (A, B). Données réelles extraites de la base locale (`assets/data.js`). Julien choisit une variante par page.
   - **Parcours retenu (13/12/2026)**, affiché par défaut (`CHOIX` dans `assets/proto.js`) : accueil D (grandes photos du diaporama actuel qui défilent en couverture, puis le Bento, puis bandeau Qui suis-je + contact), métier C (mur d'images, lien vers l'autre métier), projet C (visionneuse), qui suis-je B (photo pleine largeur, texte + formulaire, cartes métiers), contact A. Menu : logo au centre, menus déroulants Photographie / Graphisme qui ouvrent la page du métier filtrée. **Pas de numéros de projet** (Julien n'aime pas).
   - **Aperçu pour Gilles** : extension `wp-content/plugins/gb-apercu-refonte/` (branche `feat/apercu-refonte`). Entrée « Aperçu refonte » dans le menu de l'admin (administrateurs), démo servie sur `/apercu-refonte/` aux seuls administrateurs connectés (404 sinon), `demo/.htaccess` bloque l'accès direct aux fichiers, `X-Robots-Tag: noindex`. N'applique rien au site. `demo/` = copie de `maquettes/refonte/` (5 pages + `assets/`) avec `<script>window.GB_DEMO = true;</script>` avant `data.js` (mode démo : pas de barre des variantes, bandeau « aperçu, non fonctionnel ») : **refaire la copie après chaque changement de maquette**. Images lues dans la médiathèque du site (chemins `/wp-content/uploads/…`, vérifiés présents en production). À désactiver ou supprimer une fois la refonte livrée.

## Questions ouvertes pour Gilles

- Utilise-t-il MyWebsite Now Plus ? Prix et engagement ?
- Capacité et gratuité des HiDrive inclus ?
- Livraison seule, ou sélection des photos par ses clients ?
- D'accord pour revoir les libellés du diaporama ?
- Licence Fluxus encore disponible (pour une mise à jour) ?
- Clause de consentement / droit à l'image dans ses contrats ?
