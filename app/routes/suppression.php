<?php
// Besoin 7 (Mandresy) : confirmation, controle des droits, verification des prets lies
// et journal.
//
// Decisions (voir docs/journal.md) :
// - depuis le niveau 3 partie 2, supprimer un livre ne l'efface plus : ca le met a la
//   corbeille (colonne supprime_le). Il sort du catalogue et des prets possibles, mais
//   l'historique des prets des adherents reste entier et un gestionnaire peut le remettre.
//   Seul l'admin peut le vider pour de bon, depuis /corbeille, et seulement s'il n'a
//   jamais ete prete (voir app/routes/corbeille.php).
// - on refuse quand meme la mise a la corbeille d'un livre qui a des prets EN COURS :
//   sinon on cacherait un livre que des adherents ont entre les mains.
// - adherent : la suppression (logique) est celle de Mendrika dans
//   AdherentController::supprimer() ; on y a juste ajoute le controle admin, le journal
//   et la date de mise a la corbeille.

// ce qui est lie au livre, pour dire exactement ce qui disparait (ou pourquoi on refuse)
function liens_livre(int $livreId): array
{
    return une_ligne(
        'SELECT COUNT(*) AS total, COALESCE(SUM(date_retour_effective IS NULL), 0) AS en_cours
         FROM emprunts WHERE livre_id = :id',
        ['id' => $livreId]
    );
}

function raison_refus_suppression_livre(array $liens): ?string
{
    if ((int) $liens['en_cours'] > 0) {
        return "Ce livre a {$liens['en_cours']} pret(s) en cours : il ne peut pas etre supprime tant que les exemplaires ne sont pas rendus.";
    }
    // les prets deja rendus ne bloquent plus : la mise a la corbeille ne les touche pas,
    // ils restent dans l'historique du livre et dans celui de l'adherent.
    return null;
}

Flight::route('GET /livres/@id:[0-9]+/supprimer', function (string $id) {
    exiger_droit('supprimer_livre');
    $livre = livre_par_id((int) $id) ?? page_introuvable();
    $liens = liens_livre((int) $livre['id']);

    rendre('suppression/livre', [
        'titre' => 'Supprimer « ' . $livre['titre'] . ' »',
        'liens' => $liens,
        'ariane' => [['Accueil', '/'], ['Catalogue', chemin_retour_catalogue()], [$livre['titre'], '/livres/' . $livre['id']], ['Supprimer', null]],
        'livre' => $livre,
        'refus' => raison_refus_suppression_livre($liens),
    ]);
});

Flight::route('POST /livres/@id:[0-9]+/supprimer', function (string $id) {
    exiger_droit('supprimer_livre');
    verifier_csrf();
    $livre = livre_par_id((int) $id) ?? page_introuvable();

    if (entree('confirmer') !== 'oui') {
        rediriger('/livres/' . $livre['id'] . '/supprimer');
    }

    db()->exec('BEGIN IMMEDIATE');
    // on reverifie au moment de supprimer (un pret a pu etre enregistre entre temps)
    $refus = raison_refus_suppression_livre(liens_livre((int) $livre['id']));
    if ($refus) {
        db()->exec('ROLLBACK');
        flash('erreur', 'Suppression refusee. ' . $refus);
        rediriger('/livres/' . $livre['id']);
    }
    mettre_a_la_corbeille('livre', (int) $livre['id']);
    journaliser('mise_corbeille', 'livre', (int) $livre['id'], $livre['titre'], 'ISBN ' . ($livre['isbn'] ?: '-') . ', ' . $livre['exemplaires'] . ' exemplaire(s)');
    db()->exec('COMMIT');

    flash('succes', "Le livre « {$livre['titre']} » est dans la corbeille. Il n'est plus au catalogue, mais rien n'est perdu : un gestionnaire peut le restaurer.");
    rediriger(chemin_retour_catalogue());
});

// ---------- journal des actions (admin) ----------

Flight::route('GET /journal', function () {
    $u = exiger_droit('voir_journal');
    rendre('journal/index', [
        'titre' => 'Journal des actions',
        'ariane' => [['Accueil', '/'], ['Journal', null]],
        'u' => $u,
    ] + journal_page((int) entree('page', 1), par_page()));
});
