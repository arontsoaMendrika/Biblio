# Cadrage du projet

## Sujet de l'application

L'application facilite la gestion d'une bibliothèque universitaire : consultation du catalogue, gestion des ouvrages par les bibliothécaires et suivi des prêts. Le périmètre exact des emprunts et retours est à valider ensemble.

Ce qu'on a valider ensemble pour les emprunts : c'est le bibliothecaire (gestionnaire ou admin) qui enregistre un pret et un retour au guichet. L'etudiant ne fait pas le pret lui meme, il voit seulement ses propres prets dans "Mes emprunts". Duree d'un pret : 14 jours par defaut, 30 jours max. Un adherent peut avoir 3 prets en cours au maximum et il ne peut plus emprunter tant qu'il a un pret en retard.

## Utilisateurs et rôles

| Rôle | Qui est-ce ? | Ce qu'il peut faire |
|---|---|---|
| Visiteur | quelqu'un qui n'est pas connecte | consulter le catalogue et la fiche d'un livre, se connecter |
| Utilisateur | un etudiant (lie a une carte d'adherent) | tout ce que fait le visiteur + voir ses propres emprunts, gerer ses parametres |
| Gestionnaire | un bibliothecaire | + enregistrer les prets et retours, voir les adherents, tableau de bord |
| Admin | le responsable de la biblioteque | + suppression definitive des livres, desactiver un adherent, journal des actions, gestion des comptes |

On a garder 3 roles en base (`utilisateur`, `gestionnaire`, `administrateur`), pas plus, le visiteur c'est juste "pas de session".

## Données principales

| Objet | Champs principaux | Lié à |
|---|---|---|
| Livre (ouvrage) | titre, annee, isbn, nombre d'exemplaires, date d'ajout | auteur, categorie, emprunts |
| Auteur / Categorie | nom | livres |
| Adherent | numero de carte, nom, prenom, email, telephone, actif | emprunts, utilisateur |
| Utilisateur (compte) | email, mot de passe hache, role, email verifie, preferences | adherent (facultatif) |
| Emprunt | date d'emprunt, date de retour prevue, date de retour effective | adherent, livre |

La disponibilite d'un livre n'est pas stocker : c'est exemplaires moins les emprunts pas encore rendus.

## Les trois chiffres du tableau de bord

1. Prets en cours (dans les temps) a la date choisie
2. Prets en retard a la date choisie
3. Ouvrages au catalogue (avec le nombre d'ouvrages indisponibles a cote)

## Hors périmètre

- Les reservations en ligne (on les a mise dans le tableau des droits au debut mais on les fera seulement si il reste du temps)
- Les amendes / penalites de retard
- Le vrai envoi d'email par SMTP : en local les mails sont ecrits dans `storage/mails.log`
- Les exemplaires suivis un par un (code barre par exemplaire), on garde juste un nombre
- Une API JSON separee, tout est en pages HTML rendues par le serveur
