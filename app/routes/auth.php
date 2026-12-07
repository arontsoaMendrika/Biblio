<?php
// Connexion / deconnexion (version simple pour brancher la limite de tentatives,
// l'inscription reste a Mendrika), mot de passe oublie et verification d'email.

// hash bidon : quand l'email existe pas on fait quand meme un password_verify,
// comme ca la reponse prend le meme temps et on devine pas si le compte existe
const HASH_FACTICE = '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG';
const MESSAGE_CONNEXION_REFUSEE = 'Email ou mot de passe incorrect.';

function ariane_connexion(?string $derniere = null): array
{
    $ariane = [['Accueil', '/'], ['Connexion', $derniere ? '/connexion' : null]];
    if ($derniere) {
        $ariane[] = [$derniere, null];
    }
    return $ariane;
}

Flight::route('GET /connexion', function () {
    if (utilisateur_courant()) {
        rediriger('/');
    }
    rendre('auth/connexion', ['titre' => 'Connexion', 'ariane' => ariane_connexion(), 'email' => '', 'erreur' => null]);
});

Flight::route('POST /connexion', function () {
    verifier_csrf();
    $email = normaliser_email((string) entree('email'));
    $mdp = (string) (Flight::request()->data->mot_de_passe ?? '');
    $ip = ip_client();
    $vue = ['titre' => 'Connexion', 'ariane' => ariane_connexion(), 'email' => $email];

    $attente = minutes_blocage($email, $ip);
    if ($attente > 0) {
        rendre('auth/connexion', $vue + [
            'erreur' => "Trop de tentatives de connexion. Reessayez dans $attente minute" . ($attente > 1 ? 's' : '') . '.',
        ], 429);
        return;
    }

    $u = une_ligne('SELECT id, email, mot_de_passe, email_verifie FROM utilisateurs WHERE email = :e', ['e' => $email]);
    $motDePasseOk = password_verify($mdp, $u['mot_de_passe'] ?? HASH_FACTICE);

    if (!$u || !$motDePasseOk) {
        noter_echec($email, $ip);
        rendre('auth/connexion', $vue + ['erreur' => MESSAGE_CONNEXION_REFUSEE], 401);
        return;
    }

    if (!(int) $u['email_verifie']) {
        envoyer_verification_email($u);
        rendre('auth/connexion', $vue + [
            'erreur' => "Votre adresse email n'est pas encore confirmee. Un nouveau lien vient de vous etre envoye.",
        ], 403);
        return;
    }

    if (password_needs_rehash($u['mot_de_passe'], PASSWORD_DEFAULT)) {
        requete('UPDATE utilisateurs SET mot_de_passe = :h WHERE id = :id', ['h' => password_hash($mdp, PASSWORD_DEFAULT), 'id' => $u['id']]);
    }

    effacer_echecs($email, $ip);
    $apres = $_SESSION['apres_connexion'] ?? '/';
    unset($_SESSION['apres_connexion']);
    ouvrir_session($u);
    flash('succes', 'Vous etes connecte.');
    // on redirige seulement vers une adresse interne
    rediriger(str_starts_with($apres, '/') && !str_starts_with($apres, '//') ? $apres : '/');
});

Flight::route('POST /deconnexion', function () {
    verifier_csrf();
    fermer_session();
    flash('succes', 'Vous etes deconnecte. A bientot !');
    rediriger('/');
});

// ---------- mot de passe oublie ----------

Flight::route('GET /mot-de-passe-oublie', function () {
    rendre('auth/mot-de-passe-oublie', ['titre' => 'Mot de passe oublie', 'ariane' => ariane_connexion('Mot de passe oublie'), 'erreurs' => [], 'email' => '']);
});

Flight::route('POST /mot-de-passe-oublie', function () {
    verifier_csrf();
    $email = normaliser_email((string) entree('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        rendre('auth/mot-de-passe-oublie', [
            'titre' => 'Mot de passe oublie', 'ariane' => ariane_connexion('Mot de passe oublie'),
            'erreurs' => ['email' => "Saisissez une adresse email valide (ex : prenom@univ.example)."], 'email' => $email,
        ], 422);
        return;
    }
    $u = une_ligne('SELECT id, email FROM utilisateurs WHERE email = :e', ['e' => $email]);
    if ($u) {
        envoyer_lien_reinitialisation($u);
    }
    // meme message que le compte existe ou pas
    flash('info', "Si un compte existe avec l'adresse $email, un lien pour changer le mot de passe vient d'y etre envoye. Il est valable 1 heure.");
    rediriger('/connexion');
});

Flight::route('GET /reinitialiser/@jeton', function (string $jeton) {
    if (!trouver_jeton($jeton, 'reinitialisation')) {
        page_erreur(410, 'Lien expire', "Ce lien n'est plus valable (il a deja servi ou il a plus d'une heure). Refaites une demande depuis la page Mot de passe oublie.");
    }
    rendre('auth/reinitialiser', ['titre' => 'Nouveau mot de passe', 'ariane' => ariane_connexion('Nouveau mot de passe'), 'jeton' => $jeton, 'erreurs' => []]);
});

Flight::route('POST /reinitialiser/@jeton', function (string $jeton) {
    verifier_csrf();
    $ligne = trouver_jeton($jeton, 'reinitialisation');
    if (!$ligne) {
        page_erreur(410, 'Lien expire', "Ce lien n'est plus valable. Refaites une demande depuis la page Mot de passe oublie.");
    }
    $mdp = (string) (Flight::request()->data->mot_de_passe ?? '');
    $confirmation = (string) (Flight::request()->data->confirmation ?? '');

    $erreurs = [];
    if (mb_strlen($mdp) < 8) {
        $erreurs['mot_de_passe'] = 'Le mot de passe doit faire au moins 8 caracteres.';
    } elseif (strlen($mdp) > 72) {
        $erreurs['mot_de_passe'] = 'Le mot de passe ne doit pas depasser 72 caracteres.';
    }
    if ($confirmation !== $mdp) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }
    if ($erreurs) {
        rendre('auth/reinitialiser', ['titre' => 'Nouveau mot de passe', 'ariane' => ariane_connexion('Nouveau mot de passe'), 'jeton' => $jeton, 'erreurs' => $erreurs], 422);
        return;
    }

    // le lien est arrive dans sa boite mail donc l'adresse est verifiee aussi
    requete(
        'UPDATE utilisateurs SET mot_de_passe = :h, email_verifie = 1 WHERE id = :id',
        ['h' => password_hash($mdp, PASSWORD_DEFAULT), 'id' => $ligne['utilisateur_id']]
    );
    utiliser_jeton((int) $ligne['id']);
    effacer_echecs($ligne['email']);
    flash('succes', 'Votre mot de passe a ete change. Vous pouvez vous connecter.');
    rediriger('/connexion');
});

// ---------- verification de l'email ----------
// le lien du mail ouvre une page avec un bouton (POST), comme ca un antivirus
// qui "visite" le lien ne valide pas l'adresse a notre place

Flight::route('GET /verifier-email/@jeton', function (string $jeton) {
    $ligne = trouver_jeton($jeton, 'verification_email');
    if (!$ligne) {
        page_erreur(410, 'Lien expire', "Ce lien de verification n'est plus valable. Connectez-vous : un nouveau lien vous sera envoye.");
    }
    rendre('auth/verifier-email', [
        'titre' => 'Confirmer mon adresse',
        'ariane' => [['Accueil', '/'], ['Confirmer mon adresse', null]],
        'jeton' => $jeton,
        'email' => $ligne['nouvel_email'] ?? $ligne['email'],
    ]);
});

Flight::route('POST /verifier-email/@jeton', function (string $jeton) {
    verifier_csrf();
    $ligne = trouver_jeton($jeton, 'verification_email');
    if (!$ligne) {
        page_erreur(410, 'Lien expire', "Ce lien de verification n'est plus valable.");
    }
    confirmer_email($ligne);
    utiliser_jeton((int) $ligne['id']);
    rediriger(utilisateur_courant() ? '/' : '/connexion');
});

function confirmer_email(array $ligne): void
{
    if ($ligne['nouvel_email'] === null) {
        requete('UPDATE utilisateurs SET email_verifie = 1 WHERE id = :id', ['id' => $ligne['utilisateur_id']]);
        flash('succes', 'Merci, votre adresse email est confirmee. Vous pouvez vous connecter.');
        return;
    }
    // changement d'email (besoin 9) : l'adresse devient active seulement maintenant
    $prise = une_valeur('SELECT COUNT(*) FROM utilisateurs WHERE email = :e AND id <> :id', ['e' => $ligne['nouvel_email'], 'id' => $ligne['utilisateur_id']]);
    if ($prise) {
        flash('erreur', 'Cette adresse est deja utilisee par un autre compte, elle n\'a pas ete changee.');
        return;
    }
    requete('UPDATE utilisateurs SET email = :e, email_verifie = 1, email_en_attente = NULL WHERE id = :id', ['e' => $ligne['nouvel_email'], 'id' => $ligne['utilisateur_id']]);
    flash('succes', 'Votre nouvelle adresse email est confirmee, c\'est elle qui sert maintenant pour vous connecter.');
}
