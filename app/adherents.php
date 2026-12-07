<?php
// Adherents (les "clients" de la bibliotheque)

function adherent_par_id(int $id): ?array
{
    return une_ligne(
        "SELECT ad.id, ad.numero_carte, ad.nom, ad.prenom, ad.email, ad.telephone, ad.date_inscription, ad.actif
         FROM adherents ad WHERE ad.id = :id",
        ['id' => $id]
    );
}
