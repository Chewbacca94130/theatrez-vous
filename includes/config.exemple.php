<?php
// Copiez ce fichier en includes/config.php et remplissez-le avec les accès de la base MySQL (espace client OVH).
// Ne versionnez jamais config.php : il contient le mot de passe de la base.
return [
    'db_host'     => 'xxxxx.mysql.db',
    'db_name'     => 'theatrezvous',
    'db_user'     => 'theatrezvous',
    'db_password' => 'mot-de-passe-de-la-base',

    // Adresse publique du site, sans barre finale (sert dans les liens des courriels).
    'url_site' => 'https://theatrez-vous.ca',

    // Expéditeur des courriels. Chez OVH, ce doit être une VRAIE boîte courriel du domaine (créée dans l'espace client,
    // Emails) : avec une adresse inexistante, mail() répond « envoyé » mais OVH jette le message sans rien dire.
    'courriel_expediteur' => 'ne-pas-repondre@theatrez-vous.ca',

    // Adresse qui reçoit les messages du formulaire « Nous joindre ».
    'courriel_troupe' => 'theatrezvous.tremblant@gmail.com',

    // Envoi des courriels :
    //  'smtp'    (recommandé) : par la boîte courriel de l'expéditeur, avec son mot de passe. Les courriels partent signés
    //            DKIM des serveurs d'OVH : c'est ce qui les fait arriver chez Yahoo (et mieux chez Gmail et Outlook).
    //  'mail'    : fonction mail() de l'hébergement. Simple, mais Yahoo jette souvent ces messages sans prévenir.
    //  'journal' : aucun envoi, écrit dans le journal PHP (pour les essais en local).
    'envoi_courriels' => 'smtp',

    // Mode 'smtp' : serveur d'envoi d'OVH. Compte OVH Canada : smtp.mail.ovh.ca ; compte OVH Europe : ssl0.ovh.net
    // (voir l'espace client, Web Cloud → Emails → la boîte → « Informations générales »).
    'smtp_serveur'      => 'smtp.mail.ovh.ca',
    'smtp_port'         => 465,              // 465 (SSL) ou 587 (STARTTLS)
    'smtp_utilisateur'  => '',               // vide = même adresse que courriel_expediteur
    'smtp_mot_de_passe' => 'mot-de-passe-de-la-boite-courriel',

    // Infolettre : nombre de courriels envoyés par lot.
    'taille_lot' => 40,
];
