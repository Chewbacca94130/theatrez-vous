# Livraison 0.7 — la poursuite part bien du projecteur (29 décembre 2026)

Basée sur la 0.6 : envoyer la 0.6 avant (ou en même temps que) celle-ci.

## 1. Aucune migration

Rien à changer non plus dans `includes/config.php`.

## 2. Fichiers à téléverser par FTP

Copier le contenu du dossier `site/` à la racine du site, en gardant les sous-dossiers :

- `styles.css`, `site.js`, `index.php`, `CHANGELOG.md`
- `includes/version.php`

Ne pas toucher à `includes/config.php`, à `uploads/` ni aux `.htaccess`.

## 3. Vérifications

- Accueil : le faisceau sort de la lentille du projecteur, et le projecteur pivote quand la souris se déplace sur la scène.
- Régie → *Analyse → Nouveautés* : la version 0.7 est en haut.
