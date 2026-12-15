<?php
// Met a niveau une base existante sans supprimer ses donnees.
require __DIR__ . '/../app/db.php';

$pdo = db();
$pdo->beginTransaction();

try {
    $colonnesTable = static function (PDO $pdo, string $table): array {
        return $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_COLUMN, 1);
    };
    $ajouterColonneSiAbsente = static function (PDO $pdo, string $table, string $colonne, string $definition) use ($colonnesTable): void {
        if (!in_array($colonne, $colonnesTable($pdo, $table), true)) {
            $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $colonne . ' ' . $definition);
        }
    };

    // Colonnes ajoutees aux tables existantes depuis les anciennes bases.
    $ajouterColonneSiAbsente($pdo, 'livres', 'supprime_le', 'TEXT');
    $ajouterColonneSiAbsente($pdo, 'livres', 'seuil_alerte', 'INTEGER CHECK (seuil_alerte IS NULL OR seuil_alerte >= 0)');
    $ajouterColonneSiAbsente($pdo, 'adherents', 'supprime_le', 'TEXT');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_livres_supprime ON livres (supprime_le)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_adherents_supprime ON adherents (supprime_le)');

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS preferences_utilisateur (
  utilisateur_id INTEGER PRIMARY KEY REFERENCES utilisateurs(id) ON DELETE CASCADE,
  langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
  par_page INTEGER NOT NULL DEFAULT 20 CHECK (par_page IN (10, 20, 50)),
  notif_rappel INTEGER NOT NULL DEFAULT 1 CHECK (notif_rappel IN (0, 1)),
  notif_retard INTEGER NOT NULL DEFAULT 1 CHECK (notif_retard IN (0, 1)),
  modifie_le TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS historique_statuts_emprunt (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  emprunt_id INTEGER NOT NULL REFERENCES emprunts(id) ON DELETE CASCADE,
  ancien_statut TEXT CHECK (ancien_statut IS NULL OR ancien_statut IN ('en_cours', 'retard', 'rendu')),
  nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('en_cours', 'retard', 'rendu')),
  utilisateur_id INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
  change_le TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX IF NOT EXISTS idx_historique_emprunt_date
  ON historique_statuts_emprunt (emprunt_id, change_le, id);

CREATE TABLE IF NOT EXISTS envois_formulaire (
  cle TEXT PRIMARY KEY,
  utilisateur_id INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
  action TEXT NOT NULL,
  redirection TEXT NOT NULL,
  fait_le TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX IF NOT EXISTS idx_envois_date ON envois_formulaire (fait_le);
SQL);

    $colonnes = $pdo->query('PRAGMA table_info(utilisateurs)')->fetchAll(PDO::FETCH_COLUMN, 1);
    $anciennesPreferences = ['langue', 'par_page', 'notif_rappel', 'notif_retard'];
    if (count(array_intersect($anciennesPreferences, $colonnes)) === count($anciennesPreferences)) {
        $pdo->exec(<<<'SQL'
INSERT OR IGNORE INTO preferences_utilisateur
    (utilisateur_id, langue, par_page, notif_rappel, notif_retard)
SELECT id, langue, par_page, notif_rappel, notif_retard
FROM utilisateurs
SQL);
    }

    $pdo->commit();
    echo "Base mise a niveau avec succes\n";
} catch (Throwable $erreur) {
    $pdo->rollBack();
    throw $erreur;
}
