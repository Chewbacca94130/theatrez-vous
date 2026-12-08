<?php
declare(strict_types=1);

// Abonnements aux notifications : double confirmation et journal des consentements (modèle des Mamabeast).

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/site.php';
require_once __DIR__ . '/courriel.php';

const TEXTE_CONSENTEMENT = 'J’accepte de recevoir par courriel les nouvelles de Théâtrez-vous que j’ai choisies. Je peux me désabonner en un clic dans chaque envoi.';

function journal_abonne(string $courriel, string $evenement, string $detail = ''): void
{
    db()->prepare('INSERT INTO abonnes_journal (courriel, evenement, detail) VALUES (?, ?, ?)')
        ->execute([$courriel, $evenement, mb_substr($detail, 0, 600)]);
}

/** Enregistre une demande d'abonnement et envoie le lien de confirmation. Renvoie un message pour le visiteur. */
function demander_abonnement(string $courriel, array $interets): string
{
    $courriel = mb_strtolower(trim($courriel));
    if (!filter_var($courriel, FILTER_VALIDATE_EMAIL) || mb_strlen($courriel) > 190) {
        throw new InvalidArgumentException('Cette adresse courriel ne semble pas valide.');
    }
    $interets = array_values(array_intersect(array_keys(INTERETS), $interets)) ?: array_keys(INTERETS);
    $pdo = db();
    $st = $pdo->prepare('SELECT id, statut, jeton FROM abonnes WHERE courriel = ?');
    $st->execute([$courriel]);
    $a = $st->fetch();

    if ($a && $a['statut'] === 'actif') {
        $pdo->prepare('UPDATE abonnes SET interets = ? WHERE id = ?')->execute([implode(',', $interets), $a['id']]);
        return 'Vous êtes déjà abonné : vos choix ont été mis à jour.';
    }
    $jeton = $a['jeton'] ?? bin2hex(random_bytes(16));
    if ($a) {
        $pdo->prepare("UPDATE abonnes SET interets = ?, statut = 'en_attente', demande_le = NOW() WHERE id = ?")->execute([implode(',', $interets), $a['id']]);
    } else {
        $pdo->prepare("INSERT INTO abonnes (courriel, interets, statut, jeton, demande_le) VALUES (?, ?, 'en_attente', ?, NOW())")
            ->execute([$courriel, implode(',', $interets), $jeton]);
    }
    journal_abonne($courriel, 'demande', TEXTE_CONSENTEMENT . ' Choix : ' . implode(', ', $interets));

    $lien = url_site() . '/abonnement.php?confirmer=' . $jeton;
    envoyer_courriel($courriel, 'Confirmez votre abonnement à Théâtrez-vous',
        "Bonjour,\n\nPour recevoir les nouvelles de Théâtrez-vous, confirmez votre abonnement avec ce lien :\n$lien\n\n"
        . "Si vous n’avez rien demandé, ignorez ce courriel : vous ne recevrez rien.\n\nÀ bientôt dans la salle !\nThéâtrez-vous");
    return 'Presque fini ! Un courriel de confirmation vient de partir : cliquez sur le lien qu’il contient.';
}

function confirmer_abonnement(string $jeton): bool
{
    $st = db()->prepare('SELECT id, courriel, statut FROM abonnes WHERE jeton = ?');
    $st->execute([$jeton]);
    $a = $st->fetch();
    if (!$a || $a['statut'] === 'desabonne') return false;
    if ($a['statut'] === 'en_attente') {
        db()->prepare("UPDATE abonnes SET statut = 'actif', consentement_le = NOW() WHERE id = ?")->execute([$a['id']]);
        journal_abonne($a['courriel'], 'confirmation', 'Lien de confirmation cliqué.');
    }
    return true;
}

function desabonner(string $jeton): bool
{
    $st = db()->prepare('SELECT id, courriel, statut FROM abonnes WHERE jeton = ?');
    $st->execute([$jeton]);
    $a = $st->fetch();
    if (!$a) return false;
    if ($a['statut'] !== 'desabonne') {
        db()->prepare("UPDATE abonnes SET statut = 'desabonne', desabonne_le = NOW() WHERE id = ?")->execute([$a['id']]);
        journal_abonne($a['courriel'], 'desabonnement', 'Lien de désabonnement.');
    }
    return true;
}

function lien_desabonnement(string $jeton): string
{
    return url_site() . '/abonnement.php?desabonner=' . $jeton;
}
