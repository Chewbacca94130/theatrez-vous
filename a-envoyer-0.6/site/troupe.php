<?php
declare(strict_types=1);
require __DIR__ . '/includes/gabarit.php';

$membres = db()->query('SELECT * FROM membres WHERE visible = 1 ORDER BY position, nom')->fetchAll();
$repertoire = array_values(array_filter(productions(), fn($p) => $p['statut_calcule'] === 'repertoire'));

entete_site('La troupe', 'troupe');
?>
<?php ouverture_page('Les coulisses de la troupe'); ?>
<section class="bande bande-ivoire">
  <div class="texte-large"><?= texte_paragraphes(parametre('histoire', parametre('presentation'))) ?></div>
</section>
<?php if ($membres): ?>
<section class="bande bande-sombre">
  <h2>Ils et elles montent sur scène</h2>
  <div class="loge">
    <?php foreach ($membres as $m): ?>
      <article class="membre">
        <div class="miroir"><?php if ($m['photo']): ?><img src="<?= h(source_fichier($m['photo'])) ?>" alt="" loading="lazy"><?php else: ?><span><?= h(mb_substr($m['nom'], 0, 1)) ?></span><?php endif; ?></div>
        <h3><?= h($m['nom']) ?></h3>
        <?php if ($m['fonction']): ?><p class="fonction"><?= h($m['fonction']) ?></p><?php endif; ?>
        <?php if ($m['bio']): ?><p><?= h($m['bio']) ?></p><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php if ($repertoire): ?>
<section class="bande bande-ivoire">
  <div class="bande-entete"><h2>Nos saisons</h2><a href="affiche.php?vue=repertoire">Tout le répertoire</a></div>
  <div class="grille-cartes"><?php foreach (array_slice($repertoire, 0, 6) as $p) echo carte_production($p); ?></div>
</section>
<?php endif; ?>
<section class="bande bande-verte appel">
  <h2>Envie de nous rejoindre ?</h2>
  <p>Comédiens, techniciens, costumières, bénévoles d’accueil : il y a une place pour vous dans la troupe.</p>
  <a class="bouton" href="contact.php?sujet=troupe">Écrivez-nous</a>
</section>
<?php pied_site();
