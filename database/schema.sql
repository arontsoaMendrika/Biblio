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
  categorie_id INTEGER NOT NULL REFERENCES categories(id),
  -- besoin 8 (Mandresy) : date d'ajout, pour que le nombre d'ouvrages suive la periode du tableau de bord
  ajoute_le TEXT NOT NULL DEFAULT (date('now')),
  -- niveau 3 partie 2 : suppression logique. NULL = le livre est au catalogue,
  -- une date = il est dans la corbeille (plus visible, mais restaurable).
  supprime_le TEXT,
  -- niveau 3 partie 2 : seuil d'alerte de stock bas PROPRE A CE LIVRE, en nombre
  -- d'exemplaires encore disponibles. NULL = on prend le seuil general
  -- (SEUIL_STOCK_BAS_DEFAUT dans app/stats.php). On le met plus haut pour un livre
  -- tres demande (un livre de cours a 5 exemplaires doit alerter avant le dernier).
  seuil_alerte INTEGER CHECK (seuil_alerte IS NULL OR seuil_alerte >= 0)
);
CREATE INDEX idx_livres_titre ON livres (titre COLLATE NOCASE);
CREATE INDEX idx_livres_categorie ON livres (categorie_id);
-- la corbeille et le catalogue filtrent tous les deux sur cette colonne
CREATE INDEX idx_livres_supprime ON livres (supprime_le);

CREATE TABLE adherents (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  numero_carte TEXT NOT NULL UNIQUE,
  nom TEXT NOT NULL,
  prenom TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  telephone TEXT,
  date_inscription TEXT NOT NULL DEFAULT (date('now')),
  actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
  -- niveau 3 partie 2 : meme regle que les livres. actif = 0 et supprime_le rempli
  -- vont toujours ensemble (les listes de Mendrika filtrent deja sur actif).
  supprime_le TEXT
);
CREATE INDEX idx_adherents_supprime ON adherents (supprime_le);

CREATE TABLE utilisateurs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE,
  mot_de_passe TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'utilisateur'
    CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
  adherent_id INTEGER REFERENCES adherents(id),
  -- besoin 1 (Mandresy) : le compte doit confirmer son adresse
  email_verifie INTEGER NOT NULL DEFAULT 0 CHECK (email_verifie IN (0, 1)),
  -- nouvelle adresse pas encore confirmee (l'ancienne reste active en attendant)
  email_en_attente TEXT
);

-- besoin 9 + niveau 3 partie 2 : les preferences sont dans leur propre table.
-- Avant elles etaient en colonnes sur `utilisateurs` ; on les a sorties parce que
-- `utilisateurs` doit garder ce qui sert a se connecter et aux droits (email, hash,
-- role), pas les reglages d'affichage. Une ligne par compte au maximum :
-- utilisateur_id est la cle primaire. Un compte sans ligne marche quand meme, il prend
-- les valeurs par defaut (voir utilisateur_courant() dans app/auth.php) : comme ca la
-- page d'inscription n'a rien a creer.
CREATE TABLE preferences_utilisateur (
  utilisateur_id INTEGER PRIMARY KEY REFERENCES utilisateurs(id) ON DELETE CASCADE,
  langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
  par_page INTEGER NOT NULL DEFAULT 20 CHECK (par_page IN (10, 20, 50)),
  notif_rappel INTEGER NOT NULL DEFAULT 1 CHECK (notif_rappel IN (0, 1)),
  notif_retard INTEGER NOT NULL DEFAULT 1 CHECK (notif_retard IN (0, 1)),
  modifie_le TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE emprunts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  adherent_id INTEGER NOT NULL REFERENCES adherents(id),
  livre_id INTEGER NOT NULL REFERENCES livres(id),
  date_emprunt TEXT NOT NULL DEFAULT (date('now')),
  date_retour_prevue TEXT NOT NULL,
  date_retour_effective TEXT
);
-- index pour que le calcul de disponibilite et les listes restent rapides avec beaucoup de lignes
-- (noms de Mendrika ; l'index adherent couvre aussi date_retour_effective pour les prets en cours)
CREATE INDEX idx_emprunts_adherent ON emprunts (adherent_id, date_retour_effective);
CREATE INDEX idx_emprunts_livre_retour ON emprunts (livre_id, date_retour_effective);
CREATE INDEX idx_emprunts_dates ON emprunts (date_retour_effective, date_retour_prevue);
CREATE INDEX idx_emprunts_date_emprunt ON emprunts (date_emprunt);

-- Historique immuable des transitions d'etat des prets (niveau 3, partie 1).
CREATE TABLE historique_statuts_emprunt (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  emprunt_id INTEGER NOT NULL REFERENCES emprunts(id) ON DELETE CASCADE,
  ancien_statut TEXT CHECK (ancien_statut IS NULL OR ancien_statut IN ('en_cours', 'retard', 'rendu')),
  nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('en_cours', 'retard', 'rendu')),
  utilisateur_id INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
  change_le TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX idx_historique_emprunt_date ON historique_statuts_emprunt (emprunt_id, change_le, id);

-- besoin 1 (Mandresy) : limite de tentatives de connexion
-- une ligne par echec, on compte les echecs des 15 dernieres minutes
CREATE TABLE tentatives_connexion (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL,
  ip TEXT NOT NULL,
  tente_le TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_tentatives_email ON tentatives_connexion (email, tente_le);
CREATE INDEX idx_tentatives_ip ON tentatives_connexion (ip, tente_le);

-- besoin 1 (Mandresy) : jetons envoyes par mail (mot de passe oublie, verification d'email)
-- on stocke seulement le hash sha256 du jeton, jamais le jeton lui meme
CREATE TABLE jetons (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  utilisateur_id INTEGER NOT NULL REFERENCES utilisateurs(id) ON DELETE CASCADE,
  type TEXT NOT NULL CHECK (type IN ('reinitialisation', 'verification_email')),
  hash_jeton TEXT NOT NULL UNIQUE,
  nouvel_email TEXT,
  cree_le TEXT NOT NULL DEFAULT (datetime('now')),
  expire_le TEXT NOT NULL,
  utilise_le TEXT
);

-- niveau 3 partie 2, etape 4 : un envoi de formulaire = une cle unique.
-- Quand le reseau coupe, l'utilisateur ne sait pas si sa demande est arrivee. Il reessaie,
-- et le meme formulaire part deux fois. On garde la cle de chaque envoi deja traite avec
-- l'adresse ou on l'avait renvoye : au 2e passage on ne refait rien, on renvoie au meme
-- endroit. On ne garde pas ca en session : la session peut expirer ou changer d'onglet.
CREATE TABLE envois_formulaire (
  cle TEXT PRIMARY KEY,
  utilisateur_id INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
  action TEXT NOT NULL,
  redirection TEXT NOT NULL,
  fait_le TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX idx_envois_date ON envois_formulaire (fait_le);

-- besoin 7 (Mandresy) : journal des actions sensibles (suppression, desactivation...)
-- on recopie l'email et le libelle : la ligne reste lisible meme si l'element est supprimer
CREATE TABLE journal_actions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  utilisateur_id INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
  utilisateur_email TEXT NOT NULL,
  action TEXT NOT NULL,
  cible_type TEXT NOT NULL,
  cible_id INTEGER NOT NULL,
  libelle TEXT NOT NULL,
  details TEXT,
  fait_le TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX idx_journal_date ON journal_actions (fait_le);
