<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

$envoye = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $courriel = mb_strtolower(post('courriel'));
    $st = db()->prepare("SELECT id FROM admins WHERE courriel = ? AND mot_de_passe <> ''");
    $st->execute([$courriel]);
    if ($id = $st->fetchColumn()) {
        $lien = lien_reinitialisation((int) $id, 1);
        envoyer_courriel($courriel, 'Régie Théâtrez-vous : nouveau mot de passe',
            "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure, une seule fois) :\n$lien\n\n"
            . "Si vous n’avez rien demandé, ignorez ce courriel : votre mot de passe ne change pas.\n\nThéâtrez-vous");
    }
    // Même réponse que l'adresse existe ou non, pour ne pas révéler qui a un accès.
    $envoye = true;
}

entete('Mot de passe oublié');
?>
<section class="carte carte-etroite">
  <h1>Mot de passe oublié</h1>
  <?php if ($envoye): ?>
    <p>Si cette adresse a accès à la Régie, un courriel vient de partir avec un lien valable 1 heure.</p>
    <p><a class="lien" href="connexion.php">Retour à la connexion</a></p>
  <?php else: ?>
    <form method="post" class="formulaire">
      <?= champ_csrf() ?>
      <label>Courriel
        <input type="email" name="courriel" required autocomplete="username" autofocus>
      </label>
      <div class="actions">
        <button class="bouton">Recevoir un lien</button>
        <a class="lien" href="connexion.php">Annuler</a>
      </div>
    </form>
  <?php endif; ?>
</section>
<?php pied();
