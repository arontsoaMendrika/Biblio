<?php
$rendu = $emprunt['statut'] === 'rendu';
$libelles = ['en_cours' => 'En cours', 'retard' => '⚠ En retard', 'rendu' => 'Rendu'];
?>
<p class="fil"><a href="/emprunts">Emprunts</a> › Prêt n° <?= (int) $emprunt['id'] ?></p>
<h1><?= e($emprunt['titre']) ?></h1>

<ul>
  <li>Adhérent : <a href="/adherents/<?= (int) $emprunt['adherent_id'] ?>"><?= e($emprunt['prenom']) ?> <?= e($emprunt['nom']) ?></a> (<?= e($emprunt['numero_carte']) ?>)</li>
  <li>Emprunté le : <?= e($emprunt['date_emprunt']) ?></li>
  <li>À rendre le : <?= e($emprunt['date_retour_prevue']) ?></li>
  <li>Statut : <strong><?= e($libelles[$emprunt['statut']]) ?></strong><?= $rendu ? ' le ' . e($emprunt['date_retour_effective']) : '' ?></li>
</ul>

<?php if (!$rendu): ?>
  <form method="post" action="/emprunts/<?= (int) $emprunt['id'] ?>/retour">
    <?= csrf_champ() ?>
    <button type="submit" class="btn btn-principal" data-chargement="Enregistrement…">Enregistrer le retour</button>
  </form>
<?php endif; ?>

<p><a href="/emprunts">← Retour à la liste</a></p>
