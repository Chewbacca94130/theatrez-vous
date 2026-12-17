# Livraison 0.5 — les courriels arrivent chez Yahoo (17 décembre 2026)

Basée sur la 0.4 : envoyer la 0.2, la 0.3 et la 0.4 avant (ou en même temps que) celle-ci.

Pourquoi : la fonction `mail()` de l'hébergement envoie des courriels sans signature DKIM. Gmail et les boîtes MX Plan
les acceptent, mais Yahoo les jette sans renvoyer d'erreur. Le site envoie maintenant par la vraie boîte courriel de
l'expéditeur (SMTP authentifié d'OVH), qui signe les messages.

## 1. Aucune migration

## 2. Vérifier le domaine dans l'espace client OVH (une seule fois)

1. **Boîte courriel** : l'adresse `courriel_expediteur` de `config.php` doit être une vraie boîte MX Plan
   (*Web Cloud → Emails → le domaine → Comptes e-mail*). Notez son mot de passe (ou changez-le à cet endroit).
2. **DKIM** : *Web Cloud → Emails → le domaine → Vue d'ensemble*, pastille **DKIM** : si elle est rouge, cliquer dessus,
   « Configurer DKIM », « Ajouter cet enregistrement » pour les deux CNAME, puis « Activer DKIM ».
   La pastille devient verte en 30 minutes à 24 heures.
3. **SPF** : *Web Cloud → Domaines & DNS → le domaine → Zone DNS* : un enregistrement TXT
   `v=spf1 include:mx.ovh.ca ~all` (compte OVH Canada ; `include:mx.ovh.com` pour un compte OVH Europe).
4. **DMARC** (recommandé par Yahoo) : dans la même zone, un TXT nommé `_dmarc` :
   `v=DMARC1; p=none; rua=mailto:ADRESSE-DE-LA-BOITE`

## 3. Ajouter les nouvelles clés à `includes/config.php` sur le serveur

`config.php` n'est jamais livré : l'ouvrir sur le serveur (ou dans votre copie locale, puis le renvoyer) et
**remplacer** la ligne `'envoi_courriels' => 'mail',` par :

```php
    'envoi_courriels'   => 'smtp',
    'smtp_serveur'      => 'smtp.mail.ovh.ca',   // compte OVH Europe : ssl0.ovh.net
    'smtp_port'         => 465,
    'smtp_utilisateur'  => '',                   // vide = l'adresse courriel_expediteur
    'smtp_mot_de_passe' => 'MOT-DE-PASSE-DE-LA-BOITE',
```

Le bon serveur est indiqué dans *Web Cloud → Emails → le domaine → Informations générales* (ou dans le guide de
configuration de logiciel de courriel d'OVH). Si le serveur SMTP ne répond pas, le site se rabat tout seul sur `mail()`.

## 4. Fichiers à téléverser par FTP

Copier le contenu du dossier `site/` à la racine du site, en gardant les sous-dossiers :

- `CHANGELOG.md`
- `admin/compte.php`, `admin/infolettre.php`
- `includes/courriel.php`, `includes/version.php`
- `includes/config.exemple.php` (modèle seulement ; ne remplace pas `config.php`)

Ne pas toucher à `includes/config.php` (sauf l'étape 3), à `uploads/` ni aux `.htaccess`.

## 5. Vérifications

- Régie → *Site → Accès à la Régie* → « Renvoyer l'invitation » à l'adresse Yahoo : message vert, et le courriel arrive
  (regarder aussi « Courrier indésirable » la première fois).
- Si le message est rouge, il dit ce que le serveur a répondu, par exemple `535 ... authentication failed`
  = mauvais mot de passe ou mauvaise adresse dans `config.php`.
- Si c'est vert mais que rien n'arrive : la boîte de l'expéditeur reçoit un avis de non-remise de Yahoo, qui donne la raison.
- Dans l'en-tête du courriel reçu (Yahoo : « Afficher la source »), on doit lire `dkim=pass` et `spf=pass`.
- Régie → *Analyse → Nouveautés* : la version 0.5 est en haut.
