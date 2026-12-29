<?php
declare(strict_types=1);

// Gabarit du site public : la marquise (bandeau), le menu et le pied de page.

require_once __DIR__ . '/site.php';
require_once __DIR__ . '/statistiques.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

const MENU_SITE = [
    'accueil'  => ['La salle', './'],
    'affiche'  => ['À l’affiche', 'affiche.php'],
    'troupe'   => ['La troupe', 'troupe.php'],
    'galerie'  => ['La galerie', 'galerie.php'],
    'contact'  => ['Nous joindre', 'contact.php'],
];

function entete_site(string $titre, string $page, string $description = ''): void
{
    enregistrer_page_affichee();
    $nom = parametre('nom_troupe', 'Théâtrez-vous');
    $bandeau = bandeau_actif();
    $description = $description ?: parametre('presentation');
    ?><!doctype html>
<html lang="fr-CA">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($titre === '' ? $nom . ' · Troupe de théâtre' : $titre . ' · ' . $nom) ?></title>
  <meta name="description" content="<?= h($description) ?>">
  <meta property="og:title" content="<?= h($titre ?: $nom) ?>">
  <meta property="og:description" content="<?= h($description) ?>">
  <script>
    // Avant l'affichage : menu repliable, et rideau déjà ouvert si on l'a vu se lever pendant cette visite.
    document.documentElement.classList.add('js');
    try { if (sessionStorage.getItem('rideau-vu')) document.documentElement.classList.add('rideau-vu'); } catch (e) {}
  </script>
  <link rel="icon" href="images/logo.jpg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,800;1,600&amp;family=Quicksand:wght@400;500;700&amp;display=swap">
  <link rel="stylesheet" href="styles.css?v=<?= (int) @filemtime(__DIR__ . '/../styles.css') ?>">
</head>
<body class="page-<?= h($page) ?>">
<a class="evitement" href="#contenu">Aller au contenu</a>
<?php if ($bandeau): ?>
  <div class="marquise" role="region" aria-label="Annonces">
    <span class="marquise-titre"><span class="ampoule" aria-hidden="true"></span>À l’affiche</span>
    <div class="marquise-fenetre">
      <div class="marquise-texte">
        <?php for ($tour = 0; $tour < 2; $tour++): // deux copies pour un défilement continu ?>
          <?php foreach ($bandeau as $m): ?>
            <span class="annonce annonce-<?= h($m['ton']) ?>" <?= $tour ? 'aria-hidden="true"' : '' ?>><?php if ($m['lien']): ?><a href="<?= h($m['lien']) ?>" <?= $tour ? 'tabindex="-1"' : '' ?>><?= h($m['texte']) ?></a><?php else: ?><?= h($m['texte']) ?><?php endif; ?></span>
          <?php endforeach; ?>
        <?php endfor; ?>
      </div>
    </div>
  </div>
<?php endif; ?>
<header class="entete">
  <a class="logo" href="./"><img src="images/logo.jpg" alt="<?= h($nom) ?>, troupe de théâtre" width="180" height="88"></a>
  <button class="menu-bouton" type="button" aria-expanded="false" aria-controls="menu"><span class="menu-icone" aria-hidden="true"></span>Menu</button>
  <nav class="menu" id="menu" aria-label="Menu principal">
    <?php foreach (MENU_SITE as $cle => [$libelle, $href]): ?>
      <a href="<?= h($href) ?>" <?= $cle === $page ? 'aria-current="page"' : '' ?>><?= h($libelle) ?></a>
    <?php endforeach; ?>
    <a class="bouton" href="#abonnement">S’abonner</a>
  </nav>
</header>
<main id="contenu">
<?php
}

/** Ouverture d'une page intérieure : le titre devant le même ciel que la scène d'accueil. $suite : HTML déjà échappé (onglets). */
function ouverture_page(string $titre, string $intro = '', string $suite = ''): void
{
    ?>
<header class="ouverture">
  <span class="etoiles" aria-hidden="true"></span>
  <img class="montagnes" src="images/montagnes.svg" alt="" width="2400" height="420">
  <div class="ouverture-texte">
    <h1><?= h($titre) ?></h1>
    <?php if ($intro !== ''): ?><p><?= h($intro) ?></p><?php endif; ?>
    <?= $suite ?>
  </div>
</header>
<?php
}

/** Photo agrandie, avec passage à la photo suivante (liens « data-agrandir »). */
function visionneuse(): void
{
    ?>
<dialog class="visionneuse" aria-label="Photo agrandie">
  <button class="fermer" type="button" aria-label="Fermer">×</button>
  <button class="tourner tourner-avant" type="button" aria-label="Photo précédente">‹</button>
  <figure><img alt=""><figcaption></figcaption></figure>
  <button class="tourner tourner-apres" type="button" aria-label="Photo suivante">›</button>
</dialog>
<?php
}

function pied_site(): void
{
    $nom = parametre('nom_troupe', 'Théâtrez-vous');
    $lieu = db()->query('SELECT nom, adresse, carte FROM lieux ORDER BY id LIMIT 1')->fetch();
    $reseaux = array_filter(['Facebook' => parametre('facebook'), 'Instagram' => parametre('instagram'), 'YouTube' => parametre('youtube')]);
    ?>
</main>
<section class="abonnement" id="abonnement">
  <div class="abonnement-texte">
    <h2>Ne manquez pas le lever de rideau</h2>
    <p>Recevez un mot quand une pièce est annoncée, quand la billetterie ouvre et quand les ateliers reprennent.</p>
  </div>
  <form class="abonnement-form" method="post" action="abonnement.php" data-abonnement>
    <label for="abo-courriel">Votre courriel</label>
    <input id="abo-courriel" type="email" name="courriel" required autocomplete="email" placeholder="nom@exemple.ca">
    <fieldset>
      <legend>Je veux être averti·e de</legend>
      <?php foreach (INTERETS as $cle => $libelle): ?>
        <label class="case"><input type="checkbox" name="interets[]" value="<?= h($cle) ?>" <?= in_array($cle, ['pieces', 'billetterie', 'ateliers'], true) ? 'checked' : '' ?>> <?= h($libelle) ?></label>
      <?php endforeach; ?>
    </fieldset>
    <div class="pot-de-miel" aria-hidden="true"><label>Site web <input name="site_web" tabindex="-1" autocomplete="off"></label></div>
    <button class="bouton" type="submit">S’abonner</button>
    <p class="petit">Un courriel de confirmation suivra. Désabonnement en un clic dans chaque envoi.</p>
    <p class="abonnement-retour" role="status" aria-live="polite"></p>
  </form>
</section>
<footer class="pied">
  <div class="pied-colonnes">
    <div>
      <img src="images/logo.jpg" alt="<?= h($nom) ?>" width="160" height="78" loading="lazy">
      <p><?= h(parametre('presentation')) ?></p>
    </div>
    <div>
      <h2>Nous joindre</h2>
      <?php if ($c = parametre('courriel')): ?><p><a href="mailto:<?= h($c) ?>"><?= h($c) ?></a></p><?php endif; ?>
      <?php if ($t = parametre('telephone')): ?><p><a href="tel:<?= h(preg_replace('/\D/', '', $t)) ?>"><?= h($t) ?></a></p><?php endif; ?>
      <?php if ($lieu): ?><p><?= h($lieu['nom']) ?><br><?= h($lieu['adresse']) ?></p><?php endif; ?>
    </div>
    <div>
      <h2>La troupe</h2>
      <p><a href="contact.php?sujet=troupe">Rejoindre la troupe</a></p>
      <p><a href="contact.php?sujet=partenaire">Devenir partenaire</a></p>
      <?php if ($d = parametre('dons')): ?><p><a href="<?= h($d) ?>" rel="noopener">Faire un don</a></p><?php endif; ?>
      <?php foreach ($reseaux as $r => $url): ?><p><a href="<?= h($url) ?>" rel="noopener"><?= h($r) ?></a></p><?php endforeach; ?>
    </div>
  </div>
  <p class="pied-mentions">© <?= date('Y') ?> <?= h($nom) ?> · organisme à but non lucratif · <a href="confidentialite.php">Confidentialité</a></p>
</footer>
<script src="site.js?v=<?= (int) @filemtime(__DIR__ . '/../site.js') ?>"></script>
</body>
</html>
<?php
}

/** Carte d'une production (listes « À l’affiche » et accueil). */
function carte_production(array $p): string
{
    $reps = representations((int) $p['id']);
    $statut = STATUTS[$p['statut_calcule']] ?? '';
    $visuel = $p['affiche']
        ? '<img src="' . h(source_fichier($p['affiche'])) . '" alt="" loading="lazy">'
        : '<span class="affiche-titre">' . h($p['titre']) . '</span>';
    return '<article class="carte-prod carte-' . h($p['genre']) . '">'
        . '<a class="carte-visuel" href="production.php?p=' . h(rawurlencode($p['slug'])) . '" tabindex="-1" aria-hidden="true">' . $visuel . '</a>'
        . '<div class="carte-corps"><span class="badge badge-' . h($p['statut_calcule']) . '">' . h(GENRES[$p['genre']] . ' · ' . $statut) . '</span>'
        . '<h3><a href="production.php?p=' . h(rawurlencode($p['slug'])) . '">' . h($p['titre']) . '</a></h3>'
        . '<p class="carte-dates">' . h(resume_dates($reps)) . '</p>'
        . ($p['accroche'] ? '<p>' . h($p['accroche']) . '</p>' : '')
        . '</div></article>';
}
