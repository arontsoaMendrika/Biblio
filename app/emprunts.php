<?php
// Requetes sur les emprunts utilisees par les pages de Mandresy (mes emprunts, historique d un livre, alertes).
// La gestion des prets (liste, detail, nouveau pret avec ses regles, retour) est a Mendrika : EmpruntController + EmpruntModel.
// statut : 'rendu' si date_retour_effective, 'retard' si pas rendu et date prevue depassee, sinon 'en_cours'

const SQL_STATUT_EMPRUNT = "CASE
    WHEN e.date_retour_effective IS NOT NULL THEN 'rendu'
    WHEN e.date_retour_prevue < :aujourdhui THEN 'retard'
    ELSE 'en_cours' END";

function libelle_statut(string $statut): string
{
    return ['rendu' => 'Rendu', 'retard' => 'En retard', 'en_cours' => 'En cours'][$statut] ?? $statut;
}

// emprunts d'un adherent, les pas rendus d'abord
function emprunts_adherent(int $adherentId): array
{
    return toutes_lignes(
        "SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective,
                l.id AS livre_id, l.titre, a.nom AS auteur, " . SQL_STATUT_EMPRUNT . " AS statut
         FROM emprunts e
         JOIN livres l ON l.id = e.livre_id
         JOIN auteurs a ON a.id = l.auteur_id
         WHERE e.adherent_id = :adherent
         ORDER BY (e.date_retour_effective IS NULL) DESC, e.date_emprunt DESC",
        ['adherent' => $adherentId, 'aujourdhui' => aujourdhui()]
    );
}
