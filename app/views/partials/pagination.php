<?php
// $page, $pages, $chemin, $params (les filtres a garder dans les liens)
if ($pages <= 1) {
    return;
}
$lien = fn(int $p) => url($chemin, $params + ($p > 1 ? ['page' => $p] : []));
$debut = max(1, $page - 2);
$fin = min($pages, $page + 2);
?>
<nav class="pagination" aria-label="<?= e(t('Pagination')) ?>">
    <?php if ($page > 1): ?>
        <a href="<?= e($lien($page - 1)) ?>" rel="prev">&larr; Precedente</a>
    <?php endif; ?>
    <?php if ($debut > 1): ?>
        <a href="<?= e($lien(1)) ?>">1</a><?php if ($debut > 2): ?><span>…</span><?php endif; ?>
    <?php endif; ?>
    <?php for ($p = $debut; $p <= $fin; $p++): ?>
        <?php if ($p === $page): ?>
            <span aria-current="page" class="page-courante"><?= $p ?></span>
        <?php else: ?>
            <a href="<?= e($lien($p)) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($fin < $pages): ?>
        <?php if ($fin < $pages - 1): ?><span>…</span><?php endif; ?><a href="<?= e($lien($pages)) ?>"><?= $pages ?></a>
    <?php endif; ?>
    <?php if ($page < $pages): ?>
        <a href="<?= e($lien($page + 1)) ?>" rel="next">Suivante &rarr;</a>
    <?php endif; ?>
</nav>
