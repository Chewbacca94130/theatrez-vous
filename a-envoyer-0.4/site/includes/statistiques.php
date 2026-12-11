<?php
declare(strict_types=1);

// Statistiques de visite, sans témoin ni pisteur tiers (Loi 25), sur le modèle des Mamabeast.
// Ne sont pas comptés : les navigateurs où quelqu'un s'est connecté à la Régie, les robots,
// les préchargements et les visiteurs qui demandent « Ne pas me suivre » (DNT ou GPC).
// Le visiteur est une empreinte (adresse IP + navigateur + jour + sel secret) : l'adresse IP n'est
// jamais gardée et l'empreinte change chaque jour, donc personne ne peut être suivi d'un jour à l'autre.

require_once __DIR__ . '/db.php';

/** Témoin posé à la connexion à la Régie : ce navigateur n'est plus compté. */
const TEMOIN_REGIE = 'tv_regie_vu';

const DUREE_VISITE = 30 * 60;          // une nouvelle visite commence après 30 minutes sans activité
const CONSERVATION_STATS = 25;         // mois gardés (deux saisons complètes)

function visite_a_ignorer(): bool
{
    if (!empty($_COOKIE[TEMOIN_REGIE])) return true;
    if (($_SERVER['HTTP_DNT'] ?? '') === '1' || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1') return true;
    $but = strtolower(($_SERVER['HTTP_SEC_PURPOSE'] ?? '') . ($_SERVER['HTTP_PURPOSE'] ?? '') . ($_SERVER['HTTP_X_MOZ'] ?? ''));
    if (str_contains($but, 'prefetch') || str_contains($but, 'prerender')) return true;
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || strlen($ua) < 20) return true;
    return (bool) preg_match('/bot|crawl|spider|slurp|archiver|facebookexternalhit|meta-externalagent|embedly|preview|whatsapp|telegram|discord|skype|curl|wget|python|httpclient|okhttp|java\/|go-http|php\/|node-fetch|axios|headless|phantom|selenium|puppeteer|playwright|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|statuscake|scanner|feed|rss|validator|check/i', $ua);
}

function sel_statistiques(): string
{
    $sel = parametre('stats_sel');
    if ($sel === '') {
        $sel = bin2hex(random_bytes(16));
        enregistrer_parametre('stats_sel', $sel);
    }
    return $sel;
}

/** Domaine d'où vient le visiteur, sans « www. » ; vide s'il vient du site lui-même ou d'un lien direct. */
function source_visite(): string
{
    $hote = strtolower((string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST));
    if ($hote === '') return '';
    $ici = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $ici = preg_replace('/:\d+$/', '', $ici);
    if ($hote === $ici || $hote === strtolower((string) parse_url(url_site(), PHP_URL_HOST))) return '';
    return mb_substr((string) preg_replace('/^(www\d?|m|l|lm|mobile)\./', '', $hote), 0, 120);
}

/**
 * Note une page vue (genre « page »), un ajout à l'agenda (« agenda ») ou un clic vers un autre site,
 * comme la billetterie (« sortie »). Ne fait jamais échouer la page : toute erreur est ignorée
 * (par exemple si la migration 001 n'a pas encore été lancée).
 */
function enregistrer_vue(string $genre, string $page, string $cle = '', string $destination = ''): void
{
    try {
        if (visite_a_ignorer()) return;
        $maintenant = time();
        $jour = date('Y-m-d', $maintenant);
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $visiteur = substr(hash('sha256', sel_statistiques() . '|' . $jour . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $ua), 0, 16);
        $pdo = db();

        $st = $pdo->prepare('SELECT MAX(vu_le) FROM stats_vues WHERE visiteur = ? AND jour = ?');
        $st->execute([$visiteur, $jour]);
        $derniere = $st->fetchColumn();
        $nouvelle = !$derniere || $maintenant - strtotime((string) $derniere) > DUREE_VISITE;
        $mobile = (bool) preg_match('/Mobi|Android|iPhone|iPad|iPod/i', $ua);

        $pdo->prepare('INSERT INTO stats_vues (vu_le, jour, visiteur, nouvelle_visite, genre, page, cle, destination, source, appareil)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                date('Y-m-d H:i:s', $maintenant), $jour, $visiteur, (int) $nouvelle, $genre,
                mb_substr($page, 0, 40), mb_substr($cle, 0, 120), mb_substr($destination, 0, 120),
                $nouvelle ? source_visite() : '', $mobile ? 'mobile' : 'ordinateur',
            ]);

        // De temps en temps, on efface ce qui a plus de deux ans.
        if (random_int(1, 200) === 1) {
            $pdo->prepare('DELETE FROM stats_vues WHERE jour < ?')
                ->execute([date('Y-m-d', strtotime('-' . CONSERVATION_STATS . ' months'))]);
        }
    } catch (Throwable $e) {
        // Les statistiques ne doivent jamais empêcher d'afficher le site.
    }
}

/** Appelée par l'en-tête du site public : note la page affichée (pas les pages d'erreur). */
function enregistrer_page_affichee(): void
{
    if (http_response_code() !== 200 || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'), '.php');
    $cle = $page === 'production' ? (string) ($_GET['p'] ?? '') : '';
    enregistrer_vue('page', $page, $cle);
}
