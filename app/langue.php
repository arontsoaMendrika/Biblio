<?php
// Langue de l'interface (besoin 9). Pour l'instant : le menu, l'entete, le pied de page
// et la page Parametres. Le reste des pages est en francais seulement.

const LANGUES = ['fr' => 'Francais', 'en' => 'English'];

const TRADUCTIONS = [
    'en' => [
        'Accueil' => 'Home',
        'Catalogue' => 'Catalog',
        'Mes emprunts' => 'My loans',
        'Prets' => 'Loans',
        'Adherents' => 'Members',
        'Tableau de bord' => 'Dashboard',
        'Corbeille' => 'Trash',
        'Journal' => 'Log',
        'Parametres' => 'Settings',
        'Connexion' => 'Log in',
        'Deconnexion' => 'Log out',
        'Fil d\'Ariane' => 'Breadcrumb',
        'Menu principal' => 'Main menu',
        'Aller au contenu' => 'Skip to content',
        'bibliotheque universitaire' => 'university library',
        'Mon compte' => 'My account',
        'Preferences' => 'Preferences',
        'Notifications' => 'Notifications',
        'Enregistrer' => 'Save',
    ],
];

function langue_courante(): string
{
    $u = utilisateur_courant();
    $langue = $u['langue'] ?? ($_SESSION['langue'] ?? 'fr');
    return isset(LANGUES[$langue]) ? $langue : 'fr';
}

function t(string $texte): string
{
    return TRADUCTIONS[langue_courante()][$texte] ?? $texte;
}
