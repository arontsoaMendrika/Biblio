INSERT INTO auteurs (nom) VALUES
  ('Jean-Joseph Rabearivelo'),
  ('Michel Houellebecq'),
  ('Albert Camus');

INSERT INTO categories (nom) VALUES
  ('Poésie'), ('Roman'), ('Informatique');

INSERT INTO livres (titre, annee,auteur_id, categorie_id) VALUES
  ('Presque-songes', 1934, 1,1),
  ('La Carte et le Territoire', 2010, 2,2),
  ('L''Étranger', 1942, 3,2);

INSERT INTO adherents (numero_carte, nom, prenom, email, telephone) VALUES
  ('C0001', 'Rakoto', 'Hery', 'hery@univ.example', '0340000001'),
  ('C0002', 'Rasoa', 'Lalaina', 'lalaina@univ.example', '0340000002');

INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES
  (1, 3, '2026-12-01', '2026-12-15');