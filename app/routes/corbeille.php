<?php
// Corbeille et restauration (niveau 3, partie 2, etape 1).
// Les regles et les refus sont dans app/corbeille.php, ici il y a juste les routes
// et le controle des droits (fait a chaque route, cote serveur).

Flight::route('GET /corbeille', function () {
    $u = exiger_droit('voir_corbeille');
    $type = type_corbeille_demande();

    rendre('corbeille/index', [
        'titre' => 'Corbeille',
        'ariane' => [['Accueil', '/'], ['Corbeille', null]],
        'u' => $u,
        'type' => $type,
        'compteurs' => [
            'livre' => (int) une_valeur('SELECT COUNT(*) FROM livres WHERE supprime_le IS NOT NULL'),
            'adherent' => (int) une_valeur('SELECT COUNT(*) FROM adherents WHERE supprime_le IS NOT NULL'),
        ],
    ] + corbeille_page($type, (int) entree('page', 1), par_page()));
});

// ---------- restauration ----------
// Un gestionnaire suffit : l'action se defait (il peut re-supprimer).
Flight::route('POST /corbeille/@type:[a-z]+/@id:[0-9]+/restaurer', function (string $type, string $id) {
    exiger_droit('restaurer');
    verifier_csrf();
    $type = isset(TYPES_CORBEILLE[$type]) ? $type : page_introuvable();
    $el = element_corbeille($type, (int) $id) ?? page_introuvable();

    restaurer_element($type, (int) $el['id']);
    journaliser('restauration', $type, (int) $el['id'], $el['libelle'], $el['details']);

    flash('succes', "« {$el['libelle']} » est de nouveau en place. Ses prets et son historique n'avaient pas bouge.");
    rediriger('/corbeille', ['type' => $type]);
});

// ---------- vidage definitif (administrateur) ----------

Flight::route('GET /corbeille/@type:[a-z]+/@id:[0-9]+/supprimer', function (string $type, string $id) {
    exiger_droit('purger_corbeille');
    $type = isset(TYPES_CORBEILLE[$type]) ? $type : page_introuvable();
    $el = element_corbeille($type, (int) $id) ?? page_introuvable();
    $refus = raison_refus_purge($type, (int) $el['nb_lies']);

    if ($refus !== null) {
        flash('erreur', "Vidage refuse : $refus. L'element reste dans la corbeille.");
        rediriger('/corbeille', ['type' => $type]);
    }

    rendre('corbeille/supprimer', [
        'titre' => 'Vider « ' . $el['libelle'] . ' »',
        'ariane' => [['Accueil', '/'], ['Corbeille', '/corbeille?type=' . $type], ['Vider', null]],
        'type' => $type,
        'el' => $el,
    ]);
});

Flight::route('POST /corbeille/@type:[a-z]+/@id:[0-9]+/supprimer', function (string $type, string $id) {
    exiger_droit('purger_corbeille');
    verifier_csrf();
    $type = isset(TYPES_CORBEILLE[$type]) ? $type : page_introuvable();
    $el = element_corbeille($type, (int) $id) ?? page_introuvable();

    if (entree('confirmer') !== 'oui') {
        rediriger('/corbeille/' . $type . '/' . $el['id'] . '/supprimer');
    }

    db()->exec('BEGIN IMMEDIATE');
    // on reverifie dans la transaction : un pret a pu etre enregistre entre l'ecran et le clic
    $frais = element_corbeille($type, (int) $el['id']);
    $refus = $frais === null ? 'cet element a deja ete traite' : raison_refus_purge($type, (int) $frais['nb_lies']);
    if ($refus !== null) {
        db()->exec('ROLLBACK');
        flash('erreur', "Vidage refuse : $refus. L'element reste dans la corbeille.");
        rediriger('/corbeille', ['type' => $type]);
    }
    purger_element($type, (int) $el['id']);
    // le journal garde le libelle : la ligne reste lisible meme si la ligne n'existe plus
    journaliser('suppression_definitive', $type, (int) $el['id'], $el['libelle'], $el['details']);
    db()->exec('COMMIT');

    flash('succes', "« {$el['libelle']} » a ete supprime definitivement. L'action est inscrite au journal.");
    rediriger('/corbeille', ['type' => $type]);
});
