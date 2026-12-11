# gilles_maj — site gillesbraye.fr

Client : Gilles Brayé, photographe ET graphiste (sport, hospitalité, corporate, culture, mariage ; affiches, événementiel, réseaux sociaux, édition, illustration). Julien et Gilles se tutoient.

Ce dépôt contient la copie du site WordPress en production (récupérée par FTP), pour analyse et modifications.

## Règles de travail

- `main` = état du site en production. Toute modification se fait sur une branche dédiée ; Julien teste puis merge lui-même. Exception : ce CLAUDE.md peut aller directement sur `main`.
- Tests sur le sous-domaine de staging créé chez Ionos, jamais directement en production.
- Avant de modifier du code : lire en entier les fichiers concernés, faire valider le plan, livrer une version vérifiée (dire ce qui n'a pas pu être vérifié).
- Solution minimale : pas d'extension lourde si quelques lignes suffisent.
- Ne jamais committer : `wp-config.php`, `wp-content/uploads/`, les sauvegardes, l'export SQL (données personnelles).
- Commits signés avec l'e-mail GitHub de Julien : julienpaulus1@gmail.com.

## Site actuel

- WordPress, thème **Fluxus** (ancien thème ThemeForest). Choix validé : garder Fluxus corrigé, pas de refonte du thème dans cette mission.
- Hébergement : IONOS Hébergement Web Essential (contrat 86974035), environ 3,3 Go utilisés sur 50 Go.
- Tous les domaines (gillesbraye.fr, gillesbraye.com, gillesbraye.live-website.com, s865069164.onlinehome.fr) sont en **PHP 8.1 avec le « Support prolongé PHP » payant** actif depuis le 04/03/2026 (environ 7,81 £ HT/mois sur le site UK d'Ionos ; montant FR à relever sur la facture).
- Menu : Photographie (Sports, Hospitalité, Corporate, Mariage, Culture) / Graphisme (Affiches, Événementiel, Réseaux sociaux, Édition, Illustration) / Qui suis-je ? / Contact.
- Accueil : diaporama de 10 visuels avec libellés (photo d'abord, puis graphisme ; l'un dit « graphiste (un peu) »).
- Incohérence : « Édition » pointe vers `/courir-en-alsace/` au lieu d'une page de portfolio.
- Sauvegardes Updraft : hors périmètre, on n'y touche pas.
- Contrat séparé « IONOS MyWebsite Now Plus » (108481274) depuis le 30/09/2025, renouvellement le 28/09/2027 : doublon probable avec WordPress, à vérifier avec Gilles.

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

1. Analyser le dépôt : version de Fluxus, thème enfant éventuel, extensions et versions, compatibilité PHP 8.3/8.4.
2. Analyser l'export SQL (fourni à part, hors dépôt) : structure des portfolios (type de contenu, taxonomies), menu.
3. Proposer le plan technique à valider : mise à jour PHP + résiliation du support prolongé, module « Galerie privée », page « code galerie », retouches graphisme, correction du lien « Édition ».
4. Après les travaux : récupérer la facture Ionos pour montrer l'économie à Gilles.

## Questions ouvertes pour Gilles

- Utilise-t-il MyWebsite Now Plus ? Prix et engagement ?
- Capacité et gratuité des HiDrive inclus ?
- Livraison seule, ou sélection des photos par ses clients ?
- D'accord pour revoir les libellés du diaporama ?
- Licence Fluxus encore disponible (pour une mise à jour) ?
- Clause de consentement / droit à l'image dans ses contrats ?
