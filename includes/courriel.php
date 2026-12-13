<?php
declare(strict_types=1);

/**
 * Envoie un courriel texte en UTF-8 avec la fonction mail() de l'hébergement (comme les Mamabeast).
 * En mode 'journal' (config envoi_courriels), rien ne part : le courriel est écrit dans le journal PHP.
 */
function envoyer_courriel(string $destinataire, string $sujet, string $texte, string $repondre_a = '', array $entetes_sup = []): bool
{
    if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) return false;
    if ($repondre_a !== '' && !filter_var($repondre_a, FILTER_VALIDATE_EMAIL)) return false;
    $c = config();
    $expediteur = (string) ($c['courriel_expediteur'] ?? '');
    if (!filter_var($expediteur, FILTER_VALIDATE_EMAIL)) return false;

    if (($c['envoi_courriels'] ?? 'mail') === 'journal') {
        error_log("[courriel] (journal) à $destinataire : $sujet\n$texte");
        return true;
    }

    $nom = parametre('nom_troupe', 'Théâtrez-vous');
    $entetes = [
        'From'                      => mb_encode_mimeheader($nom, 'UTF-8') . " <$expediteur>",
        'MIME-Version'              => '1.0',
        'Content-Type'              => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => '8bit',
        'Message-ID'                => '<' . bin2hex(random_bytes(12)) . '@' . (substr(strrchr($expediteur, '@'), 1)) . '>',
        'Date'                      => date('r'),
    ] + $entetes_sup;
    if ($repondre_a !== '') $entetes['Reply-To'] = $repondre_a;
    $ok = @mail($destinataire, mb_encode_mimeheader($sujet, 'UTF-8'), str_replace("\n", "\r\n", $texte), $entetes, '-f' . $expediteur);
    if (!$ok) error_log("[courriel] échec d'envoi à $destinataire");
    return $ok;
}
