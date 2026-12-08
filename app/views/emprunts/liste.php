<?php
$onglets = ['' => 'Tous', 'en_cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendus'];
$libelles = ['en_cours' => 'En cours', 'retard' => '⚠ En retard', 'rendu' => 'Rendu'];
?>
<h1>Emprunts (<?= (int) $total ?>)</h1>
<p><a class="btn btn-principal" href="/emprunts/nouveau">+ Nouveau prêt</a></p>

<p class="filtres" aria-label="Filtrer par statut">
  <?php foreach ($onglets as $cle => $nom): ?>
    <?php $n = $cle === '' ? $compteurs['tous'] : $compteurs[$cle]; $actif = ($statut ?? '') === $cle; ?>
    <a class="btn<?= $actif ? ' btn-principal' : '' ?>" href="/emprunts<?= $cle === '' ? '' : '?statut=' . e($cle) ?>"
       <?= $actif ? 'aria-current="page"' : '' ?>><?= e($nom) ?> (<?= (int) $n ?>)</a>
  <?php endforeach; ?>
</p>

<?php if (empty($emprunts)): ?>
  <p class="vide">Aucun emprunt dans cette catégorie pour le moment</p>
<?php else: ?>
  <table>
    <thead><tr><th>Adhérent</th><th>Livre</th><th>Emprunté le</th><th>À rendre le</th><th>Statut</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($emprunts as $em): ?>
        <tr>
          <td><a href="/adherents/<?= (int) $em['adherent_id'] ?>"><?= e($em['prenom']) ?> <?= e($em['nom']) ?></a></td>
          <td><?= e($em['titre']) ?></td>
          <td><?= e($em['date_emprunt']) ?></td>
          <td><?= e($em['date_retour_prevue']) ?></td>
          <td><?= e($libelles[$em['statut']]) ?></td>
          <td class="actions-ligne"><a href="/emprunts/<?= (int) $em['id'] ?>">Détail</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php $q = $statut ? 'statut=' . e($statut) . '&amp;' : ''; ?>
  <p class="pagination">
    <?php if ($page > 1): ?><a href="/emprunts?<?= $q ?>page=<?= $page - 1 ?>">« Précédent</a><?php endif; ?>
    <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a href="/emprunts?<?= $q ?>page=<?= $page + 1 ?>">Suivant »</a><?php endif; ?>
  </p>
<?php endif; ?>
