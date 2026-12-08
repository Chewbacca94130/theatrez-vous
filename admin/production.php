<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();
$pdo = db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$p = null;
if ($id) {
    $st = $pdo->prepare('SELECT * FROM productions WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch() ?: null;
    if (!$p) rediriger('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = post('action');
    try {
        if ($action === 'enregistrer') {
            $titre = post('titre', 160);
            if ($titre === '') throw new RuntimeException('Le titre est obligatoire.');
            $genre = array_key_exists(post('genre'), GENRES) ? post('genre') : 'piece';
            $statut = in_array(post('statut'), ['auto', 'a_venir', 'en_cours', 'repertoire'], true) ? post('statut') : 'auto';
            $champs = [
                'genre' => $genre, 'titre' => $titre, 'accroche' => post('accroche', 255), 'auteur' => post('auteur', 160),
                'mise_en_scene' => post('mise_en_scene', 160), 'description' => post('description'), 'infos' => post('infos'),
                'video' => post('video', 255), 'billetterie' => post('billetterie', 255), 'inscription' => post('inscription', 255),
                'statut' => $statut, 'vedette' => isset($_POST['vedette']) ? 1 : 0, 'visible' => isset($_POST['visible']) ? 1 : 0,
            ];
            $affiche = televerser('affiche');
            if ($affiche !== '') {
                if ($p) supprimer_fichier($p['affiche']);
                $champs['affiche'] = $affiche;
            } elseif ($p && isset($_POST['retirer_affiche'])) {
                supprimer_fichier($p['affiche']);
                $champs['affiche'] = '';
            }
            if ($champs['vedette']) $pdo->exec('UPDATE productions SET vedette = 0');
            if ($p) {
                $sets = implode(', ', array_map(fn($k) => "$k = ?", array_keys($champs)));
                $pdo->prepare("UPDATE productions SET $sets WHERE id = ?")->execute([...array_values($champs), $id]);
            } else {
                // Adresse de la fiche : tirée du titre, rendue unique.
                $base = slugifier($titre);
                $slug = $base;
                for ($n = 2; ; $n++) {
                    $st = $pdo->prepare('SELECT 1 FROM productions WHERE slug = ?');
                    $st->execute([$slug]);
                    if (!$st->fetch()) break;
                    $slug = "$base-$n";
                }
                $champs['slug'] = $slug;
                $cols = implode(', ', array_keys($champs));
                $pdo->prepare("INSERT INTO productions ($cols) VALUES (" . rtrim(str_repeat('?, ', count($champs)), ', ') . ')')->execute(array_values($champs));
                $id = (int) $pdo->lastInsertId();
            }
            flash('Enregistré.' . ($champs['visible'] ? ' Visible sur le site.' : ' En brouillon : cochez « Publier » pour l’afficher.'));
        } elseif ($action === 'ajouter_representation' && $p) {
            $debut = post_date_heure('debut');
            if (!$debut) throw new RuntimeException('Choisissez la date et l’heure.');
            $lieu = (int) ($_POST['lieu_id'] ?? 0) ?: null;
            $pdo->prepare('INSERT INTO representations (production_id, debut, fin, lieu_id, note) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $debut, post_date_heure('fin'), $lieu, post('note', 160)]);
            flash('Date ajoutée.');
        } elseif ($action === 'complet' && $p) {
            $pdo->prepare('UPDATE representations SET complet = 1 - complet WHERE id = ? AND production_id = ?')->execute([(int) $_POST['representation_id'], $id]);
            flash('Représentation mise à jour.');
        } elseif ($action === 'retirer_representation' && $p) {
            $pdo->prepare('DELETE FROM representations WHERE id = ? AND production_id = ?')->execute([(int) $_POST['representation_id'], $id]);
            flash('Date retirée.');
        } elseif ($action === 'ajouter_role' && $p) {
            $membre = (int) ($_POST['membre_id'] ?? 0) ?: null;
            if (!$membre && post('nom') === '') throw new RuntimeException('Choisissez un membre ou écrivez un nom.');
            $pdo->prepare('INSERT INTO distribution (production_id, membre_id, nom, role, position) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $membre, $membre ? '' : post('nom', 120), post('role', 160), time()]);
            flash('Ajouté à la distribution.');
        } elseif ($action === 'retirer_role' && $p) {
            $pdo->prepare('DELETE FROM distribution WHERE id = ? AND production_id = ?')->execute([(int) $_POST['role_id'], $id]);
            flash('Retiré de la distribution.');
        } elseif ($action === 'supprimer' && $p) {
            supprimer_fichier($p['affiche']);
            $pdo->prepare('DELETE FROM productions WHERE id = ?')->execute([$id]);
            flash('« ' . $p['titre'] . ' » a été supprimée.');
            rediriger('index.php');
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    rediriger('production.php?id=' . $id . (str_contains($action, 'representation') || $action === 'complet' ? '#dates' : (str_contains($action, 'role') ? '#distribution' : '')));
}

$v = $p ?? ['titre' => '', 'genre' => 'piece', 'accroche' => '', 'auteur' => '', 'mise_en_scene' => '', 'description' => '', 'infos' => '',
            'affiche' => '', 'video' => '', 'billetterie' => '', 'inscription' => '', 'statut' => 'auto', 'vedette' => 0, 'visible' => 0];
$lieux = $pdo->query('SELECT id, nom FROM lieux ORDER BY nom')->fetchAll();
$membres = $pdo->query('SELECT id, nom FROM membres ORDER BY nom')->fetchAll();
$reps = $p ? representations($id) : [];
$roles = [];
if ($p) {
    $st = $pdo->prepare('SELECT d.id, d.role, COALESCE(NULLIF(d.nom, \'\'), m.nom) AS nom FROM distribution d LEFT JOIN membres m ON m.id = d.membre_id WHERE d.production_id = ? ORDER BY d.position, d.id');
    $st->execute([$id]);
    $roles = $st->fetchAll();
}

entete($p ? $p['titre'] : 'Nouvelle production', 'productions');
?>
<div class="titre-page">
  <h1><?= $p ? h($p['titre']) : 'Nouvelle pièce ou atelier' ?></h1>
  <?php if ($p && $p['visible']): ?><a class="lien" href="../production.php?p=<?= h(rawurlencode($p['slug'])) ?>" target="_blank" rel="noopener">Voir la fiche ↗</a><?php endif; ?>
</div>

<form method="post" enctype="multipart/form-data" class="carte formulaire">
  <?= champ_csrf() ?>
  <input type="hidden" name="action" value="enregistrer">
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <div class="grille-2">
    <label>Titre <input name="titre" value="<?= h($v['titre']) ?>" required maxlength="160"></label>
    <label>Genre
      <select name="genre"><?php foreach (GENRES as $k => $l): ?><option value="<?= $k ?>" <?= $v['genre'] === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
    </label>
  </div>
  <label>Accroche <small>une phrase pour l’affiche et les cartes</small><input name="accroche" value="<?= h($v['accroche']) ?>" maxlength="255"></label>
  <div class="grille-2">
    <label>Auteur ou autrice <input name="auteur" value="<?= h($v['auteur']) ?>" maxlength="160"></label>
    <label>Mise en scène ou animation <input name="mise_en_scene" value="<?= h($v['mise_en_scene']) ?>" maxlength="160"></label>
  </div>
  <label>Description <small>laissez une ligne vide entre deux paragraphes</small><textarea name="description" rows="7"><?= h($v['description']) ?></textarea></label>
  <label>Infos pratiques <small>une information par ligne : horaire, tarif, public, durée…</small><textarea name="infos" rows="4"><?= h($v['infos']) ?></textarea></label>
  <div class="grille-2">
    <label>Lien de billetterie <small>Zeffy ou autre</small><input type="url" name="billetterie" value="<?= h($v['billetterie']) ?>" placeholder="https://www.zeffy.com/…"></label>
    <label>Inscription <small>courriel ou lien, pour un atelier</small><input name="inscription" value="<?= h($v['inscription']) ?>"></label>
  </div>
  <label>Bande-annonce <small>lien YouTube ou Vimeo</small><input type="url" name="video" value="<?= h($v['video']) ?>"></label>
  <div class="grille-2">
    <div>
      <label>Affiche <small>JPG, PNG ou WebP</small><input type="file" name="affiche" accept="image/*"></label>
      <?php if ($v['affiche']): ?>
        <div class="apercu"><img src="<?= h(source_fichier($v['affiche'], '../')) ?>" alt="Affiche actuelle"><label class="case"><input type="checkbox" name="retirer_affiche"> Retirer l’affiche</label></div>
      <?php endif; ?>
    </div>
    <div>
      <label>Statut
        <select name="statut">
          <option value="auto" <?= $v['statut'] === 'auto' ? 'selected' : '' ?>>Automatique, d’après les dates</option>
          <?php foreach (STATUTS as $k => $l): ?><option value="<?= $k ?>" <?= $v['statut'] === $k ? 'selected' : '' ?>>Toujours « <?= h($l) ?> »</option><?php endforeach; ?>
        </select>
      </label>
      <label class="case"><input type="checkbox" name="vedette" <?= $v['vedette'] ? 'checked' : '' ?>> Sous le projecteur sur l’accueil</label>
      <label class="case"><input type="checkbox" name="visible" <?= $v['visible'] ? 'checked' : '' ?>> Publier sur le site</label>
    </div>
  </div>
  <div class="actions">
    <button class="bouton">Enregistrer</button>
    <a class="lien" href="index.php">Retour à la liste</a>
  </div>
</form>

<?php if ($p): ?>
<section class="carte" id="dates">
  <h2>Dates et lieux</h2>
  <?php if ($reps): ?>
    <table class="tableau">
      <thead><tr><th>Date</th><th>Lieu</th><th>Note</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($reps as $r): ?>
        <tr>
          <td><?= h(date_longue($r['debut'])) ?><?= $r['fin'] ? ' à ' . h(heure($r['fin'])) : '' ?><?= $r['complet'] ? ' <span class="pastille pastille-alerte">complet</span>' : '' ?></td>
          <td><?= h($r['lieu'] ?? '') ?></td>
          <td><?= h($r['note']) ?></td>
          <td class="actions-ligne">
            <form method="post"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="complet"><input type="hidden" name="representation_id" value="<?= (int) $r['id'] ?>"><button class="bouton-lien"><?= $r['complet'] ? 'Rouvrir' : 'Marquer complet' ?></button></form>
            <form method="post" data-confirmer="Retirer cette date ?"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="retirer_representation"><input type="hidden" name="representation_id" value="<?= (int) $r['id'] ?>"><button class="bouton-lien danger">Retirer</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="vide">Aucune date pour l’instant : la production s’affiche « Dates à venir ».</p>
  <?php endif; ?>
  <form method="post" class="formulaire ligne-ajout">
    <?= champ_csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="ajouter_representation">
    <label>Début <input type="datetime-local" name="debut" required></label>
    <label>Fin <small>facultatif</small><input type="datetime-local" name="fin"></label>
    <label>Lieu
      <select name="lieu_id"><option value="">À préciser</option><?php foreach ($lieux as $l): ?><option value="<?= (int) $l['id'] ?>"><?= h($l['nom']) ?></option><?php endforeach; ?></select>
    </label>
    <label>Note <input name="note" maxlength="160" placeholder="Supplémentaire, matinée…"></label>
    <button class="bouton">Ajouter la date</button>
  </form>
</section>

<section class="carte" id="distribution">
  <h2>Distribution et équipe</h2>
  <?php if ($roles): ?>
    <ul class="liste-simple">
      <?php foreach ($roles as $r): ?>
        <li><strong><?= h($r['nom']) ?></strong><?= $r['role'] ? ' · ' . h($r['role']) : '' ?>
          <form method="post" class="en-ligne"><?= champ_csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="retirer_role"><input type="hidden" name="role_id" value="<?= (int) $r['id'] ?>"><button class="bouton-lien danger">Retirer</button></form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <form method="post" class="formulaire ligne-ajout">
    <?= champ_csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="ajouter_role">
    <label>Membre
      <select name="membre_id"><option value="">Invité (nom ci-contre)</option><?php foreach ($membres as $m): ?><option value="<?= (int) $m['id'] ?>"><?= h($m['nom']) ?></option><?php endforeach; ?></select>
    </label>
    <label>ou nom <input name="nom" maxlength="120"></label>
    <label>Rôle <input name="role" maxlength="160" placeholder="Rôle joué, décors, éclairages…"></label>
    <button class="bouton">Ajouter</button>
  </form>
</section>

<section class="carte">
  <h2>Faire savoir</h2>
  <p>Prévenez les abonnés de cette production : un brouillon d’infolettre est préparé avec le titre, les dates et le lien de la fiche.</p>
  <div class="actions">
    <a class="bouton bouton-second" href="infolettre.php?production=<?= $id ?>">Préparer une annonce aux abonnés</a>
    <a class="bouton bouton-second" href="medias.php?production=<?= $id ?>">Ajouter des photos ou vidéos</a>
  </div>
</section>

<form method="post" class="zone-danger" data-confirmer="Supprimer définitivement « <?= h($p['titre']) ?> », ses dates et sa distribution ? Les photos restent dans la galerie.">
  <?= champ_csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="supprimer">
  <button class="bouton-lien danger">Supprimer cette production</button>
</form>
<?php endif; ?>
<script src="admin.js"></script>
<?php pied();
