-- Théâtrez-vous : création des tables (MySQL 5.7+ / MariaDB 10.3+, utf8mb4).
-- À importer une fois dans phpMyAdmin (onglet Importer) sur une base vide.

SET NAMES utf8mb4;

-- ---------- Accès à la Régie ----------

CREATE TABLE admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  courriel      VARCHAR(190) NOT NULL,
  nom           VARCHAR(120) NOT NULL DEFAULT '',
  mot_de_passe  VARCHAR(255) NOT NULL DEFAULT '',          -- vide : invitation pas encore acceptée
  cree_le       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_admin_courriel (courriel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Liens « mot de passe oublié » et invitations : seule l'empreinte du jeton est gardée ; usage unique.
CREATE TABLE reinitialisations (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id   INT UNSIGNED NOT NULL,
  empreinte  CHAR(64)     NOT NULL,
  expire_le  DATETIME     NOT NULL,
  utilise_le DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_reinit_empreinte (empreinte),
  CONSTRAINT fk_reinit_admin FOREIGN KEY (admin_id) REFERENCES admins (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tentatives_connexion (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip       VARCHAR(45)  NOT NULL,
  essai_le TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tentative_ip (ip, essai_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Réglages et bandeau ----------

CREATE TABLE parametres (
  cle    VARCHAR(40) NOT NULL,
  valeur TEXT        NOT NULL,
  PRIMARY KEY (cle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages du bandeau : affichés entre les dates de début et de fin (vides = toujours).
CREATE TABLE bandeau_messages (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  texte    VARCHAR(200) NOT NULL,
  lien     VARCHAR(255) NOT NULL DEFAULT '',
  ton      ENUM('info', 'festif', 'urgent') NOT NULL DEFAULT 'info',
  debut    DATE         NULL,
  fin      DATE         NULL,
  actif    TINYINT(1)   NOT NULL DEFAULT 1,
  position INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Programmation ----------

CREATE TABLE lieux (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom      VARCHAR(150) NOT NULL,
  adresse  VARCHAR(255) NOT NULL DEFAULT '',
  carte    VARCHAR(500) NOT NULL DEFAULT '',             -- lien Google Maps ou autre (facultatif)
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une production = une pièce, un atelier ou un autre événement de la troupe.
CREATE TABLE productions (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug          VARCHAR(120) NOT NULL,
  genre         ENUM('piece', 'atelier', 'evenement') NOT NULL DEFAULT 'piece',
  titre         VARCHAR(160) NOT NULL,
  accroche      VARCHAR(255) NOT NULL DEFAULT '',        -- une phrase pour l'affiche et les cartes
  auteur        VARCHAR(160) NOT NULL DEFAULT '',
  mise_en_scene VARCHAR(160) NOT NULL DEFAULT '',        -- ou animation, pour un atelier
  description   TEXT         NULL,
  infos         TEXT         NULL,                       -- tarifs, public, durée… une ligne par information
  affiche       VARCHAR(255) NOT NULL DEFAULT '',        -- fichier dans uploads/
  video         VARCHAR(255) NOT NULL DEFAULT '',        -- lien YouTube ou Vimeo (bande-annonce)
  billetterie   VARCHAR(255) NOT NULL DEFAULT '',        -- lien Zeffy ou autre
  inscription   VARCHAR(255) NOT NULL DEFAULT '',        -- courriel ou lien d'inscription (ateliers)
  statut        ENUM('auto', 'a_venir', 'en_cours', 'repertoire') NOT NULL DEFAULT 'auto',
  vedette       TINYINT(1)   NOT NULL DEFAULT 0,         -- mise sous le projecteur sur l'accueil
  visible       TINYINT(1)   NOT NULL DEFAULT 0,
  cree_le       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_production_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE representations (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  production_id INT UNSIGNED NOT NULL,
  debut         DATETIME     NOT NULL,
  fin           DATETIME     NULL,
  lieu_id       INT UNSIGNED NULL,
  complet       TINYINT(1)   NOT NULL DEFAULT 0,
  note          VARCHAR(160) NOT NULL DEFAULT '',        -- « Supplémentaire », « Matinée »…
  PRIMARY KEY (id),
  KEY idx_repr_debut (production_id, debut),
  CONSTRAINT fk_repr_production FOREIGN KEY (production_id) REFERENCES productions (id) ON DELETE CASCADE,
  CONSTRAINT fk_repr_lieu FOREIGN KEY (lieu_id) REFERENCES lieux (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Troupe ----------

CREATE TABLE membres (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom      VARCHAR(120) NOT NULL,
  fonction VARCHAR(120) NOT NULL DEFAULT '',             -- direction, comédienne, régie, costumes…
  bio      TEXT         NULL,
  photo    VARCHAR(255) NOT NULL DEFAULT '',
  visible  TINYINT(1)   NOT NULL DEFAULT 1,
  position INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Distribution d'une production : un membre de la troupe ou un nom libre (invité).
CREATE TABLE distribution (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  production_id INT UNSIGNED NOT NULL,
  membre_id     INT UNSIGNED NULL,
  nom           VARCHAR(120) NOT NULL DEFAULT '',
  role          VARCHAR(160) NOT NULL DEFAULT '',
  position      INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_distrib_production FOREIGN KEY (production_id) REFERENCES productions (id) ON DELETE CASCADE,
  CONSTRAINT fk_distrib_membre FOREIGN KEY (membre_id) REFERENCES membres (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Galerie ----------

CREATE TABLE medias (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  production_id INT UNSIGNED NULL,
  genre         ENUM('photo', 'video', 'affiche', 'document') NOT NULL DEFAULT 'photo',
  fichier       VARCHAR(255) NOT NULL DEFAULT '',        -- dans uploads/ (photo, affiche, document)
  lien          VARCHAR(255) NOT NULL DEFAULT '',        -- YouTube ou Vimeo (vidéo)
  legende       VARCHAR(255) NOT NULL DEFAULT '',
  credit        VARCHAR(120) NOT NULL DEFAULT '',
  autorisation  TINYINT(1)   NOT NULL DEFAULT 0,         -- droit à l'image obtenu pour les personnes visibles
  visible       TINYINT(1)   NOT NULL DEFAULT 1,
  position      INT          NOT NULL DEFAULT 0,
  cree_le       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_media_production (production_id),
  CONSTRAINT fk_media_production FOREIGN KEY (production_id) REFERENCES productions (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Public : abonnés et infolettre (modèle des Mamabeast) ----------

-- Double confirmation : « en_attente » jusqu'au clic sur le lien reçu, puis « actif ».
-- interets : liste séparée par des virgules (pieces, billetterie, ateliers, auditions, coulisses).
CREATE TABLE abonnes (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  courriel        VARCHAR(190) NOT NULL,
  interets        VARCHAR(120) NOT NULL DEFAULT '',
  statut          ENUM('en_attente', 'actif', 'desabonne') NOT NULL DEFAULT 'en_attente',
  jeton           CHAR(32)     NOT NULL,                 -- lien de confirmation et de désabonnement
  demande_le      DATETIME     NOT NULL,
  consentement_le DATETIME     NULL,
  desabonne_le    DATETIME     NULL,
  cree_le         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_abonne_courriel (courriel),
  UNIQUE KEY uk_abonne_jeton (jeton),
  KEY idx_abonne_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preuve des consentements (loi canadienne anti-pourriel, Loi 25).
CREATE TABLE abonnes_journal (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  courriel  VARCHAR(190) NOT NULL,
  evenement VARCHAR(20)  NOT NULL,                       -- demande, confirmation, desabonnement, suppression
  detail    VARCHAR(600) NOT NULL DEFAULT '',
  cree_le   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_journal_courriel (courriel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE infolettres (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sujet            VARCHAR(200) NOT NULL DEFAULT '',
  texte            MEDIUMTEXT   NULL,
  interet          VARCHAR(20)  NOT NULL DEFAULT '',     -- vide : tous les abonnés actifs
  production_id    INT UNSIGNED NULL,
  statut           ENUM('brouillon', 'envoi', 'envoyee') NOT NULL DEFAULT 'brouillon',
  nb_destinataires INT UNSIGNED NOT NULL DEFAULT 0,
  envoyee_le       DATETIME     NULL,
  admin            VARCHAR(190) NOT NULL DEFAULT '',
  cree_le          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un envoi par abonné et par infolettre, par petits lots (limite d'envoi de l'hébergement).
CREATE TABLE infolettre_envois (
  infolettre_id INT UNSIGNED NOT NULL,
  abonne_id     INT UNSIGNED NOT NULL,
  courriel      VARCHAR(190) NOT NULL,
  statut        ENUM('a_envoyer', 'envoye', 'echec') NOT NULL DEFAULT 'a_envoyer',
  envoye_le     DATETIME     NULL,
  PRIMARY KEY (infolettre_id, abonne_id),
  KEY idx_envoi_statut (statut),
  CONSTRAINT fk_envoi_infolettre FOREIGN KEY (infolettre_id) REFERENCES infolettres (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages reçus par le formulaire « Nous joindre ».
CREATE TABLE messages (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom      VARCHAR(120) NOT NULL,
  courriel VARCHAR(190) NOT NULL,
  sujet    VARCHAR(40)  NOT NULL DEFAULT 'question',     -- question, troupe, partenaire
  texte    TEXT         NOT NULL,
  lu       TINYINT(1)   NOT NULL DEFAULT 0,
  recu_le  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Statistiques de visite (migration 001) ----------

-- Une ligne par page vue, ajout à l'agenda ou clic vers la billetterie / l'inscription.
-- Aucune adresse IP ni aucun témoin : « visiteur » est une empreinte qui change chaque jour.
CREATE TABLE stats_vues (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  vu_le           DATETIME        NOT NULL,
  jour            DATE            NOT NULL,
  visiteur        CHAR(16)        NOT NULL,
  nouvelle_visite TINYINT(1)      NOT NULL DEFAULT 0,      -- 1 : début d'une visite (30 min sans activité avant)
  genre           ENUM('page', 'agenda', 'sortie') NOT NULL DEFAULT 'page',
  page            VARCHAR(40)     NOT NULL DEFAULT '',     -- index, affiche, production, troupe…
  cle             VARCHAR(120)    NOT NULL DEFAULT '',     -- slug de la production, s'il y a lieu
  destination     VARCHAR(120)    NOT NULL DEFAULT '',     -- pour une sortie : domaine visé, ou « courriel »
  source          VARCHAR(120)    NOT NULL DEFAULT '',     -- site d'où vient le visiteur (début de visite)
  appareil        ENUM('ordinateur', 'mobile') NOT NULL DEFAULT 'ordinateur',
  PRIMARY KEY (id),
  KEY idx_stats_jour (jour, genre),
  KEY idx_stats_visiteur (visiteur, vu_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
