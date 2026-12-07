INSERT INTO auteurs (nom) VALUES
  ('Jean-Joseph Rabearivelo'),
  ('Michel Houellebecq'),
  ('Albert Camus');

INSERT INTO categories (nom) VALUES
  ('Poésie'), ('Roman'), ('Informatique');

-- isbn et nombre d'exemplaires ajoutes par Mandresy (besoin 4)
INSERT INTO livres (titre, annee,auteur_id, categorie_id, isbn, exemplaires, ajoute_le) VALUES
  ('Presque-songes', 1934, 1,1, '9782841241248', 1, '2025-09-01'),
  ('La Carte et le Territoire', 2010, 2,2, '9782081421035', 1, '2025-09-01'),
  ('L''Étranger', 1942, 3,2, '9782070360024', 3, '2025-09-01');

INSERT INTO adherents (numero_carte, nom, prenom, email, telephone) VALUES
  ('C0001', 'Rakoto', 'Hery', 'hery@univ.example', '0340000001'),
  ('C0002', 'Rasoa', 'Lalaina', 'lalaina@univ.example', '0340000002'),
  ('C0003', 'Randria', 'Fara', 'fara@univ.example', '0340000003');

INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES
  (1, 3, '2026-12-01', '2026-12-15'),
  (2, 1, '2026-11-10', '2026-11-24');

-- historique (Mandresy) : des prets deja rendus, un rendu en retard
INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue, date_retour_effective) VALUES
  (2, 3, '2026-10-01', '2026-10-15', '2026-10-14'),
  (1, 2, '2026-11-02', '2026-11-16', '2026-11-20'),
  (3, 3, '2026-11-17', '2026-12-01', '2026-11-28');

-- comptes de demo (Mandresy) : mot de passe "Biblio2026!" pour tous, stocke hache (bcrypt)
-- le dernier compte n'a pas encore verifie son email (pour tester la verification)
INSERT INTO utilisateurs (email, mot_de_passe, role, adherent_id, email_verifie) VALUES
  ('admin@biblio.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'administrateur', NULL, 1),
  ('gestion@biblio.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'gestionnaire', NULL, 1),
  ('hery@univ.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'utilisateur', 1, 1),
  ('lalaina@univ.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'utilisateur', 2, 1),
  ('fara@univ.example', '$2y$12$PtQQkltxodktE/1jMl3lf.wEhNZTnpXTynR3/iPG7bEz3x0.spXdG', 'utilisateur', 3, 0);
