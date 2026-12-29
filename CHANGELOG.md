# Nouveautés

Ce qui a changé à chaque version du site et de la Régie. La page « Analyse → Nouveautés » de la Régie affiche ce fichier (sans les sections « Pour la mise en ligne », réservées à la personne qui envoie les fichiers).

## Version 0.7 (en préparation, 29 décembre 2026) : la poursuite part bien du projecteur

### Site

- **La poursuite** : le faisceau sort maintenant exactement de la lentille du projecteur, qui pivote pour suivre le rond de lumière sur les planches.

### Pour la mise en ligne

- **Aucune migration**, aucune nouvelle clé dans `includes/config.php`.
- Fichiers : voir `a-envoyer-0.7/LISEZMOI.md`.

## Version 0.6 (en préparation, 29 décembre 2026) : une vraie scène à l’ouverture du rideau

### Pour la troupe

- **Le ciel** : le rideau s’ouvre maintenant sur un ciel du soir au-dessus des Laurentides, avec la lune, des étoiles, des nuages qui dérivent et la forêt au pied des montagnes.
- **La poursuite** : un projecteur accroché aux cintres éclaire la scène, avec un faisceau bien visible et un rond de lumière sur les planches. Sur ordinateur, elle suit la souris du visiteur.
- **Les planches** : un vrai plancher de bois en perspective, avec les joints, les clous et le grain, bordé par les feux de la rampe.
- **Le rideau** : les plis du velours se resserrent quand il s’ouvre, et il tombe jusqu’aux planches.

### Site

- Une charte plus unie : le bleu nuit du ciel remplace le noir, et chaque page s’ouvre sur le même paysage que la scène.
- Le menu reste en haut de l’écran quand on descend dans la page. Sur téléphone, il se replie derrière un bouton « Menu ».
- Entre deux saisons, l’accueil montre les derniers spectacles sous « Déjà sur scène ».
- Toute la carte d’une pièce est cliquable, et plus seulement son titre.
- Dans la galerie et sur la fiche d’une pièce, on passe d’une photo agrandie à l’autre avec les flèches.
- Le numéro de téléphone de la page « Nous joindre » se compose d’un toucher.

### Pour la mise en ligne

- **Aucune migration**, aucune nouvelle clé dans `includes/config.php`.
- Fichiers : voir `a-envoyer-0.6/LISEZMOI.md`.

## Version 0.5 (en préparation, 17 décembre 2026) : les courriels arrivent chez Yahoo

### Pour la troupe

- **Invitations, mots de passe, confirmations d’abonnement et infolettres** partent maintenant de la vraie boîte courriel de la troupe, par le serveur d’envoi d’OVH, avec une signature (DKIM) qui prouve qu’ils viennent bien du site. Yahoo, qui jetait les invitations à la Régie sans prévenir, les accepte ; Gmail et Outlook les classent aussi moins souvent dans les indésirables.
- Quand un courriel ne peut pas partir, la Régie dit pourquoi (par exemple « mot de passe refusé par le serveur courriel ») au lieu d’un simple échec, et donne toujours le lien à transmettre soi-même.
- Les longs liens (invitation, désabonnement) ne sont plus coupés par certaines messageries.

### Pour la mise en ligne

- **Aucune migration.**
- **Nouvelles clés dans `includes/config.php`** (à ajouter à la main, voir `a-envoyer-0.5/LISEZMOI.md`) : `envoi_courriels` passe à `'smtp'`, plus `smtp_serveur`, `smtp_port`, `smtp_utilisateur`, `smtp_mot_de_passe`. Sans ces clés, le site continue d’envoyer comme avant avec `mail()`.
- Fichiers : voir `a-envoyer-0.5/LISEZMOI.md`.

## Version 0.4 (en préparation, 11 décembre 2026) : statistiques de visite, page Nouveautés, modifier les accès à la Régie

### Pour la troupe

- **Nouveau thème « Analyse »** dans le menu de la Régie, avec deux pages : Statistiques et Nouveautés.
- **Statistiques** : combien de personnes visitent le site, chaque jour, et ce qu’elles regardent. Choix de la période (7 jours, 30 jours, 3 mois, 12 mois) et quatre onglets :
  - **Vue d’ensemble** : visiteurs et visites, pages vues, nouveaux abonnés, clics vers la billetterie ou l’inscription, ajouts à l’agenda ; visiteurs par jour ; le « parcours du spectateur » (visite du site, ouverture d’une fiche de pièce ou d’atelier, clic pour réserver ou s’inscrire) ; abonnements par jour.
  - **Visiteurs** : visiteurs, visites et pages vues jour par jour, pages les plus vues, d’où viennent les visiteurs (Facebook, Google, lien direct…), téléphone ou ordinateur.
  - **Spectacles** : pour chaque pièce et atelier, nombre de fois où sa fiche a été vue, clics « Réserver mes billets » et « Je m’inscris », ajouts à l’agenda.
  - **Abonnés** : abonnés actifs, en attente, désabonnés ; demandes, confirmations et désabonnements de la période ; abonnés par sujet d’intérêt ; infolettres envoyées.
- **Ce qui n’est pas compté** : les navigateurs où quelqu’un s’est connecté à la Régie (vos propres visites ne gonflent donc pas les chiffres), les robots et les personnes qui ont activé « Ne pas me suivre ». Aucun témoin (cookie) n’est déposé chez les visiteurs et leur adresse IP n’est pas gardée : le site reste conforme à la Loi 25 sans bannière de consentement. Les chiffres sont gardés deux ans.
- **Nouveautés** : cette page. Chaque version y est résumée, la plus récente dépliée en haut. Le numéro de la version utilisée est rappelé au bas de chaque page de la Régie.
- **Accès à la Régie** : un lien « Modifier » permet maintenant de corriger le nom et le courriel d’une personne qui a accès à la Régie. Un courriel déjà utilisé par une autre personne est refusé ; après un changement de courriel, la personne se connecte avec la nouvelle adresse et le même mot de passe.

### Site

- La politique de confidentialité explique les statistiques de visite (anonymes, sans témoin, « Ne pas me suivre » respecté).

### Pour la mise en ligne

- **Migration** : `database/migration_001_statistiques.sql`, une seule fois, dans phpMyAdmin, avant les fichiers.
- Fichiers : voir `a-envoyer-0.4/LISEZMOI.md`.

## Version 0.3 (11 décembre 2026) : palette bordeaux et église du Village

### Pour la troupe

- **Palette plus sobre** : l’orange disparaît partout au profit du bordeaux (rideau de velours, boutons), avec le vert forêt de la troupe. Le logo a été recoloré dans les mêmes tons.
- **L’église du village de Mont-Tremblant** apparaît dans le décor de l’accueil, entre les montagnes.
- La Régie prend les mêmes couleurs.

## Version 0.2 (11 décembre 2026) : page « Entracte » au lieu d’une erreur 500

### Pour la troupe

- Si le site ne peut pas joindre sa base de données, il affiche une page « Entracte » qui explique quoi vérifier, au lieu d’une page blanche « Erreur 500 ».
- Correction d’un réglage du dossier des fichiers téléversés qui provoquait une erreur 500 chez certains hébergements.

## Version 0.1 (8 décembre 2026) : Acte I, le site et la Régie

### Pour la troupe

- **Le site public** s’ouvre comme une salle de spectacle : rideau, marquise d’annonces, production sous le projecteur, cartes « À l’affiche ».
- **Pages** : À l’affiche (en cours, à venir, répertoire), fiche de chaque pièce ou atelier (dates, lieux, distribution, billetterie, inscription, photos et vidéos), La troupe, La galerie, Nous joindre, abonnement aux nouvelles, confidentialité, « Ajouter à mon agenda ».
- **La Régie** (`/admin/`), où tout se règle : pièces et ateliers, lieux, membres de la troupe, galerie de photos et vidéos, abonnés, infolettre, messages reçus, bandeau, textes de l’accueil et coordonnées, accès à la Régie (invitations, mot de passe oublié).
