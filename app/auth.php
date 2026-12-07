<?php
// Utilisateur connecte : on garde seulement son id dans la session,
// le role est relu depuis la base a chaque requete (jamais envoye par le client)

const DUREE_INACTIVITE = 7200; // 2h sans rien faire = deconnecte

function utilisateur_courant(): ?array
{
    static $charge = false, $utilisateur = null;
    if ($charge) {
        return $utilisateur;
    }
    $charge = true;

    $id = $_SESSION['utilisateur_id'] ?? null;
    if (!$id) {
        return null;
    }
    $derniere = $_SESSION['derniere_activite'] ?? 0;
    if (time() - $derniere > DUREE_INACTIVITE) {
        fermer_session();
        flash('info', 'Votre session a expire, reconnectez-vous.');
        return null;
    }
    $_SESSION['derniere_activite'] = time();

    $utilisateur = une_ligne(
        'SELECT u.*, a.prenom, a.nom
         FROM utilisateurs u LEFT JOIN adherents a ON a.id = u.adherent_id
         WHERE u.id = :id',
        ['id' => (int) $id]
    );
    if ($utilisateur === null) {
        fermer_session();
    }
    return $utilisateur;
}

function ouvrir_session(array $utilisateur): void
{
    session_regenerate_id(true);
    $_SESSION['utilisateur_id'] = (int) $utilisateur['id'];
    $_SESSION['derniere_activite'] = time();
}

function fermer_session(): void
{
    $flash = $_SESSION['flash'] ?? [];
    $_SESSION = [];
    session_regenerate_id(true);
    if ($flash) {
        $_SESSION['flash'] = $flash;
    }
}

function nom_affiche(array $u): string
{
    return trim(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? '')) ?: $u['email'];
}
