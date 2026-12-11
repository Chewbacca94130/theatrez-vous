<?php
declare(strict_types=1);
require __DIR__ . '/includes/gabarit.php';

$productions = productions();
$vedette = production_vedette($productions);
$reps = $vedette ? representations((int) $vedette['id']) : [];
$aVenir = array_values(array_filter($reps, fn($r) => strtotime($r['fin'] ?: $r['debut']) >= strtotime('today')));
$prochaine = $aVenir[0] ?? null;
$jours = $prochaine ? (int) floor((strtotime(substr($prochaine['debut'], 0, 10)) - strtotime('today')) / 86400) : null;
$infos = $vedette ? array_slice(array_filter(array_map('trim', explode("\n", (string) $vedette['infos']))), 0, 3) : [];
$affiche = array_values(array_filter($productions, fn($p) => $p['statut_calcule'] !== 'repertoire'));
$medias = medias(null, 6);
$rideau = parametre('rideau', '1') === '1';

entete_site('', 'accueil');
?>
<section class="scene <?= $rideau ? 'avec-rideau' : '' ?>" aria-labelledby="titre-scene">
  <svg class="decor" aria-hidden="true" viewBox="0 0 1440 400" preserveAspectRatio="none">
    <path d="M0 400 L260 210 L380 280 L620 70 L760 190 L860 120 L1100 300 L1240 220 L1440 330 L1440 400Z" fill="#1F4A1C"/>
    <path d="M600 92 L620 70 L680 125 L650 112Z M845 135 L860 120 L905 160Z" fill="#9DB57A"/>
    <path d="M0 400 L180 300 L420 360 L700 250 L980 350 L1200 290 L1440 380 L1440 400Z" fill="#163614"/>
  </svg>
  <img class="eglise" src="images/eglise.svg" alt="" width="420" height="410">
  <div class="faisceau" aria-hidden="true"></div>
  <div class="plancher" aria-hidden="true"></div>

  <div class="affiche-scene">
    <?php if ($vedette): ?>
      <p class="surtitre">
        <?= h(GENRES[$vedette['genre']]) ?><?= $vedette['mise_en_scene'] ? ' · ' . h($vedette['genre'] === 'atelier' ? 'avec ' . $vedette['mise_en_scene'] : 'mise en scène : ' . $vedette['mise_en_scene']) : '' ?>
        <?php if ($jours !== null): ?> · <?= $jours === 0 ? 'c’est ce soir !' : ($jours === 1 ? 'demain' : 'dans ' . $jours . ' jours') ?><?php endif; ?>
      </p>
      <h1 id="titre-scene"><?= h($vedette['titre']) ?></h1>
      <?php if ($vedette['accroche']): ?><p class="accroche"><?= h($vedette['accroche']) ?></p><?php endif; ?>
      <?php if ($aVenir): ?>
        <ul class="billets">
          <?php foreach (array_slice($aVenir, 0, 4) as $r): ?>
            <li class="billet<?= $r['complet'] ? ' billet-complet' : '' ?>"><?= h(ucfirst(date_longue($r['debut']))) ?><?= $r['complet'] ? ' · complet' : '' ?></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($aVenir[0]['lieu']): ?><p class="lieu"><?= h($aVenir[0]['lieu']) ?></p><?php endif; ?>
      <?php elseif ($infos): ?>
        <ul class="billets"><?php foreach ($infos as $i): ?><li class="billet"><?= h($i) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <div class="boutons">
        <?php if ($vedette['billetterie']): ?><a class="bouton" href="<?= h($vedette['billetterie']) ?>" rel="noopener">Réserver mes billets</a><?php endif; ?>
        <a class="bouton <?= $vedette['billetterie'] ? 'bouton-contour' : '' ?>" href="production.php?p=<?= h(rawurlencode($vedette['slug'])) ?>"><?= $vedette['genre'] === 'atelier' ? 'Le programme' : 'En savoir plus' ?></a>
      </div>
    <?php else: ?>
      <p class="surtitre"><?= h(parametre('accueil_surtitre', 'Le rideau se lève bientôt')) ?></p>
      <h1 id="titre-scene"><?= h(parametre('accueil_titre', 'Et si vous osiez monter sur scène ?')) ?></h1>
      <p class="accroche"><?= h(parametre('accueil_texte')) ?></p>
      <div class="boutons">
        <a class="bouton" href="#abonnement">Être averti de la prochaine pièce</a>
        <a class="bouton bouton-contour" href="affiche.php?vue=repertoire">Notre répertoire</a>
      </div>
    <?php endif; ?>
  </div>

  <div class="lambrequin" aria-hidden="true"></div>
  <?php if ($rideau): ?>
    <div class="rideau rideau-gauche" aria-hidden="true"></div>
    <div class="rideau rideau-droite" aria-hidden="true"></div>
  <?php endif; ?>
</section>

<section class="bande bande-ivoire" aria-labelledby="titre-affiche">
  <div class="bande-entete">
    <h2 id="titre-affiche">À l’affiche</h2>
    <a href="affiche.php">Toute la programmation</a>
  </div>
  <?php if ($affiche): ?>
    <div class="grille-cartes"><?php foreach (array_slice($affiche, 0, 3) as $p) echo carte_production($p); ?></div>
  <?php else: ?>
    <p class="vide">La prochaine saison se prépare en coulisses. <a href="#abonnement">Abonnez-vous</a> pour savoir quand le rideau se lève.</p>
  <?php endif; ?>
</section>

<?php if ($medias): ?>
<section class="bande bande-verte" aria-labelledby="titre-galerie">
  <div class="bande-entete">
    <h2 id="titre-galerie">La galerie</h2>
    <a href="galerie.php">Toutes les photos et vidéos</a>
  </div>
  <div class="mosaique">
    <?php foreach ($medias as $m): ?>
      <?php if ($m['genre'] === 'video' && ($src = video_integree($m['lien']))): ?>
        <figure class="tuile tuile-video"><iframe src="<?= h($src) ?>" title="<?= h($m['legende'] ?: 'Vidéo') ?>" loading="lazy" allowfullscreen></iframe><?php if ($m['legende']): ?><figcaption><?= h($m['legende']) ?></figcaption><?php endif; ?></figure>
      <?php elseif (in_array($m['genre'], ['photo', 'affiche'], true)): ?>
        <figure class="tuile"><a href="galerie.php#media-<?= (int) $m['id'] ?>"><img src="<?= h(source_fichier($m['fichier'])) ?>" alt="<?= h($m['legende']) ?>" loading="lazy"></a></figure>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php pied_site();
