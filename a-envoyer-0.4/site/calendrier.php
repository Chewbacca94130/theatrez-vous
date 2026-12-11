<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/statistiques.php';

// « Ajouter à mon agenda » : un fichier .ics pour une représentation.
$st = db()->prepare('SELECT r.*, p.titre, p.slug, p.accroche, l.nom AS lieu, l.adresse FROM representations r
                     JOIN productions p ON p.id = r.production_id AND p.visible = 1
                     LEFT JOIN lieux l ON l.id = r.lieu_id WHERE r.id = ?');
$st->execute([(int) ($_GET['r'] ?? 0)]);
$r = $st->fetch();
if (!$r) {
    http_response_code(404);
    exit('Représentation introuvable.');
}
enregistrer_vue('agenda', 'calendrier', (string) $r['slug']);

$echapper = fn(string $s) => str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], $s);
$utc = fn(string $dt) => gmdate('Ymd\THis\Z', strtotime($dt));
$fin = $r['fin'] ?: date('Y-m-d H:i:s', strtotime($r['debut']) + 2 * 3600);
$lignes = [
    'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Theatrez-vous//Site//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
    'BEGIN:VEVENT',
    'UID:representation-' . (int) $r['id'] . '@' . (parse_url(url_site(), PHP_URL_HOST) ?: 'theatrez-vous'),
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART:' . $utc($r['debut']),
    'DTEND:' . $utc($fin),
    'SUMMARY:' . $echapper($r['titre'] . ' · Théâtrez-vous'),
    'DESCRIPTION:' . $echapper(trim($r['accroche'] . "\n" . url_site() . '/production.php?p=' . rawurlencode($r['slug']))),
    'LOCATION:' . $echapper(trim(($r['lieu'] ?? '') . ', ' . ($r['adresse'] ?? ''), ', ')),
    'END:VEVENT', 'END:VCALENDAR',
];
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="' . slugifier($r['titre']) . '.ics"');
echo implode("\r\n", $lignes) . "\r\n";
