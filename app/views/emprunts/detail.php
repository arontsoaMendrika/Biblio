<h1>Pret n° <?= e($e['id']) ?></h1>

<div class="carte">
    <dl class="infos">
        <dt>Livre</dt>
        <dd><a href="<?= e(url('/livres/' . $e['livre_id'])) ?>"><?= e($e['titre']) ?></a> - <?= e($e['auteur']) ?></dd>
        <?php if (peut($u, 'gerer_prets')): ?>
            <dt>Adherent</dt>
            <dd><a href="<?= e(url('/adherents/' . $e['adherent_id'])) ?>"><?= e($e['adherent_prenom'] . ' ' . $e['adherent_nom']) ?></a> (carte <?= e($e['numero_carte']) ?>)</dd>
        <?php endif; ?>
        <dt>Emprunte le</dt>
        <dd><?= e(date_fr($e['date_emprunt'])) ?></dd>
        <dt>A rendre le</dt>
        <dd><?= e(date_fr($e['date_retour_prevue'])) ?></dd>
        <dt>Statut</dt>
        <dd>
            <span class="statut statut-<?= e($e['statut']) ?>"><?= e(libelle_statut($e['statut'])) ?></span>
            <?php if ($e['statut'] === 'rendu'): ?>
                le <?= e(date_fr($e['date_retour_effective'])) ?>
            <?php endif; ?>
            <?php if (jours_retard($e) > 0): ?>
                (<?= jours_retard($e) ?> jour<?= jours_retard($e) > 1 ? 's' : '' ?> de retard)
            <?php endif; ?>
        </dd>
    </dl>
</div>

<?php if (peut($u, 'gerer_prets') && $e['statut'] !== 'rendu'): ?>
    <form method="post" action="<?= e(url('/emprunts/' . $e['id'] . '/retour')) ?>" data-envoi-unique>
        <?= champ_csrf() ?>
        <input type="hidden" name="retour" value="/emprunts/<?= e($e['id']) ?>">
        <button type="submit" class="bouton">Enregistrer le retour du livre</button>
    </form>
<?php endif; ?>

<p><a href="<?= e(url(peut($u, 'gerer_prets') ? '/emprunts' : '/mes-emprunts')) ?>">&larr; Retour a la liste</a></p>
