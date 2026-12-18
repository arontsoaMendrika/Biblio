<?php
namespace app\models;

class AdherentModel {
    private \PDO $pdo;

    public function __construct(\PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function compterActifs(): int {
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

    // Les deux methodes qui suivent servent a l'api v2 : la v2 pagine et sait chercher,
    // ce que la v1 ne fait pas. On les AJOUTE au lieu de toucher a listeActifs() et
    // compterActifs(), pour que les ecrans de Mendrika continuent de marcher pareil.
    // La recherche se fait en SQL, jamais en PHP : c'est la base qui filtre et qui compte.
    public function compterRecherche(?string $q): int {
        $sql = 'SELECT COUNT(*) FROM adherents WHERE actif = 1' . $this->conditionRecherche($q);
        $stmt = $this->pdo->prepare($sql);
        if ($q !== null && $q !== '') {
            $stmt->bindValue(':q', '%' . $q . '%');
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function listeRecherche(?string $q, int $page, int $parPage): array {
        $page = max(1, $page);
        $parPage = max(1, $parPage);

        $stmt = $this->pdo->prepare(
            'SELECT id, numero_carte, nom, prenom, email, telephone, date_inscription
             FROM adherents WHERE actif = 1' . $this->conditionRecherche($q) . '
             ORDER BY nom, prenom
             LIMIT :limite OFFSET :decalage'
        );
        if ($q !== null && $q !== '') {
            $stmt->bindValue(':q', '%' . $q . '%');
        }
        $stmt->bindValue(':limite', $parPage, \PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    // Un seul endroit ecrit la condition, comme ca compterRecherche() et listeRecherche()
    // ne peuvent pas se mettre a chercher deux choses differentes.
    private function conditionRecherche(?string $q): string {
        if ($q === null || $q === '') {
            return '';
        }

        return ' AND (nom LIKE :q OR prenom LIKE :q OR numero_carte LIKE :q OR email LIKE :q)';
    }

    public function trouverActif(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM adherents WHERE id = :id AND actif = 1');
        $stmt->execute([':id' => $id]);
        $ligne = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $ligne ?: null;
    }

    public function emailExiste(string $email, ?int $sauf = null): bool {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM adherents WHERE lower(email) = lower(:email) AND id != :sauf'
        );
        $stmt->execute([':email' => $email, ':sauf' => $sauf ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Prochain numéro de carte libre : C0001, C0002, ... */
    private function prochainNumeroCarte(): string {
        $max = (int) $this->pdo->query(
            "SELECT COALESCE(MAX(CAST(substr(numero_carte, 2) AS INTEGER)), 0) FROM adherents"
        )->fetchColumn();
        return 'C' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    public function creer(array $d): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO adherents (numero_carte, nom, prenom, email, telephone)
             VALUES (:carte, :nom, :prenom, :email, :tel)'
        );
        $stmt->execute([
            ':carte'  => $this->prochainNumeroCarte(),
            ':nom'    => trim($d['nom']),
            ':prenom' => trim($d['prenom']),
            ':email'  => trim($d['email']),
            ':tel'    => trim($d['telephone'] ?? '') ?: null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function modifier(int $id, array $d): void {
        $stmt = $this->pdo->prepare(
            'UPDATE adherents SET nom = :nom, prenom = :prenom, email = :email, telephone = :tel
             WHERE id = :id AND actif = 1'
        );
        $stmt->execute([
            ':nom'    => trim($d['nom']),
            ':prenom' => trim($d['prenom']),
            ':email'  => trim($d['email']),
            ':tel'    => trim($d['telephone'] ?? '') ?: null,
            ':id'     => $id,
        ]);
    }

    public function compterEmpruntsEnCours(int $id): int {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM emprunts WHERE adherent_id = :id AND date_retour_effective IS NULL'
        );
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function desactiver(int $id): void {
        $stmt = $this->pdo->prepare('UPDATE adherents SET actif = 0 WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }


    public function historiqueEmprunts(int $id): array {
        $stmt = $this->pdo->prepare(
            'SELECT e.id, l.id AS livre_id, l.titre, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective
             FROM emprunts e
             JOIN livres l ON l.id = e.livre_id
             WHERE e.adherent_id = :id
             ORDER BY e.date_emprunt DESC'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}