# Théâtrez-vous : site de la troupe

Site de la troupe de théâtre amateur Théâtrez-vous (Mont-Tremblant). Le site public s'ouvre comme une salle de spectacle : rideau de velours bordeaux, montagnes et église du Village en décor, projecteur sur la production en vedette. Tout son contenu se gère dans **la Régie** (`/admin/`), construite sur la même mécanique que l'admin des Mamabeast : PHP et MySQL chez OVH, sans outil externe.

## Ce que fait le site

| Page | Rôle |
|---|---|
| `index.php` (La salle) | Rideau d'ouverture, marquise (bandeau), production sous le projecteur avec ses dates, cartes « À l'affiche », extrait de la galerie. |
| `affiche.php` | Programmation en trois onglets : En cours, À venir, Répertoire. Le statut se calcule tout seul d'après les dates. |
| `production.php?p=…` | Fiche d'une pièce ou d'un atelier : affiche, texte, infos pratiques, dates et lieux, distribution, billetterie ou inscription, photos et vidéos. |
| `troupe.php` | Histoire de la troupe, membres (miroirs de loge), saisons passées. |
| `galerie.php` | Photos, vidéos, affiches et PDF, filtrables par production, avec visionneuse. |
| `contact.php` | Formulaire « Nous joindre » (question, rejoindre la troupe, partenariat). |
| `abonnement.php` | Abonnement aux notifications avec double confirmation, et désabonnement. |
| `calendrier.php?r=…` | « Ajouter à mon agenda » (.ics) pour une représentation. |
| `confidentialite.php` | Politique de confidentialité (Loi 25). |

## La Régie (`/admin/`)

Menu par thèmes, comme chez les Mamabeast :

- **Programmation** : pièces et ateliers (texte, affiche, bande-annonce, billetterie Zeffy, inscription, statut, vedette, publication), leurs dates et lieux, la distribution ; lieux de spectacle.
- **Troupe** : membres, photo, fonction, quelques mots.
- **Galerie** : téléversement de plusieurs photos d'un coup (réduites à 2000 px), vidéos YouTube ou Vimeo, affiches, PDF ; légende, crédit, accord des personnes photographiées.
- **Public** : abonnés (export CSV, désabonnement, effacement), infolettre envoyée par lots, messages reçus.
- **Site** : bandeau (messages datés, ton info / festif / urgent), textes de l'accueil et coordonnées, accès à la Régie (invitations, mot de passe).

Depuis une production, « Préparer une annonce aux abonnés » crée un brouillon d'infolettre déjà rempli (titre, dates, lien de la fiche).

## Organisation des fichiers

| Dossier / fichier | Rôle |
|---|---|
| `*.php`, `styles.css`, `site.js`, `images/` | Le site public. |
| `admin/` | La Régie. `_init.php` contient le menu, les sessions, la protection CSRF et les téléversements. |
| `includes/` | Base de données (`db.php`), données du site (`site.php`), gabarit public (`gabarit.php`), abonnements (`abonnes.php`), courriels (`courriel.php`), accès (`config.php`, à créer). Inaccessible depuis le web. |
| `uploads/` | Fichiers téléversés depuis la Régie (non versionnés). Son `.htaccess` empêche d'y exécuter un script. |
| `database/schema.sql` | Création des tables. |
| `database/donnees_initiales.sql` | Contenu de départ : coordonnées, lieu de l'église du village, ateliers théâtre d'avril 2026, premier message du bandeau. |

## Mise en ligne chez OVH (première fois)

1. **Créer la base MySQL** : espace client OVH, *Web Cloud → Hébergements → Bases de données → Créer une base de données*. Notez le serveur, le nom, l'utilisateur et le mot de passe.
2. **Créer les tables** : phpMyAdmin, onglet *Importer* : `database/schema.sql`, puis `database/donnees_initiales.sql`.
3. **Configurer l'accès** : copiez `includes/config.exemple.php` en `includes/config.php` et remplissez-le (base, `url_site`, `courriel_expediteur` avec une boîte courriel **réellement créée** sur le domaine : sinon OVH jette les courriels sans erreur), et le mot de passe de cette boîte dans `smtp_mot_de_passe` : les courriels partent alors signés DKIM par OVH, ce qu'exige Yahoo. Dans la zone DNS du domaine, vérifiez SPF (`include:mx.ovh.ca` ou `include:mx.ovh.com`), activez DKIM (*Web Cloud → Emails*) et ajoutez un enregistrement DMARC.
4. **PHP 8.1 ou plus récent** (*Hébergements → Informations générales*, ou `.ovhconfig`).
5. **Téléverser par FTP** tout le dépôt sauf `database/`, avec les fichiers cachés `.htaccess` (racine, `admin/`, `includes/`, `uploads/`).
6. **Ouvrir `/admin/`** : à la première visite, la Régie propose de créer le compte de Natacha. Les autres personnes sont ensuite invitées dans *Site → Accès à la Régie*.
7. **Contrôles** : `/includes/config.php` et `/uploads/x.php` doivent répondre **403**.

### Pour que les courriels arrivent

Comme pour les Mamabeast : enregistrement SPF du domaine qui autorise OVH (`v=spf1 include:mx.ovh.ca include:mx.ovh.com ~all`) et *Hébergements → Scripts e-mails* au statut **Actif**. L'infolettre part par lots (`taille_lot` dans `config.php`) pour respecter la limite d'envoi de l'hébergement.

## Tester en local

```bash
mysql -e "CREATE DATABASE theatrezvous CHARACTER SET utf8mb4"
mysql theatrezvous < database/schema.sql
mysql theatrezvous < database/donnees_initiales.sql
cp includes/config.exemple.php includes/config.php   # localhost, et 'envoi_courriels' => 'journal'
php -S localhost:8080
```

Puis http://localhost:8080/ (site) et http://localhost:8080/admin/ (Régie). Avec `'envoi_courriels' => 'journal'`, aucun courriel ne part : ils sont écrits dans le journal PHP (liens de confirmation compris). Le serveur intégré de PHP ignore les `.htaccess` : les protections des dossiers ne s'appliquent qu'en ligne.
