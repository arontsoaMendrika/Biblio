# Plan du site

Chaque ecran a sa propre adresse (on peut la copier dans un autre onglet). Les filtres sont dans l'adresse (`?q=...&categorie=...`) donc un rafraichissement garde tout.

Niveaux : Accueil (0) > liste (1) > fiche (2) > confirmation (3). On depasse jamais 3 niveaux.

Les lignes marquees **(Mendrika, a faire)** sont des pages de Mendrika pas encore faites (le 08/12 on a enleve les versions simples que Mandresy avait codees pour avancer). Les adresses restent celles la, les liens du menu et du fil d'Ariane pointent deja dessus.

## Ecrans (GET)

| Ecran | Adresse | Qui peut y aller | Fil d'Ariane |
|---|---|---|---|
| Accueil (Mendrika, a faire) | `/` | tout le monde | - (pour l'instant renvoie vers `/adherents`) |
| Connexion (Mendrika, a faire) | `/connexion` | visiteur | Accueil > Connexion |
| Mot de passe oublie | `/mot-de-passe-oublie` | visiteur | Accueil > Connexion > Mot de passe oublie |
| Nouveau mot de passe | `/reinitialiser/{jeton}` | lien recu par mail | Accueil > Connexion > Nouveau mot de passe |
| Confirmer son email | `/verifier-email/{jeton}` | lien recu par mail | Accueil > Confirmer mon adresse |
| Catalogue (Mendrika, a faire : liste paginee + tri ; recherche et filtres de Mandresy) | `/livres?q=&categorie=&dispo=&page=` | tout le monde | Accueil > Catalogue |
| Fiche d'un livre (Mendrika, a faire : infos + dispo ; historique et actions de Mandresy) | `/livres/{id}` | tout le monde | Accueil > Catalogue > Titre |
| Supprimer un livre (confirmation) | `/livres/{id}/supprimer` | administrateur | Accueil > Catalogue > Titre > Supprimer |
| Mes emprunts | `/mes-emprunts` | utilisateur (etudiant) | Accueil > Mes emprunts |
| Detail d'un pret (Mendrika) | `/emprunts/{id}` | gestionnaire, admin | Emprunts > Pret n° (fil propre a la page) |
| Gestion des prets (Mendrika) | `/emprunts?statut=en_cours\|retard\|rendu&page=` | gestionnaire, admin | - |
| Nouveau pret (Mendrika) | `/emprunts/nouveau?carte=` | gestionnaire, admin | Emprunts > Nouveau pret |
| Liste des adherents (Mendrika) | `/adherents?page=` | gestionnaire, admin | Adherents (fil propre a la page) |
| Nouvel adherent (Mendrika) | `/adherents/nouveau` | gestionnaire, admin | Adherents > Nouvel adherent |
| Fiche adherent (Mendrika) | `/adherents/{id}` | gestionnaire, admin | Adherents > Prenom Nom |
| Modifier un adherent (Mendrika) | `/adherents/{id}/modifier` | gestionnaire, admin | Adherents > Modifier Prenom Nom |
| Supprimer un adherent, confirmation (Mendrika) | `/adherents/{id}/supprimer` | administrateur | Adherents > Prenom Nom > Suppression |
| Tableau de bord | `/tableau-de-bord?periode=` | gestionnaire, admin | Accueil > Tableau de bord |
| Journal des actions | `/journal` | administrateur | Accueil > Journal |
| Parametres | `/parametres` | tout utilisateur connecte | Accueil > Parametres |
| Page 404 (Mendrika) | toute adresse inconnue | tout le monde | - (repond encore avec le code 200, a corriger) |
| (technique) verification du serveur | `/ping` | utilise par l'indicateur de chargement, repond 204 sans contenu | - |

## Actions (POST, jamais de GET qui modifie la base)

| Action | Adresse | Qui |
|---|---|---|
| Se connecter (Mendrika, a faire) | `POST /connexion` | visiteur |
| Se deconnecter (Mendrika, a faire) | `POST /deconnexion` | connecte |
| Demander un lien de reinitialisation | `POST /mot-de-passe-oublie` | visiteur |
| Changer le mot de passe avec le lien | `POST /reinitialiser/{jeton}` | lien mail |
| Confirmer son email (bouton) | `POST /verifier-email/{jeton}` | lien mail |
| Enregistrer un pret (Mendrika) | `POST /emprunts` | gestionnaire, admin |
| Enregistrer un retour (Mendrika, a corriger) | `POST /emprunts/{id}/rendre` (le bouton du detail envoie sur `/retour`) | gestionnaire, admin |
| Supprimer definitivement un livre | `POST /livres/{id}/supprimer` | administrateur |
| Creer un adherent | `POST /adherents` | gestionnaire, admin |
| Modifier un adherent | `POST /adherents/{id}/modifier` | gestionnaire, admin |
| Supprimer un adherent (logique, actif = 0) | `POST /adherents/{id}/supprimer` | administrateur |
| Enregistrer les preferences | `POST /parametres/preferences` | connecte |
| Enregistrer les notifications | `POST /parametres/notifications` | connecte |
| Changer d'email | `POST /parametres/email` | connecte |

## Menu selon le role

| Entree | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Accueil | oui | oui | oui | oui |
| Catalogue | oui | oui | oui | oui |
| Mes emprunts | non | oui | non | non |
| Prets | non | non | oui | oui |
| Adherents | non | non | oui | oui |
| Tableau de bord | non | non | oui | oui |
| Journal | non | non | non | oui |
| Parametres | non | oui | oui | oui |
| Connexion / Deconnexion | Connexion | Deconnexion | Deconnexion | Deconnexion |

Le menu est calculer cote serveur dans `app/navigation.php` a partir du role relu en base, mais attention : cacher un lien protege rien, chaque route verifie aussi le role (voir besoin 2).
