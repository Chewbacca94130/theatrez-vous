<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/statistiques.php';

// Reçoit, en arrière-plan (navigator.sendBeacon de site.js), les clics vers un autre site :
// billetterie, inscription à un atelier, réseaux sociaux, courriel. Ne renvoie rien.

http_response_code(204);
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$lien = mb_substr(trim((string) ($_POST['lien'] ?? '')), 0, 500);
$page = preg_replace('/[^a-z0-9_-]/', '', strtolower((string) ($_POST['page'] ?? ''))) ?: 'index';
$cle = mb_substr((string) ($_POST['p'] ?? ''), 0, 120);
if ($lien === '') exit;

try {
    // Le lien est-il la billetterie ou l'inscription d'une production ?
    $st = db()->prepare("SELECT slug, billetterie, inscription FROM productions
                         WHERE visible = 1 AND (billetterie = ? OR inscription = ? OR (inscription <> '' AND ? LIKE CONCAT('mailto:', inscription, '%')))
                         LIMIT 1");
    $st->execute([$lien, $lien, $lien]);
    if ($prod = $st->fetch()) {
        enregistrer_vue('sortie', $page, $prod['slug'], $prod['billetterie'] === $lien ? 'billetterie' : 'inscription');
        exit;
    }
} catch (Throwable $e) {
    exit;
}

if (str_starts_with($lien, 'mailto:')) {
    $destination = 'courriel';
} elseif (str_starts_with($lien, 'tel:')) {
    $destination = 'téléphone';
} else {
    $destination = (string) preg_replace('/^(www\d?|m|l|lm)\./', '', strtolower((string) parse_url($lien, PHP_URL_HOST)));
    if ($destination === '') exit;
}
enregistrer_vue('sortie', $page, $page === 'production' ? $cle : '', $destination);
