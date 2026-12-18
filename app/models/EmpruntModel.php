<?php
namespace app\models;

class EmpruntModel {
    public const DUREE_DEFAUT = 14;
    public const DUREE_MAX = 30;
    public const MAX_EN_COURS = 3;
    public const STATUTS = ['en_cours', 'retard', 'rendu'];

    private \PDO $pdo;

    public function __construct(\PDO $pdo) {
        $this->pdo = $pdo;
    }

    private const STATUT_SQL =
        "CASE
            WHEN e.date_retour_effective IS NOT NULL THEN 'rendu'
            WHEN e.date_retour_prevue < :auj_statut THEN 'retard'
            ELSE 'en_cours'
         END";

    private function conditionStatut(?string $statut): string {
        if ($statut === 'en_cours') {
            return ' WHERE e.date_retour_effective IS NULL AND e.date_retour_prevue >= :auj_filtre';
        }
        if ($statut === 'retard') {
            return ' WHERE e.date_retour_effective IS NULL AND e.date_retour_prevue < :auj_filtre';
        }
        if ($statut === 'rendu') {
            return ' WHERE e.date_retour_effective IS NOT NULL';
        }
        return '';
    }

    public function compter(?string $statut, string $auj): int {
        $sql = 'SELECT COUNT(*) FROM emprunts e' . $this->conditionStatut($statut);
        $stmt = $this->pdo->prepare($sql);

        if ($statut === 'en_cours' || $statut === 'retard') {
            $stmt->bindValue(':auj_filtre', $auj);
        }

        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function compterParStatut(string $auj): array {
        $sql = 'SELECT statut, COUNT(*) AS nombre
                FROM (
                    SELECT ' . self::STATUT_SQL . ' AS statut
                    FROM emprunts e
                )
                GROUP BY statut';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':auj_statut' => $auj]);

        $comptes = ['en_cours' => 0, 'retard' => 0, 'rendu' => 0];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $ligne) {
            $comptes[$ligne['statut']] = (int) $ligne['nombre'];
        }
        $comptes['tous'] = array_sum($comptes);

        return $comptes;
    }

    public function liste(?string $statut, string $auj, int $page, int $parPage): array {
        $page = max(1, $page);
        $parPage = max(1, $parPage);

        $sql = 'SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective,
                       a.id AS adherent_id, a.nom, a.prenom, a.numero_carte,
                       l.id AS livre_id, l.titre,
                       ' . self::STATUT_SQL . ' AS statut
                FROM emprunts e
                JOIN adherents a ON a.id = e.adherent_id
                JOIN livres l ON l.id = e.livre_id'
                . $this->conditionStatut($statut) . '
                ORDER BY e.date_emprunt DESC, e.id DESC
                LIMIT :limite OFFSET :decalage';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':auj_statut', $auj);
        if ($statut === 'en_cours' || $statut === 'retard') {
            $stmt->bindValue(':auj_filtre', $auj);
        }
        $stmt->bindValue(':limite', $parPage, \PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function tous(string $auj): array {
        return $this->liste(null, $auj, 1, PHP_INT_MAX);
    }

    public function trouver(int $id, string $auj): ?array {
        $sql = 'SELECT e.*, a.nom, a.prenom, a.numero_carte,
                       l.titre, l.isbn,
                       ' . self::STATUT_SQL . ' AS statut
                FROM emprunts e
                JOIN adherents a ON a.id = e.adherent_id
                JOIN livres l ON l.id = e.livre_id
                WHERE e.id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id, ':auj_statut' => $auj]);
        $emprunt = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $emprunt ?: null;
    }

    public function historiqueStatuts(int $empruntId): array {
        $stmt = $this->pdo->prepare(
            'SELECT h.ancien_statut, h.nouveau_statut, h.change_le,
                    COALESCE(u.email, \'Compte supprimé\') AS utilisateur_email
             FROM historique_statuts_emprunt h
             LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id
             WHERE h.emprunt_id = :emprunt_id
             ORDER BY h.change_le ASC, h.id ASC'
        );
        $stmt->execute([':emprunt_id' => $empruntId]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function trouverLivre(string $saisie): ?array {
        // La colonne est choisie parmi ces deux noms fixes, jamais depuis une URL.
        $colonne = strlen($saisie) >= 10 ? 'isbn' : 'id';

        $sql = "SELECT l.id, l.titre, l.exemplaires,
                       l.exemplaires - (
                           SELECT COUNT(*)
                           FROM emprunts e
                           WHERE e.livre_id = l.id
                             AND e.date_retour_effective IS NULL
                       ) AS disponibles
                FROM livres l
                WHERE l.$colonne = :saisie
                  AND l.supprime_le IS NULL"; // un livre a la corbeille n'est plus pretable
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':saisie' => $saisie]);
        $livre = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $livre ?: null;
    }

    public function trouverAdherentParCarte(string $carte): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM adherents WHERE numero_carte = :carte'
        );
        $stmt->execute([':carte' => $carte]);
        $adherent = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $adherent ?: null;
    }

    public function compterEnCours(int $adherentId): int {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM emprunts
             WHERE adherent_id = :adherent_id
               AND date_retour_effective IS NULL'
        );
        $stmt->execute([':adherent_id' => $adherentId]);

        return (int) $stmt->fetchColumn();
    }

    public function compterRetards(int $adherentId, string $auj): int {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM emprunts
             WHERE adherent_id = :adherent_id
               AND date_retour_effective IS NULL
               AND date_retour_prevue < :auj'
        );
        $stmt->execute([':adherent_id' => $adherentId, ':auj' => $auj]);

        return (int) $stmt->fetchColumn();
    }

    public function dejaEmprunte(int $adherentId, int $livreId): bool {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM emprunts
             WHERE adherent_id = :adherent_id
               AND livre_id = :livre_id
               AND date_retour_effective IS NULL'
        );
        $stmt->execute([':adherent_id' => $adherentId, ':livre_id' => $livreId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function creer(int $adherentId, int $livreId, string $auj, string $retourPrevu, ?int $utilisateurId): ?int {
        $this->pdo->beginTransaction();

        try {
            // On revérifie le stock juste avant l'ajout pour éviter un prêt en trop.
            $stmt = $this->pdo->prepare(
                'SELECT exemplaires - (
                    SELECT COUNT(*) FROM emprunts
                    WHERE livre_id = livres.id
                      AND date_retour_effective IS NULL
                 )
                 FROM livres
                 WHERE id = :livre_id AND supprime_le IS NULL'
            );
            $stmt->execute([':livre_id' => $livreId]);
            $disponibles = $stmt->fetchColumn();

            if ($disponibles === false || (int) $disponibles <= 0) {
                $this->pdo->rollBack();
                return null;
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO emprunts
                    (adherent_id, livre_id, date_emprunt, date_retour_prevue)
                 VALUES (:adherent_id, :livre_id, :auj, :retour_prevu)'
            );
            $stmt->execute([
                ':adherent_id' => $adherentId,
                ':livre_id' => $livreId,
                ':auj' => $auj,
                ':retour_prevu' => $retourPrevu,
            ]);

            $id = (int) $this->pdo->lastInsertId();
            $historique = $this->pdo->prepare(
                "INSERT INTO historique_statuts_emprunt
                    (emprunt_id, ancien_statut, nouveau_statut, utilisateur_id)
                 VALUES (:emprunt_id, NULL, 'en_cours', :utilisateur_id)"
            );
            $historique->execute([':emprunt_id' => $id, ':utilisateur_id' => $utilisateurId]);
            $this->pdo->commit();

            return $id;
        } catch (\Throwable $erreur) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erreur;
        }
    }

    public function rendre(int $id, string $auj, int $utilisateurId): bool {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT date_retour_prevue, date_retour_effective FROM emprunts WHERE id = :id'
            );
            $stmt->execute([':id' => $id]);
            $pret = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$pret || $pret['date_retour_effective'] !== null) {
                $this->pdo->rollBack();
                return false;
            }

            $ancienStatut = $pret['date_retour_prevue'] < $auj ? 'retard' : 'en_cours';
            // Seule transition permise : un pret ouvert (en cours ou en retard) devient rendu.
            $maj = $this->pdo->prepare(
                'UPDATE emprunts SET date_retour_effective = :auj
                 WHERE id = :id AND date_retour_effective IS NULL'
            );
            $maj->execute([':auj' => $auj, ':id' => $id]);
            if ($maj->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            $historique = $this->pdo->prepare(
                'INSERT INTO historique_statuts_emprunt
                    (emprunt_id, ancien_statut, nouveau_statut, utilisateur_id)
                 VALUES (:emprunt_id, :ancien_statut, \'rendu\', :utilisateur_id)'
            );
            $historique->execute([
                ':emprunt_id' => $id,
                ':ancien_statut' => $ancienStatut,
                ':utilisateur_id' => $utilisateurId,
            ]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $erreur) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erreur;
        }
    }

    // Prolonger un pret : on ne touche qu'a la date de retour prevue, et seulement
    // tant que le livre n'est pas rendu (sinon rowCount vaut 0 et on renvoie false).
    public function modifierRetourPrevu(int $id, string $date): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE emprunts SET date_retour_prevue = :d
             WHERE id = :id AND date_retour_effective IS NULL'
        );
        $stmt->execute([':d' => $date, ':id' => $id]);

        return $stmt->rowCount() === 1;
    }

    // Annuler un pret saisi par erreur. L'historique des statuts part avec, grace au
    // ON DELETE CASCADE du schema (les cles etrangeres sont activees dans app/db.php).
    public function supprimer(int $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM emprunts WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() === 1;
    }
}
