<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();
$pdo = db();

// Statistiques : visites du site public (table stats_vues, migration 001) et abonnés (table abonnes).

const PERIODES = [7 => '7 jours', 30 => '30 jours', 90 => '3 mois', 365 => '12 mois'];
const ONGLETS_STATS = ['ensemble' => 'Vue d’ensemble', 'visiteurs' => 'Visiteurs', 'spectacles' => 'Spectacles', 'abonnes' => 'Abonnés'];
const NOMS_PAGES = [
    'index' => 'Accueil (la salle)', 'affiche' => 'À l’affiche', 'production' => 'Fiche', 'troupe' => 'La troupe',
    'galerie' => 'La galerie', 'contact' => 'Nous joindre', 'abonnement' => 'Abonnement', 'confidentialite' => 'Confidentialité',
];
const NOMS_SOURCES = [
    'facebook' => 'Facebook', 'instagram' => 'Instagram', 'google' => 'Google', 'bing' => 'Bing', 'duckduckgo' => 'DuckDuckGo',
    'youtube' => 'YouTube', 'yahoo' => 'Yahoo', 'qwant' => 'Qwant', 'ecosia' => 'Ecosia', 'zeffy' => 'Zeffy', 'messenger' => 'Messenger',
];

$periode = (int) ($_GET['periode'] ?? 30);
if (!isset(PERIODES[$periode])) $periode = 30;
$onglet = isset(ONGLETS_STATS[$_GET['onglet'] ?? '']) ? $_GET['onglet'] : 'ensemble';
$fin = date('Y-m-d');
$debut = date('Y-m-d', strtotime('-' . ($periode - 1) . ' days'));
$entre = [$debut, $fin];
$debutHeure = $debut . ' 00:00:00';

/** Exécute une requête préparée et renvoie toutes les lignes. */
function lignes(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function valeur(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return (int) $st->fetchColumn();
}

function nombre(int|float $n, int $decimales = 0): string
{
    return number_format((float) $n, $decimales, ',', ' ');
}

function pourcentage(int $part, int $total): string
{
    return $total > 0 ? nombre(100 * $part / $total, 1) . ' %' : '—';
}

function nom_source(string $hote): string
{
    if ($hote === '') return 'Lien direct, favori ou application';
    foreach (NOMS_SOURCES as $mot => $nom) if (str_contains($hote, $mot)) return $nom;
    return $hote;
}

/**
 * Histogramme en barres (HTML et CSS seulement). $serie : [« AAAA-MM-JJ » => valeur].
 * Au-delà de 3 mois, les jours sont regroupés par semaine.
 */
function histogramme(array $serie, string $debut, string $fin, string $unite, string $classe = ''): string
{
    $points = [];
    $parSemaine = (strtotime($fin) - strtotime($debut)) / 86400 > 92;
    for ($t = strtotime($debut); $t <= strtotime($fin); $t = strtotime('+1 day', $t)) {
        $jour = date('Y-m-d', $t);
        $cle = $parSemaine ? date('Y-m-d', strtotime('monday this week', $t)) : $jour;
        $points[$cle] = ($points[$cle] ?? 0) + (int) ($serie[$jour] ?? 0);
    }
    $max = max(1, ...array_values($points));
    $html = '<div class="histo ' . h($classe) . '" role="img" aria-label="' . h(($parSemaine ? 'Par semaine' : 'Par jour') . ', ' . $unite . ', maximum ' . $max) . '">';
    foreach ($points as $cle => $v) {
        $bulle = ($parSemaine ? 'Semaine du ' : '') . $cle . ' : ' . nombre($v) . ' ' . $unite;
        $html .= '<span class="histo-barre" style="height:' . max(1.5, round(100 * $v / $max, 1)) . '%" title="' . h($bulle) . '"></span>';
    }
    $cles = array_keys($points);
    return $html . '</div><div class="histo-axe"><span>' . h((string) reset($cles)) . '</span><span>max. ' . nombre($max) . ' ' . h($unite)
        . ($parSemaine ? ' par semaine' : ' par jour') . '</span><span>' . h((string) end($cles)) . '</span></div>';
}

/** Barres horizontales : [[libellé, valeur, détail facultatif], …]. */
function barres(array $lignes, string $vide = 'Rien pour cette période.'): string
{
    if (!$lignes) return '<p class="vide">' . h($vide) . '</p>';
    $max = max(1, ...array_map(fn($l) => (int) $l[1], $lignes));
    $html = '<ul class="barres">';
    foreach ($lignes as $l) {
        $html .= '<li><div class="barres-ligne"><span>' . h($l[0]) . '</span><span><strong>' . nombre((int) $l[1]) . '</strong>'
            . (isset($l[2]) ? ' <small>' . h($l[2]) . '</small>' : '') . '</span></div>'
            . '<span class="barres-jauge"><span style="width:' . round(100 * (int) $l[1] / $max, 1) . '%"></span></span></li>';
    }
    return $html . '</ul>';
}

// ---------- Données de visite ----------

$statsPretes = true;
try {
    $pdo->query('SELECT 1 FROM stats_vues LIMIT 1');
} catch (Throwable $e) {
    $statsPretes = false;
}

$parJour = [];
$tot = ['visiteurs' => 0, 'visites' => 0, 'pages' => 0];
$reservations = $agenda = 0;
$parcours = ['site' => 0, 'fiche' => 0, 'action' => 0];
$premierJour = null;
if ($statsPretes) {
    foreach (lignes("SELECT jour, COUNT(DISTINCT visiteur) visiteurs, SUM(nouvelle_visite) visites, SUM(genre = 'page') pages
                     FROM stats_vues WHERE jour BETWEEN ? AND ? GROUP BY jour", $entre) as $r) {
        $parJour[$r['jour']] = $r;
        foreach ($tot as $k => $v) $tot[$k] += (int) $r[$k];
    }
    $reservations = valeur("SELECT COUNT(*) FROM stats_vues WHERE jour BETWEEN ? AND ? AND genre = 'sortie' AND destination IN ('billetterie', 'inscription')", $entre);
    $agenda = valeur("SELECT COUNT(*) FROM stats_vues WHERE jour BETWEEN ? AND ? AND genre = 'agenda'", $entre);
    // Parcours du spectateur : visiteurs différents (par jour) à chaque étape.
    $parcours['site'] = $tot['visiteurs'];
    $parcours['fiche'] = valeur("SELECT COUNT(DISTINCT jour, visiteur) FROM stats_vues WHERE jour BETWEEN ? AND ? AND genre = 'page' AND page = 'production'", $entre);
    $parcours['action'] = valeur("SELECT COUNT(DISTINCT jour, visiteur) FROM stats_vues WHERE jour BETWEEN ? AND ?
                                  AND (genre = 'agenda' OR (genre = 'sortie' AND destination IN ('billetterie', 'inscription')))", $entre);
    $premierJour = $pdo->query('SELECT MIN(jour) FROM stats_vues')->fetchColumn() ?: null;
}

// ---------- Abonnés ----------

$abonnesStatut = array_column(lignes('SELECT statut, COUNT(*) n FROM abonnes GROUP BY statut'), 'n', 'statut');
$confirmations = valeur('SELECT COUNT(*) FROM abonnes_journal WHERE evenement = ? AND cree_le >= ?', ['confirmation', $debutHeure]);
$demandes = valeur('SELECT COUNT(*) FROM abonnes_journal WHERE evenement = ? AND cree_le >= ?', ['demande', $debutHeure]);
$desabonnements = valeur('SELECT COUNT(*) FROM abonnes_journal WHERE evenement = ? AND cree_le >= ?', ['desabonnement', $debutHeure]);
$confirmationsParJour = array_column(lignes('SELECT DATE(cree_le) jour, COUNT(*) n FROM abonnes_journal WHERE evenement = ? AND cree_le >= ? GROUP BY DATE(cree_le)',
    ['confirmation', $debutHeure]), 'n', 'jour');

$pas = $periode > 90 ? 'semaine' : 'jour';
$lienOnglet = fn(string $o) => '?onglet=' . $o . '&periode=' . $periode;

entete('Statistiques', 'statistiques');
?>
<div class="titre-page stats-titre">
  <div>
    <h1>Statistiques</h1>
    <p class="aide">Période : <strong>les <?= h(PERIODES[$periode]) ?></strong> se terminant aujourd’hui (du <?= h($debut) ?> au <?= h($fin) ?>).</p>
  </div>
  <form method="get" class="choix-periode">
    <input type="hidden" name="onglet" value="<?= h($onglet) ?>">
    <label for="periode" class="visuellement-cache">Période</label>
    <select id="periode" name="periode" data-envoi-auto>
      <?php foreach (PERIODES as $j => $l): ?><option value="<?= $j ?>" <?= $j === $periode ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?>
    </select>
    <noscript><button class="bouton bouton-second">Afficher</button></noscript>
  </form>
</div>

<nav class="onglets-stats" aria-label="Sections des statistiques">
  <?php foreach (ONGLETS_STATS as $o => $l): ?>
    <a href="<?= h($lienOnglet($o)) ?>" class="<?= $o === $onglet ? 'actif' : '' ?>" <?= $o === $onglet ? 'aria-current="page"' : '' ?>><?= h($l) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (!$statsPretes && $onglet !== 'abonnes'): ?>
  <div class="flash flash-erreur">Les statistiques de visite ne sont pas encore activées : la migration <code>database/migration_001_statistiques.sql</code> doit être lancée une fois dans phpMyAdmin.</div>
<?php endif; ?>

<?php if ($onglet === 'ensemble'): ?>
  <div class="tuiles-stats">
    <div class="tuile-stat"><span class="tuile-stat-titre">Visiteurs</span><strong><?= nombre($tot['visiteurs']) ?></strong><span><?= nombre($tot['visites']) ?> visites</span></div>
    <div class="tuile-stat"><span class="tuile-stat-titre">Pages vues</span><strong><?= nombre($tot['pages']) ?></strong><span><?= $tot['visites'] ? nombre($tot['pages'] / $tot['visites'], 1) : '0' ?> par visite</span></div>
    <div class="tuile-stat"><span class="tuile-stat-titre">Nouveaux abonnés</span><strong><?= nombre($confirmations) ?></strong><span><?= nombre((int) ($abonnesStatut['actif'] ?? 0)) ?> abonnés actifs</span></div>
    <div class="tuile-stat"><span class="tuile-stat-titre">Réserver ou s’inscrire</span><strong><?= nombre($reservations) ?></strong><span>clics vers la billetterie ou l’inscription</span></div>
    <div class="tuile-stat"><span class="tuile-stat-titre">Ajouts à l’agenda</span><strong><?= nombre($agenda) ?></strong><span>représentations notées</span></div>
  </div>
  <div class="grille-stats">
    <section class="carte">
      <h2 class="titre-stat">Visiteurs par <?= $pas ?></h2>
      <?= histogramme(array_map(fn($r) => (int) $r['visiteurs'], $parJour), $debut, $fin, 'visiteurs') ?>
    </section>
    <section class="carte">
      <h2 class="titre-stat">Parcours du spectateur</h2>
      <?= barres([
          ['Ont visité le site', $parcours['site'], pourcentage($parcours['site'], $parcours['site'])],
          ['Ont ouvert la fiche d’une pièce ou d’un atelier', $parcours['fiche'], pourcentage($parcours['fiche'], $parcours['site'])],
          ['Ont cliqué pour réserver, s’inscrire ou noter la date', $parcours['action'], pourcentage($parcours['action'], $parcours['site'])],
      ], 'Aucune visite pour cette période.') ?>
      <p class="aide petit">Chaque étape compte des visiteurs différents (par jour). La réservation elle-même se fait sur Zeffy : ces chiffres disent l’intérêt, pas les billets vendus.</p>
    </section>
  </div>
  <section class="carte">
    <h2 class="titre-stat">Nouveaux abonnés par <?= $pas ?></h2>
    <?= histogramme($confirmationsParJour, $debut, $fin, 'abonnés', 'histo-bordeaux') ?>
  </section>

<?php elseif ($onglet === 'visiteurs'): ?>
  <?php
  $pagesVues = $statsPretes ? lignes("SELECT s.page, s.cle, p.titre, COUNT(*) vues, COUNT(DISTINCT s.jour, s.visiteur) visiteurs
                                      FROM stats_vues s LEFT JOIN productions p ON s.page = 'production' AND p.slug = s.cle
                                      WHERE s.jour BETWEEN ? AND ? AND s.genre = 'page' GROUP BY s.page, s.cle, p.titre ORDER BY vues DESC LIMIT 15", $entre) : [];
  $sources = [];
  if ($statsPretes) {
      foreach (lignes('SELECT source, COUNT(*) n FROM stats_vues WHERE jour BETWEEN ? AND ? AND nouvelle_visite = 1 GROUP BY source', $entre) as $r) {
          $nom = nom_source($r['source']);
          $sources[$nom] = ($sources[$nom] ?? 0) + (int) $r['n'];
      }
      arsort($sources);
  }
  $appareils = $statsPretes ? array_column(lignes('SELECT appareil, COUNT(DISTINCT jour, visiteur) n FROM stats_vues WHERE jour BETWEEN ? AND ? GROUP BY appareil', $entre), 'n', 'appareil') : [];
  $sorties = $statsPretes ? lignes("SELECT destination, COUNT(*) n FROM stats_vues WHERE jour BETWEEN ? AND ? AND genre = 'sortie'
                                    AND destination NOT IN ('billetterie', 'inscription') GROUP BY destination ORDER BY n DESC LIMIT 8", $entre) : [];
  ?>
  <section class="carte">
    <h2 class="titre-stat">Visiteurs par <?= $pas ?></h2>
    <?= histogramme(array_map(fn($r) => (int) $r['visiteurs'], $parJour), $debut, $fin, 'visiteurs') ?>
  </section>
  <div class="grille-stats grille-stats-egale">
    <section class="carte">
      <h2 class="titre-stat">Pages les plus vues</h2>
      <?= barres(array_map(fn($r) => [
          $r['page'] === 'production' ? 'Fiche : ' . ($r['titre'] ?? $r['cle']) : (NOMS_PAGES[$r['page']] ?? $r['page']),
          (int) $r['vues'], nombre((int) $r['visiteurs']) . ' visiteurs',
      ], $pagesVues)) ?>
    </section>
    <section class="carte">
      <h2 class="titre-stat">D’où viennent les visiteurs</h2>
      <?= barres(array_map(fn($n, $v) => [$n, $v, pourcentage($v, array_sum($sources))], array_keys($sources), $sources)) ?>
      <h2 class="titre-stat titre-stat-suite">Appareil</h2>
      <?php $nbApp = array_sum($appareils); ?>
      <?= barres([
          ['Téléphone ou tablette', (int) ($appareils['mobile'] ?? 0), pourcentage((int) ($appareils['mobile'] ?? 0), $nbApp)],
          ['Ordinateur', (int) ($appareils['ordinateur'] ?? 0), pourcentage((int) ($appareils['ordinateur'] ?? 0), $nbApp)],
      ]) ?>
      <?php if ($sorties): ?>
        <h2 class="titre-stat titre-stat-suite">Autres liens cliqués</h2>
        <?= barres(array_map(fn($r) => [nom_source($r['destination']) === $r['destination'] ? $r['destination'] : nom_source($r['destination']), (int) $r['n']], $sorties)) ?>
      <?php endif; ?>
    </section>
  </div>
  <section class="carte">
    <h2 class="titre-stat">Jour par jour</h2>
    <?php if (!$parJour): ?><p class="vide">Aucune visite pour cette période.</p><?php else: ?>
    <table class="tableau tableau-chiffres">
      <thead><tr><th>Jour</th><th>Visiteurs</th><th>Visites</th><th>Pages vues</th></tr></thead>
      <tbody>
      <?php foreach (array_reverse($parJour, true) as $jour => $r): ?>
        <tr><td><?= h($jour) ?></td><td><?= nombre((int) $r['visiteurs']) ?></td><td><?= nombre((int) $r['visites']) ?></td><td><?= nombre((int) $r['pages']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><th>Total</th><th><?= nombre($tot['visiteurs']) ?></th><th><?= nombre($tot['visites']) ?></th><th><?= nombre($tot['pages']) ?></th></tr></tfoot>
    </table>
    <?php endif; ?>
  </section>

<?php elseif ($onglet === 'spectacles'): ?>
  <?php
  $spectacles = $statsPretes ? lignes("SELECT p.id, p.titre, p.genre, p.billetterie, p.inscription,
          SUM(s.genre = 'page') vues, COUNT(DISTINCT CASE WHEN s.genre = 'page' THEN CONCAT(s.jour, s.visiteur) END) visiteurs,
          SUM(s.genre = 'sortie' AND s.destination = 'billetterie') billets, SUM(s.genre = 'sortie' AND s.destination = 'inscription') inscriptions,
          SUM(s.genre = 'agenda') agenda
        FROM productions p JOIN stats_vues s ON s.cle = p.slug AND s.jour BETWEEN ? AND ?
        GROUP BY p.id, p.titre, p.genre, p.billetterie, p.inscription ORDER BY vues DESC, p.titre", $entre) : [];
  ?>
  <section class="carte">
    <h2 class="titre-stat">Pièces et ateliers</h2>
    <?php if (!$spectacles): ?><p class="vide">Aucune fiche de pièce ou d’atelier n’a été vue pendant cette période.</p><?php else: ?>
    <table class="tableau tableau-chiffres">
      <thead><tr><th>Pièce ou atelier</th><th>Fiche vue</th><th>Visiteurs</th><th>« Réserver »</th><th>« Je m’inscris »</th><th>Agenda</th></tr></thead>
      <tbody>
      <?php foreach ($spectacles as $s): ?>
        <tr>
          <td><a href="production.php?id=<?= (int) $s['id'] ?>"><strong><?= h($s['titre']) ?></strong></a> <span class="discret"><?= h(GENRES[$s['genre']] ?? '') ?></span></td>
          <td><?= nombre((int) $s['vues']) ?></td>
          <td><?= nombre((int) $s['visiteurs']) ?></td>
          <td><?= $s['billetterie'] !== '' ? nombre((int) $s['billets']) : '<span class="discret">—</span>' ?></td>
          <td><?= $s['inscription'] !== '' ? nombre((int) $s['inscriptions']) : '<span class="discret">—</span>' ?></td>
          <td><?= nombre((int) $s['agenda']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
    <p class="aide petit">« Réserver » et « Je m’inscris » comptent les clics sur ces boutons, sur la fiche ou sous le projecteur de l’accueil. « Agenda » : « Ajouter à mon agenda » pour une représentation. Un tiret : pas de lien de billetterie ou d’inscription dans la fiche.</p>
  </section>

<?php else: ?>
  <?php
  $interets = [];
  foreach (INTERETS as $cle => $libelle) {
      $interets[] = [$libelle, valeur("SELECT COUNT(*) FROM abonnes WHERE statut = 'actif' AND FIND_IN_SET(?, interets)", [$cle])];
  }
  $infolettres = lignes("SELECT id, sujet, envoyee_le, nb_destinataires, statut FROM infolettres WHERE statut <> 'brouillon' AND COALESCE(envoyee_le, modifie_le) >= ? ORDER BY COALESCE(envoyee_le, modifie_le) DESC", [$debutHeure]);
  ?>
  <div class="tuiles-stats">
    <div class="tuile-stat"><span class="tuile-stat-titre">Abonnés actifs</span><strong><?= nombre((int) ($abonnesStatut['actif'] ?? 0)) ?></strong><span>au total aujourd’hui</span></div>
    <div class="tuile-stat"><span class="tuile-stat-titre">Demandes</span><strong><?= nombre($demandes) ?></strong><span><?= nombre((int) ($abonnesStatut['en_attente'] ?? 0)) ?> en attente de confirmation</span></div>
    <div class="tuile-stat"><span class="tuile-stat-titre">Confirmations</span><strong><?= nombre($confirmations) ?></strong><span><?= pourcentage($confirmations, $demandes) ?> des demandes</span></div>
    <div class="tuile-stat"><span class="tuile-stat-titre">Désabonnements</span><strong><?= nombre($desabonnements) ?></strong><span><?= nombre((int) ($abonnesStatut['desabonne'] ?? 0)) ?> au total</span></div>
  </div>
  <div class="grille-stats">
    <section class="carte">
      <h2 class="titre-stat">Nouveaux abonnés par <?= $pas ?></h2>
      <?= histogramme($confirmationsParJour, $debut, $fin, 'abonnés', 'histo-bordeaux') ?>
    </section>
    <section class="carte">
      <h2 class="titre-stat">Ce qui intéresse les abonnés</h2>
      <?= barres($interets, 'Aucun abonné actif.') ?>
    </section>
  </div>
  <section class="carte">
    <h2 class="titre-stat">Infolettres envoyées</h2>
    <?php if (!$infolettres): ?><p class="vide">Aucune infolettre envoyée pendant cette période.</p><?php else: ?>
    <table class="tableau tableau-chiffres">
      <thead><tr><th>Sujet</th><th>Envoyée le</th><th>Destinataires</th></tr></thead>
      <tbody>
      <?php foreach ($infolettres as $i): ?>
        <tr><td><a href="infolettre.php?id=<?= (int) $i['id'] ?>"><?= h($i['sujet']) ?></a></td><td><?= $i['envoyee_le'] ? h(date('Y-m-d', strtotime($i['envoyee_le']))) : 'en cours d’envoi' ?></td><td><?= nombre((int) $i['nb_destinataires']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>
  <p class="aide petit">Une demande devient un abonnement quand la personne clique sur le lien de confirmation reçu par courriel. Le détail des personnes est dans Public → Abonnés.</p>
<?php endif; ?>

<p class="aide petit stats-note">Les visites de la Régie ne sont pas comptées : les navigateurs où quelqu’un s’est connecté à la Régie sont ignorés, tout comme les robots et les visiteurs ayant activé « Ne pas me suivre ». Aucun témoin n’est déposé chez les visiteurs et leur adresse IP n’est pas gardée ; un visiteur revenu le lendemain compte de nouveau.<?= $premierJour ? ' Statistiques de visite tenues depuis le ' . h($premierJour) . '.' : ' Les statistiques de visite commencent à la mise en ligne de la version 0.4.' ?></p>
<script src="admin.js"></script>
<?php pied();
