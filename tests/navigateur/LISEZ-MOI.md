# Tests dans un vrai navigateur

`tests/run.php` parle au serveur en curl : il n'y a pas de navigateur, donc pas de
JavaScript. Deux choses ne peuvent donc pas y etre testees :

- la coupure de reseau pendant un envoi (etape 4) ;
- la mise en page sur telephone et sur ordinateur (etape 5).

Les deux scripts de ce dossier pilotent Chrome par son protocole DevTools. **Rien a
installer** : `WebSocket` et `fetch` sont dans node depuis la version 22, et Chrome est
deja la.

## Lancer les deux scripts

Dans trois terminaux (ou le meme, avec des `&`) :

```bash
# 1. une base a part, pour ne pas abimer la base de travail
export BIBLIO_DB=/tmp/biblio-navigateur.sqlite
php database/init.php

# 2. le serveur, sur le port attendu par les scripts
php -S 127.0.0.1:8413 -t public public/index.php

# 3. chrome sans fenetre, avec son protocole ouvert
google-chrome --headless=new --remote-debugging-port=9222 \
  --user-data-dir=/tmp/chrome-biblio about:blank
```

Puis, dans un quatrieme terminal :

```bash
node tests/navigateur/hors-ligne.mjs   # coupure de reseau, saisie gardee, pas de doublon
node tests/navigateur/ecrans.mjs       # largeur des ecrans, telephone et ordinateur
```

Chaque script affiche une ligne `OK` / `ECHEC` par verification et sort en erreur s'il
reste un `ECHEC`. `hors-ligne.mjs` enregistre un pret : relancer `php database/init.php`
entre deux essais.

`BASE` permet de changer l'adresse du serveur : `BASE=http://127.0.0.1:8000 node ...`
