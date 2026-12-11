# Livraison 0.4 — statistiques de visite, Nouveautés, modifier les accès à la Régie (11 décembre 2026)

Basée sur la 0.3 : envoyer la 0.2 et la 0.3 avant (ou en même temps que) celle-ci.
Le fichier `admin/admin.css` de ce dossier contient déjà la palette de la 0.3 : l'envoyer sans la 0.3 ramènerait l'orange dans la Régie.

## 1. Migration (une seule fois, AVANT les fichiers)

Dans phpMyAdmin (espace client OVH → Bases de données → phpMyAdmin), sélectionner la base du site, onglet **SQL** (ou **Importer**), puis exécuter le contenu de :

`database/migration_001_statistiques.sql` (dans le dépôt, pas dans ce dossier)

Elle crée la table `stats_vues`. Elle peut être relancée sans risque (`CREATE TABLE IF NOT EXISTS`).
Si les fichiers sont envoyés avant la migration, le site fonctionne quand même : les visites ne sont simplement pas comptées et la page Statistiques le signale.

## 2. Fichiers à téléverser par FTP

Copier le contenu du dossier `site/` à la racine du site, en gardant les sous-dossiers :

- `CHANGELOG.md` (nouveau ; déjà protégé par le `.htaccess` de la racine, qui en interdit la lecture depuis le web)
- `stat.php` (nouveau)
- `calendrier.php`, `confidentialite.php`, `site.js`
- `admin/_init.php`, `admin/admin.css`, `admin/admin.js`, `admin/compte.php`
- `admin/nouveautes.php` (nouveau), `admin/statistiques.php` (nouveau)
- `includes/gabarit.php`, `includes/version.php`
- `includes/statistiques.php` (nouveau)

Ne pas toucher à `includes/config.php`, à `uploads/` ni aux `.htaccess`. Aucune nouvelle clé de configuration.

## 3. Vérifications

Dans la Régie :

- un thème **Analyse** apparaît dans le menu, avec **Statistiques** et **Nouveautés** ;
- **Nouveautés** : la version 0.4 est dépliée en haut, les versions précédentes repliées ; « Vous utilisez la version 0.4 », rappelé au bas de chaque page ;
- **Statistiques** : pas de bandeau rouge « migration » ; la liste de période (7 jours, 30 jours, 3 mois, 12 mois) recharge la page ; les quatre onglets s'ouvrent ;
- **Site → Accès à la Régie** : un lien « Modifier » face à chaque personne ; un courriel déjà utilisé par une autre personne est refusé ; après un changement de courriel, la personne se connecte avec la nouvelle adresse et le même mot de passe.

Sur le site, depuis un **autre navigateur** ou un téléphone qui ne s'est jamais connecté à la Régie (le navigateur de la Régie n'est volontairement pas compté) :

- ouvrir l'accueil puis une fiche de pièce ou d'atelier, cliquer « Ajouter à mon agenda » ;
- dans la Régie, Statistiques : 1 visiteur, au moins 2 pages vues, 1 ajout à l'agenda (les chiffres apparaissent tout de suite) ;
- la page Confidentialité contient la section « Statistiques de visite ».
