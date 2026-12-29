<?php
declare(strict_types=1);
require __DIR__ . '/includes/gabarit.php';
require_once __DIR__ . '/includes/courriel.php';

$sujets = ['question' => 'Une question', 'troupe' => 'Rejoindre la troupe', 'partenaire' => 'Devenir partenaire'];
$sujet = array_key_exists($_GET['sujet'] ?? '', $sujets) ? $_GET['sujet'] : 'question';
$erreur = '';
$envoye = false;
$v = ['nom' => '', 'courriel' => '', 'texte' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = ['nom' => trim((string) ($_POST['nom'] ?? '')), 'courriel' => trim((string) ($_POST['courriel'] ?? '')), 'texte' => trim((string) ($_POST['texte'] ?? ''))];
    $sujet = array_key_exists($_POST['sujet'] ?? '', $sujets) ? $_POST['sujet'] : 'question';
    $ip = 'contact:' . substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 37);
    $st = db()->prepare('SELECT COUNT(*) FROM tentatives_connexion WHERE ip = ? AND essai_le > NOW() - INTERVAL 1 HOUR');
    $st->execute([$ip]);
    if (($_POST['site_web'] ?? '') !== '') {
        $envoye = true; // robot : on fait comme si
    } elseif ((int) $st->fetchColumn() >= 5) {
        $erreur = 'Trop de messages envoyés. Réessayez dans une heure ou écrivez-nous directement.';
    } elseif ($v['nom'] === '' || !filter_var($v['courriel'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['texte']) < 5) {
        $erreur = 'Indiquez votre nom, un courriel valide et votre message.';
    } else {
        db()->prepare('INSERT INTO tentatives_connexion (ip) VALUES (?)')->execute([$ip]);
        db()->prepare('INSERT INTO messages (nom, courriel, sujet, texte) VALUES (?, ?, ?, ?)')
            ->execute([mb_substr($v['nom'], 0, 120), mb_substr($v['courriel'], 0, 190), $sujet, mb_substr($v['texte'], 0, 5000)]);
        $dest = (string) (config()['courriel_troupe'] ?? parametre('courriel'));
        if (filter_var($dest, FILTER_VALIDATE_EMAIL)) {
            envoyer_courriel($dest, 'Site web · ' . $sujets[$sujet] . ' · ' . $v['nom'],
                "Message reçu par le site :\n\nDe : {$v['nom']} <{$v['courriel']}>\nSujet : {$sujets[$sujet]}\n\n{$v['texte']}\n\n(Répondez directement à ce courriel.)", $v['courriel']);
        }
        $envoye = true;
    }
}

entete_site('Nous joindre', 'contact');
?>
<?php ouverture_page('Nous joindre', 'Une question sur un spectacle, une envie de monter sur scène ou de soutenir la troupe ? Écrivez-nous.'); ?>
<section class="bande bande-ivoire">
  <div class="contact">
    <div>
      <h2>Nos coordonnées</h2>
      <?php if ($c = parametre('courriel')): ?><p><strong>Courriel</strong><br><a href="mailto:<?= h($c) ?>"><?= h($c) ?></a></p><?php endif; ?>
      <?php if ($t = parametre('telephone')): ?><p><strong>Téléphone</strong><br><a href="tel:<?= h(preg_replace('/\D/', '', $t)) ?>"><?= h($t) ?></a></p><?php endif; ?>
      <?php foreach (db()->query('SELECT * FROM lieux ORDER BY id') as $l): ?>
        <p><strong><?= h($l['nom']) ?></strong><br><?= h($l['adresse']) ?><?php if ($l['carte']): ?><br><a href="<?= h($l['carte']) ?>" rel="noopener">Voir sur la carte</a><?php endif; ?></p>
      <?php endforeach; ?>
    </div>
    <div class="carte-formulaire">
      <?php if ($envoye): ?>
        <h2>Merci, votre message est bien arrivé !</h2>
        <p>Nous vous répondons dès que possible, entre deux répétitions.</p>
      <?php else: ?>
        <?php if ($erreur): ?><p class="erreur" role="alert"><?= h($erreur) ?></p><?php endif; ?>
        <form method="post" class="formulaire">
          <label>Sujet
            <select name="sujet"><?php foreach ($sujets as $k => $l): ?><option value="<?= $k ?>" <?= $sujet === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
          </label>
          <label>Votre nom <input name="nom" value="<?= h($v['nom']) ?>" required maxlength="120" autocomplete="name"></label>
          <label>Votre courriel <input type="email" name="courriel" value="<?= h($v['courriel']) ?>" required autocomplete="email"></label>
          <label>Message <textarea name="texte" rows="6" required><?= h($v['texte']) ?></textarea></label>
          <div class="pot-de-miel" aria-hidden="true"><label>Site web <input name="site_web" tabindex="-1" autocomplete="off"></label></div>
          <button class="bouton">Envoyer</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php pied_site();
