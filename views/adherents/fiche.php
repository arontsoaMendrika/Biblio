<h1><?= e($a['prenom'] . ' ' . $a['nom']) ?></h1>

<?php if (!(int) $a['actif']): ?>
    <div class="flash flash-info" role="status">Cet adherent est desactive : il ne peut plus emprunter.</div>
<?php endif; ?>

<section class="carte">
    <dl class="infos">
        <dt>Carte</dt><dd><?= e($a['numero_carte']) ?></dd>
        <dt>Email</dt><dd><?= e($a['email']) ?></dd>
        <dt>Telephone</dt><dd><?= e($a['telephone'] ?: 'non renseigne') ?></dd>
        <dt>Inscrit le</dt><dd><?= e(date_fr($a['date_inscription'])) ?></dd>
        <dt>Statut</dt><dd><?= (int) $a['actif'] ? 'Actif' : 'Desactive' ?></dd>
    </dl>
    <?php if (peut($u, 'desactiver_adherent')): ?>
        <div class="actions">
            <?php if ((int) $a['actif']): ?>
                <a class="bouton danger" href="<?= e(url('/adherents/' . $a['id'] . '/desactiver')) ?>">Desactiver la carte</a>
            <?php else: ?>
                <form method="post" action="<?= e(url('/adherents/' . $a['id'] . '/reactiver')) ?>" data-envoi-unique>
                    <?= champ_csrf() ?>
                    <button type="submit" class="bouton">Reactiver la carte</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<section class="carte">
    <h2>Prets en cours (<?= count($enCours) ?>)</h2>
    <?php if (!$enCours): ?>
        <?= vue('partials/vide', ['titre' => 'Aucun livre en ce moment.', 'liens' => [['Enregistrer un pret (livres disponibles)', url('/livres', ['dispo' => '1'])]]]) ?>
    <?php else: ?>
        <table>
            <thead><tr><th>Livre</th><th>Emprunte le</th><th>A rendre le</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($enCours as $e): ?>
                <tr>
                    <td><a href="<?= e(url('/emprunts/' . $e['id'])) ?>"><?= e($e['titre']) ?></a></td>
                    <td><?= e(date_fr($e['date_emprunt'])) ?></td>
                    <td><?= e(date_fr($e['date_retour_prevue'])) ?></td>
                    <td><span class="statut statut-<?= e($e['statut']) ?>"><?= e(libelle_statut($e['statut'])) ?></span></td>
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
                    <td><a href="<?= e(url('/emprunts/' . $e['id'])) ?>"><?= e($e['titre']) ?></a></td>
                    <td><?= e(date_fr($e['date_emprunt'])) ?></td>
                    <td><?= e(date_fr($e['date_retour_effective'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
