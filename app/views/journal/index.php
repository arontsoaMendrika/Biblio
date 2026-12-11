<h1><?= e(t('Journal des actions')) ?></h1>
<p class="aide">Les suppressions, archivages, restaurations, desactivations et reactivations, avec qui l'a fait et quand.</p>

<?php if ($total === 0): ?>
    <?= vue('partials/vide', [
        'titre' => 'Aucune action enregistree pour le moment.',
        'texte' => "Des qu'un livre est supprime ou qu'un adherent est desactive, une ligne apparait ici.",
    ]) ?>
<?php else: ?>
    <p class="compteur"><?= $total ?> action<?= $total > 1 ? 's' : '' ?></p>
    <table>
        <thead><tr><th><?= e(t('Date')) ?></th><th><?= e(t('Qui')) ?></th><th><?= e(t('Action')) ?></th><th><?= e(t('Sur')) ?></th><th><?= e(t('Details')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $l): ?>
            <tr>
                <td><?= e(date_fr($l['fait_le'])) ?> <?= e(substr($l['fait_le'], 11, 5)) ?></td>
                <td><?= e($l['utilisateur_email']) ?></td>
                <td><?= e(LIBELLES_ACTIONS[$l['action']] ?? $l['action']) ?></td>
                <td>
                    <?= e($l['cible_type']) ?> n° <?= e($l['cible_id']) ?> :
                    <?php if ($l['cible_visible'] && $l['cible_type'] === 'adherent'): ?>
                        <a href="<?= e(url('/adherents/' . $l['cible_id'])) ?>"><?= e($l['libelle']) ?></a>
                    <?php elseif ($l['cible_visible'] && $l['cible_type'] === 'livre'): ?>
                        <a href="<?= e(url('/livres/' . $l['cible_id'])) ?>"><?= e($l['libelle']) ?></a>
                    <?php else: ?>
                        <?= e($l['libelle']) ?>
                        <?php if ($l['action'] === 'mise_corbeille' && peut($u, 'voir_corbeille')): ?>
                            <small>(<a href="<?= e(url('/corbeille', ['type' => $l['cible_type']])) ?>">dans la corbeille</a>)</small>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td><?= e($l['details'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= vue('partials/pagination', ['page' => $page, 'pages' => $pages, 'chemin' => '/journal', 'params' => []]) ?>
<?php endif; ?>
