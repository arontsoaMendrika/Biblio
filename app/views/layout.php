<?php
// Layout commun a toutes les pages. Utilise par rendre() (Mandresy) et par
// BaseController::afficher() de Mendrika (Flight::render('layout', ['titre' => ...])),
// donc $ariane peut ne pas etre donne : les pages adherents ont leur propre fil (.fil).
$u = utilisateur_courant();
$messages = flash_lire();
$titre = $titre ?? 'Biblio';
$ariane = $ariane ?? [];
?>
<!DOCTYPE html>
<html lang="<?= e(langue_courante()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> - Biblio</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="<?= e(url('/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/css/style.css')) ?>">
</head>
<body>
<a class="lien-evitement" href="#contenu"><?= e(t('Aller au contenu')) ?></a>

<!-- indicateur de chargement et message si le serveur repond pas (besoin 10, gere par app.js) -->
<div id="chargement" class="chargement" role="status" aria-live="polite" data-ping="<?= e(url('/ping')) ?>" hidden>
    <span class="roue" aria-hidden="true"></span>
    <span class="chargement-texte">Chargement...</span>
    <button type="button" class="bouton petit" data-reessayer hidden>Reessayer</button>
    <button type="button" class="bouton secondaire petit" data-annuler-chargement hidden>Fermer</button>
</div>
<div id="hors-ligne" class="bandeau-hors-ligne" role="alert" hidden>
    <span aria-hidden="true">&#9888;</span> Vous etes hors ligne : les pages et les formulaires ne marcheront pas tant que la connexion n'est pas revenue.
</div>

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

<main id="contenu" tabindex="-1">
    <?php foreach ($messages as $m): ?>
        <?= vue('partials/message', ['type' => $m['type'], 'message' => $m['message']]) ?>
    <?php endforeach; ?>

    <?= $contenu ?>
</main>

<footer class="pied">
    Biblio - <?= e(t('bibliotheque universitaire')) ?> - projet binome ETU004081 / ETU004342
</footer>
<!-- nonce obligatoire : la politique CSP de Mendrika (SecurityHeadersMiddleware) bloque les scripts sans -->
<script src="<?= e(url('/js/app.js')) ?>" nonce="<?= e((string) Flight::get('csp_nonce')) ?>" defer></script>
</body>
</html>
