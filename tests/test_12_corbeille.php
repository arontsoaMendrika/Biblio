<?php
// Niveau 3, partie 2, etape 1 : corbeille, restauration, vidage definitif.
// Ce qu'on verifie surtout : la suppression cache l'element mais ne touche pas
// aux lignes liees, et la restauration les retrouve sans rien reparer.

function comme(string $email): Navigateur
{
    $n = new Navigateur();
    $n->connecter($email);
    return $n;
}

test('la corbeille est reservee au gestionnaire et a l\'admin', function () {
    verifier_egal(403, comme('hery@univ.example')->get('/corbeille')->code, 'etudiant');
    verifier_egal(200, comme('gestion@biblio.example')->get('/corbeille')->code, 'gestionnaire');
    verifier_egal(200, comme('admin@biblio.example')->get('/corbeille')->code, 'admin');
    verifier_egal(303, (new Navigateur())->get('/corbeille')->code, 'visiteur renvoye a la connexion');
});

test('la corbeille montre les deux onglets, avec la date et qui a supprime', function () {
    $r = comme('admin@biblio.example')->get('/corbeille');
    verifier($r->contient('Livres'), 'onglet livres');
    verifier($r->contient('Adherents'), 'onglet adherents');
    // le seed met un livre en double dedans, mis par l'admin le 02/12/2026
    verifier($r->contient('Caligula (saisie en double)'), 'le livre du seed');
    verifier($r->contient('02/12/2026'), 'la date de suppression');
    verifier($r->contient('admin@biblio.example'), 'qui l\'a fait');

    $a = comme('admin@biblio.example')->get('/corbeille', ['type' => 'adherent']);
    verifier($a->contient('Ando Razanakoto'), 'l\'adherent du seed');
});

test('un element a la corbeille sort du catalogue mais garde ses prets', function () {
    // le livre 16 (Clean Code) a le pret 4 en cours : on le rend d'abord
    sql("UPDATE emprunts SET date_retour_effective = date('now') WHERE livre_id = 16");
    $n = comme('admin@biblio.example');
    $n->post('/livres/16/supprimer', ['confirmer' => 'oui']);

    verifier_egal(404, $n->get('/livres/16')->code, 'la fiche n\'est plus la');
    // on cherche par son isbn, qui est unique : « Clean Code » tout seul ressort aussi
    // « The Clean Coder » et « Clean Architecture », et le mot tape reste dans le champ
    verifier($n->get('/livres', ['q' => '9782000000016'])->contient('Aucun ouvrage ne correspond'), 'plus dans le catalogue');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts WHERE livre_id = 16'), 'son pret est garde');
    verifier_egal(0, (int) sql_valeur('SELECT COUNT(*) FROM historique_statuts_emprunt h LEFT JOIN emprunts e ON e.id = h.emprunt_id WHERE e.id IS NULL'), 'aucune ligne d\'historique orpheline');
    // il n'est plus pretable : la recherche du formulaire de pret ne le trouve plus
    verifier($n->post('/emprunts', ['carte' => 'C0004', 'livre' => '16'])->code >= 200, 'le formulaire de pret repond');
    verifier_egal(0, (int) sql_valeur("SELECT COUNT(*) FROM emprunts WHERE livre_id = 16 AND date_retour_effective IS NULL"), 'aucun nouveau pret sur un livre a la corbeille');
});

test('restaurer remet l\'element en place sans rien reparer, et c\'est note au journal', function () {
    $n = comme('gestion@biblio.example'); // un gestionnaire suffit pour restaurer
    $r = $n->post('/corbeille/livre/16/restaurer');
    verifier_egal(303, $r->code, 'code');
    verifier_egal(null, sql_valeur('SELECT supprime_le FROM livres WHERE id = 16'), 'supprime_le remis a NULL');
    verifier_egal(200, $n->get('/livres/16')->code, 'la fiche revient');
    verifier($n->get('/livres', ['q' => '9782000000016'])->contient('Clean Code'), 'de nouveau au catalogue');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts WHERE livre_id = 16'), 'son pret est toujours la, on a rien eu a remonter');
    verifier_egal(1, (int) sql_valeur("SELECT COUNT(*) FROM journal_actions WHERE action = 'restauration' AND cible_type = 'livre' AND cible_id = 16"), 'ligne de journal');
});

test('restaurer un adherent le remet dans les listes avec son historique', function () {
    $n = comme('gestion@biblio.example');
    $id = (int) sql_valeur("SELECT id FROM adherents WHERE numero_carte = 'C0015'");
    $n->post("/corbeille/adherent/$id/restaurer");
    verifier_egal(1, (int) sql_valeur('SELECT actif FROM adherents WHERE id = ?', [$id]), 'actif remis a 1');
    verifier_egal(null, sql_valeur('SELECT supprime_le FROM adherents WHERE id = ?', [$id]), 'supprime_le remis a NULL');
    verifier_egal(200, $n->get("/adherents/$id")->code, 'sa fiche s\'ouvre');
    // on le remet a la corbeille pour la suite
    $n2 = comme('admin@biblio.example');
    $n2->post("/adherents/$id/supprimer");
    verifier(sql_valeur('SELECT supprime_le FROM adherents WHERE id = ?', [$id]) !== null, 'remis a la corbeille');
});

test('le vidage definitif est refuse au gestionnaire', function () {
    $id = (int) sql_valeur("SELECT id FROM livres WHERE isbn = '9782000000026'");
    $n = comme('gestion@biblio.example');
    verifier_egal(403, $n->get("/corbeille/livre/$id/supprimer")->code, 'page de confirmation');
    verifier_egal(403, $n->post("/corbeille/livre/$id/supprimer", ['confirmer' => 'oui'])->code, 'POST');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM livres WHERE id = ?', [$id]), 'toujours la');
});

test('l\'admin vide un element sans ligne liee, et la ligne de journal reste lisible', function () {
    $id = (int) sql_valeur("SELECT id FROM livres WHERE isbn = '9782000000026'");
    $n = comme('admin@biblio.example');
    $page = $n->get("/corbeille/livre/$id/supprimer");
    verifier($page->contient('Vider definitivement'), 'la confirmation le dit clairement');
    verifier($page->contient('on ne peut plus la restaurer'), 'elle previent que c\'est definitif');

    $r = $n->post("/corbeille/livre/$id/supprimer", ['confirmer' => 'oui']);
    verifier_egal(303, $r->code, 'code');
    verifier_egal(0, (int) sql_valeur('SELECT COUNT(*) FROM livres WHERE id = ?', [$id]), 'la ligne est effacee');
    verifier_egal(1, (int) sql_valeur("SELECT COUNT(*) FROM journal_actions WHERE action = 'suppression_definitive' AND cible_id = ?", [$id]), 'ligne de journal');
    // le libelle est recopie dans le journal : la ligne reste lisible meme sans le livre
    verifier($n->get('/journal')->contient('Caligula (saisie en double)'), 'le journal garde le titre');
});

test('le vidage est refuse quand l\'element a des prets dans l\'historique', function () {
    // le livre 7 a un pret rendu : on le met a la corbeille puis on essaie de le vider
    $n = comme('admin@biblio.example');
    $n->post('/livres/7/supprimer', ['confirmer' => 'oui']);
    verifier(sql_valeur('SELECT supprime_le FROM livres WHERE id = 7') !== null, 'bien a la corbeille');

    verifier(comme('admin@biblio.example')->get('/corbeille')->contient('Vidage impossible'), 'le bouton Vider est remplace par l\'explication');
    $r = $n->get('/corbeille/livre/7/supprimer');
    verifier_egal('/corbeille?type=livre', $r->redirigeVers(), 'la page de confirmation renvoie a la corbeille');
    $n->post('/corbeille/livre/7/supprimer', ['confirmer' => 'oui']);
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM livres WHERE id = 7'), 'le livre est toujours la');
    verifier($n->get('/corbeille')->contient('Vidage refuse'), 'message de refus');
    $n->post('/corbeille/livre/7/restaurer');
});

test('un POST de la corbeille sans jeton csrf est refuse', function () {
    $n = comme('admin@biblio.example');
    $id = (int) sql_valeur("SELECT id FROM adherents WHERE numero_carte = 'C0015'");
    verifier_egal(403, $n->post("/corbeille/adherent/$id/restaurer", ['_csrf' => 'faux', 'csrf' => 'faux'], false)->code, 'restauration');
    verifier(sql_valeur('SELECT supprime_le FROM adherents WHERE id = ?', [$id]) !== null, 'rien n\'a bouge');
});

test('un type inconnu ou un id inconnu dans l\'adresse donne un 404, pas une erreur', function () {
    $n = comme('admin@biblio.example');
    verifier_egal(404, $n->post('/corbeille/pizza/1/restaurer')->code, 'type inconnu');
    verifier_egal(404, $n->post('/corbeille/livre/999999/restaurer')->code, 'id inconnu');
    // un livre qui existe mais qui n'est PAS a la corbeille ne se restaure pas
    verifier_egal(404, $n->post('/corbeille/livre/1/restaurer')->code, 'livre pas a la corbeille');
});
