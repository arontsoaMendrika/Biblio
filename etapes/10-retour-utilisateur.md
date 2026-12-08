# Besoin 10 sur 10 : Retour utilisateur

> Sans retour, l'utilisateur doute de chaque clic.

**Question à débattre à deux :** comment l'utilisateur sait-il qu'une action a réussi ?

Ce besoin traverse tous les autres : repassez sur chaque écran des besoins 1 à 9.

## Éléments à réaliser

- [x] Message de succès
- [x] Message d'erreur
- [x] Indicateur de chargement
- [x] État « liste vide »
- [ ] Notifications

## Pièges à vérifier

- [ ] Aucune erreur technique affichée telle quelle (pas de trace, pas de code SQL)
- [x] Pas de chargement sans fin (délai maximal, puis message et bouton « Réessayer »)
- [x] Les messages restent assez longtemps pour être lus
- [x] Pas de couleur seule pour signaler (ajouter une icône ou un texte)
- [ ] Aucune action sans retour visible

## Critères d'acceptation

- [ ] Tableau « action / retour affiché » rempli pour toutes les actions de l'application
- [ ] Couper le serveur puis cliquer : message compréhensible, pas d'écran bloqué
- [x] Les messages d'erreur et de succès se distinguent même sans voir les couleurs
- [x] Toutes les listes ont un état vide avec un texte utile

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : composants de messages, notifications sur les prêts, gestion centrale des erreurs
- **Mandresy** : indicateurs de chargement, états vides du catalogue et des prêts, accessibilité (couleur, durée)
- **Revue croisée** : parcourir l'application avec le réseau coupé

## Note de Mandresy

- Indicateur de chargement (`#chargement` dans `app/views/layout.php`, gere par `public/js/app.js`) : il apparait seulement si la page met plus de 0,4 s, pour pas clignoter a chaque clic. Avant de quitter la page on interroge `/ping` (4 s max) : si le serveur repond pas on reste sur la page avec "Le serveur ne repond pas" et un bouton **Reessayer** + **Annuler**, au lieu d'un ecran blanc. Delai max de 10 s pour une page, 8 s pour la recherche en direct.
- Bandeau "Vous etes hors ligne" quand le navigateur perd le reseau (evenements `offline` / `online`).
- Messages : le composant est celui de Mendrika (`app/views/partials/flash.php`), mon composant a moi est enleve depuis le 08/12. Il ecrit un mot ("Succès :", "Erreur :") + le texte, avec `role="alert"` pour les erreurs et `role="status"` pour les succes, donc lisible sans les couleurs. Les messages disparaissent jamais tout seuls. Le test de l'accessibilite (couleur, duree) est fait sur son composant avec des messages de mes pages. A voir avec Mendrika : le type `info` sort avec le mot "Erreur".
- Etats vides (`app/views/partials/vide.php`) sur toute les listes : mes emprunts, prets (chaque onglet a sa phrase), journal, et pour les pages de Mendrika le catalogue (`livres/_vide`) et l'historique d'un livre (`livres/_historique`). A chaque fois une phrase qui dit pourquoi c'est vide et un lien pour la suite (ex : "Voir tout le catalogue").
- Lien "Aller au contenu" en haut de page pour le clavier.
- Teste dans `tests/test_10_retour.php` (route `/ping`, messages, etats vides). Le cas "couper le serveur" se teste pas en automatique, a faire a la main pendant la revue croisee : lancer le site, ouvrir une page (ex : mot de passe oublie), arreter `php -S`, cliquer sur un lien -> on doit avoir le message + Reessayer au bout de ~4 s, puis relancer le serveur et Reessayer -> la page s'ouvre. Je coche le critere apres ce test la.
- Reste pour Mendrika : la page d'erreur 500 centrale (pas de trace affichee), la 404 des adresses inconnues qui repond encore 200, et les notifications dans l'appli sur les prets. Le tableau action / retour est dans `docs/journal.md`, il faudra y rajouter l'inscription et le formulaire d'ouvrage quand ils existeront.
