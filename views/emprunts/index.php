<h1>Gestion des prets</h1>

<p class="actions">
    <a class="bouton" href="<?= e(url('/livres', ['dispo' => '1'])) ?>">Nouveau pret (choisir un livre disponible)</a>
    <a class="bouton secondaire" href="<?= e(url('/emprunts/nouveau')) ?>">Nouveau pret par numero ou ISBN</a>
</p>

<nav class="onglets" aria-label="Filtrer les prets">
    <?php foreach (STATUTS_LISTE as $cle => [$libelle]): ?>
        <a href="<?= e(url('/emprunts', $cle === 'non_rendus' ? [] : ['statut' => $cle])) ?>"<?= $cle === $statut ? ' aria-current="page" class="actif"' : '' ?>>
            <?= e($libelle) ?> <span class="nb">(<?= $compteurs[$cle] ?>)</span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($total === 0): ?>
    <?= vue('partials/vide', [
        'icone' => in_array($statut, ['retard', 'non_rendus'], true) ? '&#10004;' : '&#128214;',
        'titre' => [
            'non_rendus' => 'Tous les livres sont rendus, aucun pret en cours.',
            'en_cours' => 'Aucun pret en cours dans les temps.',
            'retard' => 'Aucun pret en retard, bravo !',
            'rendus' => 'Aucun livre rendu pour le moment.',
            'tous' => 'Aucun pret enregistre pour le moment.',
        ][$statut],
        'texte' => 'Pour preter un livre, choisissez-le dans le catalogue puis cliquez sur « Enregistrer un pret ».',
        'liens' => [['Enregistrer un pret depuis le catalogue', url('/livres', ['dispo' => '1'])]],
    ]) ?>
<?php else: ?>
    <p class="compteur"><?= $total ?> pret<?= $total > 1 ? 's' : '' ?><?php if ($pages > 1): ?> - page <?= $page ?> sur <?= $pages ?><?php endif; ?></p>
    <table>
        <thead>
            <tr><th>N°</th><th>Livre</th><th>Adherent</th><th>Emprunte le</th><th>A rendre le</th><th>Statut</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($emprunts as $e): ?>
            <tr>
                <td><a href="<?= e(url('/emprunts/' . $e['id'])) ?>"><?= e($e['id']) ?></a></td>
                <td><a href="<?= e(url('/livres/' . $e['livre_id'])) ?>"><?= e($e['titre']) ?></a></td>
                <td><a href="<?= e(url('/adherents/' . $e['adherent_id'])) ?>"><?= e($e['prenom'] . ' ' . $e['nom']) ?></a> <small>(<?= e($e['numero_carte']) ?>)</small></td>
                <td><?= e(date_fr($e['date_emprunt'])) ?></td>
                <td><?= e(date_fr($e['date_retour_prevue'])) ?></td>
                <td>
                    <span class="statut statut-<?= e($e['statut']) ?>"><?= e(libelle_statut($e['statut'])) ?></span>
                    <?php if ($e['statut'] === 'rendu'): ?><small>le <?= e(date_fr($e['date_retour_effective'])) ?></small><?php endif; ?>
                </td>
                <td>
                    <?php if ($e['statut'] !== 'rendu'): ?>
                        <form method="post" action="<?= e(url('/emprunts/' . $e['id'] . '/retour')) ?>" class="en-ligne" data-envoi-unique>
                            <?= champ_csrf() ?>
                            <input type="hidden" name="retour" value="<?= e('/emprunts' . ($statut !== 'non_rendus' ? '?statut=' . $statut : '')) ?>">
                            <button type="submit" class="bouton secondaire petit">Enregistrer le retour</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= vue('partials/pagination', ['page' => $page, 'pages' => $pages, 'chemin' => '/emprunts', 'params' => $statut !== 'non_rendus' ? ['statut' => $statut] : []]) ?>
<?php endif; ?>
