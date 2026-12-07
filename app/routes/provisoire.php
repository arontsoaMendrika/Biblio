<?php
// Routes reservees pour les ecrans du menu qui sont pas encore fait.
// Chaque besoin enleve sa ligne ici quand la vraie page arrive.

$pagesProvisoires = [
    '/connexion' => 'Connexion',
    '/livres' => 'Catalogue',
    '/mes-emprunts' => 'Mes emprunts',
    '/emprunts' => 'Gestion des prets',
    '/tableau-de-bord' => 'Tableau de bord',
    '/journal' => 'Journal des actions',
    '/parametres' => 'Parametres',
];

foreach ($pagesProvisoires as $chemin => $titre) {
    Flight::route('GET ' . $chemin, function () use ($titre) {
        rendre('en-construction', [
            'titre' => $titre,
            'ariane' => [['Accueil', '/'], [$titre, null]],
        ]);
    });
}
