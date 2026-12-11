<?php
// Menu principal selon le role + fil d'Ariane

// niveau de chaque role, un role "superieur" a aussi les droits du dessous
const NIVEAUX_ROLES = ['visiteur' => 0, 'utilisateur' => 1, 'gestionnaire' => 2, 'administrateur' => 3];

function role_de(?array $u): string
{
    return $u['role'] ?? 'visiteur';
}

function a_le_role(?array $u, string $roleMini): bool
{
    return (NIVEAUX_ROLES[role_de($u)] ?? 0) >= NIVEAUX_ROLES[$roleMini];
}

// [libelle, chemin, role minimum, role maximum (null = pas de max)]
function entrees_menu(): array
{
    return [
        ['Accueil', '/', 'visiteur', null],
        ['Catalogue', '/livres', 'visiteur', null],
        ['Mes emprunts', '/mes-emprunts', 'utilisateur', 'utilisateur'],
        ['Prets', '/emprunts', 'gestionnaire', null],
        ['Adherents', '/adherents', 'gestionnaire', null], // pages de Mendrika
        ['Tableau de bord', '/tableau-de-bord', 'gestionnaire', null],
        ['Corbeille', '/corbeille', 'gestionnaire', null],
        ['Journal', '/journal', 'administrateur', null],
        ['Parametres', '/parametres', 'utilisateur', null],
    ];
}

function menu_pour(?array $u): array
{
    $niveau = NIVEAUX_ROLES[role_de($u)];
    $menu = [];
    foreach (entrees_menu() as [$libelle, $chemin, $min, $max]) {
        if ($niveau < NIVEAUX_ROLES[$min]) {
            continue;
        }
        if ($max !== null && $niveau > NIVEAUX_ROLES[$max]) {
            continue;
        }
        $menu[] = ['libelle' => $libelle, 'chemin' => $chemin];
    }
    return $menu;
}

// l'entree est active si on est dessus ou dans une sous page (ex /livres/3 -> Catalogue)
function est_actif(string $chemin): bool
{
    $courant = chemin_courant();
    if ($chemin === '/') {
        return $courant === '/';
    }
    return $courant === $chemin || str_starts_with($courant, $chemin . '/');
}
