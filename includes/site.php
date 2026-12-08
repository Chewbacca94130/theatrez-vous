<?php
declare(strict_types=1);

// Données partagées par le site public et la Régie : statut des productions, bandeau, médias.

require_once __DIR__ . '/db.php';

const GENRES = ['piece' => 'Pièce', 'atelier' => 'Atelier', 'evenement' => 'Événement'];
const STATUTS = ['a_venir' => 'À venir', 'en_cours' => 'En cours', 'repertoire' => 'Répertoire'];
const INTERETS = [
    'pieces'      => 'Nouvelles pièces',
    'billetterie' => 'Ouverture de la billetterie',
    'ateliers'    => 'Ateliers',
    'auditions'   => 'Auditions et bénévolat',
    'coulisses'   => 'Nouvelles des coulisses',
];
const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

/**
 * Statut d'une production d'après ses représentations, sauf si la Régie l'a fixé :
 * aucune date ou toutes à venir → à venir ; la première passée et une autre à venir (ou aujourd'hui) → en cours ;
 * toutes passées → répertoire.
 */
function statut_production(array $p, ?string $premiere, ?string $derniere): string
{
    if (($p['statut'] ?? 'auto') !== 'auto') return $p['statut'];
    if ($premiere === null) return 'a_venir';
    $aujourdhui = date('Y-m-d');
    if (substr($derniere, 0, 10) < $aujourdhui) return 'repertoire';
    if (substr($premiere, 0, 10) > $aujourdhui) return 'a_venir';
    return 'en_cours';
}

/** Productions avec leurs dates extrêmes et leur statut calculé. $visibles : seulement celles publiées. */
function productions(bool $visibles = true): array
{
    $sql = 'SELECT p.*, MIN(r.debut) AS premiere, MAX(COALESCE(r.fin, r.debut)) AS derniere
            FROM productions p LEFT JOIN representations r ON r.production_id = p.id'
         . ($visibles ? ' WHERE p.visible = 1' : '')
         . ' GROUP BY p.id ORDER BY COALESCE(MIN(r.debut), p.cree_le) DESC';
    $liste = db()->query($sql)->fetchAll();
    foreach ($liste as &$p) {
        $p['statut_calcule'] = statut_production($p, $p['premiere'], $p['derniere']);
    }
    unset($p);
    return $liste;
}

function production_par_slug(string $slug): ?array
{
    $st = db()->prepare('SELECT * FROM productions WHERE slug = ? AND visible = 1');
    $st->execute([$slug]);
    $p = $st->fetch();
    if (!$p) return null;
    $p['representations'] = representations((int) $p['id']);
    $dates = array_column($p['representations'], 'debut');
    $fins = array_map(fn($r) => $r['fin'] ?: $r['debut'], $p['representations']);
    $p['statut_calcule'] = statut_production($p, $dates ? min($dates) : null, $fins ? max($fins) : null);
    return $p;
}

function representations(int $productionId): array
{
    $st = db()->prepare('SELECT r.*, l.nom AS lieu, l.adresse, l.carte FROM representations r
                         LEFT JOIN lieux l ON l.id = r.lieu_id WHERE r.production_id = ? ORDER BY r.debut');
    $st->execute([$productionId]);
    return $st->fetchAll();
}

function distribution(int $productionId): array
{
    $st = db()->prepare('SELECT d.role, COALESCE(NULLIF(d.nom, \'\'), m.nom) AS nom FROM distribution d
                         LEFT JOIN membres m ON m.id = d.membre_id WHERE d.production_id = ? ORDER BY d.position, d.id');
    $st->execute([$productionId]);
    return $st->fetchAll();
}

/** La production sous le projecteur : celle cochée « vedette » à venir ou en cours, sinon la prochaine. */
function production_vedette(array $productions): ?array
{
    $actives = array_values(array_filter($productions, fn($p) => $p['statut_calcule'] !== 'repertoire'));
    foreach ($actives as $p) if ($p['vedette']) return $p;
    usort($actives, fn($a, $b) => strcmp((string) $a['premiere'], (string) $b['premiere']));
    return $actives[0] ?? null;
}

/** Messages du bandeau à afficher aujourd'hui. */
function bandeau_actif(): array
{
    try {
        return db()->query('SELECT texte, lien, ton FROM bandeau_messages
                            WHERE actif = 1 AND (debut IS NULL OR debut <= CURDATE()) AND (fin IS NULL OR fin >= CURDATE())
                            ORDER BY ton = \'urgent\' DESC, position, id')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function medias(?int $productionId = null, int $limite = 0): array
{
    $sql = 'SELECT m.*, p.titre AS production, p.slug FROM medias m LEFT JOIN productions p ON p.id = m.production_id
            WHERE m.visible = 1 AND (p.id IS NULL OR p.visible = 1)';
    $args = [];
    if ($productionId !== null) {
        $sql .= ' AND m.production_id = ?';
        $args[] = $productionId;
    }
    $sql .= ' ORDER BY m.position, m.cree_le DESC';
    if ($limite > 0) $sql .= ' LIMIT ' . $limite;
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st->fetchAll();
}

// ---------- Mise en forme ----------

/** « samedi 18 avril 2026 » ; avec l'heure : « samedi 18 avril 2026, 20 h » */
function date_longue(string $dt, bool $heure = true): string
{
    $t = strtotime($dt);
    $s = JOURS[(int) date('w', $t)] . ' ' . (int) date('j', $t) . ' ' . MOIS[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    return $heure ? $s . ', ' . heure($dt) : $s;
}

function heure(string $dt): string
{
    $t = strtotime($dt);
    $m = date('i', $t);
    return (int) date('G', $t) . ' h' . ($m === '00' ? '' : ' ' . $m);
}

/** Résumé des dates : « 18 et 19 avril 2026 », « 6, 7 et 14 mars 2027 », ou « Dates à venir ». */
function resume_dates(array $representations): string
{
    if (!$representations) return 'Dates à venir';
    $parMois = [];
    foreach ($representations as $r) {
        $t = strtotime($r['debut']);
        $parMois[date('Y-n', $t)][] = (int) date('j', $t);
    }
    $morceaux = [];
    foreach ($parMois as $cle => $jours) {
        [$a, $m] = explode('-', $cle);
        $jours = array_values(array_unique($jours));
        $j = count($jours) > 1 ? implode(', ', array_slice($jours, 0, -1)) . ' et ' . end($jours) : (string) $jours[0];
        $morceaux[] = $j . ' ' . MOIS[(int) $m - 1] . ' ' . $a;
    }
    return implode(' · ', $morceaux);
}

/** Lien d'intégration YouTube ou Vimeo (null si l'adresse n'est pas reconnue). */
function video_integree(string $url): ?string
{
    if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1];
    }
    if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    return null;
}

function texte_paragraphes(?string $texte): string
{
    $paras = preg_split('/\R{2,}/', trim((string) $texte)) ?: [];
    return implode('', array_map(fn($p) => '<p>' . nl2br(h(trim($p))) . '</p>', array_filter($paras, 'strlen')));
}

function slugifier(string $texte): string
{
    $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte) ?: $texte;
    $t = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $t));
    return trim($t, '-') ?: 'production';
}

/** Adresse publique d'un fichier téléversé. $racine : préfixe relatif ('' sur le site, '../' dans la Régie). */
function source_fichier(string $fichier, string $racine = ''): string
{
    if ($fichier === '') return '';
    if (preg_match('#^https?://#i', $fichier)) return $fichier;
    return $racine . 'uploads/' . rawurlencode(basename($fichier));
}
