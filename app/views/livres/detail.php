<section class="fiche">
    <div class="carte">
        <h1><?= e($livre['titre']) ?></h1>
        <dl class="infos">
            <dt>Auteur</dt><dd><?= e($livre['auteur']) ?></dd>
            <dt>Catégorie</dt><dd><?= e($livre['categorie']) ?></dd>
            <dt>Année</dt><dd><?= e($livre['annee'] ?: '—') ?></dd>
            <dt>ISBN</dt><dd><?= e(isbn_lisible($livre['isbn'])) ?></dd>
            <dt>Exemplaires disponibles</dt><dd><?= (int) $livre['disponibles'] ?> / <?= (int) $livre['exemplaires'] ?></dd>
            <?php if ($livre['prochain_retour']): ?>
                <dt>Prochain retour prévu</dt><dd><?= e(date_fr($livre['prochain_retour'])) ?></dd>
            <?php endif; ?>
        </dl>
        <?= vue('livres/_actions', ['livre' => $livre, 'u' => $u]) ?>
    </div>
    <aside class="disponibilite carte">
        <h2>Disponibilité</h2>
        <?php if ((int) $livre['disponibles'] > 0): ?>
            <p class="dispo oui"><?= (int) $livre['disponibles'] ?> exemplaire(s) disponible(s).</p>
        <?php else: ?>
            <p class="dispo non">Tous les exemplaires sont empruntés.</p>
        <?php endif; ?>
    </aside>
</section>

<?= vue('livres/_historique', ['historique' => $historique]) ?>
<p><a href="<?= e(url(chemin_retour_catalogue())) ?>">← Retour au catalogue</a></p>
