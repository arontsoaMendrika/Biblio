<?php
// Utilisateur connecte, pour les droits (besoin 2, Mandresy).
// La connexion de Mendrika met seulement l'id dans $_SESSION['utilisateur_id'] ;
// ici on relit le compte et son role dans la base a chaque requete (le role n'est jamais
// pris dans ce qu'envoie le client). Ouvrir / fermer la session et l'expiration = Mendrika.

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
    $utilisateur = une_ligne(
        'SELECT u.*, a.prenom, a.nom
         FROM utilisateurs u LEFT JOIN adherents a ON a.id = u.adherent_id
         WHERE u.id = :id',
        ['id' => (int) $id]
    );
    if ($utilisateur === null) {
        unset($_SESSION['utilisateur_id']); // compte supprime entre temps
    }
    return $utilisateur;
}

function nom_affiche(array $u): string
{
    return trim(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? '')) ?: $u['email'];
}
