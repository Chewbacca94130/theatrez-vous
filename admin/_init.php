<?php
declare(strict_types=1);

// La Régie : socle commun (sessions, menu, formulaires, téléversements). Même mécanique que l'admin des Mamabeast.

require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/site.php';
require __DIR__ . '/../includes/courriel.php';
require __DIR__ . '/../includes/version.php';
require __DIR__ . '/../includes/statistiques.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('tv_regie');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

const DUREE_INACTIVITE = 2 * 3600;

// Menu : thème => [section => [libellé, page]].
const MENU_REGIE = [
    'Programmation' => ['productions' => ['Pièces et ateliers', 'index.php'], 'lieux' => ['Lieux', 'lieux.php']],
    'Troupe'        => ['membres' => ['Membres', 'membres.php']],
    'Galerie'       => ['medias' => ['Photos, vidéos et affiches', 'medias.php']],
    'Public'        => ['abonnes' => ['Abonnés', 'abonnes.php'], 'infolettre' => ['Infolettre', 'infolettre.php'], 'messages' => ['Messages reçus', 'messages.php']],
    'Analyse'       => ['statistiques' => ['Statistiques', 'statistiques.php'], 'nouveautes' => ['Nouveautés', 'nouveautes.php']],
    'Site'          => ['bandeau' => ['Bandeau', 'bandeau.php'], 'reglages' => ['Accueil et coordonnées', 'reglages.php'], 'compte' => ['Accès à la Régie', 'compte.php']],
];

// ---------- Outils ----------

function rediriger(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(?string $message = null, string $type = 'ok'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function jeton_csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function champ_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h(jeton_csrf()) . '">';
}

function verifier_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(jeton_csrf(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Requête invalide. Rechargez la page et réessayez.');
    }
}

function post(string $cle, int $max = 0): string
{
    $v = trim((string) ($_POST[$cle] ?? ''));
    return $max > 0 ? mb_substr($v, 0, $max) : $v;
}

/** Date et heure d'un champ datetime-local (« 2027-03-06T20:00 ») vers MySQL, ou null. */
function post_date_heure(string $cle): ?string
{
    $v = post($cle);
    if ($v === '') return null;
    $t = strtotime($v);
    return $t ? date('Y-m-d H:i:s', $t) : null;
}

/**
 * Enregistre une image ou un PDF téléversé dans uploads/ et renvoie le nom du fichier ('' si aucun fichier).
 * Lève une exception avec un message lisible en cas de problème.
 */
function televerser(string $champ, bool $pdfPermis = false): string
{
    $f = $_FILES[$champ] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Le fichier n’a pas pu être reçu (trop gros ?).');
    if ($f['size'] > 12 * 1024 * 1024) throw new RuntimeException('Fichier trop lourd (12 Mo au maximum).');
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if ($pdfPermis) $types['application/pdf'] = 'pdf';
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($types[$mime])) throw new RuntimeException('Format refusé : JPG, PNG, WebP' . ($pdfPermis ? ', GIF ou PDF.' : ' ou GIF.'));
    $nom = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $types[$mime];
    $dest = __DIR__ . '/../uploads/' . $nom;
    if ($types[$mime] !== 'pdf' && $types[$mime] !== 'gif' && function_exists('imagecreatefromstring')) {
        // Photos : réduites à 2000 px de large au plus, pour un site rapide.
        $img = @imagecreatefromstring((string) file_get_contents($f['tmp_name']));
        if ($img && imagesx($img) > 2000) {
            $petite = imagescale($img, 2000);
            $ok = match ($types[$mime]) {
                'png'  => imagepng($petite, $dest, 8),
                'webp' => imagewebp($petite, $dest, 82),
                default => imagejpeg($petite, $dest, 82),
            };
            if ($ok) return $nom;
        }
    }
    if (!move_uploaded_file($f['tmp_name'], $dest)) throw new RuntimeException('Impossible d’enregistrer le fichier sur le serveur.');
    return $nom;
}

function supprimer_fichier(string $nom): void
{
    if ($nom === '' || preg_match('#^https?://#', $nom)) return;
    $chemin = __DIR__ . '/../uploads/' . basename($nom);
    if (is_file($chemin)) @unlink($chemin);
}

// ---------- Authentification ----------

function ouvrir_session_admin(int $id, string $courriel): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $id;
    $_SESSION['admin_courriel'] = $courriel;
    $_SESSION['derniere_activite'] = time();
    marquer_navigateur_regie();
}

/** Ce navigateur sert à la Régie : ses visites du site public ne comptent plus dans les statistiques. */
function marquer_navigateur_regie(): void
{
    if (!empty($_COOKIE[TEMOIN_REGIE]) || headers_sent()) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $racine = rtrim(dirname($_SERVER['SCRIPT_NAME'], 2), '/\\') . '/';
    setcookie(TEMOIN_REGIE, '1', ['expires' => time() + 2 * 365 * 86400, 'path' => $racine, 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}

function admin_connecte(): ?array
{
    if (empty($_SESSION['admin_id'])) return null;
    if (time() - ($_SESSION['derniere_activite'] ?? 0) > DUREE_INACTIVITE) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }
    $_SESSION['derniere_activite'] = time();
    return ['id' => (int) $_SESSION['admin_id'], 'courriel' => (string) $_SESSION['admin_courriel']];
}

function exiger_connexion(): array
{
    $admin = admin_connecte();
    if (!$admin) rediriger('connexion.php');
    marquer_navigateur_regie();   // pour les sessions ouvertes avant la version 0.4
    return $admin;
}

/** Crée un lien à usage unique (mot de passe oublié ou invitation) et renvoie l'adresse complète. */
function lien_reinitialisation(int $adminId, int $heures): string
{
    $jeton = bin2hex(random_bytes(32));
    db()->prepare('INSERT INTO reinitialisations (admin_id, empreinte, expire_le) VALUES (?, ?, ?)')
        ->execute([$adminId, hash('sha256', $jeton), date('Y-m-d H:i:s', time() + $heures * 3600)]);
    return url_site() . '/admin/reinitialiser.php?jeton=' . $jeton;
}

// ---------- Mise en page ----------

function entete(string $titre, string $section = ''): void
{
    $admin = admin_connecte();
    $themeActif = '';
    foreach (MENU_REGIE as $theme => $sections) if (isset($sections[$section])) $themeActif = $theme;
    $nonLus = 0;
    if ($admin) {
        try {
            $nonLus = (int) db()->query('SELECT COUNT(*) FROM messages WHERE lu = 0')->fetchColumn();
        } catch (Throwable $e) {
        }
    }
    ?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= h($titre) ?> · La Régie · Théâtrez-vous</title>
  <link rel="stylesheet" href="admin.css?v=<?= (int) @filemtime(__DIR__ . '/admin.css') ?>">
</head>
<body>
<header class="barre">
  <a class="marque" href="index.php"><img src="../images/logo.jpg" alt=""><span>La Régie</span></a>
  <?php if ($admin): ?>
    <nav class="menu-themes" aria-label="Thèmes">
      <?php foreach (MENU_REGIE as $theme => $sections): ?>
        <a href="<?= h(reset($sections)[1]) ?>" class="<?= $theme === $themeActif ? 'actif' : '' ?>"><?= h($theme) ?><?= $theme === 'Public' && $nonLus ? ' (' . $nonLus . ')' : '' ?></a>
      <?php endforeach; ?>
    </nav>
    <nav class="barre-actions" aria-label="Actions">
      <a href="../" target="_blank" rel="noopener">Voir le site ↗</a>
      <a href="deconnexion.php">Se déconnecter</a>
    </nav>
  <?php endif; ?>
</header>
<?php if ($admin && $themeActif): ?>
  <nav class="sous-menu" aria-label="<?= h($themeActif) ?>">
    <?php foreach (MENU_REGIE[$themeActif] as $s => [$libelle, $page]): ?>
      <a href="<?= h($page) ?>" class="<?= $s === $section ? 'actif' : '' ?>" <?= $s === $section ? 'aria-current="page"' : '' ?>><?= h($libelle) ?><?= $s === 'messages' && $nonLus ? ' (' . $nonLus . ')' : '' ?></a>
    <?php endforeach; ?>
  </nav>
<?php endif; ?>
<main class="contenu">
<?php if ($f = flash()): ?>
  <div class="flash flash-<?= h($f['type']) ?>" role="status"><?= h($f['message']) ?></div>
<?php endif;
}

function pied(): void
{
    ?></main>
<footer class="pied">Théâtrez-vous · La Régie · version <?= h(VERSION) ?></footer>
</body>
</html>
<?php
}
