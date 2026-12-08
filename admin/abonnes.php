<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require __DIR__ . '/../includes/abonnes.php';
exiger_connexion();
$pdo = db();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="abonnes-theatrez-vous-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['courriel', 'interets', 'statut', 'consentement_le'], ';');
    foreach ($pdo->query('SELECT courriel, interets, statut, consentement_le FROM abonnes ORDER BY courriel') as $r) fputcsv($out, $r, ';');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $st = $pdo->prepare('SELECT courriel, jeton FROM abonnes WHERE id = ?');
    $st->execute([(int) $_POST['id']]);
    $a = $st->fetch();
    if ($a && post('action') === 'desabonner') {
        desabonner($a['jeton']);
        flash($a['courriel'] . ' est désabonné.');
    } elseif ($a && post('action') === 'supprimer') {
        // Droit à l'effacement (Loi 25) : on retire la fiche ; le journal garde la trace de la suppression.
        $pdo->prepare('DELETE FROM abonnes WHERE id = ?')->execute([(int) $_POST['id']]);
        journal_abonne($a['courriel'], 'suppression', 'Fiche supprimée depuis la Régie.');
        flash($a['courriel'] . ' a été effacé.');
    }
    rediriger('abonnes.php');
}

$filtre = in_array($_GET['statut'] ?? '', ['actif', 'en_attente', 'desabonne'], true) ? $_GET['statut'] : 'actif';
$compte = array_column($pdo->query('SELECT statut, COUNT(*) n FROM abonnes GROUP BY statut')->fetchAll(), 'n', 'statut');
$st = $pdo->prepare('SELECT * FROM abonnes WHERE statut = ? ORDER BY demande_le DESC');
$st->execute([$filtre]);
$abonnes = $st->fetchAll();
$libelles = ['actif' => 'Actifs', 'en_attente' => 'En attente de confirmation', 'desabonne' => 'Désabonnés'];

entete('Abonnés', 'abonnes');
?>
<div class="titre-page">
  <h1>Abonnés</h1>
  <a class="lien" href="abonnes.php?export=csv">Exporter la liste (CSV)</a>
</div>
<nav class="onglets" aria-label="Statut">
  <?php foreach ($libelles as $k => $l): ?>
    <a href="?statut=<?= $k ?>" class="<?= $filtre === $k ? 'actif' : '' ?>"><?= h($l) ?> (<?= (int) ($compte[$k] ?? 0) ?>)</a>
  <?php endforeach; ?>
</nav>
<section class="carte">
  <?php if (!$abonnes): ?><p class="vide">Personne ici pour le moment.</p><?php else: ?>
  <table class="tableau">
    <thead><tr><th>Courriel</th><th>Intérêts</th><th>Depuis</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($abonnes as $a): ?>
      <tr>
        <td><?= h($a['courriel']) ?></td>
        <td><?= h(implode(', ', array_map(fn($i) => INTERETS[$i] ?? $i, array_filter(explode(',', $a['interets']))))) ?></td>
        <td><?= h(date('Y-m-d', strtotime($a['consentement_le'] ?? $a['demande_le']))) ?></td>
        <td class="actions-ligne">
          <?php if ($a['statut'] !== 'desabonne'): ?>
            <form method="post"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="bouton-lien" name="action" value="desabonner">Désabonner</button></form>
          <?php endif; ?>
          <form method="post" data-confirmer="Effacer définitivement <?= h($a['courriel']) ?> ?"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="bouton-lien danger" name="action" value="supprimer">Effacer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<p class="aide">Chaque abonnement est confirmé par un lien envoyé par courriel (double confirmation) et chaque étape est gardée dans un journal, comme l’exigent la loi anti-pourriel et la Loi 25.</p>
<script src="admin.js"></script>
<?php pied();
