INSERT INTO auteurs (nom) VALUES
  ('Jean-Joseph Rabearivelo'),      -- 1
  ('Michel Houellebecq'),           -- 2
  ('Albert Camus'),                 -- 3
  ('Jacques Rabemananjara'),        -- 4
  ('Victor Hugo'),                  -- 5
  ('Andrew Tanenbaum'),             -- 6
  ('Robert C. Martin'),             -- 7
  ('Michèle Rakotoson'),            -- 8
  ('Antoine de Saint-Exupéry'),     -- 9
  ('Charles Baudelaire');           -- 10

INSERT INTO categories (nom) VALUES
  ('Poésie'),        -- 1
  ('Roman'),         -- 2
  ('Informatique'),  -- 3
  ('Jeunesse'),      -- 4
  ('Théâtre'),       -- 5
  ('Essai');         -- 6

-- ISBN fictifs (données de démonstration). exemplaires : 0 = aucun, 1 = un seul.
INSERT INTO livres (titre, annee, isbn, exemplaires, auteur_id, categorie_id) VALUES
  ('Presque-songes',                    1934, '9782000000001', 2, 1, 1),  -- 1
  ('La Carte et le Territoire',         2010, '9782000000002', 2, 2, 2),  -- 2
  ('L''Étranger',                       1942, '9782000000003', 1, 3, 2),  -- 3
  ('La Peste',                          1947, '9782000000004', 2, 3, 2),  -- 4
  ('Le Mythe de Sisyphe',               1942, '9782000000005', 1, 3, 6),  -- 5
  ('Les Fleurs du mal',                 1857, '9782000000006', 2, 10, 1), -- 6
  ('Les Misérables',                    1862, '9782000000007', 3, 5, 2),  -- 7
  ('Notre-Dame de Paris',               1831, '9782000000008', 1, 5, 2),  -- 8
  ('Les Contemplations',                1856, '9782000000009', 1, 5, 1),  -- 9
  ('Le Petit Prince',                   1943, '9782000000010', 3, 9, 4),  -- 10
  ('Vol de nuit',                       1931, '9782000000011', 1, 9, 2),  -- 11
  ('Terre des hommes',                  1939, '9782000000012', 0, 9, 2),  -- 12 
  ('Extension du domaine de la lutte',  1994, '9782000000013', 2, 2, 2),  -- 13
  ('Les Particules élémentaires',       1998, '9782000000014', 1, 2, 2),  -- 14
  ('Soumission',                        2015, '9782000000015', 1, 2, 2),  -- 15
  ('Clean Code',                        2008, '9782000000016', 2, 7, 3),  -- 16
  ('The Clean Coder',                   2011, '9782000000017', 1, 7, 3),  -- 17
  ('Clean Architecture',                2017, '9782000000018', 1, 7, 3),  -- 18
  ('Modern Operating Systems',          1992, '9782000000019', 2, 6, 3),  -- 19
  ('Computer Networks',                 1981, '9782000000020', 1, 6, 3),  -- 20
  ('Structured Computer Organization',  1976, '9782000000021', 1, 6, 3),  -- 21
  ('Antsa',                             1956, '9782000000022', 1, 4, 1),  -- 22
  ('Traduit de la nuit',                1935, '9782000000023', 1, 1, 1),  -- 23
  ('Le Bain des reliques',              1988, '9782000000024', 1, 8, 2),  -- 24
  ('Caligula',                          1944, '9782000000025', 1, 3, 5);  -- 25

-- 15 adhérents : 2 pages de 10. Le n°15 est désactivé (actif = 0).
INSERT INTO adherents (numero_carte, nom, prenom, email, telephone, actif) VALUES
  ('C0001', 'Rakoto',       'Hery',     'hery@univ.example',      '0340000001', 1),
  ('C0002', 'Rasoa',        'Lalaina',  'lalaina@univ.example',   '0340000002', 1),
  ('C0003', 'Randria',      'Fanja',    'fanja@univ.example',     '0340000003', 1),
  ('C0004', 'Rabe',         'Tiana',    'tiana@univ.example',     '0340000004', 1),
  ('C0005', 'Andrianina',   'Mamy',     'mamy@univ.example',      '0340000005', 1),
  ('C0006', 'Razafy',       'Volana',   'volana@univ.example',    '0340000006', 1),
  ('C0007', 'Ravelo',       'Toky',     'toky@univ.example',      '0340000007', 1),
  ('C0008', 'Rajaona',      'Miora',    'miora@univ.example',     '0340000008', 1),
  ('C0009', 'Ramanana',     'Faly',     'faly@univ.example',      '0340000009', 1),
  ('C0010', 'Rasolofo',     'Nirina',   'nirina@univ.example',    '0340000010', 1),
  ('C0011', 'Ratsimba',     'Sandy',    'sandy@univ.example',     '0340000011', 1),
  ('C0012', 'Andriamasy',   'Haja',     'haja@univ.example',      '0340000012', 1),
  ('C0013', 'Rakotomalala', 'Aina',     'aina@univ.example',      NULL,         1),
  ('C0014', 'Rabary',       'Lova',     'lova@univ.example',      '0340000014', 1),
  ('C0015', 'Razanakoto',   'Ando',     'ando@univ.example',      '0340000015', 0);

-- Date de référence de la démo : 2026-12-08.
-- Non rendus et échus = en retard (ids 2, 3, 8). Non rendus non échus = en cours.
INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue, date_retour_effective) VALUES
  (1,  3, '2026-12-01', '2026-12-15', NULL),          -- 1  en cours (adhérent 1 : suppression refusée)
  (2,  1, '2026-11-10', '2026-11-24', NULL),          -- 2  EN RETARD
  (3,  8, '2026-11-01', '2026-11-15', NULL),          -- 3  EN RETARD (livre 8 : plus d'exemplaire)
  (4, 16, '2026-12-03', '2026-12-17', NULL),          -- 4  en cours
  (5, 10, '2026-12-05', '2026-12-19', NULL),          -- 5  en cours
  (6,  7, '2026-10-05', '2026-10-19', '2026-10-17'),  -- 6  rendu à temps
  (2,  4, '2026-09-10', '2026-09-24', '2026-09-30'),  -- 7  rendu en retard
  (7, 19, '2026-11-20', '2026-12-04', NULL),          -- 8  EN RETARD
  (8,  2, '2026-12-02', '2026-12-16', NULL),          -- 9  en cours
  (3,  6, '2026-08-12', '2026-08-26', '2026-08-25'),  -- 10 rendu
  (9, 17, '2026-12-06', '2026-12-20', NULL),          -- 11 en cours (livre 17 : plus d'exemplaire)
  (10,10, '2026-11-28', '2026-12-12', NULL),          -- 12 en cours
  (1,  5, '2026-07-01', '2026-07-15', '2026-07-14');  -- 13 rendu (historique adhérent 1)


-- ===== ajouts de Mandresy =====

-- date d'ajout des livres (tableau de bord, besoin 8) : tout le fond de depart date de la rentree 2025
UPDATE livres SET ajoute_le = '2025-09-01';

-- comptes de demo : mot de passe "Biblio2026!" pour tous, stocke hache (bcrypt)
-- hery, lalaina et fanja sont les adherents 1, 2 et 3. Fanja a pas encore verifie son email (pour tester la verification)
INSERT INTO utilisateurs (email, mot_de_passe, role, adherent_id, email_verifie) VALUES
  ('admin@biblio.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'administrateur', NULL, 1),
  ('gestion@biblio.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'gestionnaire', NULL, 1),
  ('hery@univ.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'utilisateur', 1, 1),
  ('lalaina@univ.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'utilisateur', 2, 1),
  ('fanja@univ.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'utilisateur', 3, 0);

-- preferences de demo : une ligne par compte. lalaina est en anglais, pour montrer
-- tout de suite que la langue est bien gardee en base et pas dans la session.
INSERT INTO preferences_utilisateur (utilisateur_id, langue, par_page, notif_rappel, notif_retard)
SELECT id,
       CASE email WHEN 'lalaina@univ.example' THEN 'en' ELSE 'fr' END,
       CASE email WHEN 'admin@biblio.example' THEN 50 ELSE 20 END,
       1,
       CASE email WHEN 'hery@univ.example' THEN 0 ELSE 1 END
FROM utilisateurs;

-- Etat initial de chaque pret de demonstration, puis transition vers "rendu" quand applicable.
INSERT INTO historique_statuts_emprunt (emprunt_id, ancien_statut, nouveau_statut, utilisateur_id, change_le)
SELECT id, NULL, 'en_cours', 2, date_emprunt || ' 09:00:00'
FROM emprunts;

INSERT INTO historique_statuts_emprunt (emprunt_id, ancien_statut, nouveau_statut, utilisateur_id, change_le)
SELECT id, CASE WHEN date_retour_prevue < date_retour_effective THEN 'retard' ELSE 'en_cours' END,
       'rendu', 2, date_retour_effective || ' 09:00:00'
FROM emprunts
WHERE date_retour_effective IS NOT NULL;

-- ===== niveau 3, partie 2 : seuils d'alerte propres a certains livres =====
-- Par defaut le seuil general suffit (alerte quand il reste 0 exemplaire disponible).
-- Les livres de cours sont tres demandes : on veut etre prevenu avant le dernier.
UPDATE livres SET seuil_alerte = 1 WHERE isbn IN ('9782000000016', '9782000000019');
-- Le Petit Prince est en 3 exemplaires et tourne beaucoup chez les etudiants
UPDATE livres SET seuil_alerte = 1 WHERE isbn = '9782000000010';

-- ===== niveau 3, partie 2 : corbeille =====
-- On met deja deux elements dedans, sinon l'ecran est vide a la demo.
-- L'adherent C0015 etait deja desactive dans le jeu de depart : on lui pose la date
-- de mise a la corbeille (actif = 0 et supprime_le vont toujours ensemble).
UPDATE adherents SET supprime_le = '2026-12-02 09:15:00' WHERE numero_carte = 'C0015';

-- un livre saisi deux fois par erreur, mis a la corbeille. Il n'a jamais ete prete,
-- donc c'est le seul cas ou l'admin peut le vider pour de bon.
INSERT INTO livres (titre, annee, isbn, exemplaires, auteur_id, categorie_id, ajoute_le, supprime_le) VALUES
  ('Caligula (saisie en double)', 1944, '9782000000026', 1, 3, 5, '2025-09-01', '2026-12-02 09:20:00');

-- les deux mises a la corbeille sont dans le journal, comme n'importe quelle action sensible
INSERT INTO journal_actions (utilisateur_id, utilisateur_email, action, cible_type, cible_id, libelle, details, fait_le)
SELECT 1, 'admin@biblio.example', 'mise_corbeille', 'adherent', id,
       prenom || ' ' || nom || ' (' || numero_carte || ')', 'carte rendue, compte ferme', '2026-12-02 09:15:00'
FROM adherents WHERE numero_carte = 'C0015';

INSERT INTO journal_actions (utilisateur_id, utilisateur_email, action, cible_type, cible_id, libelle, details, fait_le)
SELECT 1, 'admin@biblio.example', 'mise_corbeille', 'livre', id, titre, 'doublon de la fiche 25', '2026-12-02 09:20:00'
FROM livres WHERE isbn = '9782000000026';
