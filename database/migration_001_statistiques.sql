-- Migration 001 (version 0.4) : statistiques de visite.
-- À exécuter UNE SEULE FOIS dans phpMyAdmin (onglet SQL ou Importer), AVANT de téléverser les fichiers de la 0.4.

SET NAMES utf8mb4;

-- Une ligne par page vue, ajout à l'agenda ou clic vers la billetterie / l'inscription.
-- Aucune adresse IP ni aucun témoin : « visiteur » est une empreinte qui change chaque jour.
CREATE TABLE IF NOT EXISTS stats_vues (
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
