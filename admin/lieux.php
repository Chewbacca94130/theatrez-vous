<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (post('action') === 'supprimer') {
        $pdo->prepare('DELETE FROM lieux WHERE id = ?')->execute([$id]);
        flash('Lieu supprimé. Les dates qui s’y tenaient passent à « lieu à préciser ».');
    } elseif (post('nom') === '') {
        flash('Le nom du lieu est obligatoire.', 'erreur');
    } elseif ($id) {
        $pdo->prepare('UPDATE lieux SET nom = ?, adresse = ?, carte = ? WHERE id = ?')->execute([post('nom', 150), post('adresse', 255), post('carte', 500), $id]);
        flash('Lieu enregistré.');
    } else {
        $pdo->prepare('INSERT INTO lieux (nom, adresse, carte) VALUES (?, ?, ?)')->execute([post('nom', 150), post('adresse', 255), post('carte', 500)]);
        flash('Lieu ajouté.');
    }
    rediriger('lieux.php');
}

$lieux = $pdo->query('SELECT * FROM lieux ORDER BY nom')->fetchAll();
entete('Lieux', 'lieux');
?>
<h1>Lieux de spectacle</h1>
<?php foreach ([...$lieux, ['id' => 0, 'nom' => '', 'adresse' => '', 'carte' => '']] as $l): ?>
  <form method="post" class="carte formulaire">
    <?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
    <?php if (!$l['id']): ?><h2>Ajouter un lieu</h2><?php endif; ?>
    <div class="grille-2">
      <label>Nom <input name="nom" value="<?= h($l['nom']) ?>" maxlength="150" <?= $l['id'] ? 'required' : '' ?>></label>
      <label>Adresse <input name="adresse" value="<?= h($l['adresse']) ?>" maxlength="255"></label>
    </div>
    <label>Lien vers la carte <small>facultatif</small><input type="url" name="carte" value="<?= h($l['carte']) ?>"></label>
    <div class="actions">
      <button class="bouton" name="action" value="enregistrer"><?= $l['id'] ? 'Enregistrer' : 'Ajouter' ?></button>
      <?php if ($l['id']): ?><button class="bouton-lien danger" name="action" value="supprimer" data-confirmer="Supprimer ce lieu ?">Supprimer</button><?php endif; ?>
    </div>
  </form>
<?php endforeach; ?>
<script src="admin.js"></script>
<?php pied();
