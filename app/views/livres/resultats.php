<?php if ($livres === []): ?>
    <?= vue('livres/_vide', ['f' => $f]) ?>
<?php else: ?>
    <p class="compteur">
        <?= $total ?> ouvrage<?= $total > 1 ? 's' : '' ?>
        — page <?= $page ?> sur <?= $pages ?>
    </p>
    <div class="liste-livres">
        <?php foreach ($livres as $livre): ?>
            <article class="carte">
                <h2><a href="<?= e(url('/livres/' . $livre['id'])) ?>"><?= e($livre['titre']) ?></a></h2>
                <p><?= e($livre['auteur']) ?><?= $livre['annee'] ? ' · ' . e($livre['annee']) : '' ?></p>
                <p><?= e($livre['categorie']) ?></p>
                <p class="dispo <?= (int) $livre['disponibles'] > 0 ? 'oui' : 'non' ?>">
                    <?= (int) $livre['disponibles'] > 0
                        ? e($livre['disponibles']) . ' exemplaire(s) disponible(s)'
                        : 'Aucun exemplaire disponible' ?>
                </p>
            </article>
        <?php endforeach; ?>
    </div>
    <?= vue('partials/pagination', [
        'page' => $page,
        'pages' => $pages,
        'chemin' => '/livres',
        'params' => $params,
    ]) ?>
<?php endif; ?>
