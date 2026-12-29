<?php
declare(strict_types=1);
require __DIR__ . '/includes/gabarit.php';

$productions = productions();
$vues = ['a_venir' => 'À venir', 'en_cours' => 'En cours', 'repertoire' => 'Répertoire'];
$par = [];
foreach ($vues as $k => $l) $par[$k] = array_values(array_filter($productions, fn($p) => $p['statut_calcule'] === $k));
// Vue par défaut : « En cours » s'il y a quelque chose sur scène, sinon « À venir ».
$vue = array_key_exists($_GET['vue'] ?? '', $vues) ? $_GET['vue'] : ($par['en_cours'] ? 'en_cours' : 'a_venir');
if ($vue === 'repertoire') {
    usort($par['repertoire'], fn($a, $b) => strcmp((string) $b['premiere'], (string) $a['premiere']));
}

entete_site('À l’affiche', 'affiche', 'Pièces, ateliers et événements de la troupe : en cours, à venir et répertoire.');
?>
<?php ob_start(); ?>
    <nav class="onglets onglets-clairs" aria-label="Programmation">
      <?php foreach ($vues as $k => $l): ?>
        <a href="?vue=<?= $k ?>" <?= $vue === $k ? 'aria-current="page"' : '' ?>><?= h($l) ?>&nbsp;<span>(<?= count($par[$k]) ?>)</span></a>
      <?php endforeach; ?>
    </nav>
<?php ouverture_page('À l’affiche', 'Pièces, ateliers et événements de la troupe.', (string) ob_get_clean()); ?>
<section class="bande bande-ivoire">
  <?php if ($par[$vue]): ?>
    <div class="grille-cartes"><?php foreach ($par[$vue] as $p) echo carte_production($p); ?></div>
  <?php else: ?>
    <p class="vide"><?= $vue === 'en_cours' ? 'Rien sur scène en ce moment.' : ($vue === 'a_venir' ? 'La prochaine production se prépare en coulisses.' : 'Le répertoire se remplira au fil des saisons.') ?>
      <a href="#abonnement">Abonnez-vous</a> pour savoir quand le rideau se lève.</p>
  <?php endif; ?>
</section>
<?php pied_site();
