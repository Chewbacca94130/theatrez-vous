<?php
declare(strict_types=1);
require __DIR__ . '/includes/gabarit.php';

$tous = medias();
$productions = [];
foreach ($tous as $m) if ($m['production_id']) $productions[$m['slug']] = $m['production'];
$filtre = array_key_exists($_GET['p'] ?? '', $productions) ? $_GET['p'] : '';
$medias = $filtre ? array_values(array_filter($tous, fn($m) => $m['slug'] === $filtre)) : $tous;

entete_site('La galerie', 'galerie', 'Photos, vidéos et affiches des spectacles et ateliers de la troupe.');
?>
<section class="bande bande-verte page-galerie">
  <div class="bande-entete">
    <h1>La galerie</h1>
    <?php if ($productions): ?>
      <nav class="onglets onglets-clairs" aria-label="Filtrer par production">
        <a href="galerie.php" <?= $filtre === '' ? 'aria-current="page"' : '' ?>>Tout</a>
        <?php foreach ($productions as $slug => $titre): ?>
          <a href="?p=<?= h(rawurlencode($slug)) ?>" <?= $filtre === $slug ? 'aria-current="page"' : '' ?>><?= h($titre) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
  </div>
  <?php if (!$medias): ?>
    <p class="vide">Les premières photos arrivent bientôt.</p>
  <?php endif; ?>
  <div class="mosaique mosaique-grande">
    <?php foreach ($medias as $m): ?>
      <?php if ($m['genre'] === 'video' && ($src = video_integree($m['lien']))): ?>
        <figure class="tuile tuile-video" id="media-<?= (int) $m['id'] ?>"><iframe src="<?= h($src) ?>" title="<?= h($m['legende'] ?: 'Vidéo') ?>" loading="lazy" allowfullscreen></iframe><figcaption><?= h($m['legende']) ?><?= $m['production'] ? ' · ' . h($m['production']) : '' ?></figcaption></figure>
      <?php elseif ($m['genre'] === 'document'): ?>
        <figure class="tuile tuile-doc" id="media-<?= (int) $m['id'] ?>"><a href="<?= h(source_fichier($m['fichier'])) ?>"><?= h($m['legende'] ?: 'Document') ?> (PDF)</a></figure>
      <?php else: ?>
        <figure class="tuile" id="media-<?= (int) $m['id'] ?>">
          <a href="<?= h(source_fichier($m['fichier'])) ?>" data-agrandir><img src="<?= h(source_fichier($m['fichier'])) ?>" alt="<?= h($m['legende']) ?>" loading="lazy"></a>
          <?php if ($m['legende'] || $m['credit'] || $m['production']): ?><figcaption><?= h(implode(' · ', array_filter([$m['legende'], $m['production'], $m['credit'] ? 'Photo : ' . $m['credit'] : '']))) ?></figcaption><?php endif; ?>
        </figure>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>
<dialog class="visionneuse" aria-label="Photo agrandie"><button class="fermer" type="button" aria-label="Fermer">×</button><img alt=""></dialog>
<?php pied_site();
