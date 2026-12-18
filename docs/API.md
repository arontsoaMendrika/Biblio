# API Biblio — versions v1 et v2

API JSON de la bibliotheque. Deux versions tournent en meme temps : la **v1**, qui est
**depreciee** (son retrait est annonce, voir le calendrier plus bas), et la **v2**, qui est
celle a utiliser pour tout nouveau code.

Les deux versions lisent la **meme base** avec **les memes requetes SQL** : ce qui change
d'une version a l'autre, c'est seulement la forme de la reponse. Un pret cree par la v1 est
visible par la v2 et par les ecrans du site, et inversement.

- Adresse de base en local : `http://localhost:8000`
- Toutes les reponses sont en `application/json`, sauf les `204` qui n'ont pas de corps
- Les corps de requete (POST, PUT) sont du JSON, avec `Content-Type: application/json`
- Pas d'authentification pour l'instant : voir « Ce qui n'est pas fait » a la fin

## Comment lancer l'API en local

```bash
composer install
cp app/config/config_sample.php app/config/config.php
php database/init.php
php -S localhost:8000 -t public public/index.php
```

Puis, dans un autre terminal :

```bash
./tests/v1.sh        # 11 verifications sur la v1
./tests/v2.sh        # 14 verifications sur la v2
```

---

## Les routes

`A` = adherents, `P` = prets. Les codes listes sont ceux que la route peut vraiment renvoyer.

### Version 1 (depreciee)

| Verbe | Adresse | Ce que ca fait | Codes |
|---|---|---|---|
| GET | `/api/v1/adherents` | La liste des adherents actifs, en entier (pas de pagination en v1) | 200 |
| GET | `/api/v1/adherents/{id}` | Un adherent | 200, 404 |
| POST | `/api/v1/adherents` | Cree un adherent. Le numero de carte est attribue par le serveur | 201 + `Location`, 400 |
| PUT | `/api/v1/adherents/{id}` | Modifie nom, prenom, email, telephone | 200, 400, 404 |
| DELETE | `/api/v1/adherents/{id}` | Met l'adherent a la corbeille (son historique de prets reste) | 204, 404, 409 |
| GET | `/api/v1/emprunts` | La liste des prets, en entier | 200 |
| GET | `/api/v1/emprunts/{id}` | Un pret | 200, 404 |
| POST | `/api/v1/emprunts` | Enregistre un pret. Corps : `carte`, `livre`, `date_retour_prevue` | 201 + `Location`, 400 |
| PUT | `/api/v1/emprunts/{id}` | **Prolonge** un pret : seule `date_retour_prevue` change | 200, 400, 404 |
| DELETE | `/api/v1/emprunts/{id}` | Annule un pret saisi par erreur (ecrit dans le journal) | 204, 404 |

Toutes les reponses de la v1 portent les en-tetes `Deprecation`, `Sunset` et `Link`.

### Version 2

Memes verbes et memes adresses, avec `v2` a la place de `v1`, plus :

| Parametre | Sur | Valeurs | Defaut |
|---|---|---|---|
| `page` | les deux listes | un entier ≥ 1 | 1 |
| `limite` | les deux listes | 1 a 100 (au dela, ramene a 100) | 10 |
| `q` | `/api/v2/adherents` | cherche dans nom, prenom, carte et email | aucun filtre |
| `statut` | `/api/v2/emprunts` | `en_cours`, `retard`, `rendu`. Autre valeur : **400** | aucun filtre |

### Codes utilises, et quand

| Code | Quand |
|---|---|
| 200 | Lecture reussie, ou modification reussie (le corps contient l'element a jour) |
| 201 | Creation reussie. L'en-tete `Location` donne l'adresse du nouvel element |
| 204 | Suppression reussie. **Aucun corps**, pas meme `null` |
| 400 | La demande est mal formee : validation, JSON illisible, parametre inconnu |
| 404 | L'element ou l'adresse n'existe pas. Sous `/api`, c'est toujours du JSON |
| 409 | La demande est comprehensible mais impossible en l'etat : plus d'exemplaire, prets en cours |

---

## Exemples reels

Les blocs ci dessous sont colles du terminal, sur une base fraiche
(`php database/init.php`). Seules les lignes d'en-tete sans interet ont ete enlevees, et
les longues listes coupees.

### Version 1

#### GET /api/v1/emprunts

```bash
curl -i http://localhost:8000/api/v1/emprunts
```

```http
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/emprunts>; rel="successor-version"
Content-Type: application/json

[
  {
    "id": 11,
    "date_emprunt": "2026-12-16",
    "date_retour_prevue": "2026-12-30",
    "date_retour_effective": null,
    "adherent_id": 9,
    "nom": "Ramanana",
    "prenom": "Faly",
    "numero_carte": "C0009",
    "livre_id": 17,
    "titre": "The Clean Coder",
    "statut": "en_cours"
  },
  {
    "id": 5,
    "date_emprunt": "2026-12-15",
    "date_retour_prevue": "2026-12-29",
    "date_retour_effective": null,
    "adherent_id": 5,
    "nom": "Andrianina",

```

#### GET /api/v1/emprunts/1

```bash
curl -i http://localhost:8000/api/v1/emprunts/1
```

```http
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/emprunts/1>; rel="successor-version"
Content-Type: application/json

{
  "id": 1,
  "adherent_id": 1,
  "livre_id": 3,
  "date_emprunt": "2026-12-11",
  "date_retour_prevue": "2026-12-25",
  "date_retour_effective": null,
  "nom": "Rakoto",
  "prenom": "Hery",
  "numero_carte": "C0001",
  "titre": "L'Étranger",
  "isbn": "9782000000003",
  "statut": "en_cours"
}
```

#### GET /api/v1/emprunts/99999

```bash
curl -i http://localhost:8000/api/v1/emprunts/99999
```

```http
HTTP/1.1 404 Not Found
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/emprunts/99999>; rel="successor-version"
Content-Type: application/json

{
  "erreur": "Prêt introuvable"
}
```

#### POST /api/v1/emprunts

```bash
curl -i -X POST http://localhost:8000/api/v1/emprunts -H 'Content-Type: application/json' -d '{"carte":"C0012","livre":"4","date_retour_prevue":"2027-01-05"}'
```

```http
HTTP/1.1 201 Created
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/emprunts>; rel="successor-version"
Location: /api/v1/emprunts/14
Content-Type: application/json

{
  "id": 14,
  "adherent_id": 12,
  "livre_id": 4,
  "date_emprunt": "2026-12-18",
  "date_retour_prevue": "2027-01-05",
  "date_retour_effective": null,
  "nom": "Andriamasy",
  "prenom": "Haja",
  "numero_carte": "C0012",
  "titre": "La Peste",
  "isbn": "9782000000004",
  "statut": "en_cours"
}
```

#### POST /api/v1/emprunts (validation)

```bash
curl -i -X POST http://localhost:8000/api/v1/emprunts -H 'Content-Type: application/json' -d '{"carte":"C9999","livre":"4","date_retour_prevue":"2027-01-05"}'
```

```http
HTTP/1.1 400 Bad Request
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/emprunts>; rel="successor-version"
Content-Type: application/json

{
  "erreur": "carte : Aucun adhérent avec la carte C9999."
}
```

### Version 1 (suite)


#### PUT /api/v1/emprunts/1

```bash
curl -i -X PUT http://localhost:8000/api/v1/emprunts/1 -H 'Content-Type: application/json' -d '{"date_retour_prevue":"2027-01-05"}'
```

```http
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/emprunts/1>; rel="successor-version"
Content-Type: application/json

{
  "id": 1,
  "adherent_id": 1,
  "livre_id": 3,
  "date_emprunt": "2026-12-11",
  "date_retour_prevue": "2027-01-05",
  "date_retour_effective": null,
  "nom": "Rakoto",
  "prenom": "Hery",
  "numero_carte": "C0001",
  "titre": "L'Étranger",
  "isbn": "9782000000003",
  "statut": "en_cours"
}
```

#### DELETE /api/v1/emprunts/13

```bash
curl -i -X DELETE http://localhost:8000/api/v1/emprunts/13
```

```http
HTTP/1.1 204 No Content
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/emprunts/13>; rel="successor-version"
```


### Version 2

#### GET /api/v2/emprunts?page=1&limite=2

```bash
curl -i 'http://localhost:8000/api/v2/emprunts?page=1&limite=2'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": [
    {
      "id": 11,
      "adherent": {
        "id": 9,
        "nom": "Ramanana",
        "prenom": "Faly",
        "carte": "C0009"
      },
      "livre": {
        "id": 17,
        "titre": "The Clean Coder"
      },
      "statut": "en_cours",
      "date_pret": "2026-12-16",
      "date_retour_prevue": "2026-12-30",
      "date_retour_effective": null
    },
    {
      "id": 5,
      "adherent": {
        "id": 5,
        "nom": "Andrianina",
        "prenom": "Mamy",
        "carte": "C0005"
      },
      "livre": {
        "id": 10,
        "titre": "Le Petit Prince"
      },
      "statut": "en_cours",
      "date_pret": "2026-12-15",
      "date_retour_prevue": 
```

#### GET /api/v2/emprunts?statut=retard

```bash
curl -i 'http://localhost:8000/api/v2/emprunts?statut=retard'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": [
    {
      "id": 8,
      "adherent": {
        "id": 7,
        "nom": "Ravelo",
        "prenom": "Toky",
        "carte": "C0007"
      },
      "livre": {
        "id": 19,
        "titre": "Modern Operating Systems"
      },
      "statut": "retard",
      "date_pret": "2026-11-30",
      "date_retour_prevue": "2026-12-14",
      "date_retour_effective": null
    },
    {
      "id": 2,
      "adh
```

#### GET /api/v2/emprunts?statut=nimporte

```bash
curl -i 'http://localhost:8000/api/v2/emprunts?statut=nimporte'
```

```http
HTTP/1.1 400 Bad Request
Content-Type: application/json

{
  "erreur": {
    "code": "PARAMETRE_INVALIDE",
    "message": "Le statut doit etre : en_cours, retard, rendu",
    "champs": {
      "statut": "Valeur inconnue : nimporte"
    }
  }
}
```

#### GET /api/v2/emprunts/1

```bash
curl -i http://localhost:8000/api/v2/emprunts/1
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": {
    "id": 1,
    "adherent": {
      "id": 1,
      "nom": "Rakoto",
      "prenom": "Hery",
      "carte": "C0001"
    },
    "livre": {
      "id": 3,
      "titre": "L'Étranger"
    },
    "statut": "en_cours",
    "date_pret": "2026-12-11",
    "date_retour_prevue": "2027-01-05",
    "date_retour_effective": null
  }
}
```

#### POST /api/v2/emprunts (validation)

```bash
curl -i -X POST http://localhost:8000/api/v2/emprunts -H 'Content-Type: application/json' -d '{}'
```

```http
HTTP/1.1 400 Bad Request
Content-Type: application/json

{
  "erreur": {
    "code": "VALIDATION",
    "message": "Donnees invalides",
    "champs": {
      "carte": "Le numéro de carte est obligatoire.",
      "livre": "Indiquez l'identifiant ou l'ISBN du livre.",
      "date_retour_prevue": "La date de retour est obligatoire."
    }
  }
}
```

#### GET /api/v2/adherents?page=1&limite=2

```bash
curl -i 'http://localhost:8000/api/v2/adherents?page=1&limite=2'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": [
    {
      "id": 12,
      "carte": "C0012",
      "identite": {
        "nom": "Andriamasy",
        "prenom": "Haja"
      },
      "email": "haja@univ.example",
      "telephone": "0340000012",
      "date_adhesion": "2026-12-18"
    },
    {
      "id": 5,
      "carte": "C0005",
      "identite": {
        "nom": "Andrianina",
        "prenom": "Mamy"
      },
      "email": "mamy@univ.example",
      "telephone": "0340000005",
      "date_adhesion": "2026-12-18"
    }
  ],
  "meta": {
    "page": 1,
    "limite": 2,
    "total": 14
 
```

#### GET /api/v2/adherents?q=rakoto

```bash
curl -i 'http://localhost:8000/api/v2/adherents?q=rakoto'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "data": [
    {
      "id": 1,
      "carte": "C0001",
      "identite": {
        "nom": "Rakoto",
        "prenom": "Hery"
      },
      "email": "hery@univ.example",
      "telephone": "0340000001",
      "date_adhesion": "2026-12-18"
    },
    {
      "id": 13,
      "carte": "C0013",
      "identite": {
        "nom": "Rakotomalala",
        "prenom": "Aina"
      },
```

#### GET /api/v2/adherents/999

```bash
curl -i http://localhost:8000/api/v2/adherents/999
```

```http
HTTP/1.1 404 Not Found
Content-Type: application/json

{
  "erreur": {
    "code": "NON_TROUVE",
    "message": "Adherent introuvable"
  }
}
```

#### GET /api/v9/emprunts

```bash
curl -i http://localhost:8000/api/v9/emprunts
```

```http
HTTP/1.1 404 Not Found
Content-Type: application/json

{
  "erreur": "Route introuvable"
}
```

---

## Ce qui change entre la v1 et la v2

| # | Changement | v1 | v2 | Compatible ou cassant |
|---|---|---|---|---|
| 1 | Enveloppe de la liste | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` | **cassant** : un client qui faisait `reponse[0]` ne trouve plus rien |
| 2 | Nom de la date du pret | `date_emprunt` | `date_pret` | **cassant** : l'ancien nom disparait |
| 3 | Adherent et livre d'un pret | a plat : `adherent_id`, `nom`, `prenom`, `numero_carte`, `livre_id`, `titre` | imbriques : `adherent { id, nom, prenom, carte }`, `livre { id, titre }` | **cassant** |
| 4 | Pagination | aucune, la liste sort en entier | `?page=` et `?limite=`, avec `meta.total` | compatible en soi (parametres facultatifs), mais `meta` a besoin de l'enveloppe du point 1 |
| 5 | Filtre | aucun | `?statut=` sur les prets, `?q=` sur les adherents | **compatible** : sans le parametre, rien ne change |
| 6 | Format d'erreur | `{ "erreur": "carte : Aucun adherent..." }` | `{ "erreur": { "code", "message", "champs" } }` | **cassant** : `erreur` passe de texte a objet |
| 7 | Carte et date d'adhesion | `numero_carte`, `date_inscription` | `carte`, `date_adhesion` | **cassant** |
| 8 | Nom et prenom d'un adherent | a plat | `identite { nom, prenom }` | **cassant** |

Les points 4 et 5 auraient pu etre ajoutes a la v1 sans la casser, puisqu'un parametre
facultatif absent ne change rien pour les clients existants. On ne l'a pas fait : la
pagination n'a d'interet que si la reponse peut dire le total, et dire le total oblige a
l'enveloppe du point 1, qui est cassante. Les deux vont ensemble, donc les deux attendent
la v2.

## Codes d'erreur de la v2

Le `code` est la partie stable : il ne bouge pas si on reformule le `message`. C'est sur lui
qu'un programme doit se brancher, jamais sur le texte.

| `code` | Statut HTTP | Veut dire |
|---|---|---|
| `VALIDATION` | 400 | Un ou plusieurs champs ne passent pas. `champs` les donne **tous**, un message par champ |
| `JSON_INVALIDE` | 400 | Le corps n'est pas du JSON lisible |
| `PARAMETRE_INVALIDE` | 400 | Un parametre d'adresse a une valeur inconnue (ex `?statut=nimporte`) |
| `NON_TROUVE` | 404 | L'element demande n'existe pas |
| `CONFLIT` | 409 | Demande comprise mais impossible : plus d'exemplaire, prets en cours, pret deja rendu |

---

## Calendrier

| Date | Ce qui se passe |
|---|---|
| 18/12/2026 | La v2 est publiee. La v1 continue de marcher, a l'identique |
| 18/12/2026 | La v1 est marquee **depreciee** : toutes ses reponses portent `Deprecation: true`, `Sunset` et `Link` |
| **30/06/2027, 23:59:59 GMT** | **Retrait de la v1.** Les adresses en `/api/v1/...` repondront 404 |

La date de retrait est dans l'en-tete `Sunset` de chaque reponse de la v1, et dans
`DeprecationMiddleware::RETRAIT` dans le code : un seul endroit a changer si elle bouge.
Six mois d'ecart, c'est volontairement large : on prefere que personne ne soit pris de court.

## Passer de la v1 a la v2, en 5 lignes

1. Remplacer `v1` par `v2` dans l'adresse.
2. Sur les listes, lire `reponse.data` au lieu de `reponse` (et `reponse.meta.total` pour le
   nombre total) ; sur un element, lire `reponse.data`.
3. Sur un pret, lire `pret.adherent.nom` au lieu de `pret.nom`, `pret.livre.titre` au lieu de
   `pret.titre`, et `date_pret` au lieu de `date_emprunt` ; sur un adherent, `identite.nom`,
   `carte` et `date_adhesion`.
4. Sur une erreur, lire `erreur.code` (et `erreur.champs` pour afficher les messages sous les
   champs) au lieu de la phrase `erreur`.
5. Les listes sont paginees : sans `?limite=`, on recoit **10 lignes**, pas tout. Boucler sur
   `page` tant que `page * limite < meta.total`.

---

## Ce qui n'est pas fait

A dire honnetement plutot que de le laisser decouvrir :

- **Aucune authentification.** N'importe qui peut creer, prolonger ou supprimer. C'est voulu
  pour le TP, pour que les `curl` du sujet marchent tels quels, mais ce serait a corriger
  avant toute mise en ligne (une cle `X-API-Key` sur les ecritures est la piste prevue).
- **Les ecritures ne sont pas journalisees partout.** La suppression d'un pret et la mise a
  la corbeille d'un adherent ecrivent dans `journal_actions` ; les creations et les
  prolongations non.
- **Pas de limite de debit.** Rien n'empeche d'appeler l'API en boucle.
- **`utilisateur_id` est `null`** pour tout ce qui passe par l'API, puisqu'il n'y a pas de
  session : dans l'historique des statuts d'un pret, on voit le changement mais pas qui l'a
  fait. La colonne accepte `NULL` expres.
