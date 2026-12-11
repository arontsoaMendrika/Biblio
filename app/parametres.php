<?php
// Parametres du compte (besoin 9, partie Mandresy) : preferences, langue, notifications, email.
// On met a jour SEULEMENT les colonnes prevues : un champ "role" ou "id" envoye
// dans la requete est ignore (il est jamais lu). Depuis le niveau 3 partie 2, les
// preferences sont dans la table preferences_utilisateur et plus en colonnes sur
// `utilisateurs` : meme si quelqu'un trafique le formulaire, la requete ne touche
// physiquement pas la table des comptes, donc ni le role ni le mot de passe.

const CHOIX_PAR_PAGE = [10, 20, 50];

function enregistrer_preferences(int $utilisateurId, string $langue, int $parPage): array
{
    $erreurs = [];
    if (!isset(LANGUES[$langue])) {
        $erreurs['langue'] = 'Choisissez une langue de la liste.';
    }
    if (!in_array($parPage, CHOIX_PAR_PAGE, true)) {
        $erreurs['par_page'] = 'Choisissez 10, 20 ou 50 lignes par page.';
    }
    if (!$erreurs) {
        // une seule ligne par compte : on la cree ou on la met a jour (upsert sqlite)
        requete(
            "INSERT INTO preferences_utilisateur (utilisateur_id, langue, par_page)
             VALUES (:id, :l, :p)
             ON CONFLICT(utilisateur_id) DO UPDATE
                SET langue = :l, par_page = :p, modifie_le = datetime('now', 'localtime')",
            ['id' => $utilisateurId, 'l' => $langue, 'p' => $parPage]
        );
    }
    return $erreurs;
}

function enregistrer_notifications(int $utilisateurId, bool $rappel, bool $retard): void
{
    requete(
        "INSERT INTO preferences_utilisateur (utilisateur_id, notif_rappel, notif_retard)
         VALUES (:id, :r, :t)
         ON CONFLICT(utilisateur_id) DO UPDATE
            SET notif_rappel = :r, notif_retard = :t, modifie_le = datetime('now', 'localtime')",
        ['id' => $utilisateurId, 'r' => (int) $rappel, 't' => (int) $retard]
    );
}

// changement d'email : il faut le mot de passe actuel, et la nouvelle adresse
// devient active seulement quand on clique sur le lien recu dessus
function demander_changement_email(array $u, string $nouvelEmail, string $motDePasse): array
{
    $erreurs = [];
    $nouvelEmail = normaliser_email($nouvelEmail);
    if (!filter_var($nouvelEmail, FILTER_VALIDATE_EMAIL) || strlen($nouvelEmail) > 190) {
        $erreurs['nouvel_email'] = 'Saisissez une adresse email valide (ex : prenom@univ.example).';
    } elseif ($nouvelEmail === $u['email']) {
        $erreurs['nouvel_email'] = "C'est deja votre adresse actuelle.";
    } elseif (une_valeur('SELECT COUNT(*) FROM utilisateurs WHERE email = :e', ['e' => $nouvelEmail])) {
        $erreurs['nouvel_email'] = 'Cette adresse est deja utilisee par un autre compte.';
    }
    $hash = une_valeur('SELECT mot_de_passe FROM utilisateurs WHERE id = :id', ['id' => $u['id']]);
    if ($motDePasse === '' || !password_verify($motDePasse, (string) $hash)) {
        $erreurs['mot_de_passe_actuel'] = 'Mot de passe incorrect.';
    }
    if ($erreurs) {
        return $erreurs;
    }

    requete('UPDATE utilisateurs SET email_en_attente = :e WHERE id = :id', ['e' => $nouvelEmail, 'id' => $u['id']]);
    envoyer_verification_email($u, $nouvelEmail);
    // on previent l'ancienne adresse (si c'est pas lui, il peut reagir)
    envoyer_mail(
        $u['email'],
        'Biblio - demande de changement d\'adresse',
        "Bonjour,\n\nUne demande de changement d'adresse email vers $nouvelEmail a ete faite sur votre compte Biblio.\n"
        . "Rien ne change tant que la nouvelle adresse n'est pas confirmee. Si ce n'est pas vous, changez votre mot de passe."
    );
    return [];
}
