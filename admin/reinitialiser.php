<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

// Choix d'un mot de passe : lien « mot de passe oublié » ou invitation.
$jeton = (string) ($_GET['jeton'] ?? $_POST['jeton'] ?? '');
$pdo = db();
$st = $pdo->prepare('SELECT r.id, r.admin_id, a.courriel FROM reinitialisations r JOIN admins a ON a.id = r.admin_id
                     WHERE r.empreinte = ? AND r.utilise_le IS NULL AND r.expire_le > NOW()');
$st->execute([hash('sha256', $jeton)]);
$lien = $jeton !== '' ? $st->fetch() : false;
$erreur = '';

if ($lien && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $mdp = (string) ($_POST['mot_de_passe'] ?? '');
    if (mb_strlen($mdp) < 10) {
        $erreur = 'Le mot de passe doit contenir au moins 10 caractères.';
    } elseif ($mdp !== (string) ($_POST['confirmation'] ?? '')) {
        $erreur = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $pdo->prepare('UPDATE admins SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($mdp, PASSWORD_DEFAULT), $lien['admin_id']]);
        $pdo->prepare('UPDATE reinitialisations SET utilise_le = NOW() WHERE admin_id = ? AND utilise_le IS NULL')->execute([$lien['admin_id']]);
        envoyer_courriel($lien['courriel'], 'Régie Théâtrez-vous : mot de passe modifié',
            "Bonjour,\n\nLe mot de passe de votre accès à la Régie vient d’être choisi ou modifié.\n"
            . "Si ce n’est pas vous, prévenez la direction de la troupe.\n\nThéâtrez-vous");
        ouvrir_session_admin((int) $lien['admin_id'], $lien['courriel']);
        flash('Mot de passe enregistré. Bienvenue dans la Régie !');
        rediriger('index.php');
    }
}

entete('Choisir un mot de passe');
?>
<section class="carte carte-etroite">
  <h1>Choisir un mot de passe</h1>
  <?php if (!$lien): ?>
    <p>Ce lien n’est plus valable (déjà utilisé ou expiré).</p>
    <p><a class="lien" href="oubli.php">Demander un nouveau lien</a></p>
  <?php else: ?>
    <p class="aide">Compte : <?= h($lien['courriel']) ?></p>
    <?php if ($erreur): ?><div class="flash flash-erreur" role="alert"><?= h($erreur) ?></div><?php endif; ?>
    <form method="post" class="formulaire">
      <?= champ_csrf() ?>
      <input type="hidden" name="jeton" value="<?= h($jeton) ?>">
      <label>Nouveau mot de passe (10 caractères ou plus)
        <input type="password" name="mot_de_passe" required minlength="10" autocomplete="new-password" autofocus>
      </label>
      <label>Confirmer
        <input type="password" name="confirmation" required minlength="10" autocomplete="new-password">
      </label>
      <div class="actions"><button class="bouton">Enregistrer</button></div>
    </form>
  <?php endif; ?>
</section>
<?php pied();
