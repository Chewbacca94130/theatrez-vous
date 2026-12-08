<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();

// Réglages simples du site : textes de l'accueil, présentation, coordonnées, réseaux sociaux.
const CHAMPS_REGLAGES = [
    'Accueil' => [
        'accueil_surtitre' => ['Petite ligne au-dessus du titre', 'ligne'],
        'accueil_titre'    => ['Grand titre (quand aucune production n’est sous le projecteur)', 'ligne'],
        'accueil_texte'    => ['Texte sous le titre', 'texte'],
        'rideau'           => ['Ouvrir le rideau à l’arrivée sur le site', 'case'],
    ],
    'La troupe' => [
        'nom_troupe'   => ['Nom de la troupe', 'ligne'],
        'presentation' => ['Présentation en une phrase (pied de page)', 'texte'],
        'histoire'     => ['Notre histoire (page « La troupe »)', 'texte'],
    ],
    'Coordonnées' => [
        'courriel'  => ['Courriel public', 'ligne'],
        'telephone' => ['Téléphone', 'ligne'],
        'facebook'  => ['Page Facebook', 'ligne'],
        'instagram' => ['Instagram', 'ligne'],
        'youtube'   => ['YouTube', 'ligne'],
        'dons'      => ['Lien pour les dons (Zeffy)', 'ligne'],
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    foreach (CHAMPS_REGLAGES as $champs) {
        foreach ($champs as $cle => [, $type]) {
            enregistrer_parametre($cle, $type === 'case' ? (isset($_POST[$cle]) ? '1' : '0') : post($cle, 4000));
        }
    }
    flash('Réglages enregistrés.');
    rediriger('reglages.php');
}

entete('Accueil et coordonnées', 'reglages');
?>
<h1>Accueil et coordonnées</h1>
<form method="post" class="formulaire">
  <?= champ_csrf() ?>
  <?php foreach (CHAMPS_REGLAGES as $groupe => $champs): ?>
    <section class="carte">
      <h2><?= h($groupe) ?></h2>
      <?php foreach ($champs as $cle => [$libelle, $type]): ?>
        <?php if ($type === 'case'): ?>
          <label class="case"><input type="checkbox" name="<?= $cle ?>" <?= parametre($cle, '1') === '1' ? 'checked' : '' ?>> <?= h($libelle) ?></label>
        <?php elseif ($type === 'texte'): ?>
          <label><?= h($libelle) ?><textarea name="<?= $cle ?>" rows="3"><?= h(parametre($cle)) ?></textarea></label>
        <?php else: ?>
          <label><?= h($libelle) ?><input name="<?= $cle ?>" value="<?= h(parametre($cle)) ?>"></label>
        <?php endif; ?>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  <div class="actions"><button class="bouton">Enregistrer</button></div>
</form>
<?php pied();
