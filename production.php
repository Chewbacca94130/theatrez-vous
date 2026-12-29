<?php
declare(strict_types=1);
require __DIR__ . '/includes/gabarit.php';

$p = production_par_slug((string) ($_GET['p'] ?? ''));
if (!$p) {
    http_response_code(404);
    entete_site('Page introuvable', 'affiche');
    echo '<section class="bande bande-ivoire"><h1>Cette page a quitté la scène</h1><p><a href="affiche.php">Voir la programmation</a></p></section>';
    pied_site();
    exit;
}
$reps = $p['representations'];
$distribution = distribution((int) $p['id']);
$medias = medias((int) $p['id']);
$infos = array_filter(array_map('trim', explode("\n", (string) $p['infos'])));
$bande = $p['video'] ? video_integree($p['video']) : null;
$aujourdhui = strtotime('today');
$inscription = $p['inscription'];
$lienInscription = filter_var($inscription, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $inscription . '?subject=' . rawurlencode('Inscription : ' . $p['titre']) : $inscription;

entete_site($p['titre'], 'affiche', $p['accroche'] ?: mb_substr(strip_tags((string) $p['description']), 0, 160));
?>
<article class="fiche">
  <header class="fiche-entete">
    <div class="fiche-affiche">
      <?php if ($p['affiche']): ?><img src="<?= h(source_fichier($p['affiche'])) ?>" alt="Affiche de <?= h($p['titre']) ?>">
      <?php else: ?><span class="affiche-titre"><?= h($p['titre']) ?></span><?php endif; ?>
    </div>
    <div class="fiche-titre">
      <span class="badge badge-<?= h($p['statut_calcule']) ?>"><?= h(GENRES[$p['genre']] . ' · ' . STATUTS[$p['statut_calcule']]) ?></span>
      <h1><?= h($p['titre']) ?></h1>
      <?php if ($p['accroche']): ?><p class="accroche"><?= h($p['accroche']) ?></p><?php endif; ?>
      <dl class="credits">
        <?php if ($p['auteur']): ?><dt>Texte</dt><dd><?= h($p['auteur']) ?></dd><?php endif; ?>
        <?php if ($p['mise_en_scene']): ?><dt><?= $p['genre'] === 'atelier' ? 'Animation' : 'Mise en scène' ?></dt><dd><?= h($p['mise_en_scene']) ?></dd><?php endif; ?>
      </dl>
      <?php if ($infos): ?><ul class="infos"><?php foreach ($infos as $i): ?><li><?= h($i) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <div class="boutons">
        <?php if ($p['billetterie'] && $p['statut_calcule'] !== 'repertoire'): ?><a class="bouton" href="<?= h($p['billetterie']) ?>" rel="noopener">Réserver mes billets</a><?php endif; ?>
        <?php if ($inscription && $p['statut_calcule'] !== 'repertoire'): ?><a class="bouton" href="<?= h($lienInscription) ?>">Je m’inscris</a><?php endif; ?>
        <?php if ($inscription && filter_var($inscription, FILTER_VALIDATE_EMAIL) && $p['statut_calcule'] !== 'repertoire'): ?><span class="petit">ou écrivez à <?= h($inscription) ?></span><?php endif; ?>
      </div>
    </div>
  </header>

  <div class="fiche-corps">
    <div class="fiche-texte">
      <?= texte_paragraphes($p['description']) ?>
      <?php if ($bande): ?><div class="video"><iframe src="<?= h($bande) ?>" title="Bande-annonce de <?= h($p['titre']) ?>" loading="lazy" allowfullscreen></iframe></div><?php endif; ?>
    </div>
    <aside class="fiche-aside">
      <h2>Dates</h2>
      <?php if (!$reps): ?><p>Dates à venir.</p><?php endif; ?>
      <ul class="dates">
        <?php foreach ($reps as $r): $passe = strtotime($r['fin'] ?: $r['debut']) < $aujourdhui; ?>
          <li class="<?= $passe ? 'passee' : '' ?>">
            <strong><?= h(ucfirst(date_longue($r['debut']))) ?></strong><?= $r['fin'] ? ' à ' . h(heure($r['fin'])) : '' ?>
            <?php if ($r['note']): ?><span class="note"><?= h($r['note']) ?></span><?php endif; ?>
            <?php if ($r['complet']): ?><span class="note note-complet">Complet</span><?php endif; ?>
            <?php if ($r['lieu']): ?><br><span><?= h($r['lieu']) ?><?= $r['adresse'] ? ', ' . h($r['adresse']) : '' ?></span><?php if ($r['carte']): ?> · <a href="<?= h($r['carte']) ?>" rel="noopener">carte</a><?php endif; ?><?php endif; ?>
            <?php if (!$passe): ?><br><a class="petit" href="calendrier.php?r=<?= (int) $r['id'] ?>">Ajouter à mon agenda</a><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($distribution): ?>
        <h2>Distribution</h2>
        <ul class="distribution"><?php foreach ($distribution as $d): ?><li><strong><?= h($d['nom']) ?></strong><?= $d['role'] ? '<br><span>' . h($d['role']) . '</span>' : '' ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </aside>
  </div>

  <?php if ($medias): ?>
    <section class="bande bande-verte">
      <h2>Photos et vidéos</h2>
      <div class="mosaique">
        <?php foreach ($medias as $m): ?>
          <?php if ($m['genre'] === 'video' && ($src = video_integree($m['lien']))): ?>
            <figure class="tuile tuile-video"><iframe src="<?= h($src) ?>" title="<?= h($m['legende'] ?: 'Vidéo') ?>" loading="lazy" allowfullscreen></iframe></figure>
          <?php elseif ($m['genre'] === 'document'): ?>
            <figure class="tuile tuile-doc"><a href="<?= h(source_fichier($m['fichier'])) ?>"><?= h($m['legende'] ?: 'Document') ?> (PDF)</a></figure>
          <?php else: ?>
            <figure class="tuile"><a href="<?= h(source_fichier($m['fichier'])) ?>" data-agrandir><img src="<?= h(source_fichier($m['fichier'])) ?>" alt="<?= h($m['legende']) ?>" loading="lazy"></a><?php if ($m['legende'] || $m['credit']): ?><figcaption><?= h($m['legende']) ?><?= $m['credit'] ? ' · ' . h($m['credit']) : '' ?></figcaption><?php endif; ?></figure>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </section>
    <?php visionneuse(); ?>
  <?php endif; ?>
</article>
<?php pied_site();
