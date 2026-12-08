<p class="fil"><a href="/emprunts">Emprunts</a> › <a href="/emprunts/<?= (int) $emprunt['id'] ?>"><?= e($emprunt['prenom']) ?> <?= e($emprunt['nom']) ?></a> › Suppression</p>
<h1>Supprimer cet emprunt ?</h1>

<p>Vous allez supprimer <strong><?= e($emprunt['prenom']) ?> <?= e($emprunt['nom']) ?></strong> (carte <?= e($emprunt['numero_carte']) ?>).</p>

<?php if ($enCours > 0): ?>
  <p class="flash flash-erreur" role="alert"><strong>✖ Impossible :</strong> cet adhérent a encore <?= (int) $enCours ?> livre(s) à rendre.</p>
  <p><a class="btn" href="/emprunts/<?= (int) $emprunt['id'] ?>">Retour à la fiche</a></p>
<?php else: ?>
  <p>L'adhérent disparaîtra des listes, mais son historique d'emprunts est conservé</p>
  <form method="post" action="/emprunts/<?= (int) $emprunt['id'] ?>/supprimer">
    <?= csrf_champ() ?>
    <p class="actions">
      <button type="submit" class="btn btn-danger" data-chargement="Suppression…">Oui, supprimer</button>
      <a class="btn" href="/emprunts/<?= (int) $emprunt['id'] ?>">Annuler</a>
    </p>
  </form>
<?php endif; ?>
