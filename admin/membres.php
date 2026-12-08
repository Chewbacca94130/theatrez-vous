<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $st = $pdo->prepare('SELECT * FROM membres WHERE id = ?');
    $st->execute([$id]);
    $m = $st->fetch() ?: null;
    try {
        if (post('action') === 'supprimer' && $m) {
            supprimer_fichier($m['photo']);
            $pdo->prepare('DELETE FROM membres WHERE id = ?')->execute([$id]);
            flash($m['nom'] . ' a été retiré de la troupe.');
        } else {
            if (post('nom') === '') throw new RuntimeException('Le nom est obligatoire.');
            $photo = televerser('photo');
            $valeurs = [post('nom', 120), post('fonction', 120), post('bio'), isset($_POST['visible']) ? 1 : 0, (int) ($_POST['position'] ?? 0)];
            if ($m) {
                if ($photo !== '') supprimer_fichier($m['photo']);
                $pdo->prepare('UPDATE membres SET nom = ?, fonction = ?, bio = ?, visible = ?, position = ?, photo = ? WHERE id = ?')
                    ->execute([...$valeurs, $photo !== '' ? $photo : $m['photo'], $id]);
                flash('Fiche de ' . post('nom') . ' enregistrée.');
            } else {
                $pdo->prepare('INSERT INTO membres (nom, fonction, bio, visible, position, photo) VALUES (?, ?, ?, ?, ?, ?)')->execute([...$valeurs, $photo]);
                flash(post('nom') . ' fait maintenant partie de la troupe.');
            }
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    rediriger('membres.php');
}

$membres = $pdo->query('SELECT * FROM membres ORDER BY position, nom')->fetchAll();
entete('Membres', 'membres');
?>
<h1>Membres de la troupe</h1>
<p class="aide">Les membres visibles apparaissent sur la page « La troupe ». Le nombre « ordre » range les fiches (le plus petit en premier).</p>
<?php foreach ([...$membres, ['id' => 0, 'nom' => '', 'fonction' => '', 'bio' => '', 'photo' => '', 'visible' => 1, 'position' => 0]] as $m): ?>
  <form method="post" enctype="multipart/form-data" class="carte formulaire fiche-membre">
    <?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
    <?php if (!$m['id']): ?><h2>Ajouter un membre</h2><?php endif; ?>
    <div class="fiche-membre-corps">
      <div class="portrait"><?php if ($m['photo']): ?><img src="<?= h(source_fichier($m['photo'], '../')) ?>" alt=""><?php endif; ?></div>
      <div>
        <div class="grille-2">
          <label>Nom <input name="nom" value="<?= h($m['nom']) ?>" maxlength="120"></label>
          <label>Fonction <input name="fonction" value="<?= h($m['fonction']) ?>" maxlength="120" placeholder="Direction, comédienne, régie…"></label>
        </div>
        <label>Quelques mots <textarea name="bio" rows="3"><?= h($m['bio']) ?></textarea></label>
        <div class="grille-3">
          <label>Photo <input type="file" name="photo" accept="image/*"></label>
          <label>Ordre <input type="number" name="position" value="<?= (int) $m['position'] ?>"></label>
          <label class="case"><input type="checkbox" name="visible" <?= $m['visible'] ? 'checked' : '' ?>> Visible sur le site</label>
        </div>
      </div>
    </div>
    <div class="actions">
      <button class="bouton" name="action" value="enregistrer"><?= $m['id'] ? 'Enregistrer' : 'Ajouter' ?></button>
      <?php if ($m['id']): ?><button class="bouton-lien danger" name="action" value="supprimer" data-confirmer="Retirer <?= h($m['nom']) ?> de la troupe ?">Retirer</button><?php endif; ?>
    </div>
  </form>
<?php endforeach; ?>
<script src="admin.js"></script>
<?php pied();
