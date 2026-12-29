# Livraison 0.6 — une vraie scène à l'ouverture du rideau (29 décembre 2026)

Basée sur la 0.5 : envoyer la 0.2, la 0.3, la 0.4 et la 0.5 avant celle-ci (la 0.3 apporte `images/eglise.svg` et le logo
bordeaux ; la 0.4 a une migration, `migration_001_statistiques.sql`).

## 1. Aucune migration

Rien à changer non plus dans `includes/config.php`.

## 2. Fichiers à téléverser par FTP

Copier le contenu du dossier `site/` à la racine du site, en gardant les sous-dossiers :

- `images/montagnes.svg`, `images/planches.svg`, `images/etoiles.svg` (nouveaux ; à envoyer en premier)
- `includes/gabarit.php`, `includes/version.php` (à envoyer avant les pages)
- `index.php`, `affiche.php`, `contact.php`, `galerie.php`, `production.php`, `troupe.php`
- `styles.css`, `site.js`, `CHANGELOG.md`

Ne pas toucher à `includes/config.php`, à `uploads/` ni aux `.htaccess`.

## 3. Vérifications

- Accueil, dans une fenêtre de navigation privée (le rideau ne s'ouvre qu'une fois par visite) : le rideau s'ouvre sur le
  ciel, les montagnes et l'église ; le rond de lumière suit la souris sur les planches.
- Sur téléphone : le bouton « Menu » ouvre et referme le menu.
- Galerie : cliquer sur une photo, puis passer à la suivante avec les flèches.
- Régie → *Analyse → Nouveautés* : la version 0.6 est en haut.
