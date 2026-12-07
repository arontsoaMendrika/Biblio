<h1>Mes emprunts</h1>

<?php if (!$u['adherent_id']): ?>
    <p class="vide">Votre compte n'est pas relie a une carte d'adherent, vous n'avez donc pas d'emprunts. Passez a l'accueil de la bibliotheque pour en faire une.</p>
<?php else: ?>
    <h2>En cours (<?= count($enCours) ?>)</h2>
    <?php if (!$enCours): ?>
        <p class="vide">Vous n'avez aucun livre en ce moment. <a href="<?= e(url('/livres')) ?>">Chercher un livre dans le catalogue</a></p>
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
        <p class="vide">Aucun livre rendu pour l'instant.</p>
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
