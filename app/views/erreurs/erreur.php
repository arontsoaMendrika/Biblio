<section class="page-erreur">
    <p class="code-erreur"><?= e($code) ?></p>
    <h1><?= e($titre) ?></h1>
    <p><?= e($message) ?></p>
    <p>
        <a class="bouton" href="<?= e(url('/')) ?>">Retour a l'accueil</a>
        <a class="bouton secondaire" href="<?= e(url('/livres')) ?>">Voir le catalogue</a>
    </p>
</section>
