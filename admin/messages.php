<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (post('action') === 'supprimer') {
        $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
        flash('Message supprimé.');
    } else {
        $pdo->prepare('UPDATE messages SET lu = 1 - lu WHERE id = ?')->execute([$id]);
    }
    rediriger('messages.php');
}

$messages = $pdo->query('SELECT * FROM messages ORDER BY lu, recu_le DESC LIMIT 200')->fetchAll();
$sujets = ['question' => 'Question', 'troupe' => 'Rejoindre la troupe', 'partenaire' => 'Partenariat'];
entete('Messages reçus', 'messages');
?>
<h1>Messages reçus</h1>
<p class="aide">Les messages du formulaire « Nous joindre ». Ils sont aussi envoyés à l’adresse courriel de la troupe. Répondez directement par courriel.</p>
<?php if (!$messages): ?><section class="carte"><p class="vide">Aucun message pour l’instant.</p></section><?php endif; ?>
<?php foreach ($messages as $m): ?>
  <article class="carte message <?= $m['lu'] ? 'message-lu' : '' ?>">
    <header>
      <strong><?= h($m['nom']) ?></strong> · <a href="mailto:<?= h($m['courriel']) ?>"><?= h($m['courriel']) ?></a>
      <span class="pastille"><?= h($sujets[$m['sujet']] ?? $m['sujet']) ?></span>
      <small class="discret"><?= h(date('Y-m-d H:i', strtotime($m['recu_le']))) ?></small>
    </header>
    <p><?= nl2br(h($m['texte'])) ?></p>
    <div class="actions">
      <form method="post" class="en-ligne"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="bouton-lien" name="action" value="lu"><?= $m['lu'] ? 'Marquer non lu' : 'Marquer lu' ?></button></form>
      <form method="post" class="en-ligne" data-confirmer="Supprimer ce message ?"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="bouton-lien danger" name="action" value="supprimer">Supprimer</button></form>
    </div>
  </article>
<?php endforeach; ?>
<script src="admin.js"></script>
<?php pied();
