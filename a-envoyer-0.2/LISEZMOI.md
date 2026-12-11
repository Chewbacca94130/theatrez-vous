# Livraison 0.2 — page Entracte et .htaccess d'uploads (11 décembre 2026)

Basée sur la 0.1 (Acte I), déjà en ligne sur theatrezvous.debacker.ca.

1. **Aucune migration** à lancer dans phpMyAdmin.
2. Téléverser par FTP le contenu du dossier `site/` à la racine du site, en gardant les sous-dossiers :
   `includes/db.php`, `includes/version.php`, `uploads/.htaccess`.
   Le fichier `uploads/.htaccess` est caché : vérifiez que le logiciel FTP l'affiche et l'envoie.
   Ne pas toucher à `includes/config.php` ni au reste du dossier `uploads/`.
3. Vérifications :
   - l'accueil et la Régie (`/admin/`) s'affichent normalement ;
   - `https://theatrezvous.debacker.ca/uploads/` ne répond plus **500** (403 ou 404 attendu) ;
   - `https://theatrezvous.debacker.ca/includes/config.php` répond **403**.
4. En cas de problème de base de données, le site affiche désormais une page « Entracte » qui indique quoi vérifier, au lieu d'une page blanche.
