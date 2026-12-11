<?php
// Niveau 3, partie 2, etape 6 : la demonstration, jouee en entier et dans l'ordre.
//
// Pourquoi un fichier pour ca : le jour de la demo on passe les 8 etapes a la suite, sur la
// meme base, et c'est la qu'on decouvre qu'une etape casse la suivante. Les autres fichiers
// de tests testent chaque fonction isolement, avec une base remise a zero a chaque fois.
// Ici on fait le vrai parcours, d'un bout a l'autre, sans remise a zero entre les etapes.
//
// L'etape 8 (perte de connexion pendant un envoi) a besoin d'un navigateur : elle est dans
// tests/navigateur/hors-ligne.mjs. Ici on verifie sa partie serveur (pas de doublon).

function demo(string $email): Navigateur
{
    $n = new Navigateur();
    $n->connecter($email);
    return $n;
}

test('demo 1/8 : demander la reinitialisation d\'un mot de passe et suivre le lien recu', function () {
    $visiteur = new Navigateur();
    $r = $visiteur->post('/mot-de-passe-oublie', ['email' => 'hery@univ.example']);
    verifier_egal(303, $r->code, 'la demande est acceptee');
    verifier($visiteur->get($r->redirigeVers())->contient('un lien pour changer le mot de passe'), 'message identique que le compte existe ou non');

    $mail = dernier_mail_pour('hery@univ.example');
    verifier($mail !== null, 'le mail est parti (dans storage/mails.log)');
    verifier((bool) preg_match('#/reinitialiser/([a-f0-9]{64})#', $mail['texte'], $m), 'le mail contient le lien');
    $jeton = $m[1];

    verifier_egal(200, $visiteur->get("/reinitialiser/$jeton")->code, 'le lien ouvre la page du nouveau mot de passe');
    $change = $visiteur->post("/reinitialiser/$jeton", ['mot_de_passe' => 'NouveauMdp2026!', 'confirmation' => 'NouveauMdp2026!']);
    verifier_egal(303, $change->code, 'le mot de passe est change');
    // usage unique : le meme lien ne marche plus
    verifier_egal(410, $visiteur->get("/reinitialiser/$jeton")->code, 'le lien ne sert qu\'une fois');
});

test('demo 2/8 : verifier une adresse email', function () {
    // fanja n'a pas verifie son adresse dans le seed (email_verifie = 0)
    verifier_egal(0, (int) sql_valeur("SELECT email_verifie FROM utilisateurs WHERE email = 'fanja@univ.example'"), 'au depart l\'adresse n\'est pas verifiee');
    $n = new Navigateur();
    // la connexion renvoie un nouveau lien de verification quand le mot de passe est bon
    $n->post('/connexion', ['email' => 'fanja@univ.example', 'mot_de_passe' => 'Biblio2026!']);
    $mail = dernier_mail_pour('fanja@univ.example');
    verifier($mail !== null && preg_match('#/verifier-email/([a-f0-9]{64})#', $mail['texte'], $m), 'lien de verification recu');

    verifier_egal(200, $n->get('/verifier-email/' . $m[1])->code, 'le lien ouvre la page de confirmation');
    $n->post('/verifier-email/' . $m[1]);
    verifier_egal(1, (int) sql_valeur("SELECT email_verifie FROM utilisateurs WHERE email = 'fanja@univ.example'"), 'adresse verifiee');
});

test('demo 3/8 : changer le statut d\'un pret et consulter son historique', function () {
    $g = demo('gestion@biblio.example');
    $avant = (int) sql_valeur('SELECT COUNT(*) FROM historique_statuts_emprunt WHERE emprunt_id = 4');
    $g->post('/emprunts/4/retour');
    verifier(sql_valeur('SELECT date_retour_effective FROM emprunts WHERE id = 4') !== null, 'le pret est rendu');
    verifier_egal($avant + 1, (int) sql_valeur('SELECT COUNT(*) FROM historique_statuts_emprunt WHERE emprunt_id = 4'), 'une transition en plus');

    $fiche = $g->get('/emprunts/4');
    verifier($fiche->contient('Historique des statuts'), 'la fiche montre l\'historique');
    verifier($fiche->contient('Création du prêt'), 'l\'etat initial est la');
    verifier($fiche->contient('Rendu'), 'la transition vers Rendu est la');
    // qui a fait le changement est enregistre
    $derniere = sql('SELECT * FROM historique_statuts_emprunt WHERE emprunt_id = 4 ORDER BY id DESC LIMIT 1')[0];
    verifier_egal('rendu', $derniere['nouveau_statut'], 'nouveau statut');
    verifier($derniere['utilisateur_id'] !== null, 'on sait qui l\'a fait');
});

test('demo 4/8 : supprimer un element, le retrouver dans la corbeille, puis le restaurer', function () {
    $a = demo('admin@biblio.example');
    // le livre 16 (Clean Code) : son pret vient d'etre rendu a l'etape 3
    $a->post('/livres/16/supprimer', ['confirmer' => 'oui']);
    verifier(sql_valeur('SELECT supprime_le FROM livres WHERE id = 16') !== null, 'il est a la corbeille');
    verifier_egal(404, $a->get('/livres/16')->code, 'il n\'est plus au catalogue');

    $corbeille = $a->get('/corbeille');
    verifier($corbeille->contient('Clean Code'), 'on le retrouve dans la corbeille');
    verifier($corbeille->contient('admin@biblio.example'), 'avec qui l\'a supprime');

    $a->post('/corbeille/livre/16/restaurer');
    verifier_egal(null, sql_valeur('SELECT supprime_le FROM livres WHERE id = 16'), 'restaure');
    verifier_egal(200, $a->get('/livres/16')->code, 'il est revenu au catalogue');
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts WHERE livre_id = 16'), 'son historique de prets n\'a pas bouge');
});

test('demo 5/8 : montrer une alerte de stock bas et suivre son lien vers la liste filtree', function () {
    $g = demo('gestion@biblio.example');
    $tb = $g->get('/tableau-de-bord');
    verifier((bool) preg_match('/Alerte : (\d+) ouvrage\(s\) en stock bas/', $tb->texte(), $m), 'l\'alerte est affichee avec son nombre');
    $nb = (int) $m[1];
    verifier($nb > 0, "il y a bien des ouvrages en stock bas ($nb)");
    verifier(str_contains($tb->corps, 'class="picto"'), 'elle a un pictogramme en plus du texte');

    // on suit le lien de l'alerte
    $liste = $g->get('/livres', ['alerte' => 'stock_bas']);
    verifier_egal(200, $liste->code, 'le lien ouvre le catalogue filtre');
    verifier($liste->contient("$nb ouvrages"), "la liste annonce le meme nombre que l'alerte ($nb)");
    verifier($liste->contient('Stock bas :'), 'un bandeau dit pourquoi la liste est filtree');
});

test('demo 6/8 : changer la langue et verifier qu\'elle est gardee apres reconnexion', function () {
    $n = demo('gestion@biblio.example');
    $n->post('/parametres/preferences', ['langue' => 'en', 'par_page' => '20']);
    verifier(str_contains($n->get('/parametres')->corps, '<html lang="en">'), 'la page passe en anglais');
    verifier($n->get('/corbeille')->contient('Trash'), 'le menu est traduit');

    // deconnexion, puis reconnexion dans un autre navigateur (autres cookies, autre session)
    $n->post('/deconnexion');
    $autre = demo('gestion@biblio.example');
    verifier(str_contains($autre->get('/parametres')->corps, '<html lang="en">'), 'la langue est retrouvee apres reconnexion');
    $autre->post('/parametres/preferences', ['langue' => 'fr', 'par_page' => '20']); // on remet pour la suite
});

test('demo 7/8 : consulter le journal en administrateur et y retrouver les actions precedentes', function () {
    $a = demo('admin@biblio.example');
    $journal = $a->get('/journal');
    verifier_egal(200, $journal->code, 'l\'administrateur y a acces');
    // les actions des etapes 4 : mise a la corbeille puis restauration du livre 16
    verifier_egal(1, (int) sql_valeur("SELECT COUNT(*) FROM journal_actions WHERE action = 'mise_corbeille' AND cible_type = 'livre' AND cible_id = 16"), 'la mise a la corbeille est au journal');
    verifier_egal(1, (int) sql_valeur("SELECT COUNT(*) FROM journal_actions WHERE action = 'restauration' AND cible_type = 'livre' AND cible_id = 16"), 'la restauration aussi');
    verifier($journal->contient('Mise a la corbeille') && $journal->contient('Restauration'), 'les deux sont lisibles sur la page');
    verifier($journal->contient('admin@biblio.example'), 'avec qui a fait l\'action');
    verifier(!str_contains($journal->corps, '$2y$'), 'aucun hash de mot de passe dans le journal');

    // et un gestionnaire n'y a pas acces
    verifier_egal(403, demo('gestion@biblio.example')->get('/journal')->code, 'refuse au gestionnaire');
});

test('demo 8/8 : perte de connexion pendant un envoi (partie serveur : aucun doublon)', function () {
    $g = demo('gestion@biblio.example');
    $avant = (int) sql_valeur('SELECT COUNT(*) FROM emprunts');
    $cle = str_repeat('c0ffee42', 4);
    $donnees = ['carte' => 'C0011', 'livre' => '16', 'date_retour_prevue' => date('Y-m-d', strtotime('+7 days')), '_envoi' => $cle];

    $premier = $g->post('/emprunts', $donnees);
    verifier_egal(303, $premier->code, 'le pret part');
    verifier_egal($avant + 1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts'), 'un pret en plus');

    // l'utilisateur n'a pas vu la reponse et reessaie le meme formulaire
    $second = $g->post('/emprunts', $donnees);
    verifier_egal($premier->redirigeVers(), $second->redirigeVers(), 'il arrive au meme endroit');
    verifier_egal($avant + 1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts'), 'toujours un seul pret');
    verifier($g->get($second->redirigeVers())->contient("C'etait deja enregistre"), 'on lui explique');
});

test('le parcours complet n\'a laisse la base dans aucun etat bizarre', function () {
    verifier_egal(0, (int) sql_valeur('SELECT COUNT(*) FROM emprunts e LEFT JOIN livres l ON l.id = e.livre_id WHERE l.id IS NULL'), 'aucun pret sans livre');
    verifier_egal(0, (int) sql_valeur('SELECT COUNT(*) FROM emprunts e LEFT JOIN adherents a ON a.id = e.adherent_id WHERE a.id IS NULL'), 'aucun pret sans adherent');
    verifier_egal(0, (int) sql_valeur('SELECT COUNT(*) FROM historique_statuts_emprunt h LEFT JOIN emprunts e ON e.id = h.emprunt_id WHERE e.id IS NULL'), 'aucune transition orpheline');
    // actif = 0 et supprime_le vont toujours ensemble (la regle de l'etape 1)
    verifier_egal(0, (int) sql_valeur('SELECT COUNT(*) FROM adherents WHERE (actif = 0) != (supprime_le IS NOT NULL)'), 'actif et supprime_le sont coherents');
    verifier_egal('ok', (string) sql_valeur('PRAGMA integrity_check'), 'integrite sqlite');
});
