<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
require __DIR__ . '/../includes/abonnes.php';
$admin = exiger_connexion();
$pdo = db();

/** Destinataires actifs d'une infolettre (tous, ou ceux qui ont coché l'intérêt choisi). */
function destinataires(string $interet): array
{
    $sql = "SELECT id, courriel FROM abonnes WHERE statut = 'actif'";
    $args = [];
    if ($interet !== '') {
        $sql .= ' AND FIND_IN_SET(?, interets)';
        $args[] = $interet;
    }
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st->fetchAll();
}

/** Envoie le lot suivant d'une infolettre ; renvoie le nombre restant. */
function envoyer_lot(int $id): int
{
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM infolettres WHERE id = ?');
    $st->execute([$id]);
    $l = $st->fetch();
    $taille = max(1, (int) (config()['taille_lot'] ?? 40));
    $st = $pdo->prepare("SELECT e.abonne_id, e.courriel, a.jeton FROM infolettre_envois e JOIN abonnes a ON a.id = e.abonne_id
                         WHERE e.infolettre_id = ? AND e.statut = 'a_envoyer' AND a.statut = 'actif' LIMIT $taille");
    $st->execute([$id]);
    foreach ($st->fetchAll() as $d) {
        $desabo = lien_desabonnement($d['jeton']);
        $ok = envoyer_courriel($d['courriel'], $l['sujet'],
            $l['texte'] . "\n\n—\nVous recevez ce courriel parce que vous êtes abonné aux nouvelles de Théâtrez-vous.\nSe désabonner : $desabo",
            parametre('courriel'), ['List-Unsubscribe' => "<$desabo>"]);
        $pdo->prepare('UPDATE infolettre_envois SET statut = ?, envoye_le = NOW() WHERE infolettre_id = ? AND abonne_id = ?')
            ->execute([$ok ? 'envoye' : 'echec', $id, $d['abonne_id']]);
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM infolettre_envois e JOIN abonnes a ON a.id = e.abonne_id WHERE e.infolettre_id = ? AND e.statut = 'a_envoyer' AND a.statut = 'actif'");
    $st->execute([$id]);
    $reste = (int) $st->fetchColumn();
    if ($reste === 0) $pdo->prepare("UPDATE infolettres SET statut = 'envoyee', envoyee_le = NOW() WHERE id = ?")->execute([$id]);
    return $reste;
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = post('action');
    $interet = array_key_exists(post('interet'), INTERETS) ? post('interet') : '';
    if ($action === 'enregistrer' || $action === 'test' || $action === 'envoyer') {
        if (post('sujet') === '' || post('texte') === '') {
            flash('Le sujet et le texte sont obligatoires.', 'erreur');
            rediriger('infolettre.php?id=' . $id);
        }
        $prod = (int) ($_POST['production_id'] ?? 0) ?: null;
        if ($id) {
            $pdo->prepare("UPDATE infolettres SET sujet = ?, texte = ?, interet = ?, production_id = ? WHERE id = ? AND statut = 'brouillon'")
                ->execute([post('sujet', 200), post('texte'), $interet, $prod, $id]);
        } else {
            $pdo->prepare('INSERT INTO infolettres (sujet, texte, interet, production_id, admin) VALUES (?, ?, ?, ?, ?)')
                ->execute([post('sujet', 200), post('texte'), $interet, $prod, $admin['courriel']]);
            $id = (int) $pdo->lastInsertId();
        }
        if ($action === 'test') {
            $ok = envoyer_courriel($admin['courriel'], '[Essai] ' . post('sujet'), post('texte') . "\n\n—\n(Essai : le lien de désabonnement apparaîtra ici.)");
            flash($ok ? 'Essai envoyé à ' . $admin['courriel'] . '.' : 'L’essai n’a pas pu partir (' . courriel_erreur() . ').', $ok ? 'ok' : 'erreur');
        } elseif ($action === 'envoyer') {
            $dest = destinataires($interet);
            if (!$dest) {
                flash('Aucun abonné actif ne correspond à ce choix.', 'erreur');
                rediriger('infolettre.php?id=' . $id);
            }
            $ins = $pdo->prepare('INSERT IGNORE INTO infolettre_envois (infolettre_id, abonne_id, courriel) VALUES (?, ?, ?)');
            foreach ($dest as $d) $ins->execute([$id, $d['id'], $d['courriel']]);
            $pdo->prepare("UPDATE infolettres SET statut = 'envoi', nb_destinataires = ?, admin = ? WHERE id = ?")->execute([count($dest), $admin['courriel'], $id]);
            $reste = envoyer_lot($id);
            flash($reste ? "Premier lot envoyé. Il reste $reste courriel(s) : cliquez sur « Envoyer le lot suivant »." : 'Infolettre envoyée à ' . count($dest) . ' abonné(s).');
        } else {
            flash('Brouillon enregistré.');
        }
    } elseif ($action === 'lot') {
        $reste = envoyer_lot($id);
        flash($reste ? "Lot envoyé. Il reste $reste courriel(s)." : 'Envoi terminé.');
    } elseif ($action === 'supprimer') {
        $pdo->prepare("DELETE FROM infolettres WHERE id = ? AND statut = 'brouillon'")->execute([$id]);
        flash('Brouillon supprimé.');
        rediriger('infolettre.php');
    }
    rediriger('infolettre.php?id=' . $id);
}

// Nouveau brouillon : depuis une production (« Préparer une annonce aux abonnés »), le texte est prérempli.
$l = ['sujet' => '', 'texte' => '', 'interet' => '', 'production_id' => null, 'statut' => 'brouillon'];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM infolettres WHERE id = ?');
    $st->execute([$id]);
    $l = $st->fetch() ?: $l;
} elseif ($pid = (int) ($_GET['production'] ?? 0)) {
    $st = $pdo->prepare('SELECT * FROM productions WHERE id = ?');
    $st->execute([$pid]);
    if ($p = $st->fetch()) {
        $reps = representations($pid);
        $lignes = array_map(fn($r) => '• ' . date_longue($r['debut']) . ($r['lieu'] ? ', ' . $r['lieu'] : ''), $reps);
        $l['production_id'] = $pid;
        $l['interet'] = $p['genre'] === 'atelier' ? 'ateliers' : 'pieces';
        $l['sujet'] = ($p['genre'] === 'atelier' ? 'Nouvel atelier : ' : 'Le rideau se lève sur « ') . $p['titre'] . ($p['genre'] === 'atelier' ? '' : ' »');
        $l['texte'] = "Bonjour,\n\n" . ($p['accroche'] ?: $p['titre']) . "\n\n"
            . ($lignes ? "Au programme :\n" . implode("\n", $lignes) . "\n\n" : '')
            . ($p['billetterie'] ? "Billets : {$p['billetterie']}\n" : '')
            . ($p['inscription'] ? "Inscriptions : {$p['inscription']}\n" : '')
            . 'Tous les détails : ' . url_site() . '/production.php?p=' . rawurlencode($p['slug']) . "\n\nAu plaisir de vous voir dans la salle !\nThéâtrez-vous";
    }
}
$verrouille = $l['statut'] !== 'brouillon';
$historique = $pdo->query('SELECT id, sujet, statut, nb_destinataires, envoyee_le, modifie_le FROM infolettres ORDER BY modifie_le DESC LIMIT 30')->fetchAll();
$restant = 0;
if ($id && $l['statut'] === 'envoi') {
    $st = $pdo->prepare("SELECT COUNT(*) FROM infolettre_envois WHERE infolettre_id = ? AND statut = 'a_envoyer'");
    $st->execute([$id]);
    $restant = (int) $st->fetchColumn();
}
$nbActifs = (int) $pdo->query("SELECT COUNT(*) FROM abonnes WHERE statut = 'actif'")->fetchColumn();

entete('Infolettre', 'infolettre');
?>
<div class="titre-page">
  <h1>Infolettre</h1>
  <?php if ($id): ?><a class="bouton bouton-second" href="infolettre.php">Nouvelle infolettre</a><?php endif; ?>
</div>
<div class="grille-principale">
  <form method="post" class="carte formulaire">
    <?= champ_csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="production_id" value="<?= (int) $l['production_id'] ?>">
    <?php if ($verrouille): ?>
      <p class="pastille"><?= $l['statut'] === 'envoi' ? 'Envoi en cours' : 'Envoyée' ?></p>
    <?php endif; ?>
    <label>Destinataires
      <select name="interet" <?= $verrouille ? 'disabled' : '' ?>>
        <option value="">Tous les abonnés actifs (<?= $nbActifs ?>)</option>
        <?php foreach (INTERETS as $k => $lib): ?><option value="<?= $k ?>" <?= $l['interet'] === $k ? 'selected' : '' ?>>Abonnés à « <?= h($lib) ?> » (<?= count(destinataires($k)) ?>)</option><?php endforeach; ?>
      </select>
    </label>
    <label>Sujet <input name="sujet" value="<?= h($l['sujet']) ?>" maxlength="200" required <?= $verrouille ? 'readonly' : '' ?>></label>
    <label>Message <small>texte simple ; le lien de désabonnement est ajouté automatiquement</small><textarea name="texte" rows="14" required <?= $verrouille ? 'readonly' : '' ?>><?= h($l['texte']) ?></textarea></label>
    <div class="actions">
      <?php if (!$verrouille): ?>
        <button class="bouton-second bouton" name="action" value="enregistrer">Enregistrer le brouillon</button>
        <button class="bouton-second bouton" name="action" value="test">M’envoyer un essai</button>
        <button class="bouton" name="action" value="envoyer" data-confirmer="Envoyer cette infolettre maintenant ?">Envoyer</button>
        <?php if ($id): ?><button class="bouton-lien danger" name="action" value="supprimer" data-confirmer="Supprimer ce brouillon ?">Supprimer</button><?php endif; ?>
      <?php elseif ($restant): ?>
        <button class="bouton" name="action" value="lot">Envoyer le lot suivant (<?= $restant ?> restant<?= $restant > 1 ? 's' : '' ?>)</button>
      <?php endif; ?>
    </div>
  </form>
  <section class="carte">
    <h2>Historique</h2>
    <?php if (!$historique): ?><p class="vide">Aucune infolettre pour l’instant.</p><?php endif; ?>
    <ul class="liste-simple">
      <?php foreach ($historique as $h): ?>
        <li><a href="?id=<?= (int) $h['id'] ?>"><?= h($h['sujet'] ?: '(sans sujet)') ?></a><br>
          <small class="discret"><?= $h['statut'] === 'envoyee' ? 'Envoyée le ' . h(date('Y-m-d', strtotime($h['envoyee_le']))) . ' à ' . (int) $h['nb_destinataires'] . ' abonné(s)' : ($h['statut'] === 'envoi' ? 'Envoi en cours' : 'Brouillon') ?></small></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
<script src="admin.js"></script>
<?php pied();
