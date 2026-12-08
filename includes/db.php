<?php
declare(strict_types=1);

// Heure du Québec, quel que soit le fuseau du serveur.
const FUSEAU_SITE = 'America/Toronto';
date_default_timezone_set(FUSEAU_SITE);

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
