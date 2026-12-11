<?php
declare(strict_types=1);
require __DIR__ . '/_init.php';
exiger_connexion();

// Nouveautés : affiche CHANGELOG.md (à la racine du site, protégé par le .htaccess),
// une section repliable par version, sans les consignes « Pour la mise en ligne ».

/** Gras, code et liens d'une ligne de Markdown, après échappement. */
function md_en_ligne(string $texte): string
{
    $t = h($texte);
    $t = preg_replace('/`([^`]+)`/', '<code>$1</code>', $t);
    $t = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t);
    return preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/', fn($m) => '<a href="' . $m[2] . '" rel="noopener">' . $m[1] . '</a>', $t);
}

/** Découpe le journal en versions : [['titre' => …, 'html' => …], …]. */
function lire_nouveautes(string $fichier): array
{
    if (!is_file($fichier)) return [];
    $versions = [];
    $courante = null;
    $html = '';
    $listes = 0;          // profondeur des listes ouvertes
    $paragraphe = [];
    $masque = false;      // dans une section « Pour la mise en ligne »

    $fermerParagraphe = function () use (&$paragraphe, &$html) {
        if ($paragraphe) $html .= '<p>' . md_en_ligne(implode(' ', $paragraphe)) . '</p>';
        $paragraphe = [];
    };
    $fermerListes = function (int $jusqua = 0) use (&$listes, &$html) {
        while ($listes > $jusqua) { $html .= '</li></ul>'; $listes--; }
    };
    $terminerVersion = function () use (&$courante, &$html, &$versions, $fermerParagraphe, $fermerListes) {
        $fermerParagraphe();
        $fermerListes();
        if ($courante !== null) $versions[] = ['titre' => $courante, 'html' => $html];
        $html = '';
    };

    foreach (preg_split('/\R/', (string) file_get_contents($fichier)) as $ligne) {
        if (preg_match('/^## (.+)$/', $ligne, $m)) {
            $terminerVersion();
            $courante = trim($m[1]);
            $masque = false;
            continue;
        }
        if ($courante === null) continue;     // titre et introduction du fichier
        if (preg_match('/^(#{3,4}) (.+)$/', $ligne, $m)) {
            $fermerParagraphe();
            $fermerListes();
            $masque = stripos($m[2], 'mise en ligne') !== false;
            if (!$masque) $html .= $m[1] === '###' ? '<h3>' . md_en_ligne($m[2]) . '</h3>' : '<h4>' . md_en_ligne($m[2]) . '</h4>';
            continue;
        }
        if ($masque) continue;
        if (preg_match('/^( *)[-*] (.+)$/', $ligne, $m)) {
            $fermerParagraphe();
            $niveau = intdiv(strlen($m[1]), 2) + 1;
            if ($niveau > $listes) {
                while ($listes < $niveau) { $html .= '<ul><li>'; $listes++; }
            } else {
                $fermerListes($niveau);
                $html .= '</li><li>';
            }
            $html .= md_en_ligne($m[2]);
            continue;
        }
        if (trim($ligne) === '') {
            $fermerParagraphe();
            continue;
        }
        if ($listes > 0 && preg_match('/^ +\S/', $ligne)) {      // suite d'un élément de liste
            $html .= ' ' . md_en_ligne(trim($ligne));
            continue;
        }
        $fermerListes();
        $paragraphe[] = trim($ligne);
    }
    $terminerVersion();
    return $versions;
}

$versions = lire_nouveautes(__DIR__ . '/../CHANGELOG.md');

entete('Nouveautés', 'nouveautes');
?>
<h1>Nouveautés</h1>
<p class="aide">Ce qui a changé à chaque version du site et de la Régie. Vous utilisez la <strong>version <?= h(VERSION) ?></strong>.</p>
<?php if (!$versions): ?>
  <section class="carte"><p class="vide">Le journal des nouveautés (CHANGELOG.md) n’a pas encore été envoyé sur le serveur.</p></section>
<?php endif; ?>
<?php foreach ($versions as $i => $v): ?>
  <details class="carte nouveaute" <?= $i === 0 ? 'open' : '' ?>>
    <summary><?= md_en_ligne($v['titre']) ?></summary>
    <div class="nouveaute-corps"><?= $v['html'] ?></div>
  </details>
<?php endforeach; ?>
<?php pied();
