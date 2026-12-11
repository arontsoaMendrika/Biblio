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
| 5 | Contrôle qualité final | En cours | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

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

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 2 h 30 | Etapes 2 et 3 : les deux alertes du tableau de bord (stock bas avec seuil par ouvrage, prets en retard) avec leur lien vers la liste filtree, puis les preferences sorties dans la table `preferences_utilisateur` et les libelles principaux traduits en anglais (`app/langues/en.php`). | Etape 4 : la perte de connexion (message, saisie gardee, bouton reessayer, pas de doublon) | Le seuil de stock bas a 1 alertait sur 21 ouvrages sur 25 : on l'a passe a 0 et on a mis un seuil par ouvrage pour les livres de cours |
| 11/12/2026 | 3 h | Etape 1 finie : colonne `supprime_le` sur `livres` et `adherents`, ecran `/corbeille` a deux onglets, restauration (gestionnaire) et vidage definitif (admin seul), les deux dans le journal. La suppression d'un livre et celle d'un adherent passent maintenant par la corbeille. 10 tests ajoutes dans `tests/test_12_corbeille.php`. | Etape 2 : les alertes du tableau de bord (seuil de stock bas, prets en retard, liens vers les listes filtrees) | Deux regressions trouvees par les tests et corrigees : le journal pointait vers la fiche d'un adherent parti a la corbeille (lien mort 404), et filtrer `actif = 1` dans `trouverAdherentParCarte` changeait le message « carte desactivee » en « carte inconnue » |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
