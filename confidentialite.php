<?php
declare(strict_types=1);
require __DIR__ . '/includes/gabarit.php';

$courriel = parametre('courriel');
entete_site('Confidentialité', 'accueil');
?>
<section class="bande bande-ivoire texte-large">
  <h1>Politique de confidentialité</h1>
  <p>Théâtrez-vous recueille le moins de renseignements possible, et seulement pour vous tenir au courant de ses activités ou répondre à vos messages.</p>
  <h2>Ce que nous recueillons</h2>
  <ul>
    <li><strong>Abonnement aux nouvelles</strong> : votre courriel et les sujets choisis. Votre abonnement n’est actif qu’après votre clic sur le lien de confirmation. Nous gardons la date de votre consentement.</li>
    <li><strong>Formulaire « Nous joindre »</strong> : votre nom, votre courriel et votre message.</li>
  </ul>
  <h2>Ce que nous en faisons</h2>
  <p>Ces renseignements servent uniquement à la troupe. Ils ne sont ni vendus ni partagés. Les courriels partent de notre hébergement au Canada.</p>
  <h2>Vos droits</h2>
  <p>Chaque envoi contient un lien de désabonnement. Pour consulter, corriger ou faire effacer vos renseignements, écrivez à la personne responsable de la protection des renseignements personnels de la troupe<?= $courriel ? ' : <a href="mailto:' . h($courriel) . '">' . h($courriel) . '</a>' : '' ?>.</p>
  <h2>Témoins (cookies)</h2>
  <p>Le site public n’utilise aucun témoin de suivi. Les vidéos intégrées proviennent de YouTube en mode confidentialité renforcée, ou de Vimeo.</p>
</section>
<?php pied_site();
