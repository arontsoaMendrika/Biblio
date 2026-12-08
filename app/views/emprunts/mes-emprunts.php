<h1>Mes emprunts</h1>

<?php if (!$u['adherent_id']): ?>
    <?= vue('partials/vide', [
        'icone' => '&#128179;',
        'titre' => "Votre compte n'est pas relie a une carte d'adherent.",
        'texte' => "Vous n'avez donc pas d'emprunts. Passez a l'accueil de la bibliotheque pour faire votre carte.",
    ]) ?>
<?php else: ?>
    <h2>En cours (<?= count($enCours) ?>)</h2>
    <?php if (!$enCours): ?>
        <?= vue('partials/vide', [
            'titre' => "Vous n'avez aucun livre en ce moment.",
            'texte' => 'Trouvez un livre disponible dans le catalogue puis passez au guichet avec votre carte.',
            'liens' => [['Voir les livres disponibles', url('/livres', ['dispo' => '1'])]],
        ]) ?>
    <?php else: ?>
        <table>
            <thead><tr><th>Livre</th><th>Emprunte le</th><th>A rendre le</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($enCours as $e): ?>
                <tr>
                    <td><a href="<?= e(url('/livres/' . $e['livre_id'])) ?>"><?= e($e['titre']) ?></a><br><small><?= e($e['auteur']) ?></small></td>
                    <td><?= e(date_fr($e['date_emprunt'])) ?></td>
                    <td><?= e(date_fr($e['date_retour_prevue'])) ?></td>
                    <td><span class="statut statut-<?= e($e['statut']) ?>"><?= e(libelle_statut($e['statut'])) ?></span></td>
                    <td><a href="<?= e(url('/emprunts/' . $e['id'])) ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>Historique (<?= count($rendus) ?>)</h2>
    <?php if (!$rendus): ?>
        <?= vue('partials/vide', ['icone' => '&#128218;', 'titre' => "Aucun livre rendu pour l'instant.", 'texte' => 'Les livres rendus apparaitront ici.']) ?>
    <?php else: ?>
        <table>
            <thead><tr><th>Livre</th><th>Emprunte le</th><th>Rendu le</th></tr></thead>
            <tbody>
            <?php foreach ($rendus as $e): ?>
                <tr>
                    <td><a href="<?= e(url('/livres/' . $e['livre_id'])) ?>"><?= e($e['titre']) ?></a></td>
                    <td><?= e(date_fr($e['date_emprunt'])) ?></td>
                    <td><?= e(date_fr($e['date_retour_effective'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>
