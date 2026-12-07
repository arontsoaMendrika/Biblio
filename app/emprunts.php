<?php
// Requetes sur les emprunts (prets)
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

function emprunt_par_id(int $id): ?array
{
    return une_ligne(
        "SELECT e.id, e.adherent_id, e.livre_id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective,
                l.titre, au.nom AS auteur,
                ad.numero_carte, ad.nom AS adherent_nom, ad.prenom AS adherent_prenom,
                " . SQL_STATUT_EMPRUNT . " AS statut
         FROM emprunts e
         JOIN livres l ON l.id = e.livre_id
         JOIN auteurs au ON au.id = l.auteur_id
         JOIN adherents ad ON ad.id = e.adherent_id
         WHERE e.id = :id",
        ['id' => $id, 'aujourdhui' => aujourdhui()]
    );
}

// nombre de jours de retard (0 si pas en retard)
function jours_retard(array $emprunt): int
{
    $fin = $emprunt['date_retour_effective'] ?? aujourdhui();
    $diff = (new DateTime($emprunt['date_retour_prevue']))->diff(new DateTime($fin));
    return $diff->invert ? 0 : $diff->days;
}
