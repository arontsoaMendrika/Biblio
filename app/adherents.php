<?php
function adherents_compter(): int {
    return (int) db()->query('SELECT COUNT(*) FROM adherents WHERE actif = 1')->fetchColumn();
}

function adherents_liste(int $page, int $parPage): array {
    $stmt = db()->prepare(
        'SELECT id, numero_carte, nom, prenom, email
         FROM adherents WHERE actif = 1
         ORDER BY nom, prenom
         LIMIT :limite OFFSET :decalage'
    );
    $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
    $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function adherent_trouver(int $id): ?array {
    $stmt = db()->prepare('SELECT * FROM adherents WHERE id = :id AND actif = 1');
    $stmt->execute([':id' => $id]);
    $ligne = $stmt->fetch();
    return $ligne ?: null;
}