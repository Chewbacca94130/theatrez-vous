<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();
$pdo = db();

$filtre = (int) ($_GET['production'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = post('action');
    $production = (int) ($_POST['production_id'] ?? 0) ?: null;
    try {
        if ($action === 'ajouter') {
            $genre = in_array(post('genre'), ['photo', 'affiche', 'document'], true) ? post('genre') : 'photo';
            $ajoutes = 0;
            // Plusieurs fichiers d'un coup : on les traite un par un.
            $fichiers = $_FILES['fichiers'] ?? null;
            if ($fichiers && is_array($fichiers['name'])) {
                foreach (array_keys($fichiers['name']) as $i) {
                    if ($fichiers['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                    $_FILES['un'] = ['name' => $fichiers['name'][$i], 'type' => $fichiers['type'][$i], 'tmp_name' => $fichiers['tmp_name'][$i], 'error' => $fichiers['error'][$i], 'size' => $fichiers['size'][$i]];
                    $nom = televerser('un', $genre === 'document');
                    $pdo->prepare('INSERT INTO medias (production_id, genre, fichier, legende, credit, autorisation, position) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$production, $genre, $nom, post('legende', 255), post('credit', 120), isset($_POST['autorisation']) ? 1 : 0, 0]);
                    $ajoutes++;
                }
            }
            if (!$ajoutes) throw new RuntimeException('Choisissez au moins un fichier.');
            flash($ajoutes . ' fichier' . ($ajoutes > 1 ? 's ajoutés' : ' ajouté') . ' à la galerie.');
        } elseif ($action === 'video') {
            $lien = post('lien', 255);
            if (!video_integree($lien)) throw new RuntimeException('Collez un lien YouTube ou Vimeo.');
            $pdo->prepare('INSERT INTO medias (production_id, genre, lien, legende, credit, autorisation) VALUES (?, \'video\', ?, ?, ?, 1)')
                ->execute([$production, $lien, post('legende', 255), post('credit', 120)]);
            flash('Vidéo ajoutée à la galerie.');
        } elseif ($action === 'modifier') {
            $pdo->prepare('UPDATE medias SET legende = ?, credit = ?, production_id = ?, visible = ?, autorisation = ? WHERE id = ?')
                ->execute([post('legende', 255), post('credit', 120), $production, isset($_POST['visible']) ? 1 : 0, isset($_POST['autorisation']) ? 1 : 0, (int) $_POST['id']]);
            flash('Média enregistré.');
        } elseif ($action === 'supprimer') {
            $st = $pdo->prepare('SELECT fichier FROM medias WHERE id = ?');
            $st->execute([(int) $_POST['id']]);
            supprimer_fichier((string) $st->fetchColumn());
            $pdo->prepare('DELETE FROM medias WHERE id = ?')->execute([(int) $_POST['id']]);
            flash('Média supprimé.');
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    rediriger('medias.php' . ($filtre ? '?production=' . $filtre : ''));
}

$productions = $pdo->query('SELECT id, titre FROM productions ORDER BY cree_le DESC')->fetchAll();
$sql = 'SELECT m.*, p.titre FROM medias m LEFT JOIN productions p ON p.id = m.production_id';
$args = [];
if ($filtre) {
    $sql .= ' WHERE m.production_id = ?';
    $args[] = $filtre;
}
$st = $pdo->prepare($sql . ' ORDER BY m.cree_le DESC');
$st->execute($args);
$medias = $st->fetchAll();

$choixProduction = function (?int $choisi) use ($productions): string {
    $s = '<select name="production_id"><option value="">Aucune (la troupe en général)</option>';
    foreach ($productions as $p) $s .= '<option value="' . (int) $p['id'] . '"' . ((int) $p['id'] === $choisi ? ' selected' : '') . '>' . h($p['titre']) . '</option>';
    return $s . '</select>';
};

entete('Galerie', 'medias');
?>
<h1>Photos, vidéos et affiches</h1>
<div class="grille-2">
  <form method="post" enctype="multipart/form-data" class="carte formulaire">
    <h2>Ajouter des photos</h2>
    <?= champ_csrf() ?><input type="hidden" name="action" value="ajouter">
    <label>Fichiers <small>plusieurs à la fois ; réduits automatiquement</small><input type="file" name="fichiers[]" multiple accept="image/*,application/pdf" required></label>
    <label>Type
      <select name="genre"><option value="photo">Photos</option><option value="affiche">Affiche</option><option value="document">Document PDF (programme, dossier de presse)</option></select>
    </label>
    <label>Production <?= $choixProduction($filtre ?: null) ?></label>
    <label>Légende <input name="legende" maxlength="255"></label>
    <label>Crédit photo <input name="credit" maxlength="120"></label>
    <label class="case"><input type="checkbox" name="autorisation"> Les personnes reconnaissables ont donné leur accord</label>
    <div class="actions"><button class="bouton">Téléverser</button></div>
  </form>
  <form method="post" class="carte formulaire">
    <h2>Ajouter une vidéo</h2>
    <?= champ_csrf() ?><input type="hidden" name="action" value="video">
    <label>Lien YouTube ou Vimeo <input type="url" name="lien" required></label>
    <label>Production <?= $choixProduction($filtre ?: null) ?></label>
    <label>Légende <input name="legende" maxlength="255" placeholder="Bande-annonce, extrait, entrevue…"></label>
    <label>Crédit <input name="credit" maxlength="120"></label>
    <p class="aide">La vidéo reste hébergée sur YouTube ou Vimeo : c’est gratuit et sans limite d’espace.</p>
    <div class="actions"><button class="bouton">Ajouter la vidéo</button></div>
  </form>
</div>

<section class="carte">
  <div class="titre-page">
    <h2>Dans la galerie <span class="compte"><?= count($medias) ?></span></h2>
    <form method="get" class="en-ligne">
      <select name="production" onchange="this.form.submit()">
        <option value="">Toutes les productions</option>
        <?php foreach ($productions as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $filtre === (int) $p['id'] ? 'selected' : '' ?>><?= h($p['titre']) ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>
  <?php if (!$medias): ?><p class="vide">La galerie est vide pour l’instant.</p><?php endif; ?>
  <div class="mosaique">
    <?php foreach ($medias as $m): ?>
      <form method="post" class="tuile formulaire">
        <?= champ_csrf() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
        <div class="tuile-visuel">
          <?php if ($m['genre'] === 'video'): ?><span class="etiquette">Vidéo</span><a href="<?= h($m['lien']) ?>" target="_blank" rel="noopener"><?= h($m['lien']) ?></a>
          <?php elseif ($m['genre'] === 'document'): ?><span class="etiquette">PDF</span><a href="<?= h(source_fichier($m['fichier'], '../')) ?>" target="_blank" rel="noopener">Ouvrir le document</a>
          <?php else: ?><img src="<?= h(source_fichier($m['fichier'], '../')) ?>" alt="" loading="lazy"><?php endif; ?>
        </div>
        <label>Légende <input name="legende" value="<?= h($m['legende']) ?>" maxlength="255"></label>
        <label>Crédit <input name="credit" value="<?= h($m['credit']) ?>" maxlength="120"></label>
        <label>Production <?= $choixProduction($m['production_id'] !== null ? (int) $m['production_id'] : null) ?></label>
        <label class="case"><input type="checkbox" name="visible" <?= $m['visible'] ? 'checked' : '' ?>> Visible</label>
        <label class="case"><input type="checkbox" name="autorisation" <?= $m['autorisation'] ? 'checked' : '' ?>> Accord des personnes</label>
        <div class="actions">
          <button class="bouton-lien" name="action" value="modifier">Enregistrer</button>
          <button class="bouton-lien danger" name="action" value="supprimer" data-confirmer="Supprimer ce média ?">Supprimer</button>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
</section>
<script src="admin.js"></script>
<?php pied();
