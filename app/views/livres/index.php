<h1>Catalogue</h1>
<?= vue('livres/_filtres', ['f' => $f, 'categories' => $categories]) ?>
<div id="resultats" aria-live="polite">
    <?= vue('livres/resultats', compact('f', 'livres', 'total', 'page', 'pages', 'parPage', 'params')) ?>
</div>
