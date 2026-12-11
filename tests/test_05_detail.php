<?php
// Besoin 5 (partie Mandresy) : historique sans donnees perso, actions selon les droits, requetes constantes.
// La page fiche /livres/@id (infos, exemplaires, dispo, id inconnu) est a Mendrika : on teste les deux
// morceaux qu'elle va inclure (livres/_actions et livres/_historique) en les rendant directement.

// html des morceaux de Mandresy pour un livre, vus par ce compte (null = visiteur),
// suivi du nombre de requetes faites par l'historique
function morceaux_fiche(int $livreId, ?string $email): string
{
    $id = $email ? (int) sql_valeur('SELECT id FROM utilisateurs WHERE email = :e', ['e' => $email]) : 0;
    return executer_app("
        Flight::request()->base = '';
        \$_SESSION = $id ? ['utilisateur_id' => $id] : [];
        \$u = utilisateur_courant();
        echo vue('livres/_actions', ['livre' => livre_par_id($livreId), 'u' => \$u]);
        \$avant = nb_requetes();
        \$historique = historique_livre($livreId, \$u);
        \$nb = nb_requetes() - \$avant;
        echo vue('livres/_historique', ['historique' => \$historique]);
        echo \"<!--requetes historique : \$nb-->\";
    ");
}

function texte_html(string $html): string
{
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')));
}

test('l\'historique se fait en une requete, quel que soit le nombre de prets', function () {
    $avant = morceaux_fiche(2, 'gestion@biblio.example');
    // on ajoute 40 prets rendus sur le livre 2
    for ($i = 0; $i < 40; $i++) {
        sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue, date_retour_effective)
             VALUES (:a, 2, '2026-01-01', '2026-01-15', '2026-01-10')", ['a' => 1 + $i % 3]);
    }
    $apres = morceaux_fiche(2, 'gestion@biblio.example');
    verifier(str_contains($avant, '<!--requetes historique : 1-->'), 'une seule requete avant');
    verifier(str_contains($apres, '<!--requetes historique : 1-->'), 'toujours une seule requete avec 40 prets de plus');
    verifier(str_contains(texte_html($apres), '41 prets au total, voici les 10 derniers'), 'historique limite aux 10 derniers');
});

test('un etudiant ne voit pas qui a emprunte le livre (sauf lui)', function () {
    // livre 3 : pret en cours de hery + on ajoute des prets rendus de lalaina (2) et fanja (3)
    sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue, date_retour_effective) VALUES
         (2, 3, '2026-10-01', '2026-10-15', '2026-10-14'), (3, 3, '2026-11-02', '2026-11-16', '2026-11-20')");
    $html = morceaux_fiche(3, 'hery@univ.example');
    verifier(str_contains($html, '>Vous</a>'), 'son propre pret est signale');
    verifier(str_contains($html, 'Un lecteur'), 'les autres sont anonymes');
    foreach (['Rasoa', 'Lalaina', 'Randria', 'Fanja', 'C0002', 'C0003', 'lalaina@univ.example'] as $perso) {
        verifier(!str_contains($html, $perso), "donnee perso visible : $perso");
    }
});

test('un visiteur ne voit aucun nom non plus', function () {
    $html = morceaux_fiche(3, null);
    verifier(!str_contains($html, '>Vous</a>'), 'pas de "Vous" pour un visiteur');
    foreach (['Rakoto', 'Rasoa', 'Randria'] as $perso) {
        verifier(!str_contains($html, $perso), "visible par un visiteur : $perso");
    }
    verifier(str_contains($html, 'Connectez-vous'), 'invitation a se connecter a la place des actions');
});

test('aucune donnee sensible dans les morceaux de la fiche (hash, champs internes)', function () {
    $html = morceaux_fiche(3, 'admin@biblio.example');
    foreach (['$2y$', 'mot_de_passe', 'hash_jeton', 'adherent_id'] as $interne) {
        verifier(!str_contains($html, $interne), "champ interne dans la page : $interne");
    }
});

test('le bibliothecaire voit les adherents et l\'action "Enregistrer un pret", pas l\'etudiant', function () {
    $r = morceaux_fiche(1, 'gestion@biblio.example'); // Presque-songes : 2 exemplaires, 1 prete a Lalaina Rasoa
    verifier(str_contains($r, 'Rasoa'), 'noms visibles pour le bibliothecaire');
    verifier(str_contains($r, '/emprunts/nouveau?livre=1'), 'lien vers le nouveau pret');
    verifier(!str_contains($r, 'Supprimer definitivement'), 'pas de suppression pour le gestionnaire');

    $indispo = morceaux_fiche(3, 'gestion@biblio.example'); // L'Etranger : son seul exemplaire est prete
    verifier(str_contains($indispo, 'aria-disabled="true"'), 'bouton desactive si plus d\'exemplaire');

    verifier(str_contains(morceaux_fiche(1, 'admin@biblio.example'), '/livres/1/supprimer'), 'suppression pour l\'admin');
    verifier(!str_contains(morceaux_fiche(1, 'hery@univ.example'), '/emprunts/nouveau'), 'pas d\'action de gestion pour l\'etudiant');
});

en_attente('la fiche livre affiche les infos, la disponibilite et les morceaux de Mandresy', 'la page /livres/@id est a Mendrika');

test('"Retour au catalogue" garde la recherche et les filtres', function () {
    $chemin = executer_app('
        $_SESSION = [];
        Flight::request()->query->setData(["q" => "camus", "dispo" => "1", "page" => "1"]);
        memoriser_filtres_catalogue(filtres_catalogue());
        echo chemin_retour_catalogue();
    ');
    verifier_egal('/livres?q=camus&dispo=1', trim($chemin), 'adresse de retour avec les filtres');
});

test('fiche adherent : reservee au bibliothecaire, 404 si inconnu', function () {
    $g = new Navigateur();
    $g->connecter('gestion@biblio.example');
    $r = $g->get('/adherents/2');
    verifier_egal(200, $r->code, 'fiche adherent');
    verifier($r->contient('Presque-songes') && $r->contient('En retard'), 'prets de l\'adherent');
    verifier_egal(404, $g->get('/adherents/9999')->code, 'adherent inconnu');

    $e = new Navigateur();
    $e->connecter('hery@univ.example');
    verifier_egal(403, $e->get('/adherents/2')->code, 'un etudiant ne voit pas les fiches adherents');
});
