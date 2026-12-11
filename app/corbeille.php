<?php
// Corbeille (niveau 3, partie 2) : tout ce qui a `supprime_le` rempli.
//
// Regle du projet : une suppression logique cache SEULEMENT la ligne visee, elle ne
// descend jamais sur les lignes liees (prets, historique des statuts, journal). Du coup
// la restauration n'a rien a remonter en cascade : elle remet juste `supprime_le` a NULL
// et tout ce qui etait accroche a l'element est deja la. C'est explique en detail dans
// Avancement_binome_niveau3_partie2.md (etape 1).
//
// Le vidage definitif est reserve a l'administrateur, et seulement si l'element n'a
// aucune ligne liee : sinon on casserait l'historique des prets des adherents.

const TYPES_CORBEILLE = ['livre' => 'Livres', 'adherent' => 'Adherents'];

// On ne vide PAS la corbeille automatiquement (la raison est dans
// Avancement_binome_niveau3_partie2.md, etape 1). A la place, au dela de ce nombre de
// jours l'element est signale a l'administrateur, qui decide lui meme.
const JOURS_CORBEILLE_ANCIEN = 90;

function type_corbeille_demande(): string
{
    $type = (string) entree('type', 'livre');
    return isset(TYPES_CORBEILLE[$type]) ? $type : 'livre';
}

// qui a mis l'element a la corbeille : on le lit dans le journal, dans la meme requete
// (sous-requete correlee) pour ne pas faire une requete par ligne affichee.
const SQL_QUI_A_SUPPRIME = "(SELECT j.utilisateur_email FROM journal_actions j
                             WHERE j.cible_type = :type_cible AND j.cible_id = cible.id
                               AND j.action = 'mise_corbeille'
                             ORDER BY j.fait_le DESC, j.id DESC LIMIT 1)";

function corbeille_livres(int $page, int $parPage): array
{
    $total = (int) une_valeur('SELECT COUNT(*) FROM livres WHERE supprime_le IS NOT NULL');
    $pages = max(1, (int) ceil($total / $parPage));
    $page = min(max(1, $page), $pages);
    $lignes = toutes_lignes(
        "SELECT cible.id, cible.titre AS libelle, cible.isbn, cible.exemplaires, cible.supprime_le,
                a.nom AS auteur,
                CAST(julianday('now', 'localtime') - julianday(cible.supprime_le) AS INTEGER) AS jours,
                (SELECT COUNT(*) FROM emprunts e WHERE e.livre_id = cible.id) AS nb_lies,
                " . SQL_QUI_A_SUPPRIME . " AS par_qui
         FROM livres cible
         JOIN auteurs a ON a.id = cible.auteur_id
         WHERE cible.supprime_le IS NOT NULL
         ORDER BY cible.supprime_le DESC, cible.id DESC
         LIMIT :limite OFFSET :decalage",
        ['type_cible' => 'livre', 'limite' => $parPage, 'decalage' => ($page - 1) * $parPage]
    );
    return ['lignes' => $lignes, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function corbeille_adherents(int $page, int $parPage): array
{
    $total = (int) une_valeur('SELECT COUNT(*) FROM adherents WHERE supprime_le IS NOT NULL');
    $pages = max(1, (int) ceil($total / $parPage));
    $page = min(max(1, $page), $pages);
    $lignes = toutes_lignes(
        "SELECT cible.id, cible.prenom || ' ' || cible.nom AS libelle, cible.numero_carte, cible.email,
                cible.supprime_le,
                CAST(julianday('now', 'localtime') - julianday(cible.supprime_le) AS INTEGER) AS jours,
                (SELECT COUNT(*) FROM emprunts e WHERE e.adherent_id = cible.id) AS nb_lies,
                " . SQL_QUI_A_SUPPRIME . " AS par_qui
         FROM adherents cible
         WHERE cible.supprime_le IS NOT NULL
         ORDER BY cible.supprime_le DESC, cible.id DESC
         LIMIT :limite OFFSET :decalage",
        ['type_cible' => 'adherent', 'limite' => $parPage, 'decalage' => ($page - 1) * $parPage]
    );
    return ['lignes' => $lignes, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function corbeille_page(string $type, int $page, int $parPage): array
{
    return $type === 'adherent' ? corbeille_adherents($page, $parPage) : corbeille_livres($page, $parPage);
}

// combien d'elements en tout, pour l'afficher a cote de l'entree de menu
function nb_dans_corbeille(): int
{
    return (int) une_valeur(
        'SELECT (SELECT COUNT(*) FROM livres WHERE supprime_le IS NOT NULL)
              + (SELECT COUNT(*) FROM adherents WHERE supprime_le IS NOT NULL)'
    );
}

// pourquoi on ne peut pas vider cet element pour de bon (null = on peut)
function raison_refus_purge(string $type, int $nbLies): ?string
{
    if ($nbLies === 0) {
        return null;
    }
    if ($type === 'livre') {
        return "ce livre a $nbLies pret(s) dans l'historique : le vider effacerait l'historique des adherents";
    }
    return "cet adherent a $nbLies pret(s) dans l'historique : le vider effacerait l'historique du livre";
}

// ---------- lire un element precis de la corbeille ----------
// on renvoie toujours les memes cles (id, libelle, details, supprime_le, nb_lies)
// pour que les routes de restauration / vidage soient les memes pour les deux types.
function element_corbeille(string $type, int $id): ?array
{
    if ($type === 'adherent') {
        return une_ligne(
            "SELECT id, prenom || ' ' || nom AS libelle,
                    'carte ' || numero_carte || ', ' || email AS details, supprime_le,
                    (SELECT COUNT(*) FROM emprunts e WHERE e.adherent_id = adherents.id) AS nb_lies
             FROM adherents WHERE id = :id AND supprime_le IS NOT NULL",
            ['id' => $id]
        );
    }
    return une_ligne(
        "SELECT id, titre AS libelle,
                'ISBN ' || COALESCE(isbn, '-') || ', ' || exemplaires || ' exemplaire(s)' AS details, supprime_le,
                (SELECT COUNT(*) FROM emprunts e WHERE e.livre_id = livres.id) AS nb_lies
         FROM livres WHERE id = :id AND supprime_le IS NOT NULL",
        ['id' => $id]
    );
}

// ---------- restauration ----------
// On remet juste supprime_le a NULL (et actif = 1 pour un adherent). Rien d'autre :
// les prets et l'historique n'ont jamais ete supprimes, ils sont deja rattaches.
function restaurer_element(string $type, int $id): void
{
    if ($type === 'adherent') {
        requete('UPDATE adherents SET actif = 1, supprime_le = NULL WHERE id = :id AND supprime_le IS NOT NULL', ['id' => $id]);
        return;
    }
    requete('UPDATE livres SET supprime_le = NULL WHERE id = :id AND supprime_le IS NOT NULL', ['id' => $id]);
}

// ---------- vidage definitif (administrateur) ----------
function purger_element(string $type, int $id): void
{
    $table = $type === 'adherent' ? 'adherents' : 'livres';
    requete("DELETE FROM $table WHERE id = :id AND supprime_le IS NOT NULL", ['id' => $id]);
}

// ---------- mise a la corbeille ----------
function mettre_a_la_corbeille(string $type, int $id): void
{
    if ($type === 'adherent') {
        requete("UPDATE adherents SET actif = 0, supprime_le = datetime('now', 'localtime') WHERE id = :id", ['id' => $id]);
        return;
    }
    requete("UPDATE livres SET supprime_le = datetime('now', 'localtime') WHERE id = :id AND supprime_le IS NULL", ['id' => $id]);
}
