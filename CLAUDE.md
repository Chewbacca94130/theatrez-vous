# CLAUDE.md : Théâtrez-vous

Consignes pour travailler sur ce dépôt. Elles reprennent les règles et conventions du projet Les Mamabeast, adaptées à la troupe.

## Le projet

- **Théâtrez-vous** : troupe de théâtre amateur de Mont-Tremblant (Laurentides, Québec), organisme sans but lucratif. Natacha dirige la troupe et gère la Régie.
- **Site public** : une salle de spectacle (rideau, marquise, projecteur, décor de montagnes et église du Village). Pièces et ateliers en cours, à venir et passés, troupe, galerie, abonnement aux notifications, « Nous joindre ».
- **La Régie** (`/admin/`) : l'administration, où tout se paramètre. Même mécanique que l'admin des Mamabeast, dans l'esprit d'un site culturel. Thèmes du menu (`MENU_REGIE` dans `admin/_init.php`) : Programmation, Troupe, Galerie, Public, Site (et Aide quand elle existera).
- **En ligne (essai)** : https://theatrezvous.debacker.ca ; Régie : https://theatrezvous.debacker.ca/admin/. Le domaine définitif n'est pas encore acheté.
- **Ne jamais mentionner « Théâtre entre amis »** dans le site, les textes, les courriels, le code ou la documentation.

## Langue et ton

- Tout est **en français** (Québec) : code commenté, noms de tables et de colonnes, messages de commit, PR, CHANGELOG, textes du site et de la Régie.
- Échanger avec Olivier en français, phrases simples et complètes.
- Textes pour le public et pour Natacha : vocabulaire de théâtre (Régie, affiche, répertoire, représentation, marquise), clair et sans jargon technique.
- Typographie française : « guillemets », espace avant `:` `;` `?` `!`, montants `15 $`, dates `18 avril 2026`.

## Pile technique

- **PHP 8.1+** (le serveur d'essai est en PHP 8.5, FastCGI) et **MySQL/MariaDB** chez **OVH**, sans framework ni dépendance externe, sans étape de compilation.
- `declare(strict_types=1);` en tête des fichiers PHP ; PDO avec requêtes préparées uniquement ; échapper toute sortie HTML.
- La Régie : sessions sécurisées, jeton CSRF sur chaque formulaire, mots de passe hachés, connexion par courriel + mot de passe, invitations et « mot de passe oublié » par lien à usage unique (seule l'empreinte du jeton est en base).
- Courriels : fonction `mail()` d'OVH (`includes/courriel.php`), expéditeur `courriel_expediteur` du domaine. Infolettre maison envoyée par lots (`taille_lot`), double confirmation d'abonnement et journal des consentements (Loi 25).
- Billetterie et inscriptions : liens Zeffy ; vidéos : YouTube ou Vimeo.

## Organisation

| Dossier / fichier | Rôle |
|---|---|
| `*.php`, `styles.css`, `site.js`, `images/` | Site public. |
| `admin/` | La Régie. `_init.php` : menu, sessions, CSRF, téléversements. |
| `includes/` | `db.php`, `site.php`, `gabarit.php`, `abonnes.php`, `courriel.php`, `version.php`, `config.php` (à créer, jamais versionné). Bloqué par `.htaccess`. |
| `uploads/` | Fichiers téléversés (non versionnés). Son `.htaccess` empêche d'exécuter un script ; pas de `php_flag` (erreur 500 en FastCGI). |
| `database/` | `schema.sql`, `donnees_initiales.sql`, puis les migrations. N'est pas mis en ligne. |

## Règles à respecter

1. **Ne jamais écraser ni versionner `includes/config.php`**, ni le dossier `uploads/` en ligne. Toute nouvelle clé de configuration va dans `includes/config.exemple.php`, avec un commentaire et une valeur par défaut dans le code.
2. **Base de données** : `schema.sql` reste toujours à jour pour une nouvelle installation. Tout changement sur une base existante passe par une migration numérotée `database/migration_NNN_sujet.sql`, à exécuter une seule fois dans phpMyAdmin **avant** de téléverser le code. La lister dans le README (tableau des migrations) et dans le CHANGELOG.
3. **Chez OVH**, le nom de la base et celui de l'utilisateur sont identiques au préfixe de `db_host` : c'est la première chose à vérifier devant une erreur 500.
4. **Les `.htaccess`** (racine, `admin/`, `includes/`, `uploads/`, `database/`) sont essentiels. Le rappeler à chaque livraison qui en touche un : le logiciel FTP doit afficher et envoyer les fichiers cachés. S'il en existe déjà un à la racine du serveur, ne pas l'écraser.
5. **Versions** : chaque livraison augmente `VERSION` dans `includes/version.php` et ajoute une entrée au `CHANGELOG.md`.
6. **Tout se règle dans la Régie** : pas de texte, date, lien ou réglage du site codé en dur quand il peut vivre dans la base (`parametres`, `bandeau_messages`, etc.).
7. **Accessibilité et mobile** : le site doit bien se lire sur téléphone ; respecter `prefers-reduced-motion` pour le rideau et les animations ; textes alternatifs sur les images.
8. **Vie privée (Loi 25)** : pas de pisteur tiers ; garder la trace des consentements ; l'accord des personnes photographiées est noté dans la galerie ; un abonné peut se désabonner et être effacé.

## CHANGELOG et livraisons

- `CHANGELOG.md` : une section par version (« Version x.y (en préparation) », puis « (en production le …) »), avec des sous-sections par public : **Pour la troupe** / **Site** / **Régie**, puis toujours **Pour la mise en ligne** : migrations à exécuter, liste exacte des fichiers à téléverser (« (nouveau) » pour les nouveaux), et ce qu'il ne faut pas toucher.
- Le déploiement se fait **par FTP**, à la main, par Olivier, depuis son clone local du dépôt.
- **Chaque PR qui change un fichier du site contient son dossier à déployer** `a-envoyer-x.y/`, versionné dans la PR (Olivier le retrouve dans son dépôt local après un `git pull`) :
  - `site/` : **seulement les fichiers changés**, dans l'arborescence du site, prêts à copier tels quels à la racine ; jamais `includes/config.php`, jamais `uploads/` (sauf son `.htaccess` s'il change), jamais `database/` ;
  - `LISEZMOI.md` : titre « Livraison x.y — sujet (date) », version de base à envoyer avant, migrations (ou « Aucune migration »), fichiers à téléverser, ce qu'il ne faut pas toucher (`includes/config.php`, `.htaccess`), puis les vérifications à faire dans la Régie et sur le site.
- Numéros : chaque PR ouverte prend le numéro suivant (0.2, 0.3, 0.4…), dans l'ordre où elles seront déployées, et `includes/version.php` du dossier porte ce numéro. Si deux PR touchent le même fichier, le dossier de la seconde contient le fichier avec les changements des deux, et son LISEZMOI demande d'envoyer la première avant.
- Une PR qui ne change aucun fichier du site (documentation seulement) n'a pas de dossier, et sa description le dit.
- Les dossiers `a-envoyer-*` eux-mêmes ne sont jamais téléversés : seul le contenu de leur `site/` l'est.
- Aperçus (captures) : dossier `apercus/`.

## Tester

```bash
mysql -e "CREATE DATABASE theatrezvous CHARACTER SET utf8mb4"
mysql theatrezvous < database/schema.sql
mysql theatrezvous < database/donnees_initiales.sql
cp includes/config.exemple.php includes/config.php   # localhost, et 'envoi_courriels' => 'journal'
php -S localhost:8080
```

- Avec `'envoi_courriels' => 'journal'`, aucun courriel ne part : ils vont au journal PHP.
- `php -l` sur chaque fichier PHP modifié avant de livrer.
- Vérifier le site (http://localhost:8080/) et la Régie (/admin/) dans un vrai navigateur, sur ordinateur et sur téléphone, et joindre des captures.
- Le serveur intégré de PHP ignore les `.htaccess` : les contrôles 403 (`/includes/config.php`, `/uploads/x.php`) se font une fois en ligne.

## Git et PR

- Messages de commit et descriptions de PR en français, qui disent ce qui change pour la troupe avant le détail technique.
- Une PR par sujet ; la description reprend la section « Pour la mise en ligne » du CHANGELOG.
