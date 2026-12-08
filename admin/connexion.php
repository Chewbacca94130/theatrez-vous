<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';

if (admin_connecte()) rediriger('index.php');

$pdo = db();
$premierCompte = (int) $pdo->query("SELECT COUNT(*) FROM admins WHERE mot_de_passe <> ''")->fetchColumn() === 0;
$ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
$erreur = '';
$courriel = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $courriel = mb_strtolower(post('courriel'));
    $mdp = (string) ($_POST['mot_de_passe'] ?? '');

    if ($premierCompte) {
        // Création du tout premier compte : possible seulement tant qu'aucun compte n'existe.
        if (!filter_var($courriel, FILTER_VALIDATE_EMAIL)) {
            $erreur = 'Adresse courriel invalide.';
        } elseif (mb_strlen($mdp) < 10) {
            $erreur = 'Le mot de passe doit contenir au moins 10 caractères.';
        } elseif ($mdp !== (string) ($_POST['confirmation'] ?? '')) {
            $erreur = 'Les deux mots de passe ne correspondent pas.';
        } else {
            $pdo->beginTransaction();
            if ((int) $pdo->query("SELECT COUNT(*) FROM admins WHERE mot_de_passe <> '' FOR UPDATE")->fetchColumn() === 0) {
                $pdo->prepare('INSERT INTO admins (courriel, mot_de_passe) VALUES (?, ?) ON DUPLICATE KEY UPDATE mot_de_passe = VALUES(mot_de_passe)')
                    ->execute([$courriel, password_hash($mdp, PASSWORD_DEFAULT)]);
                $st = $pdo->prepare('SELECT id FROM admins WHERE courriel = ?');
                $st->execute([$courriel]);
                $id = (int) $st->fetchColumn();
                $pdo->commit();
                ouvrir_session_admin($id, $courriel);
                flash('Compte créé. Bienvenue dans la Régie !');
                rediriger('index.php');
            }
            $pdo->rollBack();
            $erreur = 'Un compte existe déjà. Connectez-vous.';
            $premierCompte = false;
        }
    } else {
        $pdo->prepare('DELETE FROM tentatives_connexion WHERE essai_le < NOW() - INTERVAL 1 DAY')->execute();
        $st = $pdo->prepare('SELECT COUNT(*) FROM tentatives_connexion WHERE ip = ? AND essai_le > NOW() - INTERVAL 15 MINUTE');
        $st->execute([$ip]);
        if ((int) $st->fetchColumn() >= 8) {
            $erreur = 'Trop de tentatives. Réessayez dans 15 minutes.';
        } else {
            $st = $pdo->prepare('SELECT id, courriel, mot_de_passe FROM admins WHERE courriel = ?');
            $st->execute([$courriel]);
            $admin = $st->fetch();
            if ($admin && $admin['mot_de_passe'] !== '' && password_verify($mdp, $admin['mot_de_passe'])) {
                if (password_needs_rehash($admin['mot_de_passe'], PASSWORD_DEFAULT)) {
                    $pdo->prepare('UPDATE admins SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($mdp, PASSWORD_DEFAULT), $admin['id']]);
                }
                $pdo->prepare('DELETE FROM tentatives_connexion WHERE ip = ?')->execute([$ip]);
                ouvrir_session_admin((int) $admin['id'], $admin['courriel']);
                rediriger('index.php');
            }
            $pdo->prepare('INSERT INTO tentatives_connexion (ip) VALUES (?)')->execute([$ip]);
            usleep(400000);
            $erreur = 'Courriel ou mot de passe incorrect.';
        }
    }
}

entete($premierCompte ? 'Créer le compte' : 'Connexion');
?>
<section class="carte carte-etroite">
  <h1><?= $premierCompte ? 'Ouvrir la Régie' : 'Connexion' ?></h1>
  <?php if ($premierCompte): ?>
    <p class="aide">Première visite : choisissez le courriel et le mot de passe qui donneront accès à la Régie. D’autres personnes pourront ensuite être invitées.</p>
  <?php endif; ?>
  <?php if ($erreur): ?><div class="flash flash-erreur" role="alert"><?= h($erreur) ?></div><?php endif; ?>
  <form method="post" class="formulaire">
    <?= champ_csrf() ?>
    <label>Courriel
      <input type="email" name="courriel" value="<?= h($courriel) ?>" required autocomplete="username" autofocus>
    </label>
    <label>Mot de passe
      <input type="password" name="mot_de_passe" required autocomplete="<?= $premierCompte ? 'new-password' : 'current-password' ?>" <?= $premierCompte ? 'minlength="10"' : '' ?>>
    </label>
    <?php if ($premierCompte): ?>
      <label>Confirmer le mot de passe
        <input type="password" name="confirmation" required autocomplete="new-password" minlength="10">
      </label>
    <?php endif; ?>
    <div class="actions">
      <button class="bouton"><?= $premierCompte ? 'Créer le compte' : 'Entrer en régie' ?></button>
      <?php if (!$premierCompte): ?><a class="lien" href="oubli.php">Mot de passe oublié ?</a><?php endif; ?>
    </div>
  </form>
</section>
<?php pied();
