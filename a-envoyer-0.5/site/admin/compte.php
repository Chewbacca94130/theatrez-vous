<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
$moi = exiger_connexion();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = post('action');
    if ($action === 'inviter' || $action === 'renvoyer') {
        $courriel = mb_strtolower(post('courriel', 190));
        if (!filter_var($courriel, FILTER_VALIDATE_EMAIL)) {
            flash('Adresse courriel invalide.', 'erreur');
            rediriger('compte.php');
        }
        $pdo->prepare('INSERT IGNORE INTO admins (courriel, nom) VALUES (?, ?)')->execute([$courriel, post('nom', 120)]);
        $st = $pdo->prepare('SELECT id, mot_de_passe FROM admins WHERE courriel = ?');
        $st->execute([$courriel]);
        $a = $st->fetch();
        if ($a['mot_de_passe'] !== '' && $action === 'inviter') {
            flash('Cette personne a déjà accès à la Régie.', 'erreur');
            rediriger('compte.php');
        }
        $lien = lien_reinitialisation((int) $a['id'], 48);
        $ok = envoyer_courriel($courriel, 'Invitation à la Régie de Théâtrez-vous',
            "Bonjour,\n\n{$moi['courriel']} vous invite à gérer le site de Théâtrez-vous.\n\n"
            . "Choisissez votre mot de passe avec ce lien (valable 48 heures) :\n$lien\n\nÀ bientôt en coulisses !");
        flash($ok ? "Invitation envoyée à $courriel (vérifiez les indésirables). Au besoin, lien à transmettre vous-même : $lien" : "L’invitation n’a pas pu partir (" . courriel_erreur() . "). Lien à transmettre vous-même : $lien", $ok ? 'ok' : 'erreur');
    } elseif ($action === 'modifier') {
        $id = (int) ($_POST['id'] ?? 0);
        $nom = post('nom', 120);
        $courriel = mb_strtolower(post('courriel', 190));
        if (!filter_var($courriel, FILTER_VALIDATE_EMAIL)) {
            flash('Adresse courriel invalide.', 'erreur');
            rediriger('compte.php?modifier=' . $id);
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE courriel = ? AND id <> ?');
        $st->execute([$courriel, $id]);
        if ((int) $st->fetchColumn() > 0) {
            flash('Une autre personne utilise déjà ce courriel.', 'erreur');
            rediriger('compte.php?modifier=' . $id);
        }
        $pdo->prepare('UPDATE admins SET nom = ?, courriel = ? WHERE id = ?')->execute([$nom, $courriel, $id]);
        if ($id === $moi['id']) {
            $_SESSION['admin_courriel'] = $courriel;
        }
        flash('Personne mise à jour.');
    } elseif ($action === 'retirer') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === $moi['id']) {
            flash('Vous ne pouvez pas retirer votre propre accès.', 'erreur');
        } else {
            $pdo->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]);
            flash('Accès retiré.');
        }
    } elseif ($action === 'mot_de_passe') {
        $st = $pdo->prepare('SELECT mot_de_passe FROM admins WHERE id = ?');
        $st->execute([$moi['id']]);
        $nouveau = (string) ($_POST['nouveau'] ?? '');
        if (!password_verify((string) ($_POST['actuel'] ?? ''), (string) $st->fetchColumn())) {
            flash('Mot de passe actuel incorrect.', 'erreur');
        } elseif (mb_strlen($nouveau) < 10) {
            flash('Le nouveau mot de passe doit contenir au moins 10 caractères.', 'erreur');
        } else {
            $pdo->prepare('UPDATE admins SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($nouveau, PASSWORD_DEFAULT), $moi['id']]);
            flash('Mot de passe modifié.');
        }
    }
    rediriger('compte.php');
}

$admins = $pdo->query('SELECT id, courriel, nom, mot_de_passe <> \'\' AS actif, cree_le FROM admins ORDER BY cree_le')->fetchAll();
$aModifier = null;
foreach ($admins as $a) {
    if ((int) $a['id'] === (int) ($_GET['modifier'] ?? 0)) $aModifier = $a;
}
entete('Accès à la Régie', 'compte');
?>
<h1>Accès à la Régie</h1>
<?php if ($aModifier): ?>
<section class="carte" id="modifier">
  <h2>Modifier <?= h($aModifier['nom'] ?: $aModifier['courriel']) ?></h2>
  <form method="post" class="formulaire">
    <?= champ_csrf() ?><input type="hidden" name="action" value="modifier"><input type="hidden" name="id" value="<?= (int) $aModifier['id'] ?>">
    <div class="grille-2">
      <label>Nom <input name="nom" maxlength="120" value="<?= h($aModifier['nom']) ?>" autofocus></label>
      <label>Courriel <input type="email" name="courriel" maxlength="190" required value="<?= h($aModifier['courriel']) ?>"></label>
    </div>
    <p class="aide">Le courriel sert à se connecter à la Régie : si vous le changez, la personne devra utiliser la nouvelle adresse (son mot de passe ne change pas).</p>
    <div class="actions"><button class="bouton">Enregistrer</button> <a href="compte.php">Annuler</a></div>
  </form>
</section>
<?php endif; ?>
<section class="carte">
  <h2>Personnes ayant accès</h2>
  <table class="tableau">
    <thead><tr><th>Personne</th><th>État</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($admins as $a): ?>
      <tr>
        <td><?= h($a['nom'] ? $a['nom'] . ' · ' . $a['courriel'] : $a['courriel']) ?><?= (int) $a['id'] === $moi['id'] ? ' <span class="pastille">vous</span>' : '' ?></td>
        <td><?= $a['actif'] ? 'Accès actif' : 'Invitation en attente' ?></td>
        <td class="actions-ligne">
          <a href="compte.php?modifier=<?= (int) $a['id'] ?>#modifier">Modifier</a>
          <?php if (!$a['actif']): ?>
            <form method="post"><?= champ_csrf() ?><input type="hidden" name="action" value="renvoyer"><input type="hidden" name="courriel" value="<?= h($a['courriel']) ?>"><button class="bouton-lien">Renvoyer l’invitation</button></form>
          <?php endif; ?>
          <?php if ((int) $a['id'] !== $moi['id']): ?>
            <form method="post" data-confirmer="Retirer l’accès de <?= h($a['courriel']) ?> ?"><?= champ_csrf() ?><input type="hidden" name="action" value="retirer"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="bouton-lien danger">Retirer</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<div class="grille-2">
  <section class="carte">
    <h2>Inviter une personne</h2>
    <form method="post" class="formulaire">
      <?= champ_csrf() ?><input type="hidden" name="action" value="inviter">
      <label>Nom <input name="nom" maxlength="120"></label>
      <label>Courriel <input type="email" name="courriel" required></label>
      <p class="aide">La personne reçoit un lien valable 48 heures pour choisir son mot de passe.</p>
      <div class="actions"><button class="bouton">Envoyer l’invitation</button></div>
    </form>
  </section>
  <section class="carte">
    <h2>Mon mot de passe</h2>
    <form method="post" class="formulaire">
      <?= champ_csrf() ?><input type="hidden" name="action" value="mot_de_passe">
      <label>Mot de passe actuel <input type="password" name="actuel" required autocomplete="current-password"></label>
      <label>Nouveau (10 caractères ou plus) <input type="password" name="nouveau" required minlength="10" autocomplete="new-password"></label>
      <div class="actions"><button class="bouton">Modifier</button></div>
    </form>
  </section>
</div>
<script src="admin.js"></script>
<?php pied();
