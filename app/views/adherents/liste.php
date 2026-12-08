<h1>Adhérents (<?= (int) $total ?>)</h1>
<p><a class="btn btn-principal" href="/adherents/nouveau">+ Nouvel adhérent</a></p>

<?php if (empty($adherents)): ?>
  <p class="vide">Aucun adhérent pour le moment</p>
<?php else: ?>
  <table>
    <thead>
      <tr><th>Carte</th><th>Nom</th><th>Prénom</th><th>Email</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($adherents as $a): ?>
        <tr>
          <td><?= e($a['numero_carte']) ?></td>
          <td><?= e($a['nom']) ?></td>
          <td><?= e($a['prenom']) ?></td>
          <td><?= e($a['email']) ?></td>
          <td class="actions-ligne">
            <a href="/adherents/<?= (int) $a['id'] ?>">Détail</a>
            <a href="/adherents/<?= (int) $a['id'] ?>/modifier">Modifier</a>
            <?php if (peut(utilisateur_courant(), 'desactiver_adherent')): /* admin seulement (Mandresy) */ ?>
            <a href="/adherents/<?= (int) $a['id'] ?>/supprimer">Supprimer</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <p class="pagination">
    <?php if ($page > 1): ?><a href="/adherents?page=<?= $page - 1 ?>">« Précédent</a><?php endif; ?>
    <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a href="/adherents?page=<?= $page + 1 ?>">Suivant »</a><?php endif; ?>
  </p>
<?php endif; ?>
