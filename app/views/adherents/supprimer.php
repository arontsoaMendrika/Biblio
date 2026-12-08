<p class="fil"><a href="/adherents">Adhérents</a> › <a href="/adherents/<?= (int) $adherent['id'] ?>"><?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></a> › Suppression</p>
<h1>Supprimer cet adhérent ?</h1>

<p>Vous allez supprimer <strong><?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></strong> (carte <?= e($adherent['numero_carte']) ?>).</p>

<?php if ($enCours > 0): ?>
  <p class="flash flash-erreur" role="alert"><strong>✖ Impossible :</strong> cet adhérent a encore <?= (int) $enCours ?> livre(s) à rendre.</p>
  <p><a class="btn" href="/adherents/<?= (int) $adherent['id'] ?>">Retour à la fiche</a></p>
<?php else: ?>
  <p>L'adhérent disparaîtra des listes, mais son historique d'emprunts est conservé</p>
  <form method="post" action="/adherents/<?= (int) $adherent['id'] ?>/supprimer">
    <?= csrf_champ() ?>
    <p class="actions">
      <button type="submit" class="btn btn-danger" data-chargement="Suppression…">Oui, supprimer</button>
      <a class="btn" href="/adherents/<?= (int) $adherent['id'] ?>">Annuler</a>
    </p>
  </form>
<?php endif; ?>
