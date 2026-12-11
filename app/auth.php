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
    // LEFT JOIN sur les preferences : un compte sans ligne de preferences marche quand
    // meme, il prend les valeurs par defaut. Les cles gardent les memes noms qu'avant
    // (langue, par_page, notif_rappel, notif_retard) pour le reste du code.
    $utilisateur = une_ligne(
        "SELECT u.*, a.prenom, a.nom,
                COALESCE(p.langue, 'fr') AS langue,
                COALESCE(p.par_page, 20) AS par_page,
                COALESCE(p.notif_rappel, 1) AS notif_rappel,
                COALESCE(p.notif_retard, 1) AS notif_retard,
                p.utilisateur_id IS NOT NULL AS a_des_preferences
         FROM utilisateurs u
         LEFT JOIN adherents a ON a.id = u.adherent_id
         LEFT JOIN preferences_utilisateur p ON p.utilisateur_id = u.id
         WHERE u.id = :id",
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
