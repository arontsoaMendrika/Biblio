<?php
// Routes reservees pour les ecrans du menu qui sont pas encore fait.
// Chaque besoin enleve sa ligne ici quand la vraie page arrive.
// Meme vide, une page protegee verifie deja le droit (sinon on oublie apres).

$pagesProvisoires = [
    // chemin => [titre, droit necessaire ou null]
    '/emprunts' => ['Gestion des prets', 'gerer_prets'],
    '/emprunts/nouveau' => ['Nouveau pret', 'gerer_prets'],
    '/tableau-de-bord' => ['Tableau de bord', 'voir_tableau_de_bord'],
    '/journal' => ['Journal des actions', 'voir_journal'],
    '/parametres' => ['Parametres', 'connecte'],
];

foreach ($pagesProvisoires as $chemin => [$titre, $droit]) {
    Flight::route('GET ' . $chemin, function () use ($titre, $droit) {
        if ($droit === 'connecte') {
            exiger_connexion();
        } elseif ($droit !== null) {
            exiger_droit($droit);
        }
        rendre('en-construction', [
            'titre' => $titre,
            'ariane' => [['Accueil', '/'], [$titre, null]],
        ]);
    });
}
