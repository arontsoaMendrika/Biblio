<h1><?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></h1>

<ul>
  <li>Numéro de carte : <?= e($adherent['numero_carte']) ?></li>
  <li>Email : <?= e($adherent['email']) ?></li>
  <li>Téléphone : <?= e($adherent['telephone']) ?></li>
  <li>Inscrit le : <?= e($adherent['date_inscription']) ?></li>
</ul>

<p><a href="/adherents">Retour à la liste</a></p>