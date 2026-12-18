# Suivi — TP Webservices REST avec versions

**Binôme** : ETU004081 (arontsoaMendrika) / ETU004342(mandresyally)
**Classe / promotion** : Groupe A P18
**Dépôt Git** : https://github.com/arontsoaMendrika/Biblio

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 20 | tag `v0` + `0f3db3e` |
| 1 | Isoler le modèle | Fait | 25 | `0c6dbba`, complété par `84a2688` |
| 2 | Première route API v1 | Fait | 20 | `e6bd4c6` (adhérents), `84a2688` (prêts) |
| 3 | Codes HTTP et erreurs JSON | Fait | 20 | `513cc9f` |
| 4 | POST, PUT, DELETE | Fait | 35 | `e6bd4c6`, `84a2688`, `810c387` (le PUT) |
| 5 | Validation et format d'erreur v1 | Fait | 20 | `84a2688`, `810c387` |
| 6 | Pourquoi versionner (exercice) | Fait | 15 | section 3 de ce fichier |
| 7 | Version 2 | Fait | 55 | `f7f69f7` |
| 8 | Dépréciation de la v1 | Fait | 15 | `ae46d3d`, corrigé par `dbcdf50` |
| 9 | Documentation | Fait | 30 | `dbcdf50` |
| 10 | Facultatif | À faire | 0 | — |

Le TP s'est fait en deux fois : une premiere seance le 15/12 (parties 0 a 5 et 8, cote v1),
puis une deuxieme le 18/12 (reprise, PUT, v2, documentation). Entre les deux il a fallu
reparer : voir la section 6.

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

Chez nous la ressource ce sont les prets (`emprunts`), pas des commandes.

```
$ curl -i http://localhost:8000/api/v1/emprunts
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/emprunts>; rel="successor-version"
Content-Type: application/json

[{"id":11,"date_emprunt":"2026-12-16","date_retour_prevue":"2026-12-30",
  "date_retour_effective":null,"adherent_id":9,"nom":"Ramanana","prenom":"Faly",
  "numero_carte":"C0009","livre_id":17,"titre":"The Clean Coder","statut":"en_cours"},
 ... 12 autres prets ...]
```

### Partie 3 — 404 JSON

```
$ curl -i http://localhost:8000/api/v1/emprunts/99999
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Pr\u00eat introuvable"}

$ curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Route introuvable"}

$ curl -i http://localhost:8000/api/v9/emprunts
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Route introuvable"}

$ curl -i http://localhost:8000/livres/99999
HTTP/1.1 404 Not Found
Content-Type: text/html; charset=UTF-8        <- hors de /api, c'est toujours la page html
```

### Partie 4 — POST / PUT / DELETE

```
$ curl -i -X POST http://localhost:8000/api/v1/emprunts \
       -H 'Content-Type: application/json' \
       -d '{"carte":"C0012","livre":"4","date_retour_prevue":"2027-01-01"}'
HTTP/1.1 201 Created
Location: /api/v1/emprunts/14
Content-Type: application/json
{"id":14,"adherent_id":12,"livre_id":4,"date_emprunt":"2026-12-18", ...}

$ curl -i -X PUT http://localhost:8000/api/v1/emprunts/14 \
       -H 'Content-Type: application/json' -d '{"date_retour_prevue":"2027-01-05"}'
HTTP/1.1 200 OK
{"id":14, ... "date_retour_prevue":"2027-01-05", ...}

$ curl -i -X PUT http://localhost:8000/api/v1/emprunts/14 \
       -H 'Content-Type: application/json' -d '{"date_retour_prevue":"2099-01-01"}'
HTTP/1.1 400 Bad Request
{"erreur":"date_retour_prevue : Un pret dure 30 jours au maximum, soit le ... au plus tard."}

$ curl -i -X DELETE http://localhost:8000/api/v1/emprunts/14
HTTP/1.1 204 No Content
                                              <- aucun corps, pas meme null

$ curl -i http://localhost:8000/api/v1/emprunts/14
HTTP/1.1 404 Not Found                        <- il est bien parti
```

Verification que le web et l'API partagent vraiment le modele : apres le POST ci dessus, le
pret 14 apparait dans `/emprunts` dans le navigateur, sans rien recharger d'autre.

### Partie 5 — Validation (400)

```
$ curl -i -X POST http://localhost:8000/api/v1/emprunts \
       -H 'Content-Type: application/json' -d '{"carte":"","livre":"x"}'
HTTP/1.1 400 Bad Request
{"erreur":"carte : Le num\u00e9ro de carte est obligatoire."}

$ curl -i -X POST http://localhost:8000/api/v1/emprunts \
       -H 'Content-Type: application/json' \
       -d '{"carte":"C9999","livre":"4","date_retour_prevue":"2027-01-05"}'
HTTP/1.1 400 Bad Request
{"erreur":"carte : Aucun adh\u00e9rent avec la carte C9999."}

$ curl -i -X POST http://localhost:8000/api/v1/emprunts \
       -H 'Content-Type: application/json' -d 'pas du json'
HTTP/1.1 400 Bad Request
{"erreur":"Corps JSON invalide"}
```

C'est la **meme** fonction que le formulaire web : `Validation::emprunt()`. Rien n'a ete
duplique. Seule la mise en forme du message change (l'API renvoie `champ : message`).

### Partie 7 — Liste v2 avec pagination et filtre

```
$ curl -s 'http://localhost:8000/api/v2/emprunts?page=1&limite=2'
{"data":[{"id":11,"adherent":{"id":9,"nom":"Ramanana","prenom":"Faly","carte":"C0009"},
          "livre":{"id":17,"titre":"The Clean Coder"},"statut":"en_cours",
          "date_pret":"2026-12-16","date_retour_prevue":"2026-12-30",
          "date_retour_effective":null},
         { ... 1 autre ... }],
 "meta":{"page":1,"limite":2,"total":13}}

$ curl -s 'http://localhost:8000/api/v2/emprunts?statut=retard' | jq '.meta.total, [.data[].statut] | unique'
3
["retard"]

$ curl -i 'http://localhost:8000/api/v2/emprunts?statut=nimporte'
HTTP/1.1 400 Bad Request
{"erreur":{"code":"PARAMETRE_INVALIDE",
           "message":"Le statut doit etre : en_cours, retard, rendu",
           "champs":{"statut":"Valeur inconnue : nimporte"}}}

$ curl -i -X POST http://localhost:8000/api/v2/emprunts -H 'Content-Type: application/json' -d '{}'
HTTP/1.1 400 Bad Request
{"erreur":{"code":"VALIDATION","message":"Donnees invalides",
           "champs":{"carte":"Le num\u00e9ro de carte est obligatoire.",
                     "livre":"Indiquez l'identifiant ou l'ISBN du livre.",
                     "date_retour_prevue":"La date de retour est obligatoire."}}}
```

La v2 donne **tous** les champs fautifs d'un coup, la v1 n'en donnait qu'un seul.

### Partie 8 — En-têtes de dépréciation sur la v1

```
$ curl -i http://localhost:8000/api/v1/emprunts | head -n 5
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/emprunts>; rel="successor-version"
Content-Type: application/json

$ curl -i http://localhost:8000/api/v1/adherents | grep -i link
Link: </api/v2/adherents>; rel="successor-version"     <- suit la ressource demandee

$ curl -i http://localhost:8000/api/v2/emprunts | grep -ciE '^(Deprecation|Sunset)'
0                                                      <- rien sur la v2, c'est voulu
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | **compatible** | Un client qui lit les champs qu'il connait ne voit meme pas qu'il y en a un de plus. |
| 2 | Renommer `date_cmd` en `date_commande` | **cassant** | L'ancien nom disparait, donc tout client qui le lisait recoit `null` ou plante. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | **cassant** | Le client faisait un calcul sur un nombre et recoit maintenant un objet. |
| 4 | Ajouter le paramètre facultatif `?statut=` | **compatible** | Sans le parametre, la reponse est exactement celle d'avant. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | **cassant** | Le client bouclait sur la reponse, il doit maintenant boucler sur `reponse.data`. |
| 6 | Renvoyer 404 au lieu d'une liste vide | **cassant** | « Aucun resultat » n'est pas une erreur : le client traitait 200 + `[]`, il recoit un 404 qu'il va compter comme une panne. |

Ce qu'on retient de l'exercice : ajouter est presque toujours compatible, **renommer,
regrouper et enlever ne le sont jamais**. Et le point 6 est le plus sournois, parce que le
code marche quand meme : c'est le sens de la reponse qui change, pas sa forme.

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

On a vide la table pour voir, au lieu de deviner :

```
$ curl -i http://localhost:8000/api/v1/emprunts
HTTP/1.1 200 OK
[]
$ curl -s http://localhost:8000/api/v2/emprunts
{"data":[],"meta":{"page":1,"limite":10,"total":0}}
```

Oui, c'est du JSON valide dans les deux cas : `[]` est un tableau vide, pas une absence de
reponse. Et surtout c'est un **200**, pas un 404 : la demande « donne moi la liste des prets »
a parfaitement reussi, la reponse est juste qu'il n'y en a aucun. Un 404 voudrait dire que
l'adresse `/api/v1/emprunts` n'existe pas, ce qui est faux et enverrait le client chercher un
bug chez lui. C'est exactement le changement numero 6 de l'exercice de la partie 6.

La difference avec la page web est interessante : la page, elle, affiche une phrase (« Aucun
pret pour l'instant »), parce qu'un humain devant un tableau vide ne sait pas si c'est vide ou
casse. Un programme, lui, sait lire `[]`.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que ce qui change entre les deux versions, ce n'est pas **ce qu'on lit**, c'est **comment
on le presente**. Les deux versions veulent les memes lignes de la meme base : les memes
jointures vers `adherents` et `livres`, le meme calcul du statut. Ce qui differe, c'est que la
v2 regroupe l'adherent dans un objet et appelle la date autrement.

Concretement, la v1 et la v2 appellent toutes les deux `EmpruntModel::liste()`, et c'est le
presentateur qui diverge : `EmpruntPresenterV1::presenter()` renvoie la ligne telle quelle,
`EmpruntPresenterV2::presenter()` la remet en forme. Il n'y a pas une seule requete SQL ecrite
deux fois.

La preuve que ca tient : on a lance `./tests/v1.sh diff` **apres** avoir ajoute toute la v2, et
la v1 repond octet pour octet comme la reference enregistree avant. Si on avait recopie le SQL,
les deux copies auraient commence a diverger au premier correctif.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

**Un seul fichier : `app/utils/Validation.php`.** C'est deja le cas aujourd'hui : le formulaire
web, l'API v1 et l'API v2 appellent tous les trois la meme `Validation::emprunt()`. On a verifie
en ajoutant la regle de la prolongation (`Validation::prolongation()`) : elle est ecrite une
fois, et le PUT de la v1 comme celui de la v2 s'en servent.

Attention quand meme, parce que ce n'est pas « zero fichier a toucher » : la regle est a un seul
endroit, mais **l'affichage** de l'erreur est a trois endroits, parce que les trois ne la
presentent pas pareil (le web met le message sous le champ, la v1 renvoie `champ : message`, la
v2 renvoie un objet `code / message / champs`). Si on ajoute une regle, le code de validation ne
bouge qu'une fois ; si on change la **forme** du retour de validation, la il faut toucher aux
trois. C'est pour ca qu'on a garde la meme forme de retour (`['erreurs' => [champ => message]]`)
pour `prolongation()` que pour `emprunt()` et `adherent()`.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Deux des six : la **pagination** (`?page=` et `?limite=`) et le **filtre** (`?statut=`). Les deux
sont des parametres facultatifs : un client qui ne les envoie pas recoit exactement la reponse
qu'il recevait avant. On aurait donc pu les mettre dans la v1 sans casser personne.

On ne l'a pas fait pour deux raisons.

La premiere est technique : paginer sans pouvoir dire le total ne sert pas a grand chose. Le
client recoit 10 lignes et n'a aucun moyen de savoir s'il en reste 3 ou 3000. Or dire le total
oblige a mettre la reponse dans une enveloppe (`{ "data": ..., "meta": ... }`), et **ca**, c'est
cassant. La pagination utile et l'enveloppe vont ensemble, donc les deux attendent la v2.

La deuxieme est plus honnete : la v1 est annoncee comme retiree au 30/06/2027. Ajouter une
fonction a une version qu'on est en train d'eteindre, c'est donner une raison de plus de rester
dessus. Le message qu'on veut envoyer, c'est « les nouveautes sont dans la v2 ».

---

## 5. Test de non-régression de la v1

On a enregistre les reponses de la v1 **avant** d'ecrire la v2 (`./tests/v1.sh ref`, dossier
`tests/ref_v1/`), puis on a relance la comparaison apres (`./tests/v1.sh diff`). Les
identifiants crees et les dates changent a chaque passage, donc le script les remplace par `ID`
et `DATE` avant de comparer : sinon le diff serait rouge tous les jours sans qu'on ait touche a
une ligne de code.

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | oui | — |
| Un élément | oui | — |
| Élément inexistant (404) | oui | — |
| Création | oui | — |
| Validation (400) | oui | — |
| Suppression | oui | — |
| Prolongation (PUT, en plus) | oui | — |
| En-tête `Link` de dépréciation | **non** | Il pointait toujours vers `/api/v2/adherents`, meme pour `/api/v1/emprunts` : on envoyait le client au mauvais endroit. Le middleware remplace maintenant juste le numero de version dans l'adresse demandee. La reference a ete reenregistree apres cette correction (commit `dbcdf50`) |

```
$ ./tests/v1.sh diff
OK : la v1 repond exactement comme la reference
```

Une remarque honnete sur cette section : la seule difference qu'on ait trouvee, on ne l'a pas
trouvee avec le diff, on l'a vue en relisant la documentation qu'on etait en train d'ecrire. Le
diff ne l'attrapait pas parce que la reference avait ete enregistree avec l'en-tete deja faux.
Un test ne vaut que ce que vaut la reference qu'on lui donne.

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 1 | **Le projet entier ne demarrait plus.** La methode `supprimer()` avait ete collee **dans** le corps de `rendre()`, juste avant son accolade fermante. `php -l` disait « unexpected token public » et le site complet tombait : 5 tests sur 122. | Sortir la methode au niveau de la classe. La lecon : quand on colle un bout de code a la fin d'un fichier, il faut compter les accolades, et lancer `php -l` avant de committer. Un `php -l` sur les fichiers touches aurait pris 2 secondes. |
| 1 | `creer()` et `rendre()` exigeaient `int $utilisateurId`, mais l'API n'a pas de session. | Passer le parametre en `?int` (changement compatible, personne d'autre n'est affecte) et envoyer `null` depuis l'API. La colonne `historique_statuts_emprunt.utilisateur_id` accepte `NULL` expres. Consequence assumee : sur un changement fait par l'API, on voit la transition mais pas qui l'a faite. |
| 2 | **27 tests sont tombes alors qu'on n'avait touche a aucun des fichiers concernes.** `Class "app\api\DeprecationMiddleware" not found`. | Les classes `app\...` sont trouvees par le chargeur de Flight, qui n'est branche que quand `app/config/config.php` a tourne (`$app->path(...)`). Or les tests chargent `app/bootstrap.php` tout seul (`executer_app()`), donc sans ce chargeur, et le middleware est instancie des le chargement du fichier de routes. On charge maintenant les classes de l'API a la main dans `app/api/routes.php` : ca marche dans les deux cas. |
| 3 | `EmpruntPresenterV2.php` etait un copier-coller du sujet : une methode `public static` toute seule, sans `namespace` ni `class`. Invisible tant que le fichier n'est pas charge, parse error des qu'il l'est. Et il etait dans `app/api/v1/`. | Reecrit en vraie classe et deplace dans `app/api/v2/`. Le sujet donne le **corps** de la methode, pas le fichier entier : c'est a nous de l'emballer. |
| 7 | **Les deux membres ne construisaient pas la meme v2.** Le `tests/v2.sh` de Mendrika teste les adherents avec `?q=`, et l'en-tete `Link` pointait deja vers `/api/v2/adherents` ; le cahier D2 et le presentateur prepare, eux, parlent des prets. | On a fait les deux ressources en v2, comme ca les deux travaux servent et `tests/v2.sh` passe tel quel. **Question restee ouverte** : est ce qu'un correcteur attend une seule ressource ? A demander. La vraie lecon est en amont : on aurait du fixer la ressource **par ecrit** au point P0, pas la deduire chacun de son cote. |
| — | Deux tests du site tombaient sans rapport avec le TP. | Le seed avait des dates ecrites en dur, avec 2026-12-08 comme jour de reference : une semaine plus tard, des prets « en cours » etaient devenus echus tout seuls (7 retards au lieu de 3), donc le tableau de bord n'affichait plus le bon nombre et un adherent avec un retard ne pouvait plus emprunter. Les dates sont maintenant calculees avec `date('now')`, la demo est la meme n'importe quel jour. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 1 a 5 | Claude Code | Les routes de lecture puis d'ecriture de la v1, avec les bons codes HTTP | **adaptee** : on a impose que le controleur ne contienne aucun SQL et appelle `EmpruntModel`, et que la validation reste `Validation::emprunt()` sans rien dupliquer | `curl -i` sur chaque route (codes 200, 201 + `Location`, 204 sans corps, 400, 404), puis `tests/v1.sh` |
| 1 | Claude Code | Pourquoi le projet ne demarre plus | **utilisee telle quelle** (le diagnostic, pas du code) : `supprimer()` etait collee dans le corps de `rendre()` | `php -l` sur le fichier, puis `php tests/run.php` : de 5 tests ok a 122 |
| 2 | Claude Code | Pourquoi 27 tests tombent alors qu'on n'a pas touche a ces fichiers la | **adaptee** : la premiere piste proposee etait de rendre le middleware paresseux ; on a prefere charger les classes de l'api explicitement, plus simple a relire pour nous | `php tests/run.php` avant / apres, et lecture de `app/config/config.php` pour comprendre d'ou vient `$app->path()` |
| 4 | Claude Code | La route PUT de prolongation, avec ses regles | **adaptee** : on a ajoute le cas « le pret est rendu entre le `trouver()` et l'`UPDATE` » — sans ca on renvoyait 200 alors que rien n'avait change | `curl` des 5 cas (valide, trop loin, deja rendu, inexistant, corps pas JSON), puis ajout au `tests/v1.sh` |
| 7 | Claude Code | La v2 : enveloppe, pagination, filtre, erreurs a code | **adaptee** : on a impose la borne haute sur `?limite=` (100) et la liste blanche sur `?statut=` qui **refuse** au lieu d'ignorer | `tests/v2.sh` (14 verifications) et `tests/v1.sh diff` pour s'assurer que la v1 n'avait pas bouge |
| 9 | Claude Code | La documentation de l'API | **adaptee** : on a refuse les exemples de reponse « plausibles » et on les a tous recolles du terminal, sur une base fraiche | Chaque bloc de `docs/API.md` vient d'un vrai `curl -i`, en-tetes compris |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

**Le premier `tous()` du modele.** Pour la liste de la v1 (qui n'est pas paginee), il fallait
une methode qui ramene tous les prets. La proposition etait de reecrire la requete en copiant
le `SELECT` de `liste()` sans le `LIMIT`. Ca marche. C'est quand meme une erreur, et c'est
precisement l'erreur que la partie 1 du TP cherche a eviter : on se retrouvait avec **deux**
copies de la meme requete (memes jointures, meme calcul de statut), qui allaient diverger au
premier correctif. On l'a remplacee par une ligne :

```php
public function tous(string $auj): array {
    return $this->liste(null, $auj, 1, PHP_INT_MAX);
}
```

Comment on l'a vu : pas en lisant le code, qui etait juste, mais en se posant la question de la
partie 7 (« pourquoi n'est-il pas necessaire de dupliquer le SQL ? ») **avant** d'y arriver. Si
on avait garde les deux copies, on aurait repondu a cette question par oui alors que notre
propre code disait non.

**Un deuxieme, plus petit mais plus instructif.** Pour le filtre `?statut=` de la v2, la
premiere version ignorait simplement une valeur inconnue et renvoyait la liste complete. C'est
ce que font beaucoup d'API, et ca ne plante jamais — c'est bien le probleme. Un client qui
ecrit `?statut=retards` (avec un s) croit voir les retards et voit tout, sans le moindre
avertissement. On a impose le 400. La lecon : une erreur silencieuse coute plus cher qu'un
refus franc.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| ETU004081 — Mendrika (`arontsoaMendrika`) | Partie 0 (branche, tag `v0`). Parties 1 a 5 cote **adherents** : `AdherentControllerV1`, `AdherentPresenterV1`, `app/api/Reponse.php`, le 404 JSON sous `/api`. Partie 8 : `DeprecationMiddleware`. `tests/v2.sh` (version adherents) | A relire : la v2 (`f7f69f7`), le PUT de prolongation (`810c387`) et `docs/API.md` (`dbcdf50`) — **pas encore fait a l'heure ou on rend** |
| ETU004342 — Mandresy (`mandresyally`) | Parties 1 a 5 cote **prets** : `EmpruntControllerV1`, les trois methodes ajoutees a `EmpruntModel`, `Validation::prolongation()`, le `PUT`. Partie 6 (exercice, section 3). Partie 7 : toute la v2 (`Erreur`, `Pagination`, les deux presentateurs, les deux controleurs, les 10 routes). Partie 9 : `docs/API.md`. `tests/v1.sh` et la partie prets de `tests/v2.sh` | A relu et teste le code v1 de Mendrika : c'est comme ca qu'on a trouve le fichier qui ne compilait pas, les 27 tests casses par le chargement des classes, le presentateur v2 sans `class`, et l'en-tete `Link` qui envoyait au mauvais endroit |

**A dire tel quel plutot que de l'arrondir :** la relecture croisee demandee par le sujet n'a
ete faite que dans un sens. Mandresy a relu et teste le travail de Mendrika ; l'inverse reste a
faire. C'est aussi pour ca que quatre defauts sont restes dans le depot plusieurs jours sans
que personne ne s'en apercoive : personne ne relancait les tests de l'autre.

---

## 9. Bilan

**Trois notions retenues :**

1. **Une version d'API, c'est une promesse, pas un numero dans l'adresse.** Dire « v1 » n'a
   d'interet que si on garantit que la v1 ne bougera pas. C'est pour ca que la vraie question
   du TP n'est pas « comment ajouter `/v2` » mais « comment prouver que la v1 n'a pas change » —
   d'ou `tests/v1.sh ref` et `tests/v1.sh diff`. Sans cette preuve, deux dossiers `v1/` et `v2/`
   ne sont que deux dossiers.
2. **Compatible = on peut ignorer le changement sans rien casser.** Ajouter un champ, ajouter un
   parametre facultatif : un ancien client ne les voit pas et continue. Renommer, regrouper,
   enlever, ou changer le sens d'une reponse (404 au lieu d'une liste vide) : il n'y a aucun
   moyen de les ignorer. Le test mental qu'on garde : « est ce qu'un client qui n'a pas lu
   l'annonce continue de marcher ? »
3. **Ce qui change entre deux versions, c'est la forme, pas les donnees.** Le SQL, les regles de
   validation, les regles metier sont communs ; seules la mise en forme et les noms different.
   D'ou le presentateur, qui est le seul fichier a connaitre la forme d'une version. On l'a
   verifie dans les faits : la v2 complete n'a demande zero requete SQL en plus.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

**L'authentification des ecritures.** Aujourd'hui n'importe qui, sans compte, peut creer un
pret, en prolonger un, ou supprimer un adherent, alors que sur le site les memes actions
demandent d'etre gestionnaire ou administrateur. Il y a donc une porte a cote de la porte
fermee. Deux heures suffiraient pour une cle `X-API-Key` lue avec `config()`, exigee sur
`POST`, `PUT` et `DELETE`, avec un 401 en JSON sinon, et les tests qui vont avec — c'est la
partie 10 facultative qu'on n'a pas eu le temps de faire.

Juste apres, on journaliserait toutes les ecritures de l'API, pas seulement les suppressions :
pour l'instant un pret cree par l'API n'apparait nulle part dans `journal_actions`, donc un
administrateur ne peut pas savoir qu'il vient de l'API plutot que d'un ecran.


