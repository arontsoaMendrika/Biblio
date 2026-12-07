<?php
require __DIR__ . '/../vendor/autoload.php';

Flight::route('/', function () {
    echo 'Hello Biblio !';
});

Flight::route('/livre/@id', function ($id) {
    echo "Livre numéro $id";
});

Flight::start();