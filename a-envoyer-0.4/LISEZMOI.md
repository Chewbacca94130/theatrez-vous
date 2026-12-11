# Livraison 0.4 — modifier le nom et le courriel des accès à la Régie (11 décembre 2026)

Basée sur la 0.3 : envoyer la 0.2 et la 0.3 avant (ou en même temps que) celle-ci.
Le fichier `admin/admin.css` de ce dossier contient déjà la palette de la 0.3 : l'envoyer sans la 0.3 ramènerait l'orange dans la Régie.

1. **Aucune migration** à lancer dans phpMyAdmin.
2. Téléverser par FTP le contenu du dossier `site/` à la racine du site, en gardant les sous-dossiers :
   `admin/compte.php`, `admin/admin.css`, `includes/version.php`.
   Ne pas toucher à `includes/config.php`, à `uploads/` ni aux `.htaccess`.
3. Vérifications dans la Régie → Site → Accès à la Régie :
   - un lien « Modifier » apparaît face à chaque personne ;
   - changer un nom puis enregistrer : « Personne mise à jour » ;
   - un courriel déjà utilisé par une autre personne est refusé ;
   - après un changement de courriel, la personne se connecte avec la nouvelle adresse et le même mot de passe.
