# Journal de projet

Une ligne par décision ou par réponse aux questions du cours.

| Date | Besoin | Qui | Décision ou réponse |
|---|---|---|---|
| 07/12/2026 | 0 | les deux | Contexte : bibliotheque universitaire, nom du projet Biblio. Mendrika pilote les besoins 1, 4, 6, 9, 10 et Mandresy les besoins 2, 3, 5, 7, 8 |
| 07/12/2026 | 0 | les deux | Pile : PHP 8 + FlightPHP + SQLite (PDO). Le code va dans `app/` (pas `src/`) parce que Mendrika a deja commencer comme ca avec `app/db.php` |
| 07/12/2026 | 0 | les deux | Branches : `dev` pour integrer, une branche `besoin-0X-...` par fonctionalite, on fusionne dans `dev` avec `--no-ff` pour garder la trace. Commits au format `besoin-0X : ...` |
| 07/12/2026 | 0 | les deux | Emprunts dans le perimetre : c'est le bibliothecaire qui enregistre pret et retour, 14 jours par defaut, 3 prets max par adherent, pas de nouveau pret si un retard. Reservations reportees (voir cadrage) |
| 07/12/2026 | 5 (modele) | Mendrika | Schema SQLite : auteurs, categories, livres, adherents, utilisateurs, emprunts. Suppression logique pour les adherents (colonne `actif`), disponibilite calculee et pas stockee |
| 07/12/2026 | 3 | les deux | Question du cours : un visiteur qui tape une adresse qui existe pas voit notre page 404 (avec le menu, le fil d'ariane et un lien vers l'accueil et le catalogue), pas la page blanche de Flight |
| 07/12/2026 | 3 | Mandresy | Menu calculer cote serveur selon le role (`app/navigation.php`), le role est relu en base a chaque requete. Entree active marquee avec `aria-current="page"` |
| 07/12/2026 | 3 | Mandresy | Fil d'ariane passe a chaque page (`'ariane' => [...]`), 3 niveaux max (Accueil > liste > fiche > confirmation). Plan du site dans `docs/plan-du-site.md` |
| 07/12/2026 | 3 | Mandresy | Les adresses du menu qui sont pas encore codees ont une page "bientot" (`app/routes/provisoire.php`) pour eviter les liens morts, chaque besoin enleve sa ligne |
| 07/12/2026 | 3 | Mandresy | J'ai fait l'accueil et la 404 en version simple pour pouvoir tester le menu (c'etait a Mendrika), elle peut les reprendre si elle veut |
