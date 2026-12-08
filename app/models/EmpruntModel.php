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
                WHERE l.$colonne = :saisie";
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

    public function creer(int $adherentId, int $livreId, string $auj, string $retourPrevu): ?int {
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
                 WHERE id = :livre_id'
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
            $this->pdo->commit();

            return $id;
        } catch (\Throwable $erreur) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $erreur;
        }
    }

    public function rendre(int $id, string $auj): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE emprunts
             SET date_retour_effective = :auj
             WHERE id = :id
               AND date_retour_effective IS NULL'
        );
        $stmt->execute([':auj' => $auj, ':id' => $id]);

        return $stmt->rowCount() === 1;
    }
}
