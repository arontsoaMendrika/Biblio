# Besoin 7 sur 10 : Suppression

> Supprimer est l'action la plus difficile à rattraper.

**Question à débattre à deux :** faut-il vraiment effacer la ligne en base ? Décidez, pour chaque type de donnée, entre suppression logique et définitive, et notez-le dans `docs/journal.md`.

## Éléments à réaliser

- [x] Confirmation
- [ ] Suppression logique (archivage d'un ouvrage)
- [x] Suppression définitive
- [ ] Corbeille et restauration des ouvrages archivés
- [x] Journal de l'action

## Pièges à vérifier

- [x] Toujours une confirmation avant de supprimer
- [x] Pas de données liées orphelines
- [x] Cascade maîtrisée (savoir exactement ce qui disparaît avec l'élément)
- [x] Contrôle du droit de supprimer, côté serveur
- [ ] Restauration possible pour les suppressions logiques

## Critères d'acceptation

- [ ] Archiver un ouvrage demande une confirmation qui nomme l'ouvrage
- [ ] Un ouvrage archivé disparaît du catalogue courant mais apparaît dans la corbeille
- [x] Un ouvrage ayant des prêts en cours ne peut pas être supprimé définitivement
- [ ] La restauration remet l'ouvrage et ses données liées sans effacer l'historique des prêts
- [x] Un utilisateur sans droit qui appelle la suppression reçoit un refus
- [ ] Le journal indique quel bibliothécaire a archivé/restauré/supprimé l'ouvrage et quand

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : archivage logique des ouvrages, corbeille, restauration
- **Mandresy** : confirmation, suppression définitive, journal, contrôle des droits et vérification des prêts liés
- **Revue croisée** : supprimer un élément qui a des données liées et vérifier l'état de la base

## Note de Mandresy

- Fait par moi : page de confirmation generique (`app/views/partials/confirmation.php`, elle nomme l'element et liste ce qui va se passer), suppression definitive d'un livre (`/livres/{id}/supprimer`, admin seulement), verification des prets lies, journal des actions (`journal_actions` + page `/journal` pour l'admin).
- Adherents : j'avais une desactivation / reactivation, Mendrika a fait sa suppression logique (`/adherents/{id}/supprimer`, refusee si livres pas rendus). A la fusion on a garde la sienne et enleve la mienne ; j'y ai ajoute le controle admin et la ligne `desactivation` dans le journal. La reactivation existe plus (a refaire si besoin, par ex depuis le journal).
- Regle choisie : un livre est supprime definitivement seulement s'il a jamais ete prete (cas d'une erreur de saisie). Pret en cours -> refus. Deja prete -> refus aussi, sinon on efface l'historique des adherents ou on laisse des prets orphelins. Pour un livre qui sert plus il faut l'archiver.
- On reverifie les prets au moment du POST dans une transaction (un pret a pu etre fait entre l'affichage et le clic).
- Pour Mendrika (archivage, corbeille, restauration) : utiliser `vue('partials/confirmation', [...])` pour la confirmation et `journaliser('archivage', 'livre', $id, $titre)` / `journaliser('restauration', ...)`, les libelles sont deja dans le journal. Les cases sur l'archivage restent a cocher quand ce sera fait.
