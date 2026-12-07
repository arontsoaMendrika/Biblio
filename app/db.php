<?php
require_once __DIR__ . '/config.php';

// PDO qui compte les requetes (pour verifier qu'une page fait toujours
// le meme nombre de requetes, voir besoin 5 : pas de N+1)
class PdoCompteur extends PDO
{
    public int $nbRequetes = 0;

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->nbRequetes++;
        return parent::prepare($query, $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $this->nbRequetes++;
        return $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$fetchModeArgs);
    }

    public function exec(string $statement): int|false
    {
        $this->nbRequetes++;
        return parent::exec($statement);
    }
}

function chemin_base(): string
{
    return config('BIBLIO_DB', __DIR__ . '/../database.sqlite');
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PdoCompteur('sqlite:' . chemin_base());
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->nbRequetes = 0; // le PRAGMA compte pas
    }
    return $pdo;
}

function nb_requetes(): int
{
    $pdo = db();
    return $pdo instanceof PdoCompteur ? $pdo->nbRequetes : 0;
}

// petits raccourcis pour pas repeter prepare/execute partout
function requete(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    foreach ($params as $cle => $valeur) {
        $nom = is_int($cle) ? $cle + 1 : ':' . ltrim($cle, ':');
        $type = is_int($valeur) ? PDO::PARAM_INT : (is_null($valeur) ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue($nom, $valeur, $type);
    }
    $stmt->execute();
    return $stmt;
}

function une_ligne(string $sql, array $params = []): ?array
{
    $ligne = requete($sql, $params)->fetch();
    return $ligne === false ? null : $ligne;
}

function toutes_lignes(string $sql, array $params = []): array
{
    return requete($sql, $params)->fetchAll();
}

function une_valeur(string $sql, array $params = []): mixed
{
    $valeur = requete($sql, $params)->fetchColumn();
    return $valeur === false ? null : $valeur;
}
