<?php
// Besoin 6 (partie Mandresy) : regles metier du pret, validation serveur, double envoi

function formulaire_pret(Navigateur $n, string $livre = ''): string
{
    $r = $n->get('/emprunts/nouveau', $livre !== '' ? ['livre' => $livre] : []);
    verifier_egal(200, $r->code, 'formulaire de pret');
    preg_match('/name="jeton_formulaire" value="([a-f0-9]+)"/', $r->corps, $m);
    verifier(isset($m[1]), 'jeton du formulaire absent');
    return $m[1];
}

function gestionnaire(): Navigateur
{
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    return $n;
}

$dans = fn(int $jours) => date('Y-m-d', strtotime("+$jours days"));

test('le formulaire propose une date de retour par defaut a +14 jours', function () use ($dans) {
    $r = gestionnaire()->get('/emprunts/nouveau', ['livre' => '2']);
    verifier($r->contient('La Carte et le Territoire'), 'le livre choisi est rappele');
    verifier(str_contains($r->corps, 'value="' . $dans(14) . '"'), 'date par defaut');
});

test('un pret valide est enregistre une seule fois meme avec un double envoi', function () use ($dans) {
    $n = gestionnaire();
    $jeton = formulaire_pret($n, '2');
    $avant = (int) sql_valeur('SELECT COUNT(*) FROM emprunts');
    $donnees = ['livre' => '2', 'carte' => 'c0001', 'date_retour_prevue' => $dans(14), 'jeton_formulaire' => $jeton];

    $r1 = $n->post('/emprunts', $donnees);
    verifier_egal(303, $r1->code, 'premier envoi');
    $r2 = $n->post('/emprunts', $donnees);
    verifier_egal(303, $r2->code, 'deuxieme envoi');
    verifier_egal($r1->redirigeVers(), $r2->redirigeVers(), 'le deuxieme envoi renvoie sur le meme pret');
    verifier_egal($avant + 1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts'), 'une seule ligne creee');
    verifier($n->get($r1->redirigeVers())->contient('Pret enregistre'), 'message de succes');
});

test('un envoi direct au serveur avec des donnees invalides est refuse, champ par champ', function () {
    $n = gestionnaire();
    $r = $n->post('/emprunts', ['livre' => 'abc', 'carte' => '12', 'date_retour_prevue' => '2026-13-45', 'jeton_formulaire' => formulaire_pret($n)]);
    verifier_egal(422, $r->code, 'code');
    verifier($r->contient('Aucun livre ne correspond a « abc »'), 'erreur livre');
    verifier($r->contient('Le numero de carte commence par C'), 'erreur carte');
    verifier($r->contient('Date invalide'), 'erreur date');
    verifier($r->contient('corrigez les 3 champs signales'), 'resume des erreurs');
});

test('la saisie est conservee apres une erreur', function () {
    $n = gestionnaire();
    $r = $n->post('/emprunts', ['livre' => '9782070360024', 'carte' => 'C0777', 'date_retour_prevue' => '2020-01-01', 'jeton_formulaire' => formulaire_pret($n)]);
    verifier_egal(422, $r->code, 'code');
    foreach (['value="9782070360024"', 'value="C0777"', 'value="2020-01-01"'] as $valeur) {
        verifier(str_contains($r->corps, $valeur), "valeur perdue : $valeur");
    }
});

test('regles metier : livre indisponible, retard, deja emprunte, date trop loin', function () use ($dans) {
    $n = gestionnaire();
    $cas = [
        // [livre, carte, date, message attendu]
        ['3', 'C0006', $dans(14), 'Plus aucun exemplaire disponible'],   // L'Etranger : son seul exemplaire est prete a hery
        ['2', 'C0002', $dans(14), 'pret en retard'],                     // lalaina a un retard
        ['10', 'C0005', $dans(14), 'deja ce livre en cours'],            // Mamy a deja Le Petit Prince (encore 1 exemplaire libre)
        ['4', 'C0006', $dans(45), '30 jours maximum'],
        ['4', 'C0006', date('Y-m-d'), 'apres aujourd\'hui'],
        ['4', 'C9999', $dans(14), 'Aucun adherent avec la carte C9999'],
    ];
    foreach ($cas as [$livre, $carte, $date, $message]) {
        $r = $n->post('/emprunts', ['livre' => $livre, 'carte' => $carte, 'date_retour_prevue' => $date, 'jeton_formulaire' => formulaire_pret($n)]);
        verifier_egal(422, $r->code, "cas $livre/$carte/$date");
        verifier($r->contient($message), "message attendu : $message");
    }
});

test('regles metier : 3 prets maximum et carte desactivee', function () use ($dans) {
    $n = gestionnaire();
    // Volana (C0006, adherent 6) a tout rendu : on lui donne 3 prets en cours
    sql("UPDATE livres SET exemplaires = 10");
    sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES (6, 2, date('now'), date('now', '+10 days'))");
    sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES (6, 1, date('now'), date('now', '+10 days'))");
    sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES (6, 3, date('now'), date('now', '+10 days'))");
    $r = $n->post('/emprunts', ['livre' => '4', 'carte' => 'C0006', 'date_retour_prevue' => $dans(14), 'jeton_formulaire' => formulaire_pret($n)]);
    verifier($r->contient('deja 3 prets en cours'), 'maximum 3');

    sql("UPDATE adherents SET actif = 0 WHERE numero_carte = 'C0006'");
    $r = $n->post('/emprunts', ['livre' => '4', 'carte' => 'C0006', 'date_retour_prevue' => $dans(14), 'jeton_formulaire' => formulaire_pret($n)]);
    verifier($r->contient('carte est desactivee'), 'carte desactivee');
});

test('un etudiant ne peut pas enregistrer de pret ni de retour, meme en envoyant la requete a la main', function () use ($dans) {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    verifier_egal(403, $n->post('/emprunts', ['livre' => '2', 'carte' => 'C0001', 'date_retour_prevue' => $dans(14)])->code, 'pret');
    verifier_egal(403, $n->post('/emprunts/1/retour')->code, 'retour');
    verifier(sql_valeur('SELECT date_retour_effective FROM emprunts WHERE id = 1') === null, 'rien n\'a change');
});

test('retour d\'un livre : enregistre une fois, avec le nombre de jours de retard', function () {
    $n = gestionnaire();
    $r = $n->post('/emprunts/2/retour', ['retour' => '/emprunts/2']);
    verifier_egal('/emprunts/2', $r->redirigeVers(), 'retour sur la page du pret');
    $page = $n->get('/emprunts/2');
    verifier($page->contient('Retour enregistre') && $page->contient('de retard'), 'message avec le retard');
    verifier_egal(date('Y-m-d'), sql_valeur('SELECT date_retour_effective FROM emprunts WHERE id = 2'), 'date de retour');

    $n->post('/emprunts/2/retour');
    verifier($n->get('/emprunts')->contient('deja ete rendu'), 'un deuxieme retour est refuse avec un message');
    verifier_egal(404, $n->post('/emprunts/999/retour')->code, 'pret inconnu');
});

test('la liste des prets filtre par statut et les compteurs collent avec la base', function () {
    $n = gestionnaire();
    $r = $n->get('/emprunts', ['statut' => 'retard']);
    verifier_egal(200, $r->code, 'code');
    $retards = (int) sql_valeur("SELECT COUNT(*) FROM emprunts WHERE date_retour_effective IS NULL AND date_retour_prevue < date('now', 'localtime')");
    verifier($r->contient("En retard ($retards)"), "compteur retard = $retards");
    $tous = (int) sql_valeur('SELECT COUNT(*) FROM emprunts');
    verifier($r->contient("Tous ($tous)"), "compteur tous = $tous");
});
