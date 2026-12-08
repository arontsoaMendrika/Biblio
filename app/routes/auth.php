<?php
// Besoin 1, partie Mandresy : mot de passe oublie et verification d'email.
//
// La connexion / deconnexion (et l'inscription) sont a Mendrika. Pour que la limite de
// tentatives et la verification d'email marchent, son POST /connexion doit appeler :
//   - minutes_blocage($email, ip_client()) avant de regarder le mot de passe (> 0 = refuser, code 429)
//   - noter_echec($email, ip_client()) quand l'email ou le mot de passe est faux
//     (meme message dans les deux cas, pour ne pas dire si le compte existe)
//   - envoyer_verification_email($u) et refuser si utilisateurs.email_verifie = 0
//   - effacer_echecs($email, ip_client()) quand c'est bon
// Ensuite la page met l'id dans $_SESSION['utilisateur_id'] (c'est ce que lit utilisateur_courant())
// et renvoie vers $_SESSION['apres_connexion'] si il existe (rempli par exiger_connexion()).

function ariane_connexion(?string $derniere = null): array
{
    $ariane = [['Accueil', '/'], ['Connexion', $derniere ? '/connexion' : null]];
    if ($derniere) {
        $ariane[] = [$derniere, null];
    }
    return $ariane;
}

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
