<?php
declare(strict_types=1);

// Heure du Québec, quel que soit le fuseau du serveur.
const FUSEAU_SITE = 'America/Toronto';
date_default_timezone_set(FUSEAU_SITE);

/**
 * Filet de sécurité : sans lui, une erreur de configuration donne une page 500 vide.
 * Le détail complet part dans le journal d'erreurs PHP ; le visiteur voit une page lisible
 * qui dit quoi vérifier, sans jamais afficher d'identifiant ni de mot de passe.
 */
set_exception_handler(function (Throwable $e): void {
    error_log('[Théâtrez-vous] ' . get_class($e) . ' : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');

    $piste = 'Une erreur inattendue s’est produite. Le détail est dans le journal d’erreurs PHP de l’hébergement.';
    if (str_contains($e->getMessage(), 'config.php manquant')) {
        $piste = 'Le fichier <code>includes/config.php</code> est absent du serveur. Copiez <code>includes/config.exemple.php</code> sous ce nom, remplissez les accès de la base MySQL, puis téléversez-le.';
    } elseif ($e instanceof PDOException) {
        $code = (string) $e->getCode();
        $erreurMysql = (int) ($e->errorInfo[1] ?? 0);
        if (preg_match('/\[(\d{4})\]/', $e->getMessage(), $m)) $erreurMysql = (int) $m[1];
        $piste = match (true) {
            $erreurMysql === 1045 => 'La base de données refuse la connexion : vérifiez <code>db_user</code> et <code>db_password</code> dans <code>includes/config.php</code>.',
            $erreurMysql === 1049 => 'La base indiquée dans <code>db_name</code> n’existe pas : vérifiez son nom dans <code>includes/config.php</code>.',
            in_array($erreurMysql, [2002, 2005, 2006], true) => 'Le serveur de base de données est introuvable : vérifiez <code>db_host</code> dans <code>includes/config.php</code>.',
            $code === '42S02' || $erreurMysql === 1146 => 'Il manque des tables : importez <code>database/schema.sql</code> puis <code>database/donnees_initiales.sql</code> dans phpMyAdmin.',
            $code === '42S22' || $erreurMysql === 1054 => 'La structure de la base n’est pas à jour : réimportez <code>database/schema.sql</code>.',
            default => 'La base de données a répondu par une erreur (code ' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '). Le détail est dans le journal d’erreurs PHP.',
        };
    }

    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        header('Retry-After: 600');
        header('Cache-Control: no-store');
    }
    echo '<!DOCTYPE html><html lang="fr-CA"><head><meta charset="utf-8"><meta name="robots" content="noindex">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>Entracte | Théâtrez-vous</title>'
       . '<style>body{font-family:system-ui,sans-serif;background:#FBF6EE;color:#1F4A1C;max-width:38rem;margin:12vh auto;padding:0 1.5rem;line-height:1.55}'
       . 'h1{color:#F2621A}code{background:#F8B58A55;padding:.1em .3em;border-radius:3px}</style></head><body>'
       . '<h1>Entracte</h1><p>Le site de Théâtrez-vous est momentanément indisponible. Revenez dans quelques minutes.</p>'
       . '<p><small><strong>Pour l’équipe du site :</strong> ' . $piste . '</small></p></body></html>';
});

function config(): array
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            throw new RuntimeException('Fichier includes/config.php manquant (copiez config.exemple.php).');
        }
        $config = require $file;
    }
    return $config;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config();
        $pdo = new PDO(
            "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
            $c['db_user'],
            $c['db_password'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        try {
            $pdo->exec("SET time_zone = '" . FUSEAU_SITE . "'");
        } catch (PDOException $e) {
            $pdo->exec("SET time_zone = '" . date('P') . "'");
        }
    }
    return $pdo;
}

function h(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Réglages clé / valeur (table parametres), lus une fois par requête. */
function parametre(string $cle, string $defaut = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT cle, valeur FROM parametres') as $r) $cache[$r['cle']] = (string) $r['valeur'];
        } catch (Throwable $e) {
        }
    }
    return array_key_exists($cle, $cache) ? $cache[$cle] : $defaut;
}

function enregistrer_parametre(string $cle, string $valeur): void
{
    db()->prepare('INSERT INTO parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)')
        ->execute([$cle, $valeur]);
}

function url_site(): string
{
    return rtrim((string) (config()['url_site'] ?? ''), '/');
}
