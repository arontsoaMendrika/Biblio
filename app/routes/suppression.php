<?php
// Besoin 7 (Mandresy) : confirmation, suppression definitive, controle des droits,
// verification des prets lies et journal.
//
// Decisions (voir docs/journal.md) :
// - livre : suppression definitive seulement s'il n'a JAMAIS ete prete (erreur de saisie).
//   S'il a des prets (en cours ou rendus) on refuse : sinon on perd l'historique
//   ou on laisse des prets orphelins. Pour un livre qui sert plus -> archivage (Mendrika).
// - adherent : la suppression (logique, colonne actif) est celle de Mendrika dans
//   AdherentController::supprimer() ; on y a juste ajoute le controle admin et le journal.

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
    if ((int) $liens['total'] > 0) {
        return "Ce livre a deja ete prete {$liens['total']} fois. Le supprimer effacerait l'historique des prets des adherents : archivez-le plutot.";
    }
    return null;
}

Flight::route('GET /livres/@id:[0-9]+/supprimer', function (string $id) {
    exiger_droit('supprimer_livre');
    $livre = livre_par_id((int) $id) ?? page_404("Aucun ouvrage ne porte le numero $id.");
    $liens = liens_livre((int) $livre['id']);

    rendre('suppression/livre', [
        'titre' => 'Supprimer « ' . $livre['titre'] . ' »',
        'ariane' => [['Accueil', '/'], ['Catalogue', chemin_retour_catalogue()], [$livre['titre'], '/livres/' . $livre['id']], ['Supprimer', null]],
        'livre' => $livre,
        'refus' => raison_refus_suppression_livre($liens),
    ]);
});

Flight::route('POST /livres/@id:[0-9]+/supprimer', function (string $id) {
    exiger_droit('supprimer_livre');
    verifier_csrf();
    $livre = livre_par_id((int) $id) ?? page_404("Aucun ouvrage ne porte le numero $id.");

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
    requete('DELETE FROM livres WHERE id = :id', ['id' => $livre['id']]);
    journaliser('suppression_definitive', 'livre', (int) $livre['id'], $livre['titre'], 'ISBN ' . ($livre['isbn'] ?: '-') . ', ' . $livre['exemplaires'] . ' exemplaire(s)');
    db()->exec('COMMIT');

    flash('succes', "Le livre « {$livre['titre']} » a ete supprime definitivement.");
    rediriger(chemin_retour_catalogue());
});

// ---------- journal des actions (admin) ----------

Flight::route('GET /journal', function () {
    exiger_droit('voir_journal');
    rendre('journal/index', [
        'titre' => 'Journal des actions',
        'ariane' => [['Accueil', '/'], ['Journal', null]],
    ] + journal_page((int) entree('page', 1), par_page()));
});
