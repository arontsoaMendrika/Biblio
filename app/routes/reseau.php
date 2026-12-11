<?php
// Etat du reseau (niveau 3, partie 2, etape 4).
// /ping : la plus petite reponse possible, pour que le navigateur sache si le serveur
// repond vraiment. navigator.onLine dit seulement si la carte reseau est branchee : avec
// un wifi connecte mais sans internet il repond "en ligne" alors que rien ne passe.
// Pas de session, pas de base, pas de droits : juste 204 et aucun contenu.
Flight::route('GET /ping', function () {
    Flight::response()->status(204)->header('Cache-Control', 'no-store')->send();
    exit;
});
