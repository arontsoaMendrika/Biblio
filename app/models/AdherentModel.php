<?php

namespace app\models;

class AdherentModel {
    private \PDO $pdo;

    public function __construct(\PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function compterActifs() {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM adherents WHERE actif = 1');
        return (int) $stmt->fetchColumn();
    }

    public function listeActifs(int $page, int $parPage): array {
        $stmt = $this->pdo->prepare(
            'SELECT id, numero_carte, nom, prenom, email
             FROM adherents WHERE actif = 1
             ORDER BY nom, prenom
             LIMIT :limite OFFSET :decalage'
        );
        $stmt->bindValue(':limite', $parPage, \PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function trouverActif(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM adherents WHERE id = :id AND actif = 1');
        $stmt->execute([':id' => $id]);
        $ligne = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $ligne ?: null;
    }
}