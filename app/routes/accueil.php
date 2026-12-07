<?php

Flight::route('GET /', function () {
    rendre('accueil', [
        'titre' => 'Accueil',
        'u' => utilisateur_courant(),
    ]);
});
