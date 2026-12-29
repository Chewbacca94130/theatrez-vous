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
$recentes = array_values(array_filter($productions, fn($p) => $p['statut_calcule'] === 'repertoire'));
$medias = medias(null, 6);
$rideau = parametre('rideau', '1') === '1';

entete_site('', 'accueil');
?>
<section class="scene <?= $rideau ? 'avec-rideau' : '' ?>" aria-labelledby="titre-scene">
  <div class="ciel" aria-hidden="true"><span class="etoiles"></span><span class="lune"></span><span class="nuage nuage-1"></span><span class="nuage nuage-2"></span></div>
  <img class="montagnes" src="images/montagnes.svg" alt="" width="2400" height="420">
  <div class="plancher" aria-hidden="true"><img src="images/planches.svg" alt="" width="2400" height="240"></div>
  <img class="eglise" src="images/eglise.svg" alt="" width="420" height="410">
  <div class="poursuite" aria-hidden="true">
    <div class="rond"></div>
    <div class="faisceau"></div>
    <svg class="projecteur" viewBox="0 0 60 70" width="60" height="70"><path d="M30 0v20" stroke="#0a0c12" stroke-width="5"/><g transform="rotate(-24 30 32)"><rect x="15" y="14" width="30" height="36" rx="5" fill="#161a24"/><path d="M19 20h22M19 26h22" stroke="#343b4c" stroke-width="2"/><path d="M12 50h36l3 9H9z" fill="#0d1018"/><ellipse cx="30" cy="59" rx="20" ry="5" fill="#fff6dc"/></g></svg>
  </div>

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

  <div class="rampe" aria-hidden="true"></div>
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

<?php if (!$affiche && $recentes): // entre deux saisons, l'accueil montre les derniers spectacles ?>
<section class="bande bande-ivoire bande-suite" aria-labelledby="titre-recentes">
  <div class="bande-entete">
    <h2 id="titre-recentes">Déjà sur scène</h2>
    <a href="affiche.php?vue=repertoire">Tout le répertoire</a>
  </div>
  <div class="grille-cartes"><?php foreach (array_slice($recentes, 0, 3) as $p) echo carte_production($p); ?></div>
</section>
<?php endif; ?>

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
