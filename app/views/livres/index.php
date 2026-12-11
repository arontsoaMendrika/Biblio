<h1><?= e(t('Catalogue')) ?></h1>
<?php if ($f['alerte'] === 'stock_bas'): ?>
    <?php // on arrive depuis l'alerte du tableau de bord : on dit pourquoi la liste est filtree ?>
    <p class="bandeau-alerte" role="status">
        <span class="picto" aria-hidden="true">!</span>
        <strong>Stock bas :</strong> seuls les ouvrages qui ont atteint leur seuil d'alerte sont
        affiches (plus aucun exemplaire disponible, ou le seuil propre a l'ouvrage).
        <a href="<?= e(url('/livres', params_filtres($f, ['alerte', 'page']))) ?>">Voir tout le catalogue</a>
    </p>
<?php endif; ?>
<?= vue('livres/_filtres', ['f' => $f, 'categories' => $categories]) ?>
<div id="resultats" aria-live="polite">
    <?= vue('livres/resultats', compact('f', 'livres', 'total', 'page', 'pages', 'parPage', 'params')) ?>
</div>
