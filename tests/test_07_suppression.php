<?php
// Besoin 7 (partie Mandresy) : confirmation, droits, prets lies, journal.
// Depuis le niveau 3 partie 2, supprimer ne veut plus dire effacer : le livre (ou
// l'adherent) part a la corbeille. Le vidage definitif se fait depuis /corbeille
// et il est teste dans test_12_corbeille.php.

function admin(): Navigateur
{
    $n = new Navigateur();
    $n->connecter('admin@biblio.example');
    return $n;
}

// un livre jamais prete, cree pour le test
function livre_jamais_prete(): int
{
    sql("INSERT INTO livres (titre, annee, auteur_id, categorie_id, isbn, exemplaires) VALUES ('Livre en double par erreur', 2020, 1, 3, '9780000000002', 2)");
    return (int) sql_valeur("SELECT id FROM livres WHERE titre = 'Livre en double par erreur'");
}

test('la confirmation nomme le livre et dit ce qui va disparaitre', function () {
    $id = livre_jamais_prete();
    $r = admin()->get("/livres/$id/supprimer");
    verifier_egal(200, $r->code, 'code');
    verifier($r->contient('Mettre « Livre en double par erreur » a la corbeille ?'), 'question avec le titre');
    verifier($r->contient('aucun pret ni aucun adherent'), 'ce qui est touche');
    verifier($r->contient('un gestionnaire peut le restaurer'), 'on dit que c\'est rattrapable');
    verifier($r->contient('Annuler'), 'bouton annuler');
});

test('ouvrir la page de confirmation ne supprime rien, et sans "confirmer" non plus', function () {
    $id = (int) sql_valeur("SELECT id FROM livres WHERE titre = 'Livre en double par erreur'");
    $n = admin();
    $n->get("/livres/$id/supprimer");
    $r = $n->post("/livres/$id/supprimer");
    verifier_egal("/livres/$id/supprimer", $r->redirigeVers(), 'renvoye vers la confirmation');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM livres WHERE id = ?', [$id]), 'toujours la');
});

test('seul l\'administrateur peut supprimer (gestionnaire et etudiant refuses)', function () {
    $id = (int) sql_valeur("SELECT id FROM livres WHERE titre = 'Livre en double par erreur'");
    foreach (['gestion@biblio.example', 'hery@univ.example'] as $email) {
        $n = new Navigateur();
        $n->connecter($email);
        verifier_egal(403, $n->get("/livres/$id/supprimer")->code, "$email page");
        verifier_egal(403, $n->post("/livres/$id/supprimer", ['confirmer' => 'oui'])->code, "$email POST");
    }
    verifier_egal(303, (new Navigateur())->post("/livres/$id/supprimer", ['confirmer' => 'oui'])->code, 'visiteur renvoye a la connexion');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM livres WHERE id = ?', [$id]), 'toujours la');
    // le bouton cache au gestionnaire est verifie dans test_05 (morceau livres/_actions)
});

test('un livre avec un pret en cours ne peut pas etre supprime', function () {
    $n = admin();
    $page = $n->get('/livres/3/supprimer');
    verifier($page->contient('pret(s) en cours'), 'la page explique pourquoi');
    verifier(!str_contains($page->corps, 'name="confirmer"'), 'pas de bouton de confirmation');
    $r = $n->post('/livres/3/supprimer', ['confirmer' => 'oui']);
    verifier_egal('/livres/3', $r->redirigeVers(), 'retour sur la fiche');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM livres WHERE id = 3'), 'livre toujours la');
    verifier($n->get('/livres/3')->contient('Suppression refusee'), 'message de refus');
});

test('un livre deja prete part a la corbeille sans toucher a son historique', function () {
    $n = admin();
    sql("UPDATE emprunts SET date_retour_effective = date('now') WHERE id = 1"); // plus aucun pret en cours sur le livre 3
    $n->post('/livres/3/supprimer', ['confirmer' => 'oui']);
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM livres WHERE id = 3'), 'la ligne est toujours la');
    verifier(sql_valeur('SELECT supprime_le FROM livres WHERE id = 3') !== null, 'mais elle est a la corbeille');
    verifier_egal(0, (int) sql_valeur('SELECT COUNT(*) FROM emprunts e LEFT JOIN livres l ON l.id = e.livre_id WHERE l.id IS NULL'), 'aucun pret orphelin');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts WHERE livre_id = 3'), 'son historique de prets est garde');
    verifier_egal(404, $n->get('/livres/3')->code, 'la fiche sort du catalogue');
    // on le remet en place pour les tests suivants
    sql('UPDATE livres SET supprime_le = NULL WHERE id = 3');
});

test('mise a la corbeille d\'un livre jamais prete + ligne dans le journal', function () {
    $id = (int) sql_valeur("SELECT id FROM livres WHERE titre = 'Livre en double par erreur'");
    $n = admin();
    $r = $n->post("/livres/$id/supprimer", ['confirmer' => 'oui']);
    verifier_egal(303, $r->code, 'code');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM livres WHERE id = ?', [$id]), 'la ligne existe toujours');
    verifier(sql_valeur('SELECT supprime_le FROM livres WHERE id = ?', [$id]) !== null, 'elle est a la corbeille');
    verifier($n->get($r->redirigeVers())->contient('est dans la corbeille'), 'message de succes');
    verifier_egal(404, $n->get("/livres/$id")->code, 'la fiche n\'est plus au catalogue : 404');
    verifier($n->get('/corbeille')->contient('Livre en double par erreur'), 'il apparait dans la corbeille');

    $ligne = sql('SELECT * FROM journal_actions ORDER BY id DESC LIMIT 1')[0];
    verifier_egal('mise_corbeille', $ligne['action'], 'action');
    verifier_egal('admin@biblio.example', $ligne['utilisateur_email'], 'qui');
    verifier_egal('Livre en double par erreur', $ligne['libelle'], 'quoi');
    verifier(str_starts_with($ligne['fait_le'], date('Y-m-d')), 'quand');
    verifier($n->get('/journal')->contient('Livre en double par erreur'), 'visible dans la page journal');
});

// la suppression d'un adherent (logique : actif = 0) est la page de Mendrika (/adherents/{id}/supprimer).
// Ici on verifie ce que Mandresy y a ajoute : reserve a l'admin + ligne dans le journal.
test('adherent : suppression logique refusee s\'il a des livres, sinon faite et notee au journal', function () {
    $n = admin();
    // lalaina (2) a un pret en retard
    verifier($n->get('/adherents/2/supprimer')->contient('Impossible'), 'refus si livres pas rendus');
    $n->post('/adherents/2/supprimer');
    verifier_egal(1, (int) sql_valeur('SELECT actif FROM adherents WHERE id = 2'), 'toujours actif');

    // Volana Razafy (6) a tout rendu
    verifier($n->get('/adherents/6/supprimer')->contient('Vous allez supprimer Volana Razafy'), 'confirmation nominative');
    $n->post('/adherents/6/supprimer');
    verifier_egal(0, (int) sql_valeur('SELECT actif FROM adherents WHERE id = 6'), 'desactive');
    verifier(sql_valeur('SELECT supprime_le FROM adherents WHERE id = 6') !== null, 'date de mise a la corbeille posee');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts WHERE adherent_id = 6'), 'historique garde');
    verifier_egal(1, (int) sql_valeur("SELECT COUNT(*) FROM journal_actions WHERE action = 'mise_corbeille' AND cible_type = 'adherent' AND cible_id = 6"), 'ligne de journal');
    verifier($n->get('/journal')->contient('Volana Razafy (C0006)'), 'visible dans la page journal');
});

test('le gestionnaire ne peut pas supprimer un adherent ni voir le journal', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    // adherent 11 (Sandy Ratsimba), aucun pret, pas touche par le test d'avant
    $fiche = $n->get('/adherents/11');
    verifier_egal(200, $fiche->code, 'il peut voir la fiche');
    verifier(!str_contains($fiche->corps, '/adherents/11/supprimer'), 'pas de bouton Supprimer pour lui');
    verifier_egal(403, $n->get('/adherents/11/supprimer')->code, 'page de confirmation');
    verifier_egal(403, $n->post('/adherents/11/supprimer')->code, 'suppression');
    verifier_egal(1, (int) sql_valeur('SELECT actif FROM adherents WHERE id = 11'), 'toujours actif');
    verifier_egal(403, $n->get('/journal')->code, 'journal');
});
