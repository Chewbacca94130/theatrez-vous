<?php
declare(strict_types=1);
require __DIR__ . '/includes/gabarit.php';
require __DIR__ . '/includes/abonnes.php';

// Abonnement (POST du formulaire, en JavaScript ou non), confirmation et désabonnement (liens reçus par courriel).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    $ok = true;
    if (($_POST['site_web'] ?? '') !== '') {
        $message = 'Presque fini ! Un courriel de confirmation vient de partir.'; // robot : on fait comme si
    } else {
        $ip = 'abo:' . substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 41);
        $st = db()->prepare('SELECT COUNT(*) FROM tentatives_connexion WHERE ip = ? AND essai_le > NOW() - INTERVAL 1 HOUR');
        $st->execute([$ip]);
        if ((int) $st->fetchColumn() >= 10) {
            $ok = false;
            $message = 'Trop de demandes. Réessayez dans une heure.';
        } else {
            db()->prepare('INSERT INTO tentatives_connexion (ip) VALUES (?)')->execute([$ip]);
            try {
                $message = demander_abonnement((string) ($_POST['courriel'] ?? ''), (array) ($_POST['interets'] ?? []));
            } catch (InvalidArgumentException $e) {
                $ok = false;
                $message = $e->getMessage();
            }
        }
    }
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $titre = $ok ? 'Merci !' : 'Oups';
} elseif (isset($_GET['confirmer'])) {
    $ok = confirmer_abonnement((string) $_GET['confirmer']);
    $titre = $ok ? 'Bravo, vous êtes dans la salle !' : 'Lien non valable';
    $message = $ok ? 'Votre abonnement est confirmé. Vous serez parmi les premiers à savoir quand le rideau se lève.' : 'Ce lien n’est plus valable. Vous pouvez vous abonner de nouveau en bas de la page.';
} elseif (isset($_GET['desabonner'])) {
    $ok = desabonner((string) $_GET['desabonner']);
    $titre = $ok ? 'Désabonnement fait' : 'Lien non valable';
    $message = $ok ? 'Vous ne recevrez plus nos courriels. Au plaisir de vous revoir dans la salle !' : 'Ce lien n’est pas reconnu.';
} else {
    header('Location: ./#abonnement');
    exit;
}

entete_site($titre, 'accueil');
?>
<section class="bande bande-ivoire message-page">
  <h1><?= h($titre) ?></h1>
  <p><?= h($message) ?></p>
  <p><a class="bouton" href="./">Retour à la salle</a></p>
</section>
<?php pied_site();
