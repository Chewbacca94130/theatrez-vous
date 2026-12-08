<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();

$productions = productions(false);
$abonnes = (int) db()->query("SELECT COUNT(*) FROM abonnes WHERE statut = 'actif'")->fetchColumn();
$bandeau = count(bandeau_actif());

entete('Pièces et ateliers', 'productions');
?>
<div class="titre-page">
  <h1>Pièces et ateliers</h1>
  <a class="bouton" href="production.php">Ajouter une pièce ou un atelier</a>
</div>
<p class="aide">Le statut (à venir, en cours, répertoire) se calcule tout seul d’après les dates. <?= $abonnes ?> abonné<?= $abonnes > 1 ? 's' : '' ?> actif<?= $abonnes > 1 ? 's' : '' ?> · <?= $bandeau ?> message<?= $bandeau > 1 ? 's' : '' ?> dans le bandeau aujourd’hui.</p>
<?php foreach (STATUTS as $cle => $libelle):
    $liste = array_filter($productions, fn($p) => $p['statut_calcule'] === $cle); ?>
  <section class="carte">
    <h2><?= h($libelle) ?> <span class="compte"><?= count($liste) ?></span></h2>
    <?php if (!$liste): ?>
      <p class="vide">Aucune pour le moment.</p>
    <?php else: ?>
      <table class="tableau">
        <thead><tr><th>Titre</th><th>Genre</th><th>Dates</th><th>Sur le site</th></tr></thead>
        <tbody>
        <?php foreach ($liste as $p): ?>
          <tr>
            <td><a href="production.php?id=<?= (int) $p['id'] ?>"><strong><?= h($p['titre']) ?></strong></a><?= $p['vedette'] ? ' <span class="pastille">sous le projecteur</span>' : '' ?></td>
            <td><?= h(GENRES[$p['genre']]) ?></td>
            <td><?= h(resume_dates(representations((int) $p['id']))) ?></td>
            <td><?= $p['visible'] ? 'Publiée' : '<span class="discret">Brouillon</span>' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
<?php pied();
