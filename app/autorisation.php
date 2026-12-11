<?php
// Besoin 2 (Mandresy) : pages protegees et droits par action.
// Regle : chaque route verifie elle meme les droits cote serveur,
// cacher un bouton dans la page ne protege rien.

// visiteur pas connecte -> on l'envoie se connecter et on revient ensuite
function exiger_connexion(): array
{
    $u = utilisateur_courant();
    if ($u === null) {
        $req = Flight::request();
        if ($req->method === 'GET') {
            $_SESSION['apres_connexion'] = chemin_courant() . ($req->query->count() ? '?' . http_build_query($req->query->getData()) : '');
        }
        flash('info', 'Connectez-vous pour acceder a cette page.');
        rediriger('/connexion');
    }
    return $u;
}

// connecte mais pas le bon role -> 403
function exiger_role(string $roleMini): array
{
    $u = exiger_connexion();
    if (!a_le_role($u, $roleMini)) {
        refuser();
    }
    return $u;
}

function refuser(string $message = "Vous n'avez pas les droits pour faire cette action."): never
{
    page_erreur(403, 'Acces refuse', $message);
}

// droits par action, utilises dans les vues pour afficher (ou pas) les boutons
// ET dans les routes pour verifier. Un seul endroit a modifier.
function peut(?array $u, string $action): bool
{
    $droits = [
        'voir_ses_emprunts' => 'utilisateur',
        'gerer_prets' => 'gestionnaire',
        'voir_adherents' => 'gestionnaire',
        'gerer_adherents' => 'gestionnaire', // creer / modifier un adherent (pages de Mendrika)
        'voir_tableau_de_bord' => 'gestionnaire',
        'supprimer_livre' => 'administrateur',
        'desactiver_adherent' => 'administrateur',
        'voir_journal' => 'administrateur',
        // corbeille (niveau 3, partie 2) : un gestionnaire voit et restaure,
        // seul l'admin peut vider pour de bon (c'est la seule action irreversible)
        'voir_corbeille' => 'gestionnaire',
        'restaurer' => 'gestionnaire',
        'purger_corbeille' => 'administrateur',
    ];
    return isset($droits[$action]) && a_le_role($u, $droits[$action]);
}

function exiger_droit(string $action): array
{
    $u = exiger_connexion();
    if (!peut($u, $action)) {
        refuser();
    }
    return $u;
}
