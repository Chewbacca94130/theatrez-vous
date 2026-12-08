<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $date = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', post($k)) ? post($k) : null;
    if (post('action') === 'supprimer') {
        $pdo->prepare('DELETE FROM bandeau_messages WHERE id = ?')->execute([$id]);
        flash('Message retiré du bandeau.');
    } elseif (post('texte') === '') {
        flash('Écrivez le texte du message.', 'erreur');
    } else {
        $ton = in_array(post('ton'), ['info', 'festif', 'urgent'], true) ? post('ton') : 'info';
        $valeurs = [post('texte', 200), post('lien', 255), $ton, $date('debut'), $date('fin'), isset($_POST['actif']) ? 1 : 0, (int) ($_POST['position'] ?? 0)];
        if ($id) {
            $pdo->prepare('UPDATE bandeau_messages SET texte = ?, lien = ?, ton = ?, debut = ?, fin = ?, actif = ?, position = ? WHERE id = ?')->execute([...$valeurs, $id]);
        } else {
            $pdo->prepare('INSERT INTO bandeau_messages (texte, lien, ton, debut, fin, actif, position) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute($valeurs);
        }
        flash('Bandeau mis à jour.');
    }
    rediriger('bandeau.php');
}

$messages = $pdo->query('SELECT * FROM bandeau_messages ORDER BY position, id')->fetchAll();
$tons = ['info' => 'Information', 'festif' => 'Festif', 'urgent' => 'Urgent (annulation, changement)'];
entete('Bandeau', 'bandeau');
?>
<h1>Bandeau d’information</h1>
<p class="aide">Les messages défilent en haut de toutes les pages, comme une marquise de théâtre. Avec des dates, un message apparaît et disparaît tout seul. Un message « urgent » s’affiche en rouge et en premier.</p>
<?php foreach ([...$messages, ['id' => 0, 'texte' => '', 'lien' => '', 'ton' => 'info', 'debut' => null, 'fin' => null, 'actif' => 1, 'position' => 0]] as $m): ?>
  <form method="post" class="carte formulaire">
    <?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
    <?php if (!$m['id']): ?><h2>Nouveau message</h2><?php endif; ?>
    <label>Texte <input name="texte" value="<?= h($m['texte']) ?>" maxlength="200" placeholder="Supplémentaire ajoutée le samedi 14 mars !"></label>
    <div class="grille-3">
      <label>Lien <small>facultatif</small><input name="lien" value="<?= h($m['lien']) ?>" maxlength="255" placeholder="https://… ou #abonnement"></label>
      <label>Ton <select name="ton"><?php foreach ($tons as $k => $l): ?><option value="<?= $k ?>" <?= $m['ton'] === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
      <label>Ordre <input type="number" name="position" value="<?= (int) $m['position'] ?>"></label>
    </div>
    <div class="grille-3">
      <label>Afficher à partir du <input type="date" name="debut" value="<?= h($m['debut']) ?>"></label>
      <label>jusqu’au <input type="date" name="fin" value="<?= h($m['fin']) ?>"></label>
      <label class="case"><input type="checkbox" name="actif" <?= $m['actif'] ? 'checked' : '' ?>> Actif</label>
    </div>
    <div class="actions">
      <button class="bouton" name="action" value="enregistrer"><?= $m['id'] ? 'Enregistrer' : 'Ajouter au bandeau' ?></button>
      <?php if ($m['id']): ?><button class="bouton-lien danger" name="action" value="supprimer" data-confirmer="Retirer ce message ?">Retirer</button><?php endif; ?>
    </div>
  </form>
<?php endforeach; ?>
<script src="admin.js"></script>
<?php pied();
