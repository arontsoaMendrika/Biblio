<?php
// Ajoute un gros jeu de donnees pour tester que les listes et le tableau de bord restent fluides.
// A lancer APRES init.php :   php database/init.php && php database/gros_jeu.php [nb_livres]
// (par defaut 1000 livres, ~400 adherents et quelques milliers de prets sur les 12 derniers mois)

require __DIR__ . '/../app/db.php';

$nbLivres = max(1, (int) ($argv[1] ?? 1000));
mt_srand(2026); // toujours le meme jeu, pratique pour comparer

$pdo = db();
$pdo->beginTransaction();

function isbn_valide(): string
{
    $d = '978' . str_pad((string) mt_rand(0, 999999999), 9, '0', STR_PAD_LEFT);
    $somme = 0;
    for ($i = 0; $i < 12; $i++) {
        $somme += (int) $d[$i] * ($i % 2 ? 3 : 1);
    }
    return $d . ((10 - $somme % 10) % 10);
}

// ---- categories et auteurs ----
foreach (['Histoire', 'Droit', 'Mathematiques', 'Economie', 'Medecine', 'Philosophie', 'Jeunesse'] as $nom) {
    $pdo->prepare('INSERT OR IGNORE INTO categories (nom) VALUES (?)')->execute([$nom]);
}
$categories = $pdo->query('SELECT id FROM categories')->fetchAll(PDO::FETCH_COLUMN);

$prenoms = ['Jean', 'Marie', 'Hery', 'Lalaina', 'Paul', 'Sophie', 'Rado', 'Fanja', 'Luc', 'Claire', 'Tiana', 'Noro', 'Michel', 'Anne', 'Toky', 'Voahangy'];
$noms = ['Rakoto', 'Rabe', 'Martin', 'Bernard', 'Randria', 'Dubois', 'Razafy', 'Petit', 'Andria', 'Moreau', 'Ravelo', 'Laurent', 'Rasoa', 'Simon', 'Rajaona', 'Michel'];
$stmtAuteur = $pdo->prepare('INSERT INTO auteurs (nom) VALUES (?)');
for ($i = 0; $i < 80; $i++) {
    $stmtAuteur->execute([$prenoms[mt_rand(0, 15)] . ' ' . $noms[mt_rand(0, 15)]]);
}
$auteurs = $pdo->query('SELECT id FROM auteurs')->fetchAll(PDO::FETCH_COLUMN);

// ---- livres ----
$debuts = ['Introduction a', 'Precis de', 'Histoire de', 'Les bases de', 'Manuel de', 'Cours de', 'Petit guide de', 'Comprendre', 'Initiation a', 'Traite de'];
$sujets = ['l\'algebre', 'la programmation', 'Madagascar', 'l\'economie', 'la philosophie', 'la chimie', 'la poesie', 'l\'analyse', 'la sociologie', 'la gestion',
    'la biologie', 'la physique', 'la litterature', 'du droit civil', 'des reseaux', 'des bases de donnees', 'la statistique', 'l\'ocean Indien', 'la medecine', 'l\'architecture'];
$suites = ['', '', ' (tome 1)', ' (tome 2)', ' - 3e edition', ' pour debutants', ' avance', ' en 100 exercices'];

$stmtLivre = $pdo->prepare('INSERT INTO livres (titre, annee, auteur_id, categorie_id, isbn, exemplaires, ajoute_le) VALUES (?, ?, ?, ?, ?, ?, ?)');
$exemplaires = [];
for ($i = 0; $i < $nbLivres; $i++) {
    $titre = $debuts[mt_rand(0, 9)] . ' ' . $sujets[mt_rand(0, 19)] . $suites[mt_rand(0, 7)];
    $nb = mt_rand(1, 4);
    $ajoute = date('Y-m-d', strtotime('-' . mt_rand(30, 900) . ' days'));
    $stmtLivre->execute([$titre, mt_rand(1950, 2026), $auteurs[array_rand($auteurs)], $categories[array_rand($categories)], isbn_valide(), $nb, $ajoute]);
    $exemplaires[(int) $pdo->lastInsertId()] = $nb;
}

// ---- adherents ----
$stmtAdherent = $pdo->prepare('INSERT INTO adherents (numero_carte, nom, prenom, email, telephone, date_inscription) VALUES (?, ?, ?, ?, ?, ?)');
$premier = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM adherents')->fetchColumn() + 1;
for ($i = 0; $i < 400; $i++) {
    $n = $premier + $i;
    $stmtAdherent->execute([
        sprintf('C%04d', $n), $noms[mt_rand(0, 15)], $prenoms[mt_rand(0, 15)],
        "etudiant$n@univ.example", '034' . str_pad((string) mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT),
        date('Y-m-d', strtotime('-' . mt_rand(30, 700) . ' days')),
    ]);
}
$adherents = $pdo->query('SELECT id FROM adherents')->fetchAll(PDO::FETCH_COLUMN);

// ---- emprunts sur les 12 derniers mois ----
// pour chaque livre on enchaine des prets ; les prets pas rendus ne depassent jamais le nombre d'exemplaires
$stmtEmprunt = $pdo->prepare('INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue, date_retour_effective) VALUES (?, ?, ?, ?, ?)');
$aujourdhui = strtotime(date('Y-m-d'));
$nbEmprunts = 0;
foreach ($exemplaires as $livreId => $nb) {
    $pasRendus = 0;
    $nbPrets = mt_rand(0, 7);
    for ($k = 0; $k < $nbPrets; $k++) {
        $debut = $aujourdhui - mt_rand(0, 364) * 86400;
        $prevue = $debut + 14 * 86400;
        $retour = $debut + mt_rand(2, 26) * 86400; // parfois en retard
        $rendu = $retour <= $aujourdhui;
        if (!$rendu && $pasRendus >= $nb) {
            $retour = $aujourdhui;
            $rendu = true;
        }
        if (!$rendu) {
            $pasRendus++;
        }
        $stmtEmprunt->execute([
            $adherents[array_rand($adherents)], $livreId,
            date('Y-m-d', $debut), date('Y-m-d', $prevue), $rendu ? date('Y-m-d', $retour) : null,
        ]);
        $nbEmprunts++;
    }
}

$pdo->commit();
echo "Gros jeu ajoute : $nbLivres livres, 400 adherents, $nbEmprunts emprunts\n";
