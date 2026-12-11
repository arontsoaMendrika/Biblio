# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | arontsoaMendrika |
| ETU 1 (numéro étudiant du membre 1) | ETU004081 |
| Membre 2 (user git) | mandresyally |
| ETU 2 (numéro étudiant du membre 2) | ETU004342 |
| Contexte choisi (gargote, papeterie, autre) | bibliotheque universitaire |
| Nom du projet | Biblio |
| Adresse du dépôt Git | https://github.com/arontsoaMendrika/Biblio |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** il reste trois trous qu'on connait et qu'on assume pour l'instant. (1) La limite du nombre de demandes de reinitialisation par adresse n'est pas faite : la limite de tentatives existe seulement sur la connexion (5 echecs par email+ip en 15 min, table `tentatives_connexion`). (2) L'ecran `/journal` est bien reserve a l'administrateur et pagine, mais il n'a pas encore les filtres par action, par utilisateur et par date. (3) Les echecs de connexion sont comptes dans `tentatives_connexion` mais pas recopies dans `journal_actions`, donc l'admin ne les voit pas dans le journal. On s'en occupe a l'etape 5 (controle qualite) si il reste du temps, sinon ca part dans la liste des fonctions non terminees du `README`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 11/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 11/12/2026 |
| 4 | Gestion de la perte de connexion | Terminé | 11/12/2026 |
| 5 | Contrôle qualité final | Terminé | 11/12/2026 |
| 6 | Jalon final du niveau 3 et démonstration | Terminé | 11/12/2026 |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11/12/2026 | ETU 2 |
| Restauration d'un élément | [x] | 11/12/2026 | ETU 2 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | ETU 2 |
| Restauration et suppression définitive écrites dans le journal | [x] | 11/12/2026 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | les deux |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

**Regle : la suppression logique ne descend jamais sur les lignes liees, donc la restauration n'a rien a remonter.**

Chez nous l'equivalent du client c'est l'adherent et l'equivalent de la commande c'est le pret
(table `emprunts`). Quand on met un adherent a la corbeille, on touche uniquement sa ligne
(`actif = 0` et `supprime_le` rempli) : ses prets restent dans la table, avec leur historique de
statuts. Pareil pour un livre. Du coup restaurer = remettre `supprime_le` a NULL, et tout ce qui
etait accroche est deja la, rien a reparer.

On a hesite avec la cascade (supprimer l'adherent -> ses prets passent aussi a la corbeille, et la
restauration les remonte). On l'a pas prise pour trois raisons :

1. Un pret est une trace comptable de la bibliotheque. Si on le cache parce que l'adherent est
   supprimer, les chiffres du tableau de bord et l'historique du livre changent tout seuls, et on
   ne comprend plus pourquoi « Prets sur la periode » a baisser d'un coup.
2. Avec la cascade il faut retenir quelles lignes ont ete cachees PAR la cascade et lesquelles
   l'etaient deja avant, sinon la restauration remonte des prets qu'un gestionnaire avait caches
   exprès. Ca demande une colonne de plus (ou une table) juste pour ca.
3. Le cote vue est plus simple a expliquer : la corbeille ne contient que ce qu'on a vraiment
   supprime, pas des lignes entrainees par autre chose.

Pour que ca tienne, deux garde-fous :

- on refuse de mettre a la corbeille un adherent qui a encore des prets en cours (il doit d'abord
  rendre ses livres), et un livre qui a des prets en cours ;
- la suppression definitive (admin) est refusee des qu'il y a au moins un pret dans l'historique,
  en cours ou rendu : la ligne liee resterait orpheline et on perdrait l'historique de l'autre
  cote. C'est verifie une 2e fois dans la transaction, au cas ou un pret arrive entre l'ecran de
  confirmation et le clic.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

**Reponse : non, on ne vide pas automatiquement. On signale les vieux elements et c'est l'administrateur qui tranche.**

Les trois raisons :

1. **Dans une bibliotheque le delai utile est long.** Un livre mis a la corbeille revient souvent
   apres l'inventaire (il etait pas perdu, il etait mal range), et un adherent revient a la
   rentree suivante. Un delai de 30 jours effacerait pile les cas qu'on veut rattraper.
2. **Une purge automatique devrait refaire les memes controles**, et donc sauter presque tous les
   elements (des qu'il y a un pret dans l'historique on refuse). On aurait un travail de fond qui
   tourne et qui ne supprime quasiment rien : beaucoup de code pour un resultat invisible, et
   surtout impossible a expliquer a l'utilisateur (« pourquoi celui la est parti et pas l'autre ? »).
3. **On n'a rien pour lancer un travail regulier.** Le projet tourne avec le serveur de php en
   local, il y a pas de cron garanti sur la machine de la salle. Notre `scripts/rappels.php` est
   deja lance a la main. Une purge dite « automatique » partirait en fait le jour ou quelqu'un
   pense a lancer le script : c'est pire qu'une action manuelle, parce qu'on croit que c'est
   automatique.

Ce qu'on a fait a la place : la corbeille est triee du plus recent au plus ancien, elle affiche la
date et qui a supprime, et au dela de 90 jours (`JOURS_CORBEILLE_ANCIEN` dans `app/corbeille.php`)
la ligne porte un « ! la depuis N jours ». L'administrateur voit donc tout de suite ce qui traine,
et c'est lui qui vide, avec une confirmation nominative et une ligne de journal. Si un jour on a
un vrai cron, le passage a une purge auto est petit : il reste qu'a appeler `purger_element()`
sur les lignes anciennes qui n'ont aucun pret lie.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | ETU 2 |
| Alerte de commandes en retard | [x] | 11/12/2026 | ETU 2 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | les deux |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | ETU 2 |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | ETU 2 |

**Définitions retenues :**

- **Seuil de stock bas (valeur fixe ou propre à chaque produit) : les deux.** Ce qu'on compare,
  c'est le nombre d'exemplaires *encore disponibles* (`exemplaires - prets en cours`), pas le
  nombre d'exemplaires possedes : c'est ca qui dit si on peut encore preter l'ouvrage
  aujourd'hui. Le seuil general est **0** (`SEUIL_STOCK_BAS_DEFAUT` dans `app/stats.php`), donc
  « plus un seul exemplaire a preter ». Chaque ouvrage peut avoir son propre seuil dans la
  colonne `livres.seuil_alerte` ; s'il est `NULL` on prend le seuil general.
  On a commence a 1 pour le seuil general et c'etait inutilisable : 21 ouvrages sur 25 etaient
  en alerte, parce que la plupart de nos ouvrages n'ont qu'un seul exemplaire, et un ouvrage
  disponible se retrouvait signale. A 0, il reste 7 ouvrages en alerte sur le jeu de demo et ce
  sont les bons. Les ouvrages de cours (`Clean Code`, `Modern Operating Systems`,
  `Le Petit Prince`) ont `seuil_alerte = 1` dans le seed : ils sont tres demandes, on veut etre
  prevenu avant le dernier exemplaire, et la page ecrit « (propre a cet ouvrage) » quand c'est
  ce seuil qui s'applique.
  **Pas termine :** le seuil se change seulement en SQL, parce que le formulaire d'ajout et de
  modification d'un livre n'est pas encore fait (c'est un point du niveau 2 encore ouvert). Il est
  dans la liste des fonctions non terminees du `README`.
- **Critère d'une commande en retard : un pret pas encore rendu (`date_retour_effective IS NULL`)
  dont la date de retour prevue est deja passee (`date_retour_prevue < date du jour`).** C'est mot
  pour mot la definition du statut `retard` de la liste des prets (`EmpruntModel::STATUT_SQL`).
  C'etait voulu : si les deux definitions ne sont pas identiques, l'alerte annonce un nombre et le
  lien ouvre une liste qui en montre un autre, et on ne sait plus lequel croire. Un test verifie
  justement que les deux nombres sont egaux (`tests/test_13_alertes.php`).

**Requête SQL de l'alerte de stock bas (à coller) :**

`app/stats.php`, fonction `alertes_stock_bas()`. Une seule requete : elle sort les lignes a
afficher ET le total (`COUNT(*) OVER ()`, calcule avant le `LIMIT`), donc il n'y a aucun comptage
ni aucun filtrage en php.

```sql
SELECT l.id, l.titre, l.exemplaires,
       l.exemplaires - COALESCE(p.en_cours, 0) AS disponibles,
       COALESCE(l.seuil_alerte, :seuil) AS seuil,
       l.seuil_alerte IS NOT NULL AS seuil_du_livre,
       p.prochain_retour,
       COUNT(*) OVER () AS total
FROM livres l
LEFT JOIN (SELECT livre_id, COUNT(*) AS en_cours, MIN(date_retour_prevue) AS prochain_retour
           FROM emprunts
           WHERE date_retour_effective IS NULL
           GROUP BY livre_id) p ON p.livre_id = l.id
WHERE l.supprime_le IS NULL
  AND l.exemplaires - COALESCE(p.en_cours, 0) <= COALESCE(l.seuil_alerte, :seuil)
ORDER BY disponibles ASC, l.titre COLLATE NOCASE
LIMIT :limite
```

Trois details qu'on a du corriger en route :

- `LEFT JOIN` et pas `JOIN` : avec un `JOIN`, un ouvrage qui n'a **aucun** pret en cours ne sort
  pas du tout de la requete, et c'est exactement le cas de `Terre des hommes` (0 exemplaire, jamais
  prete) qu'on voulait voir en alerte.
- `WHERE l.supprime_le IS NULL` : un ouvrage mis a la corbeille a l'etape 1 n'est plus au catalogue,
  ca serait bizarre de demander de racheter un livre qu'on vient de supprimer.
- la meme condition est reutilisee telle quelle par le filtre `/livres?alerte=stock_bas`
  (`conditions_catalogue()` dans `app/livres.php`), pour que le nombre de l'alerte et le nombre de
  la liste filtree ne puissent pas se separer.

Le lien de chaque alerte :

| Alerte | Lien | Ecran ouvert |
|---|---|---|
| Prets en retard | `/emprunts?statut=retard` | liste des prets, onglet « En retard » |
| Stock bas | `/livres?alerte=stock_bas` | catalogue filtre, avec un bandeau qui dit pourquoi |

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 11/12/2026 | ETU 2 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 11/12/2026 | ETU 2 |
| Activation et désactivation des notifications | [x] | 08/12/2026 | ETU 2 |
| Préférences enregistrées côté serveur | [x] | 11/12/2026 | ETU 2 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 11/12/2026 | les deux |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

**Un fichier par langue dans `app/langues/`, qui renvoie un tableau `texte francais => traduction`.
`app/langue.php` ne garde que le mecanisme (`LANGUES`, `langue_courante()`, `t()`), plus aucun texte.**

Au depart le tableau des traductions etait une constante `TRADUCTIONS` dans `app/langue.php`. Ca
marchait pour 20 libelles, mais le fichier melangeait le mecanisme et le contenu, et il grossissait
a chaque ecran. On a sorti les textes : maintenant ajouter une langue = ajouter un fichier
`app/langues/xx.php` + une ligne dans `LANGUES`, sans toucher au code, et une correction de
traduction ne touche que le fichier de la langue concernee (plus lisible dans un diff git, et deux
personnes peuvent traduire sans se gener).

Deux choix a l'interieur de ca :

- **Le francais n'a pas de fichier.** C'est la langue de reference, celle qui est ecrite
  directement dans les vues (`<h1><?= e(t('Corbeille')) ?></h1>`). On evite d'avoir le meme texte
  a deux endroits, qui finit toujours par se desynchroniser.
- **La cle est le texte francais, pas un code** comme `menu.trash`. Avec un code, un libelle
  oublie s'affiche « menu.trash » a l'ecran ; avec le texte francais en cle, `t()` retombe sur le
  francais et la page reste lisible meme a moitie traduite. C'est teste
  (`un texte pas traduit retombe sur le francais`). L'inconvenient, qu'on assume : si on corrige
  une faute dans le texte francais d'une vue, il faut corriger la cle dans `en.php`, sinon la
  traduction ne sort plus. Sur un projet plus gros on passerait aux codes avec un outil qui
  verifie les cles manquantes.

**Ce qui est traduit :** le menu, l'entete, le fil d'Ariane, le pied de page, et les libelles
principaux (titres de page, boutons, entetes de tableaux, labels de formulaires) du catalogue, du
tableau de bord, de la corbeille, du journal et des parametres. **Ce qui ne l'est pas :** le texte
de detail des pages, les messages flash et les textes d'aide. C'est ecrit sur la page Parametres
pour ne pas faire croire que tout le site est bilingue.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 11/12/2026 | ETU 2 |
| Saisie du formulaire conservée après l'échec | [x] | 11/12/2026 | ETU 2 |
| Bouton pour réessayer | [x] | 11/12/2026 | ETU 2 |
| Détection de l'état en ligne ou hors ligne | [x] | 11/12/2026 | ETU 2 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11/12/2026 | ETU 2 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

On a teste de trois facons, parce qu'aucune ne couvre tout.

**1. A la main, outils du navigateur > Reseau > Hors ligne.** On ouvre `/emprunts/nouveau`, on
remplit la carte, le livre et la date, on passe en « Hors ligne », on clique sur Enregistrer.
Resultat : la page ne bouge pas, les trois champs sont toujours remplis, le bandeau du haut dit
qu'on est hors ligne, et un bandeau avec le bouton **Reessayer** apparait. On remet le reseau, on
clique sur Reessayer, le pret est enregistre et on arrive sur sa fiche avec le message de succes.

**2. Le meme scenario, mais scriptable : `tests/navigateur/hors-ligne.mjs`.** Les tests de
`tests/run.php` parlent au serveur en curl, il n'y a pas de navigateur donc pas de js : ils ne
peuvent pas tester cette partie. Le script pilote Chrome par le protocole DevTools (rien a
installer, `WebSocket` et `fetch` sont dans node) et coupe le reseau avec
`Network.emulateNetworkConditions {offline: true}`, c'est-a-dire exactement le bouton « Hors
ligne » des outils du navigateur. Les 11 verifications passent :

```
OK     le formulaire porte une cle d envoi
OK     bandeau hors ligne affiche des que la connexion tombe
OK     la page n a pas bouge
OK     la saisie est toujours a l ecran : ["C0011","23","2026-12-21"]
OK     message clair : "Vous etes hors ligne : l'envoi n'est pas parti. Ce que vous avez tape est garde, reessayez"
OK     bouton Reessayer affiche
OK     le focus est sur le bouton Reessayer
OK     bandeau hors ligne enleve au retour de la connexion
OK     le nouvel essai enregistre le pret : /emprunts/14
OK     message de succes affiche
```

Et en base apres le test : **un seul** pret pour la carte C0011, et une seule ligne dans
`envois_formulaire`.

**Ce test nous a trouve un vrai bug.** Au debut, apres un envoi reussi, le js faisait
`window.location.href = reponse.url`. Ca marchait... sauf que le message « Pret enregistre » ne
s'affichait jamais. La raison : `fetch` suit la redirection tout seul, donc c'est **lui** qui
avait deja lu la page d'arrivee, et un message flash s'efface des qu'il est lu
(`flash_lire()` fait un `unset`). En rechargeant l'adresse on redemandait la meme page, mais le
message n'existait plus. Corrige : on affiche la page que `fetch` a ramenee, et on remet juste
l'adresse a jour avec `history.replaceState` pour qu'un rafraichissement reparte sur un GET et
pas sur le POST.

**3. Le cas « la demande est arrivee mais la reponse est perdue ».** Celui la n'est pas simulable
avec le bouton « Hors ligne » : quand on coupe avant, la demande ne part pas, et c'est le cas
facile. Or c'est justement l'autre cas qui cree les doublons. On le teste cote serveur
(`tests/test_14_hors_ligne.php`) en envoyant deux fois le meme formulaire, avec la meme cle
`_envoi` et un jeton CSRF deja consomme par le premier envoi : le deuxieme envoi repond 303 vers
la **meme** fiche, il n'y a toujours qu'un seul pret, et la page affiche « C'etait deja
enregistre ».

**Limite connue :** la protection du doublon est posee sur les deux actions qui creent vraiment
une ligne (`POST /emprunts` et `POST /adherents`). Les autres POST du site sont deja sans effet
la deuxieme fois (rendre un livre deja rendu repond « deja rendu », restaurer un element qui
n'est plus a la corbeille repond 404, enregistrer deux fois les memes preferences ecrit deux fois
la meme valeur), donc on ne leur a pas ajoute de cle.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

- Quand la connexion coupe, l'utilisateur ne voit pas la reponse : il ne peut pas savoir si sa
  demande est arrivee au serveur ou pas, donc il reessaie — et si elle etait arrivee, le serveur
  enregistre une deuxieme ligne.
- On l'evite en mettant une cle tiree au hasard dans le formulaire (champ cache `_envoi`) : le
  serveur garde la cle de chaque envoi deja traite dans la table `envois_formulaire`, avec
  l'adresse ou il avait renvoye l'utilisateur.
- Si la meme cle revient, c'est forcement un nouvel essai du meme envoi : le serveur ne refait
  rien et renvoie au meme endroit, donc reessayer est sans risque, meme a l'aveugle.

**Pourquoi pas le jeton CSRF, puisqu'il est deja a usage unique ?** Parce qu'il ne repond pas a la
meme question. Le CSRF empeche un formulaire envoye depuis un autre site ; il est verifie **apres**
notre controle anti doublon, et exprès : `csrf_valide()` efface le jeton quand il est utilise, donc
si on le verifiait d'abord, un nouvel essai legitime finirait en 403 « formulaire expire » au lieu
de montrer le resultat du premier envoi. Le resultat serait le meme (pas de doublon) mais
l'utilisateur ne saurait pas si son pret a ete enregistre, ce qui est exactement le probleme qu'on
voulait resoudre.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Comment chaque case a été vérifiée (pas juste cochée) :**

1. **Secrets.** Recherche sur les fichiers *suivis par git* uniquement
   (`git ls-files | xargs grep -iE "(password|secret|api_key|token|smtp)[[:space:]]*=..."`) :
   rien. `app/config/config.php`, `.env` et `*.sqlite` sont dans `.gitignore` et ne sont pas
   suivis — verifie avec `git ls-files`. Ce qui est dans le depot : `.env.example` et
   `app/config/config_sample.php`, qui n'ont que des valeurs vides ou des exemples commentes.
   **Un point a assumer :** le mot de passe des comptes de demonstration (`Biblio2026!`) est
   ecrit dans le `README` et dans `database/seed.sql`. Ce n'est pas un secret oublie, c'est
   voulu : ce sont des comptes de demonstration d'une base locale recreee par
   `php database/init.php`, et le correcteur en a besoin. En base il est stocke hache (bcrypt,
   cout 12), jamais en clair.
2. **Droits sur chaque route.** On a d'abord liste les 38 routes du projet avec leur role
   minimum, puis on en a fait un test : `tests/test_15_droits_routes.php`. Il joue chaque route
   avec les quatre profils (visiteur, utilisateur, gestionnaire, administrateur) et verifie
   qu'un visiteur est **renvoye vers `/connexion` (303)** alors qu'un compte connecte au role
   trop bas recoit un **403** — ce n'est pas la meme chose, et les deux comptent. Le dernier
   test du fichier relit les routes dans le code et echoue si une route a ete ajoutee sans etre
   dans la liste : comme ca la case ne peut pas se perimer au prochain ajout. Il nous a
   justement signale 4 routes oubliees de notre liste (les deux a jeton de la partie 1).
   Le test verifie aussi qu'un bouton cache n'est pas une protection : le gestionnaire ne voit
   pas « Vider » dans la corbeille, et s'il tape l'adresse a la main il recoit 403 quand meme.
3. **Base recreee de zero.** `php database/init.php` sur un fichier neuf, puis
   `PRAGMA integrity_check` (→ `ok`) et `PRAGMA foreign_key_check` (→ rien), 13 tables. Relance
   une deuxieme fois par dessus : aucune erreur. Puis `database/gros_jeu.php` par dessus
   (1000 livres, 400 adherents, 3524 prets) : aucune erreur de cle etrangere.
4. **Telephone et ordinateur.** Relecture a deux devant l'ecran, **plus** un script qui mesure
   ce qui se mesure : `tests/navigateur/ecrans.mjs` ouvre les 12 ecrans principaux en 390 x 844
   (telephone) et en 1280 x 900 (ordinateur) et verifie qu'aucune page ne deborde en largeur et
   qu'aucun element ne sort de l'ecran. 24 ecrans sur 24 passent. Le script nous a d'abord
   donne 6 faux positifs sur les pages a tableau : nos tableaux defilent horizontalement expres
   sur telephone (`table { display: block; overflow-x: auto }`), donc il faut ignorer ce qui est
   dans une zone qui defile — corrige dans le script. Il nous a aussi fait voir que notre
   premiere version restait connectee avec le role d'un essai precedent, et affichait donc
   « Acces refuse » sur `/journal` en croyant tester la page.
5. **Fonctions non terminees.** Tableau dans le `README`, section « Fonctions non terminees » :
   10 lignes avec, pour chacune, l'etat (a faire / partiel / choix assume) et ce qui manque
   exactement.
6. **Tests automatises.** 112 tests passent, 0 echec (on est parti de 76 ok et 2 echecs au
   debut de la partie 2). Les 8 « en attente » sont des tests qui demandent des pages de
   Mendrika pas encore ecrites : ils affichent leur raison et ne sont ni ok ni en echec.
   Nouveaux fichiers de cette partie : `test_12_corbeille.php` (10),
   `test_13_alertes.php` (5), `test_14_hors_ligne.php` (8), `test_15_droits_routes.php` (6),
   plus 5 tests ajoutes a `test_09_parametres.php`, et les deux scripts de
   `tests/navigateur/`.

**Faiblesses connues du projet, expliquées honnêtement :**

1. **Le tableau de bord est a moitie vide.** Les trois requetes d'agregation
   (`indicateurs()`, `evolution()`, `prets_par_categorie()`) n'existent pas, donc les tuiles de
   chiffres et les deux graphiques ne s'affichent pas. La page previent au lieu de mentir, et
   les alertes et les raccourcis marchent, mais c'est la fonction la plus visiblement
   incomplete du projet.
2. **Il manque le formulaire d'ajout et de modification d'un livre.** On gere les prets, la
   corbeille, les alertes... d'ouvrages qu'on ne peut ajouter qu'en SQL. C'est aussi pour ca
   que le seuil d'alerte par ouvrage n'a pas d'ecran.
3. **La page 404 repond 200.** Elle s'affiche correctement, mais le code HTTP est faux. Pour un
   humain ca ne change rien, pour un robot ou un test automatique si. On sait exactement
   pourquoi (`BaseController::introuvable()` affiche la page sans arreter la reponse) et on ne
   l'a pas corrige parce que c'est du code de l'autre membre et qu'on voulait eviter un
   conflit juste avant de rendre.
4. **Le projet est a deux mains et ca se voit.** Deux feuilles de style (`app.css` et
   `style.css`), deux facons de rendre une page (`rendre()` et
   `BaseController::afficher()`), deux noms de champ pour le meme jeton CSRF (`csrf` et
   `_csrf`), et des commentaires qui disent « partie de Mendrika » / « partie de Mandresy ».
   Ca marche, les tests le verifient, mais ce n'est pas propre : une vraie fusion des deux
   socles aurait demande une seance a deux qu'on n'a pas prise.
5. **Il reste une route morte.** `POST /emprunts/@id/rendre` appelle une methode `rendre()` qui
   n'existe pas (la bonne s'appelle `retour()`). Aucun bouton n'y mene, mais elle est encore
   la : si quelqu'un tombe dessus il a une erreur PHP, pas une page propre.
6. **La limite de tentatives ne couvre que la connexion.** On peut demander autant de liens de
   reinitialisation qu'on veut pour une adresse. Ca n'ouvre pas le compte (le jeton part sur
   l'adresse du titulaire) mais ca permet de l'inonder de mails.
7. **Les notifications partent dans un fichier.** `storage/mails.log` au lieu d'un vrai envoi
   SMTP, et `scripts/rappels.php` se lance a la main. En l'etat, personne ne recoit rien.
8. **Les tests navigateur ne tournent pas tout seuls.** Il faut lancer le serveur et Chrome a
   la main avant (c'est explique dans `tests/navigateur/LISEZ-MOI.md`). Ils ne sont pas dans
   `php tests/run.php`, donc il est facile d'oublier de les relancer apres une modification.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Precisions sur ces quatre cases :**

- **Historique.** Une branche par fonctionnalite, fusionnee dans `dev` avec `--no-ff`, donc on
  voit ou commence et ou finit chaque etape : `feature/corbeille-restauration`,
  `feature/alertes-tableau-de-bord`, `feature/preferences-utilisateur`,
  `feature/hors-ligne-reessai`, `feature/qualite-finale`, `feature/jalon-niveau3`. Un commit par
  reponse du suivi d'avancement, avec le code et la reponse ensemble (pas un gros commit « doc »
  a la fin).
  **Ce qui reste a decider, et qu'on n'a pas voulu trancher tout seuls :** il y a trois paires de
  fichiers presque identiques dans le depot (`test-adherents (1).sh` et `docs/test-adherents.sh`,
  `Avancement_binome_niveau3_partie1 (1).md` et `docs/Avancement_binome_niveau3_partie1.md`,
  `Flightphp-Avancement-20260712.md` et `docs/Flightphp-Avancement-20261208.md`). Les contenus
  sont differents, donc ce n'est pas un simple doublon a supprimer : il faut choisir la version a
  rendre. A faire a deux avant de rendre.
- **`README`.** Installation, lancement, comptes de demonstration, configuration, tests,
  arborescence, documentation : a jour, avec en plus la nouvelle section « Fonctions non
  terminees » et le renvoi vers `tests/navigateur/LISEZ-MOI.md`.
- **`schema.sql` et `seed.sql`.** A jour : trois nouvelles tables de cette partie
  (`preferences_utilisateur`, `envois_formulaire`) et trois nouvelles colonnes
  (`livres.supprime_le`, `livres.seuil_alerte`, `adherents.supprime_le`), chacune commentee dans
  le schema avec la raison. Le seed remplit la corbeille et les seuils d'alerte pour que la demo
  ne soit pas vide. Verifie en recreant la base de zero (etape 5, point 3).
- **Note de recherche.** `docs/choix-techniques.md` : les choix du niveau 1-2 y etaient deja, on a
  ajoute la section « Choix du niveau 3, partie 2 » (11 lignes : suppression logique, cascade,
  purge, seuil, calcul des alertes, preferences, traductions, etat du reseau, envoi qui resiste a
  la coupure, anti doublon) et une section **Sources** avec 23 liens, surtout de la documentation
  officielle (manuel PHP, sqlite.org, MDN, RFC 9110, WCAG 2.1, protocole DevTools, docs
  FlightPHP). Trois de ces sources ont vraiment change ce qu'on a ecrit : MDN qui previent que
  `navigator.onLine` ne dit pas si un serveur repond (d'ou la route `/ping`), MDN sur `fetch` qui
  suit les redirections tout seul (d'ou le bug du message flash qui disparaissait), et le critere
  WCAG 1.4.1 « Use of Color » (d'ou le pictogramme **et** le texte sur les alertes).

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription *(voir la reserve ci-dessous)*
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Comment on l'a verifie :** on a fait du scenario un test, `tests/test_16_demo_niveau3.php`.
Les autres fichiers de tests testent chaque fonction isolement, avec une base remise a zero a
chaque fichier ; ici les 8 etapes se jouent **a la suite, sur la meme base**, parce que c'est
comme ca le jour de la demo et que c'est la qu'on decouvre qu'une etape casse la suivante. Un
dixieme test, a la fin, verifie que le parcours complet n'a laisse aucun pret orphelin, aucune
transition orpheline, aucun adherent dont `actif` et `supprime_le` se contredisent, et que
`PRAGMA integrity_check` repond toujours `ok`. Les 10 passent :

```
ok     demo 1/8 : demander la reinitialisation d'un mot de passe et suivre le lien recu
ok     demo 2/8 : verifier une adresse email
ok     demo 3/8 : changer le statut d'un pret et consulter son historique
ok     demo 4/8 : supprimer un element, le retrouver dans la corbeille, puis le restaurer
ok     demo 5/8 : montrer une alerte de stock bas et suivre son lien vers la liste filtree
ok     demo 6/8 : changer la langue et verifier qu'elle est gardee apres reconnexion
ok     demo 7/8 : consulter le journal en administrateur et y retrouver les actions precedentes
ok     demo 8/8 : perte de connexion pendant un envoi (partie serveur : aucun doublon)
ok     le parcours complet n'a laisse la base dans aucun etat bizarre
```

**Deux reserves, qu'on dira a l'oral :**

1. **Etape 2, « a l'inscription ».** Il n'y a pas de page d'inscription dans le projet : les
   comptes viennent de `database/seed.sql`. On montre donc la verification sur le compte
   `fanja@univ.example`, qui a `email_verifie = 0` dans le seed : a la connexion, avec le bon mot
   de passe, un nouveau lien de verification part, on l'ouvre et l'adresse passe a verifiee. Le
   mecanisme est bien la, c'est le point de depart qui n'est pas une inscription.
2. **Etape 8.** La partie serveur (aucun doublon quand on reessaie) est dans ce fichier de tests.
   La coupure de reseau elle meme demande un navigateur : `tests/navigateur/hors-ligne.mjs`,
   11 verifications, toutes vertes (detail a l'etape 4). Le jour de la demo on le fera a la main,
   avec les outils du navigateur en mode « Hors ligne ».

**Adresse du dernier commit :** <https://github.com/arontsoaMendrika/Biblio/commits/main>
(liste des commits de `main`, le dernier est en haut). Le commit exact qui termine cette partie 2
est `12d2dc1788a9452192c0c7f6f8445ce9c8035ae3` :
<https://github.com/arontsoaMendrika/Biblio/commit/12d2dc1788a9452192c0c7f6f8445ce9c8035ae3>

C'est la fusion de `dev` dans `main` qui apporte les six etapes. Le seul commit apres lui est
celui qui ecrit cette ligne : un commit ne peut pas contenir sa propre empreinte.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude Code | Corbeille et restauration par petites etapes : colonne `supprime_le`, ecran `/corbeille`, restauration, vidage definitif reserve a l'admin | `php tests/run.php` a chaque etape ; 10 tests ecrits dans `tests/test_12_corbeille.php` ; essais a la main sur la corbeille (restaurer, vider, vidage refuse) | On a change la regle de refus : la version proposee refusait de supprimer un livre qui avait deja ete prete une fois (regle de la suppression definitive). Avec une corbeille ca n'a plus de sens : on ne refuse plus que les prets **en cours**. Les tests de `test_07` ont ete reecrits pour la nouvelle regle |
| 1 | Claude Code | Expliquer les deux facons de gerer les donnees liees (cascade ou pas) pour choisir | On a redige la regle et les garde-fous nous memes, puis verifie dans le code que la restauration ne touche vraiment qu'une colonne | Choix du binome : **pas de cascade**. Les raisons ecrites a l'etape 1 sont les notres (chiffres du tableau de bord qui bougeraient tout seuls, colonne en plus a gerer) |
| 2 | Claude Code | Alertes stock bas et retards, calculees cote base, avec un lien vers la liste filtree | Les nombres de l'alerte compares a la main avec ceux des listes, puis un test qui les compare automatiquement (`test_13_alertes.php`) | Le seuil general propose etait 1 : on alertait sur 21 ouvrages sur 25. On l'a passe a 0 et ajoute un seuil par ouvrage (`livres.seuil_alerte`). La decision vient de nous, le constat vient du chiffre affiche |
| 3 | Claude Code | Sortir les preferences de la table `utilisateurs` dans leur propre table | `php tests/run.php parametres` ; 3 tests ajoutes (une seule ligne par compte, compte sans ligne, la preference suit le compte et pas le navigateur) ; base recreee de zero | On a ajoute le `LEFT JOIN` + `COALESCE` pour qu'un compte **sans** ligne de preferences marche quand meme : la premiere version creait une ligne a l'inscription, ce qui obligeait a toucher la page d'inscription (qui n'existe pas encore) |
| 3 | Claude Code | Organiser les textes traduits | Verifie qu'un texte non traduit retombe bien sur le francais (test ecrit pour ca) | Choix du binome : cle = le texte francais et pas un code `menu.trash`, pour qu'un oubli affiche du francais lisible et pas un code |
| 4 | Claude Code | Perte de connexion : message, saisie gardee, bouton reessayer, et surtout pas de doublon | Test navigateur ecrit pour l'occasion (`tests/navigateur/hors-ligne.mjs`) qui coupe vraiment le reseau, + 8 tests serveur (`test_14_hors_ligne.php`) | C'est le test navigateur qui a trouve un vrai bug (le message flash qui disparaissait, voir plus bas). On a aussi impose que le controle anti doublon passe **avant** le CSRF, apres avoir compris que le jeton de Mendrika est a usage unique |
| 5 | Claude Code | Verifier les droits sur chaque route | Le test tourne et echoue si une route manque dans la liste | On a demande que ce soit un **test** et pas une case a cocher, parce qu'une case se perime au prochain ajout de route. Le test nous a signale 4 routes oubliees de notre liste |
| 5 | Claude Code | Verifier la mise en page sur telephone | 24 ecrans mesures en 390 x 844 et 1280 x 900 | Le script donnait 6 faux positifs : il comptait comme debordement les tableaux qui defilent horizontalement expres sur telephone. Corrige en ignorant ce qui est dans une zone `overflow-x: auto` |
| 6 | Claude Code | Jouer le scenario de demonstration en entier | Les 10 tests de `test_16_demo_niveau3.php` passent | On a demande que les 8 etapes se jouent **a la suite sur la meme base** et pas chacune sur une base neuve, pour reproduire les conditions de la demo |
| 6 | Claude Code | Completer la note de recherche avec des sources | Les liens sont de la documentation officielle (php.net, sqlite.org, MDN, RFC, W3C) ; **a relire une derniere fois avant de rendre** | On a garde surtout de la documentation officielle plutot que des reponses de forum, et on n'a cite que les pages qui ont vraiment servi |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

**Le cas le plus net : le seuil de stock bas a 1.** A l'etape 2, le code propose comparait les
exemplaires disponibles a un seuil general de **1**, ce qui parait logique (« il reste moins d'un
exemplaire »). Le code etait juste, la requete marchait, les tests passaient. Sauf qu'en ouvrant la
page on lisait « Alerte : 21 ouvrage(s) en stock bas » sur un catalogue de 25 ouvrages, et dans la
liste il y avait des ouvrages **disponibles**. La raison : presque tous nos ouvrages n'ont qu'un
seul exemplaire, donc `1 - 0 = 1 <= 1` est vrai pour un livre tranquillement pose sur l'etagere.
L'erreur n'etait pas dans le code, elle etait dans la regle : le seuil avait ete choisi sans
regarder a quoi ressemblent nos donnees. **Comment on l'a repere :** en regardant le chiffre
affiche, pas le code. Un test qui verifie « le nombre de l'alerte = le nombre de la liste » passait
tres bien avec 21, parce que les deux etaient faux de la meme facon. On a corrige en passant le
seuil general a 0 et en ajoutant un seuil par ouvrage pour les livres de cours.

**Un deuxieme cas, plus discret.** Toujours a l'etape 2, la premiere version de la requete faisait
un `JOIN` avec les prets en cours au lieu d'un `LEFT JOIN`. Resultat : `Terre des hommes`
(0 exemplaire, jamais prete) n'apparaissait **pas** dans l'alerte, alors que c'est exactement le cas
le plus grave. Un `JOIN` ne garde que les livres qui ont au moins un pret en cours. Repere en
cherchant a la main, dans la liste affichee, un ouvrage dont on savait qu'il devait y etre.

**La lecon qu'on en tire :** l'IA se trompe rarement sur la syntaxe et souvent sur la **regle
metier**, parce qu'elle ne connait pas nos donnees. Le seul controle qui marche, c'est d'ouvrir la
page et de verifier un chiffre qu'on sait calculer de tete.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

**Un POST n'est pas idempotent, et c'est a nous de rattraper ca.**

Au depart, pour l'etape 4, on croyait avoir deja regle le probleme : le jeton CSRF est a usage
unique, donc si l'utilisateur envoie deux fois le meme formulaire, le deuxieme est refuse, donc pas
de doublon. Techniquement c'est vrai. Mais ca ne resout pas le probleme de l'utilisateur.

Voila ce qu'on a compris. Quand le reseau coupe pendant un envoi, il y a **deux situations
differentes** que l'utilisateur ne peut pas distinguer :

1. la demande n'est jamais arrivee au serveur → rien n'est enregistre, il faut reessayer ;
2. la demande est arrivee, le serveur a tout fait, c'est **la reponse** qui s'est perdue en route →
   tout est enregistre, il ne faut surtout pas reessayer.

Dans les deux cas il voit la meme chose : rien. Il n'a aucun moyen de savoir. Donc il reessaie, et
dans le cas 2 il cree un doublon.

Un GET, on peut le refaire autant de fois qu'on veut : il ne change rien. C'est ce qu'on appelle
etre **idempotent**. Un POST, non : chaque POST ajoute une ligne. Et ca, aucune protection
generale du serveur ne peut le deviner — le serveur ne sait pas si deux POST identiques sont
« la meme demande envoyee deux fois » ou « deux vraies demandes qui se ressemblent » (deux prets
du meme livre au meme adherent le meme jour, ca peut exister). **C'est l'application qui doit
le dire.**

Notre facon de le dire : la page met dans le formulaire une cle tiree au hasard. Cette cle, c'est
le nom de **cet envoi la**. Le serveur garde les cles qu'il a deja traitees avec l'adresse ou il
avait renvoye l'utilisateur. Si la meme cle revient, il n'y a pas a reflechir : c'est le meme envoi,
on ne refait rien, on renvoie au meme endroit. Du coup reessayer devient sans danger, meme a
l'aveugle — et c'est ca qu'on voulait : pouvoir dire a l'utilisateur « reessayez » sans mentir.

Et c'est aussi pour ca qu'on verifie la cle **avant** le CSRF : avec le CSRF d'abord, un nouvel
essai legitime finirait en « formulaire expire ». Pas de doublon, d'accord, mais l'utilisateur
repart sans savoir si son pret est enregistre. Le doublon est evite, le probleme reste.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 2 h | Etape 6 : le scenario de demonstration joue en entier dans un test (`tests/test_16_demo_niveau3.php`, les 8 etapes a la suite sur la meme base), note de recherche completee (choix de la partie 2 + 23 sources), `docs/journal.md` et `docs/plan-du-site.md` mis a jour, et le test du retour d'un pret qui etait « en attente » transforme en vrai test. | Rien pour la partie 2. Pour Mendrika : les trois requetes d'agregation du tableau de bord, l'ajout/modif d'un ouvrage, la page 404 qui doit repondre 404 | Il reste trois paires de fichiers presque identiques a la racine et dans `docs/` (suivis d'avancement, scripts de test) : les contenus sont differents, donc il faut choisir a deux la version a rendre |
| 11/12/2026 | 2 h 15 | Etape 5 : les droits sur les 38 routes transformes en test (`test_15_droits_routes.php`), les 12 ecrans mesures sur telephone et sur ordinateur (`tests/navigateur/ecrans.mjs`), recherche de secrets dans les fichiers suivis par git, base recreee de zero avec `integrity_check`, et la section « Fonctions non terminees » du `README`. | Etape 6 : le jalon et la demonstration | Le script des ecrans donnait 6 faux positifs : il comptait comme debordement les tableaux qui defilent horizontalement expres sur telephone. Et sa premiere version testait `/journal` en etant restee connectee avec le role d'un essai precedent (donc « Acces refuse » au lieu de la page) |
| 11/12/2026 | 2 h 45 | Etape 4 : perte de connexion. Bandeau d'etat du reseau (`navigator.onLine` + route `/ping`), les formulaires marques partent en `fetch` donc la saisie reste si ca echoue, message + bouton Reessayer, et la cle `_envoi` + table `envois_formulaire` pour qu'un nouvel essai ne cree pas de doublon. 8 tests serveur + un test qui coupe vraiment le reseau dans Chrome. | Etape 5 : controle qualite final | `npm install puppeteer-core` ne passait pas (pas de reseau) : on a ecrit le client du protocole DevTools a la main en node, sans dependance. Et le test navigateur a trouve un vrai bug : le message « Pret enregistre » disparaissait, parce que `fetch` suit les redirections lui meme et avait deja consomme le message flash |
| 11/12/2026 | 2 h 30 | Etapes 2 et 3 : les deux alertes du tableau de bord (stock bas avec seuil par ouvrage, prets en retard) avec leur lien vers la liste filtree, puis les preferences sorties dans la table `preferences_utilisateur` et les libelles principaux traduits en anglais (`app/langues/en.php`). | Etape 4 : la perte de connexion (message, saisie gardee, bouton reessayer, pas de doublon) | Le seuil de stock bas a 1 alertait sur 21 ouvrages sur 25 : on l'a passe a 0 et on a mis un seuil par ouvrage pour les livres de cours |
| 11/12/2026 | 3 h | Etape 1 finie : colonne `supprime_le` sur `livres` et `adherents`, ecran `/corbeille` a deux onglets, restauration (gestionnaire) et vidage definitif (admin seul), les deux dans le journal. La suppression d'un livre et celle d'un adherent passent maintenant par la corbeille. 10 tests ajoutes dans `tests/test_12_corbeille.php`. | Etape 2 : les alertes du tableau de bord (seuil de stock bas, prets en retard, liens vers les listes filtrees) | Deux regressions trouvees par les tests et corrigees : le journal pointait vers la fiche d'un adherent parti a la corbeille (lien mort 404), et filtrer `actif = 1` dans `trouverAdherentParCarte` changeait le message « carte desactivee » en « carte inconnue » |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU004081, `arontsoaMendrika`) | Le socle du projet, utilise par tout le reste : le squelette Flight (`app/config/bootstrap.php`, `services.php`, `routes.php`), la session, les entetes de securite (CSP avec nonce), le composant des messages, la page 404, et le code en controllers / models des adherents et des prets (`AdherentController`, `EmpruntController`, `EmpruntModel`, `Validation`). Pour cette partie 2, c'est sur son code que la corbeille des adherents, l'anti doublon des deux formulaires et le retour d'un pret ont ete branches. **Reste de son cote :** les trois requetes d'agregation du tableau de bord, l'ajout et la modification d'un ouvrage, le code 404 de sa page introuvable |
| Membre 2 (ETU004342, `mandresyally`) | Les six etapes de cette partie 2 : corbeille et restauration (`app/corbeille.php`, `app/routes/corbeille.php`, les vues, `supprime_le` sur les deux tables), alertes du tableau de bord (`alertes_stock_bas()`, `alertes_retards()`, `livres.seuil_alerte`, le bandeau et les liens vers les listes filtrees), preferences dans leur propre table (`preferences_utilisateur`) et traductions (`app/langues/`), perte de connexion (`/ping`, `app/envois.php`, le JavaScript de `public/js/app.js`, la table `envois_formulaire`). Plus les droits (`app/autorisation.php`), le journal des actions, et tous les tests : les 16 fichiers de `tests/` et les deux scripts de `tests/navigateur/` |

**Comment on s'est partage le travail, concretement :** le projet est parti de deux facons de
coder differentes (controllers / models d'un cote, fonctions par sujet de l'autre). Plutot que de
tout reecrire a une semaine du rendu, on a garde le demarrage de Mendrika comme point d'entree,
qui charge le code de Mandresy. Pour cette partie 2, la regle qu'on s'est donnee : **on ne reecrit
pas le code de l'autre, on s'y branche.** Par exemple la suppression d'un adherent reste dans
`AdherentController::supprimer()`, on y a juste remplace la mise a `actif = 0` par un appel a
`mettre_a_la_corbeille()`. Ca a bien marche, sauf une fois : en ajoutant `AND actif = 1` dans
`trouverAdherentParCarte()` de Mendrika, on a change son message « carte desactivee » en « carte
inconnue ». Les tests l'ont vu, on a annule la modification. C'est exactement le genre d'erreur
que la regle devait eviter.

---

## Bilan final du projet

**Points réussis :**

- **Les tests.** On est passe de 76 tests avec 2 echecs au debut de cette partie a **122 tests,
  0 echec**, plus deux scripts qui pilotent un vrai navigateur. Et surtout on a appris a s'en
  servir autrement que comme une case a cocher : trois fois dans cette partie, un test a trouve un
  bug qu'on n'aurait pas vu (le lien mort du journal, le message « carte desactivee » casse par
  une de nos modifications, le message flash qui disparaissait apres un envoi en `fetch`).
- **La corbeille.** C'est la fonction dont on est le plus content, parce que le plus dur n'etait
  pas le code mais la regle : qu'est ce qui est cache, qu'est ce qui reste, et qu'est ce qu'on fait
  des donnees liees. On a ecrit la regle avant le code, et du coup la restauration tient en une
  mise a `NULL`.
- **Les alertes qui ne peuvent pas mentir.** Le nombre affiche dans l'alerte et le nombre de la
  liste qu'elle ouvre viennent de la **meme** condition SQL. On ne peut pas changer l'un sans
  l'autre, donc ils ne peuvent pas se contredire. C'est le genre de chose qu'on aurait fait en deux
  requetes differentes au niveau 1.
- **Le site marche sans JavaScript.** Tout ce qu'on a ajoute (recherche en direct, validation,
  indicateur de chargement, reprise apres coupure) est en plus, jamais a la place.

**Difficultés principales du projet :**

- **Fusionner deux facons de coder.** C'est de loin ce qui a pris le plus de temps, et ce qui en
  prend encore. On avait commence chacun de son cote (controllers / models d'un cote, fonctions par
  sujet de l'autre) et on s'est retrouve avec deux feuilles de style, deux facons de rendre une page
  et deux noms pour le meme jeton CSRF. Ca marche, mais on a appris la lecon a l'envers : il aurait
  fallu se mettre d'accord sur la structure **avant** d'ecrire du code, pas apres.
- **Savoir si une chose est vraiment faite.** Au debut on cochait une case des que la page
  s'affichait. On a decouvert plusieurs fois que le code etait juste mais la **regle** fausse : le
  seuil de stock bas a 1 qui alertait sur 21 ouvrages sur 25, le `JOIN` au lieu du `LEFT JOIN` qui
  cachait le cas le plus grave. Le code ne proteste pas quand la regle est mauvaise.
- **Tester ce qui a besoin d'un navigateur.** Nos tests parlent au serveur en curl, donc sans
  JavaScript : impossible de tester une coupure de reseau ou une mise en page sur telephone. Il a
  fallu apprendre a piloter Chrome par son protocole, sans pouvoir installer de librairie.
- **Les deux membres n'avancent pas a la meme vitesse.** Plusieurs pages attendaient le code de
  l'autre. On s'en est sorti avec des tests marques « en attente » qui disent **pourquoi** ils
  attendent, au lieu de les commenter ou de les faire passer pour reussis. Il en reste 7.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**

- **Une route, c'est un contrat, et le role est dedans.** Une page n'est pas protegee parce que le
  bouton est cache : elle est protegee parce que la route verifie le role, en relisant le role
  **en base** et pas dans la session. On l'a transforme en test pour les 38 routes. On a aussi
  compris la difference entre les deux reponses : un visiteur est **renvoye vers la connexion**
  (303), un compte connecte dont le role est trop bas recoit un **403**. Le renvoyer a la connexion
  ne servirait a rien, il est deja connecte.
- **Un GET ne doit jamais changer la base, et un POST n'est pas rejouable.** Un GET, on peut le
  refaire autant de fois qu'on veut (c'est idempotent) ; chaque POST, lui, ajoute une ligne. Donc
  apres un POST on repond 303 pour qu'un rafraichissement ne renvoie pas le formulaire, et si on
  veut qu'un nouvel essai soit sans danger (reseau coupe), c'est **a l'application** de le dire,
  avec une cle d'envoi. Le serveur ne peut pas le deviner tout seul.
- **Les donnees qui arrivent du navigateur ne sont pas des donnees, ce sont des propositions.** Un
  champ `<select>` ne limite rien : on peut envoyer ce qu'on veut a la place. On valide donc en
  liste blanche cote serveur, et on separe ce qui est modifiable (les preferences) de ce qui ne
  l'est pas (le role) — c'est aussi pour ca que les preferences sont parties dans leur propre
  table.
- **Faire travailler la base plutot que PHP.** Compter, filtrer, paginer, meme le total d'une page
  (`COUNT(*) OVER ()`, calcule avant le `LIMIT`) : tout se fait en SQL. Le `LEFT JOIN` contre le
  `JOIN` nous a appris la difference dans les faits, pas en theorie : avec un `JOIN`, un livre qui
  n'a jamais ete prete disparait de la liste, et c'etait justement le cas le plus grave.
- **Une transaction, c'est pour le temps qui passe entre deux clics.** Le vidage definitif refait
  le controle **dans** la transaction, parce qu'entre l'affichage de la page et le clic, quelqu'un a
  pu creer un pret.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :**

Au niveau 1, on demandait du code et on regardait si la page s'affichait. Si elle s'affichait,
c'etait bon. On ne savait pas quoi verifier d'autre.

Au niveau 2, on a commence a demander des explications en plus du code, parce qu'on s'etait fait
avoir en presentant une fonction qu'on ne savait pas defendre a l'oral.

Au niveau 3, trois choses ont change, et c'est surtout la troisieme qui compte :

1. **On decide la regle nous memes, et on demande le code apres.** Les choix de cette partie (pas
   de cascade, pas de purge automatique, cle = le texte francais, anti doublon avant le CSRF) sont
   nos choix, avec nos raisons. L'IA aide a les ecrire et a les coder, elle ne les prend pas.
2. **On demande un test, pas une verification.** Une reponse qui dit « c'est verifie » ne vaut
   rien : ca vaut le jour ou on le lit. Un test, ca revaut quelque chose au prochain `php
   tests/run.php` — c'est pour ca que les droits sur les 38 routes sont devenus un test qui echoue
   si une route manque, et pas une case cochee.
3. **On a compris ou l'IA se trompe.** Presque jamais sur la syntaxe, souvent sur la **regle
   metier**, parce qu'elle ne connait pas nos donnees. Le seuil a 1 etait du code juste avec une
   regle fausse, et tous les tests passaient. Le seul controle qui attrape ca, c'est d'ouvrir la
   page et de regarder un chiffre qu'on sait calculer de tete. On a pris l'habitude de faire ca
   **avant** de cocher.

**Points à reprendre avec l'enseignant :**

1. **Les deux socles qui cohabitent.** Deux facons de rendre une page, deux feuilles de style, deux
   noms pour le meme jeton CSRF. Est ce qu'on fusionne maintenant, en sachant que ca veut dire
   retoucher du code teste qui marche, ou est ce qu'on assume ca comme une dette ecrite dans le
   `README` ? C'est notre vraie question.
2. **La page 404 qui repond 200.** On sait pourquoi et comment la corriger (`Flight::halt()`), mais
   c'est dans le code de l'autre membre et on n'a pas voulu y toucher juste avant le rendu. Est ce
   qu'on avait raison de ne pas y toucher ?
3. **La purge automatique de la corbeille.** On ne l'a pas faite, expres, avec nos raisons (pas de
   cron garanti, et une purge automatique qui refait les memes controles ne supprimerait presque
   rien). On aimerait savoir si ce raisonnement tient, ou si c'est une facon elegante de ne pas
   faire le travail.
4. **Les 7 tests « en attente ».** Ils ne sont ni reussis ni en echec, et ils affichent pourquoi ils
   attendent. Est ce que c'est la bonne facon de montrer qu'un travail de binome est en cours, ou
   est ce qu'il vaudrait mieux les compter comme des echecs tant que les pages ne sont pas la ?
5. **Les tests navigateur.** Ils ne tournent pas avec `php tests/run.php` (il faut lancer Chrome et
   le serveur a la main). Comment on fait, normalement, pour que ce genre de test ne soit pas
   oublie ?
