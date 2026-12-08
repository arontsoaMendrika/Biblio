<?php
namespace app\controllers;

use Flight;

abstract class BaseController
{

    public function afficher(string $vue, array $donnees = [], string $titre = 'Biblio'): void
    {
        Flight::render($vue, $donnees, 'contenu');
        Flight::render('layout', ['titre' => $titre]);
    }


    public function introuvable(): void
    {
        Flight::response()->status(404);
        $this->afficher('erreurs/404', [], 'Page introuvable');
    }

    public function interdit(string $message = "Vous n'avez pas le droit d'effectuer cette action."): void
    {
        Flight::response()->status(403);
        $this->afficher('erreurs/403', ['message' => $message], 'Accès refusé');
    }

   
    protected function donneesPost(): array
    {
        return Flight::request()->data->getData();
    }

    /** Refuse le POST (403) si le jeton CSRF est absent, faux ou déjà utilisé. */
    protected function csrfOk(): bool
    {
        if (csrf_valide($this->donneesPost()['csrf'] ?? null)) {
            return true;
        }
        $this->interdit('Le formulaire a expiré ou a déjà été envoyé. Revenez en arrière et recommencez.');
        return false;
    }
}
