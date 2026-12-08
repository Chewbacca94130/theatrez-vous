-- Théâtrez-vous : contenu de départ, repris de la page Facebook et de l'affiche des ateliers.
-- À importer après schema.sql. Tout se modifie ensuite dans la Régie.

SET NAMES utf8mb4;

INSERT INTO parametres (cle, valeur) VALUES
  ('nom_troupe', 'Théâtrez-vous'),
  ('presentation', 'Troupe de théâtre amateur, passionnée et passionnante, prête à vous faire vivre de merveilleux moments !'),
  ('histoire', 'Théâtrez-vous réunit des comédiennes et comédiens amateurs de Mont-Tremblant et des environs. Ateliers, lectures et pièces : chaque saison, la troupe monte sur la scène de l''église du village pour partager le plaisir du jeu.'),
  ('courriel', 'theatrezvous.tremblant@gmail.com'),
  ('telephone', '(819) 686-2415'),
  ('facebook', 'https://www.facebook.com/theatrezvoustremblant'),
  ('instagram', 'https://www.instagram.com/thea.trezvous'),
  ('youtube', ''),
  ('accueil_surtitre', 'Le rideau se lève à Mont-Tremblant'),
  ('accueil_titre', 'Et si vous osiez monter sur scène ?'),
  ('accueil_texte', 'Venez développer votre créativité, votre confiance et le plaisir de jouer dans une ambiance conviviale.'),
  ('rideau', '1'),
  ('dons', '');

INSERT INTO lieux (id, nom, adresse, carte) VALUES
  (1, 'Scène de l''église du village', '1829, chemin du Village, Mont-Tremblant', 'https://www.google.com/maps/search/?api=1&query=1829+chemin+du+Village+Mont-Tremblant');

INSERT INTO productions (id, slug, genre, titre, accroche, mise_en_scene, description, infos, inscription, statut, vedette, visible) VALUES
  (1, 'ateliers-theatre-2026', 'atelier', 'Ateliers théâtre',
   'Rires, émotions et dépassement de soi au rendez-vous !',
   'Marko Bolduc, comédien',
   'Venez développer votre créativité, votre confiance et le plaisir de jouer dans une ambiance conviviale.\n\nAu programme : échauffement (exercices physiques et vocaux), technique de jeu (gestuelle, espace, émotions, confiance), improvisation (création de personnages et scènes spontanées), interprétation (travail sur des textes, répliques et scènes) et production (auditions, directives du metteur en scène).',
   'De 9 h à 16 h\nTarif unique : 75 $\nAdultes et adolescents (16 ans et plus)',
   'theatrezvous.tremblant@gmail.com', 'auto', 1, 1);

INSERT INTO representations (production_id, debut, fin, lieu_id) VALUES
  (1, '2026-04-18 09:00:00', '2026-04-18 16:00:00', 1),
  (1, '2026-04-19 09:00:00', '2026-04-19 16:00:00', 1);

INSERT INTO bandeau_messages (texte, lien, ton, position) VALUES
  ('Nouvelle saison en préparation : abonnez-vous pour être averti en premier', '#abonnement', 'festif', 10);
