<?php
$u = utilisateur_courant();
$messages = lire_flash();
?>
<!DOCTYPE html>
<html lang="<?= e(langue_courante()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> - Biblio</title>
    <link rel="stylesheet" href="<?= e(url('/css/style.css')) ?>">
</head>
<body>
<header class="entete">
    <a class="logo" href="<?= e(url('/')) ?>">Biblio</a>
    <nav class="menu" aria-label="<?= e(t('Menu principal')) ?>">
        <ul>
            <?php foreach (menu_pour($u) as $entree): ?>
                <li><a href="<?= e(url($entree['chemin'])) ?>"<?= est_actif($entree['chemin']) ? ' aria-current="page" class="actif"' : '' ?>><?= e(t($entree['libelle'])) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <div class="compte">
        <?php if ($u): ?>
            <span class="qui"><?= e(nom_affiche($u)) ?> <small>(<?= e($u['role']) ?>)</small></span>
            <form method="post" action="<?= e(url('/deconnexion')) ?>" class="en-ligne">
                <?= champ_csrf() ?>
                <button type="submit" class="lien"><?= e(t('Deconnexion')) ?></button>
            </form>
        <?php else: ?>
            <a href="<?= e(url('/connexion')) ?>"><?= e(t('Connexion')) ?></a>
        <?php endif; ?>
    </div>
</header>

<?php if (count($ariane) > 1): ?>
<nav class="ariane" aria-label="<?= e(t("Fil d'Ariane")) ?>">
    <ol>
        <?php foreach ($ariane as [$libelle, $chemin]): ?>
            <?php if ($chemin !== null): ?>
                <li><a href="<?= e(url($chemin)) ?>"><?= e(t($libelle)) ?></a></li>
            <?php else: ?>
                <li aria-current="page"><?= e(t($libelle)) ?></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
<?php endif; ?>

<main id="contenu">
    <?php foreach ($messages as $m): ?>
        <div class="flash flash-<?= e($m['type']) ?>"><?= e($m['message']) ?></div>
    <?php endforeach; ?>

    <?= $contenu ?>
</main>

<footer class="pied">
    Biblio - <?= e(t('bibliotheque universitaire')) ?> - projet binome ETU004081 / ETU004342
</footer>
<script src="<?= e(url('/js/app.js')) ?>"></script>
</body>
</html>
