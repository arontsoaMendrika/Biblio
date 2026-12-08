PRAGMA foreign_keys = ON;

CREATE TABLE auteurs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL
);

CREATE TABLE categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL UNIQUE
);

CREATE TABLE livres (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  titre TEXT NOT NULL,
  annee INTEGER,
  isbn TEXT UNIQUE,
  exemplaires INTEGER NOT NULL DEFAULT 1 CHECK (exemplaires >= 0),
  auteur_id INTEGER NOT NULL REFERENCES auteurs(id),
  categorie_id INTEGER NOT NULL REFERENCES categories(id)
);

CREATE TABLE adherents (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  numero_carte TEXT NOT NULL UNIQUE,
  nom TEXT NOT NULL,
  prenom TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  telephone TEXT,
  date_inscription TEXT NOT NULL DEFAULT (date('now')),
  actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

CREATE TABLE utilisateurs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE,
  mot_de_passe TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'utilisateur'
    CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
  adherent_id INTEGER REFERENCES adherents(id)
);

CREATE TABLE emprunts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  adherent_id INTEGER NOT NULL REFERENCES adherents(id),
  livre_id INTEGER NOT NULL REFERENCES livres(id),
  date_emprunt TEXT NOT NULL DEFAULT (date('now')),
  date_retour_prevue TEXT NOT NULL,
  date_retour_effective TEXT
);

CREATE INDEX idx_emprunts_adherent ON emprunts(adherent_id);
CREATE INDEX idx_emprunts_livre_retour ON emprunts(livre_id, date_retour_effective);