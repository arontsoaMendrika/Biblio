<?php

// petite route pour que le js verifie que le serveur repond avant de changer de page (besoin 10)
Flight::route('GET /ping', function () {
    Flight::response()->status(204)->header('Cache-Control', 'no-store');
});
