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

    // Expéditeur des courriels (une adresse du domaine ; pas besoin d'une vraie boîte).
    'courriel_expediteur' => 'ne-pas-repondre@theatrez-vous.ca',

    // Adresse qui reçoit les messages du formulaire « Nous joindre ».
    'courriel_troupe' => 'theatrezvous.tremblant@gmail.com',

    // Envoi des courriels : 'mail' (fonction mail() d'OVH), 'journal' (aucun envoi, écrit dans le journal PHP : pour les essais).
    'envoi_courriels' => 'mail',

    // Infolettre : nombre de courriels envoyés par lot.
    'taille_lot' => 40,
];
