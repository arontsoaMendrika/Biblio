<?php
// Journal des actions (besoin 7) : qui a fait quoi, sur quoi, et quand.
// A appeler aussi pour l'archivage / la restauration des ouvrages (Mendrika) :
//   journaliser('archivage', 'livre', $id, $titre);

const LIBELLES_ACTIONS = [
    'mise_corbeille' => 'Mise a la corbeille',
    'suppression_definitive' => 'Suppression definitive',
    'archivage' => 'Archivage',
    'restauration' => 'Restauration',
    'desactivation' => 'Desactivation',
    'reactivation' => 'Reactivation',
];

function journaliser(string $action, string $cibleType, int $cibleId, string $libelle, ?string $details = null): void
{
    $u = utilisateur_courant();
    requete(
        'INSERT INTO journal_actions (utilisateur_id, utilisateur_email, action, cible_type, cible_id, libelle, details)
         VALUES (:u, :email, :action, :type, :id, :libelle, :details)',
        [
            'u' => $u ? (int) $u['id'] : null,
            'email' => $u['email'] ?? 'systeme',
            'action' => $action,
            'type' => $cibleType,
            'id' => $cibleId,
            'libelle' => $libelle,
            'details' => $details,
        ]
    );
}

function journal_page(int $page, int $parPage): array
{
    $total = (int) une_valeur('SELECT COUNT(*) FROM journal_actions');
    $pages = max(1, (int) ceil($total / $parPage));
    $page = min(max(1, $page), $pages);
    $lignes = toutes_lignes(
        'SELECT * FROM journal_actions ORDER BY fait_le DESC, id DESC LIMIT :limite OFFSET :decalage',
        ['limite' => $parPage, 'decalage' => ($page - 1) * $parPage]
    );
    return ['lignes' => $lignes, 'total' => $total, 'page' => $page, 'pages' => $pages];
}
