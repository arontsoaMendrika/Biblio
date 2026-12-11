<?php
// Jetons a usage unique envoyes par mail (mot de passe oublie, verification d'email).
// En base on garde que le hash sha256 : si quelqu'un lit la base il peut pas s'en servir.

function hash_jeton(string $jeton): string
{
    return hash('sha256', $jeton);
}

function creer_jeton(int $utilisateurId, string $type, int $dureeMinutes, ?string $nouvelEmail = null): string
{
    $jeton = bin2hex(random_bytes(32));

    // un seul lien valable a la fois : les anciens du meme type sont annules
    requete(
        "UPDATE jetons SET utilise_le = datetime('now')
         WHERE utilisateur_id = :u AND type = :t AND utilise_le IS NULL",
        ['u' => $utilisateurId, 't' => $type]
    );
    requete(
        "INSERT INTO jetons (utilisateur_id, type, hash_jeton, nouvel_email, expire_le)
         VALUES (:u, :t, :h, :e, datetime('now', :duree))",
        ['u' => $utilisateurId, 't' => $type, 'h' => hash_jeton($jeton), 'e' => $nouvelEmail, 'duree' => "+$dureeMinutes minutes"]
    );
    return $jeton;
}

// renvoie la ligne du jeton seulement si il est valide (pas utilise, pas expire)
function trouver_jeton(string $jeton, string $type): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
        return null;
    }
    return une_ligne(
        "SELECT j.*, u.email FROM jetons j JOIN utilisateurs u ON u.id = j.utilisateur_id
         WHERE j.hash_jeton = :h AND j.type = :t AND j.utilise_le IS NULL AND j.expire_le > datetime('now')",
        ['h' => hash_jeton($jeton), 't' => $type]
    );
}

function utiliser_jeton(int $id): void
{
    requete("UPDATE jetons SET utilise_le = datetime('now') WHERE id = :id", ['id' => $id]);
}

// a appeler a l'inscription (Mendrika) et au changement d'email (besoin 9)
function envoyer_verification_email(array $utilisateur, ?string $nouvelEmail = null): void
{
    $jeton = creer_jeton((int) $utilisateur['id'], 'verification_email', 24 * 60, $nouvelEmail);
    $destinataire = $nouvelEmail ?? $utilisateur['email'];
    envoyer_mail(
        $destinataire,
        'Biblio - confirmez votre adresse email',
        "Bonjour,\n\nPour confirmer l'adresse $destinataire sur Biblio, ouvrez ce lien :\n"
        . lien_absolu('/verifier-email/' . $jeton)
        . "\n\nLe lien est valable 24 heures. Si vous n'etes pas a l'origine de cette demande, ignorez ce message."
    );
}

function envoyer_lien_reinitialisation(array $utilisateur): void
{
    $jeton = creer_jeton((int) $utilisateur['id'], 'reinitialisation', 60);
    envoyer_mail(
        $utilisateur['email'],
        'Biblio - reinitialisation du mot de passe',
        "Bonjour,\n\nQuelqu'un (sans doute vous) a demande a changer le mot de passe de votre compte Biblio.\n"
        . "Pour choisir un nouveau mot de passe, ouvrez ce lien :\n"
        . lien_absolu('/reinitialiser/' . $jeton)
        . "\n\nLe lien est valable 1 heure et ne marche qu'une fois. Si vous n'avez rien demande, ignorez ce message : votre mot de passe ne change pas."
    );
}
