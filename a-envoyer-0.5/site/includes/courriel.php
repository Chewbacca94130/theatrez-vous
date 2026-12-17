<?php
declare(strict_types=1);

/**
 * Envoi des courriels du site (invitations, mots de passe, abonnements, infolettre, formulaire de contact).
 *
 * Trois modes (clé 'envoi_courriels' de config.php) :
 *  - 'smtp'    : connexion authentifiée à la boîte courriel de l'expéditeur (MX Plan d'OVH). Le message part
 *                des serveurs courriel d'OVH, signé DKIM quand DKIM est activé pour le domaine : c'est ce
 *                qu'exigent Yahoo et, de plus en plus, Gmail et Outlook. Si le serveur SMTP ne répond pas,
 *                le site se rabat sur mail() pour ne rien perdre.
 *  - 'mail'    : fonction mail() de l'hébergement (comme les Mamabeast). Pas de signature DKIM : Yahoo jette
 *                souvent ces messages sans prévenir.
 *  - 'journal' : rien ne part, le courriel est écrit dans le journal PHP (essais en local).
 */
function envoyer_courriel(string $destinataire, string $sujet, string $texte, string $repondre_a = '', array $entetes_sup = []): bool
{
    courriel_erreur('');
    if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) return courriel_erreur('adresse du destinataire invalide');
    if ($repondre_a !== '' && !filter_var($repondre_a, FILTER_VALIDATE_EMAIL)) return courriel_erreur('adresse de réponse invalide');
    $c = config();
    $expediteur = (string) ($c['courriel_expediteur'] ?? '');
    if (!filter_var($expediteur, FILTER_VALIDATE_EMAIL)) return courriel_erreur('courriel_expediteur manquant ou invalide dans config.php');

    $mode = (string) ($c['envoi_courriels'] ?? 'mail');
    if ($mode === 'journal') {
        error_log("[courriel] (journal) à $destinataire : $sujet\n$texte");
        return true;
    }

    $domaine = substr((string) strrchr($expediteur, '@'), 1);
    $nom = parametre('nom_troupe', 'Théâtrez-vous');
    $entetes = [
        'From'                      => mb_encode_mimeheader($nom, 'UTF-8', 'Q') . " <$expediteur>",
        'Date'                      => date('r'),
        'Message-ID'                => '<' . bin2hex(random_bytes(12)) . '@' . $domaine . '>',
        'MIME-Version'              => '1.0',
        'Content-Type'              => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'quoted-printable',
    ] + $entetes_sup;
    if ($repondre_a !== '') $entetes['Reply-To'] = $repondre_a;
    $sujet_code = mb_encode_mimeheader($sujet, 'UTF-8', 'Q');
    // Quoted-printable : aucune ligne de plus de 76 caractères, les longs liens d'invitation passent partout.
    $corps = quoted_printable_encode(str_replace(["\r\n", "\r", "\n"], ["\n", "\n", "\r\n"], $texte));

    if ($mode === 'smtp') {
        $ok = envoyer_par_smtp($c, $expediteur, $destinataire, $sujet_code, $entetes, $corps);
        if ($ok) return true;
        error_log('[courriel] SMTP en échec (' . courriel_erreur() . "), envoi par mail() à $destinataire");
    }

    $ok = @mail($destinataire, $sujet_code, $corps, $entetes, '-f' . $expediteur);
    if (!$ok) {
        error_log("[courriel] échec d'envoi à $destinataire");
        return courriel_erreur(($mode === 'smtp' ? courriel_erreur() . ' ; ' : '') . 'mail() a refusé le message');
    }
    return true;
}

/** Retient (avec un argument) ou rend (sans argument) la raison du dernier échec d'envoi. Rend false pour « return courriel_erreur(...) ». */
function courriel_erreur(?string $message = null): string|false
{
    static $derniere = '';
    if ($message === null) return $derniere;
    $derniere = $message;
    return false;
}

/** Envoi par SMTP authentifié (SSL sur le port 465, ou STARTTLS sur le 587), sans bibliothèque externe. */
function envoyer_par_smtp(array $c, string $expediteur, string $destinataire, string $sujet, array $entetes, string $corps): bool
{
    $serveur = (string) ($c['smtp_serveur'] ?? '');
    $port = (int) ($c['smtp_port'] ?? 465);
    $utilisateur = (string) (($c['smtp_utilisateur'] ?? '') ?: $expediteur);
    $mot_de_passe = (string) ($c['smtp_mot_de_passe'] ?? '');
    if ($serveur === '' || $mot_de_passe === '') return courriel_erreur('smtp_serveur ou smtp_mot_de_passe manquant dans config.php');

    $erreur_no = 0;
    $erreur = '';
    $adresse = ($port === 465 ? 'ssl://' : 'tcp://') . $serveur . ':' . $port;
    $contexte = stream_context_create(['ssl' => ['peer_name' => $serveur, 'verify_peer' => true, 'verify_peer_name' => true]]);
    $f = @stream_socket_client($adresse, $erreur_no, $erreur, 15, STREAM_CLIENT_CONNECT, $contexte);
    if (!$f) return courriel_erreur("connexion à $serveur:$port impossible ($erreur)");
    stream_set_timeout($f, 30);

    // Lit une réponse (éventuellement sur plusieurs lignes) et vérifie son code.
    $lire = function (array $codes_ok) use ($f): bool {
        $reponse = '';
        while (($ligne = fgets($f, 1024)) !== false) {
            $reponse .= $ligne;
            if (strlen($ligne) < 4 || $ligne[3] !== '-') break;
        }
        $code = (int) substr($reponse, 0, 3);
        if (!in_array($code, $codes_ok, true)) {
            courriel_erreur('le serveur courriel a répondu : ' . trim(preg_replace('/\s+/', ' ', $reponse) ?: 'rien'));
            return false;
        }
        return true;
    };
    $dire = function (string $commande, array $codes_ok) use ($f, $lire): bool {
        fwrite($f, $commande . "\r\n");
        return $lire($codes_ok);
    };

    $hote = parse_url((string) ($c['url_site'] ?? ''), PHP_URL_HOST) ?: 'localhost';
    $ok = $lire([220]) && $dire("EHLO $hote", [250]);
    if ($ok && $port !== 465) {
        $ok = $dire('STARTTLS', [220])
            && stream_socket_enable_crypto($f, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)
            && $dire("EHLO $hote", [250]);
    }
    $ok = $ok
        && $dire('AUTH LOGIN', [334])
        && $dire(base64_encode($utilisateur), [334])
        && $dire(base64_encode($mot_de_passe), [235])
        && $dire("MAIL FROM:<$expediteur>", [250])
        && $dire("RCPT TO:<$destinataire>", [250, 251])
        && $dire('DATA', [354]);
    if ($ok) {
        $message = "To: $destinataire\r\nSubject: $sujet\r\n";
        foreach ($entetes as $nom => $valeur) $message .= "$nom: $valeur\r\n";
        $message .= "\r\n" . preg_replace('/^\./m', '..', $corps);
        $ok = $dire($message . "\r\n.", [250]);
    }
    @fwrite($f, "QUIT\r\n");
    fclose($f);
    return $ok;
}
