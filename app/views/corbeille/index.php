<?php
// Corbeille (niveau 3, partie 2). $type, $lignes, $total, $page, $pages, $u, $compteurs
$estLivre = $type === 'livre';
?>
<div class="entete-page">
    <h1><?= e(t('Corbeille')) ?></h1>
    <p class="aide">
        Les elements supprimes ne sont pas effaces : ils sont juste caches des listes et du catalogue.
        Tant qu'ils sont ici, un gestionnaire peut les remettre en place.
        <?php if (!peut($u, 'purger_corbeille')): ?>
            Seul un administrateur peut les vider pour de bon.
        <?php endif; ?>
    </p>
    <p class="aide">
        La corbeille ne se vide pas toute seule. Les elements qui sont la depuis plus de
        <?= JOURS_CORBEILLE_ANCIEN ?> jours sont signales (« ! la depuis N jours »), c'est a
        l'administrateur de decider.
    </p>
</div>

<nav class="onglets" aria-label="<?= e(t("Type d'element")) ?>">
    <?php foreach (TYPES_CORBEILLE as $cle => $libelle): ?>
        <a href="<?= e(url('/corbeille', ['type' => $cle])) ?>"<?= $type === $cle ? ' aria-current="page" class="actif"' : '' ?>>
            <?= e(t($libelle)) ?> <span class="nb">(<?= (int) $compteurs[$cle] ?>)</span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($total === 0): ?>
    <?= vue('partials/vide', [
        'titre' => $estLivre ? 'Aucun livre dans la corbeille.' : 'Aucun adherent dans la corbeille.',
        'texte' => "Des qu'un element est supprime, il arrive ici et peut etre restaure.",
        'liens' => [[$estLivre ? 'Aller au catalogue' : 'Voir les adherents', url($estLivre ? '/livres' : '/adherents')]],
    ]) ?>
<?php else: ?>
    <p class="compteur"><?= $total ?> element<?= $total > 1 ? 's' : '' ?> dans la corbeille</p>
    <table>
        <thead>
            <tr>
                <th><?= e(t($estLivre ? 'Livre' : 'Adherent')) ?></th>
                <th><?= e(t($estLivre ? 'Auteur / ISBN' : 'Carte / email')) ?></th>
                <th><?= e(t('Supprime le')) ?></th>
                <th><?= e(t('Par')) ?></th>
                <th><?= e(t('Actions')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($lignes as $l): ?>
            <?php $refus = raison_refus_purge($type, (int) $l['nb_lies']); ?>
            <tr>
                <td><?= e($l['libelle']) ?></td>
                <td>
                    <?php if ($estLivre): ?>
                        <?= e($l['auteur']) ?><br><small><?= e(isbn_lisible($l['isbn'])) ?></small>
                    <?php else: ?>
                        <?= e($l['numero_carte']) ?><br><small><?= e($l['email']) ?></small>
                    <?php endif; ?>
                </td>
                <td>
                    <?= e(date_fr($l['supprime_le'])) ?> <?= e(substr((string) $l['supprime_le'], 11, 5)) ?>
                    <?php if ((int) $l['jours'] >= JOURS_CORBEILLE_ANCIEN): ?>
                        <br><small class="vieux">! la depuis <?= (int) $l['jours'] ?> jours</small>
                    <?php endif; ?>
                </td>
                <td><?= e($l['par_qui'] ?? 'inconnu') ?></td>
                <td class="actions-ligne">
                    <?php if (peut($u, 'restaurer')): ?>
                        <form method="post" action="<?= e(url('/corbeille/' . $type . '/' . $l['id'] . '/restaurer')) ?>" class="en-ligne" data-envoi-unique>
                            <?= champ_csrf() ?>
                            <button type="submit" class="bouton petit"><?= e(t('Restaurer')) ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if (peut($u, 'purger_corbeille')): ?>
                        <?php if ($refus === null): ?>
                            <a class="bouton petit danger" href="<?= e(url('/corbeille/' . $type . '/' . $l['id'] . '/supprimer')) ?>"><?= e(t('Vider')) ?></a>
                        <?php else: ?>
                            <span class="aide">Vidage impossible : <?= e($refus) ?>.</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= vue('partials/pagination', ['page' => $page, 'pages' => $pages, 'chemin' => '/corbeille', 'params' => ['type' => $type]]) ?>
<?php endif; ?>
