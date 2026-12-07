# Journal de projet

Une ligne par décision ou par réponse aux questions du cours.

| Date | Besoin | Qui | Décision ou réponse |
|---|---|---|---|
| 07/12/2026 | 0 | les deux | Contexte : bibliotheque universitaire, nom du projet Biblio. Mendrika pilote les besoins 1, 4, 6, 9, 10 et Mandresy les besoins 2, 3, 5, 7, 8 |
| 07/12/2026 | 0 | les deux | Pile : PHP 8 + FlightPHP + SQLite (PDO). Le code va dans `app/` (pas `src/`) parce que Mendrika a deja commencer comme ca avec `app/db.php` |
| 07/12/2026 | 0 | les deux | Branches : `dev` pour integrer, une branche `besoin-0X-...` par fonctionalite, on fusionne dans `dev` avec `--no-ff` pour garder la trace. Commits au format `besoin-0X : ...` |
| 07/12/2026 | 0 | les deux | Emprunts dans le perimetre : c'est le bibliothecaire qui enregistre pret et retour, 14 jours par defaut, 3 prets max par adherent, pas de nouveau pret si un retard. Reservations reportees (voir cadrage) |
| 07/12/2026 | 5 (modele) | Mendrika | Schema SQLite : auteurs, categories, livres, adherents, utilisateurs, emprunts. Suppression logique pour les adherents (colonne `actif`), disponibilite calculee et pas stockee |
