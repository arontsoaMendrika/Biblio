<?php
// Page Parametres : tout est au meme endroit (besoin 9)

function rendre_parametres(array $u, array $erreurs = [], array $saisie = [], int $code = 200): void
{
    rendre('parametres/index', [
        'titre' => 'Parametres',
        'ariane' => [['Accueil', '/'], ['Parametres', null]],
        'u' => $u,
        'erreurs' => $erreurs,
        'saisie' => $saisie,
    ], $code);
}

Flight::route('GET /parametres', function () {
    rendre_parametres(exiger_connexion());
});

Flight::route('POST /parametres/preferences', function () {
    $u = exiger_connexion();
    verifier_csrf();
    $erreurs = enregistrer_preferences((int) $u['id'], (string) entree('langue'), (int) entree('par_page'));
    if ($erreurs) {
        rendre_parametres($u, $erreurs, [], 422);
        return;
    }
    flash('succes', 'Preferences enregistrees.');
    rediriger('/parametres');
});

Flight::route('POST /parametres/notifications', function () {
    $u = exiger_connexion();
    verifier_csrf();
    enregistrer_notifications((int) $u['id'], entree('notif_rappel') === '1', entree('notif_retard') === '1');
    flash('succes', 'Notifications enregistrees.');
    rediriger('/parametres');
});

Flight::route('POST /parametres/email', function () {
    $u = exiger_connexion();
    verifier_csrf();
    $nouvel = (string) entree('nouvel_email');
    $erreurs = demander_changement_email($u, $nouvel, (string) (Flight::request()->data->mot_de_passe_actuel ?? ''));
    if ($erreurs) {
        rendre_parametres($u, $erreurs, ['nouvel_email' => $nouvel], 422);
        return;
    }
    flash('succes', 'Un lien de confirmation a ete envoye a ' . normaliser_email($nouvel) . '. Votre adresse actuelle reste active tant que vous n\'avez pas confirme.');
    rediriger('/parametres');
});
