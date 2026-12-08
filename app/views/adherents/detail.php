<p class="fil"><a href="/adherents">Adhérents</a> › <?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></p>
<h1><?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></h1>

<ul>
  <li>Numéro de carte : <?= e($adherent['numero_carte']) ?></li>
  <li>Email : <?= e($adherent['email']) ?></li>
  <li>Téléphone : <?= e($adherent['telephone']) ?></li>
  <li>Inscrit le : <?= e($adherent['date_inscription']) ?></li>
</ul>

<p class="actions">
  <a class="btn" href="/adherents/<?= (int) $adherent['id'] ?>/modifier">Modifier</a>
  <?php if (peut(utilisateur_courant(), 'desactiver_adherent')): /* admin seulement (Mandresy) */ ?>
  <a class="btn btn-danger" href="/adherents/<?= (int) $adherent['id'] ?>/supprimer">Supprimer</a>
  <?php endif; ?>
</p>

<h2>Historique des emprunts</h2>
<?php if (empty($emprunts)): ?>
  <p class="vide">Cet adhérent n'a encore emprunté aucun livre</p>
<?php else: ?>
  <table>
    <thead><tr><th>Livre</th><th>Emprunté le</th><th>À rendre le</th><th>Statut</th></tr></thead>
    <tbody>
      <?php foreach ($emprunts as $em): ?>
        <?php
          $rendu = $em['date_retour_effective'] !== null;
          $retard = !$rendu && $em['date_retour_prevue'] < date('Y-m-d');
        ?>
        <tr>
          <td><?= e($em['titre']) ?></td>
          <td><?= e($em['date_emprunt']) ?></td>
          <td><?= e($em['date_retour_prevue']) ?></td>
          <td><?= $rendu ? 'Rendu le ' . e($em['date_retour_effective']) : ($retard ? '⚠ En retard' : 'En cours') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<p><a href="/adherents">← Retour à la liste</a></p>
