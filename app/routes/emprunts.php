<?php
// Prets cote etudiant : "Mes emprunts" et detail d'un pret.
// Propriete des donnees : un etudiant voit seulement SES prets, meme en changeant l'id dans l'adresse.

Flight::route('GET /mes-emprunts', function () {
    $u = exiger_droit('voir_ses_emprunts');
    $emprunts = $u['adherent_id'] ? emprunts_adherent((int) $u['adherent_id']) : [];

    rendre('emprunts/mes-emprunts', [
        'titre' => 'Mes emprunts',
        'ariane' => [['Accueil', '/'], ['Mes emprunts', null]],
        'u' => $u,
        'enCours' => array_values(array_filter($emprunts, fn($e) => $e['statut'] !== 'rendu')),
        'rendus' => array_values(array_filter($emprunts, fn($e) => $e['statut'] === 'rendu')),
    ]);
});

Flight::route('GET /emprunts/@id:[0-9]+', function (string $id) {
    $u = exiger_connexion();
    $emprunt = emprunt_par_id((int) $id);

    // pas le sien et pas bibliothecaire : on repond 404 comme si le pret existait pas,
    // comme ca on apprend meme pas qu'il y a un pret avec cet id
    $estLeSien = $emprunt && $u['adherent_id'] !== null && (int) $emprunt['adherent_id'] === (int) $u['adherent_id'];
    if (!$emprunt || (!$estLeSien && !peut($u, 'gerer_prets'))) {
        page_404("Ce pret n'existe pas ou ne vous concerne pas.");
    }

    $parent = peut($u, 'gerer_prets') ? ['Prets', '/emprunts'] : ['Mes emprunts', '/mes-emprunts'];
    rendre('emprunts/detail', [
        'titre' => 'Pret n° ' . $emprunt['id'],
        'ariane' => [['Accueil', '/'], $parent, ['Pret n° ' . $emprunt['id'], null]],
        'u' => $u,
        'e' => $emprunt,
        'estLeSien' => $estLeSien,
    ]);
});

// ---------- gestion des prets (bibliothecaire) ----------

Flight::route('GET /emprunts', function () {
    $u = exiger_droit('gerer_prets');
    $statut = (string) entree('statut', 'non_rendus');
    if (!isset(STATUTS_LISTE[$statut])) {
        $statut = 'non_rendus';
    }
    $compteurs = compter_emprunts_par_statut();
    $liste = liste_emprunts($statut, (int) entree('page', 1), par_page(), $compteurs[$statut]);

    rendre('emprunts/index', [
        'titre' => 'Gestion des prets',
        'ariane' => [['Accueil', '/'], ['Prets', null]],
        'u' => $u,
        'statut' => $statut,
        'compteurs' => $compteurs,
        'total' => $compteurs[$statut],
    ] + $liste);
});

function rendre_formulaire_pret(array $saisie, array $erreurs = [], int $code = 200): void
{
    $livre = $saisie['livre'] !== '' ? trouver_livre_pour_pret($saisie['livre']) : null;
    rendre('emprunts/nouveau', [
        'titre' => 'Nouveau pret',
        'ariane' => [['Accueil', '/'], ['Prets', '/emprunts'], ['Nouveau pret', null]],
        'saisie' => $saisie,
        'erreurs' => $erreurs,
        'livre' => $livre,
        'jeton' => $saisie['jeton'] ?: nouveau_jeton_formulaire(),
        'dateMax' => date_dans(DUREE_PRET_MAX),
        'dateMin' => date_dans(1),
    ], $code);
}

Flight::route('GET /emprunts/nouveau', function () {
    exiger_droit('gerer_prets');
    rendre_formulaire_pret([
        'livre' => (string) entree('livre'),
        'carte' => '',
        'date_retour_prevue' => date_dans(DUREE_PRET_DEFAUT),
        'jeton' => '',
    ]);
});

Flight::route('POST /emprunts', function () {
    $u = exiger_droit('gerer_prets');
    verifier_csrf();
    $saisie = [
        'livre' => (string) entree('livre'),
        'carte' => (string) entree('carte'),
        'date_retour_prevue' => (string) entree('date_retour_prevue'),
        'jeton' => (string) entree('jeton_formulaire'),
    ];

    $etat = etat_jeton_formulaire($saisie['jeton']);
    if ($etat === null) {
        flash('erreur', "Le formulaire a expire, verifiez les informations et renvoyez-le.");
        $saisie['jeton'] = '';
        rendre_formulaire_pret($saisie, [], 409);
        return;
    }
    if ($etat !== false) {
        // deja traite (double clic) : on montre le pret deja cree au lieu d'en refaire un
        flash('info', 'Ce pret a deja ete enregistre.');
        rediriger('/emprunts/' . $etat);
    }

    // on verifie et on ecrit dans la meme transaction, comme ca deux bibliothecaires
    // peuvent pas preter le dernier exemplaire en meme temps
    db()->exec('BEGIN IMMEDIATE');
    try {
        [$erreurs, $livre, $adherent] = valider_pret($saisie);
        if ($erreurs) {
            db()->exec('ROLLBACK');
            rendre_formulaire_pret($saisie, $erreurs, 422);
            return;
        }
        $id = enregistrer_pret((int) $livre['id'], (int) $adherent['id'], $saisie['date_retour_prevue']);
        db()->exec('COMMIT');
    } catch (Throwable $ex) {
        db()->exec('ROLLBACK');
        throw $ex;
    }

    consommer_jeton_formulaire($saisie['jeton'], $id);
    flash('succes', "Pret enregistre : « {$livre['titre']} » pour {$adherent['prenom']} {$adherent['nom']}, a rendre le " . date_fr($saisie['date_retour_prevue']) . '.');
    rediriger('/emprunts/' . $id);
});

Flight::route('POST /emprunts/@id:[0-9]+/retour', function (string $id) {
    exiger_droit('gerer_prets');
    verifier_csrf();
    $emprunt = emprunt_par_id((int) $id);
    if (!$emprunt) {
        page_404("Ce pret n'existe pas.");
    }
    if ($emprunt['date_retour_effective'] !== null) {
        flash('erreur', "Ce livre a deja ete rendu le " . date_fr($emprunt['date_retour_effective']) . ', rien n\'a ete change.');
    } else {
        enregistrer_retour((int) $emprunt['id']);
        $retard = jours_retard($emprunt);
        flash('succes', "Retour enregistre pour « {$emprunt['titre']} »" . ($retard > 0 ? " avec $retard jour" . ($retard > 1 ? 's' : '') . ' de retard.' : ', dans les temps.'));
    }
    // on revient sur la page d'ou on vient (liste ou detail), seulement si c'est une adresse interne
    $retour = (string) entree('retour', '/emprunts');
    rediriger(preg_match('#^/[a-z0-9/_-]*(\?[a-z0-9=&_-]*)?$#i', $retour) ? $retour : '/emprunts');
});
