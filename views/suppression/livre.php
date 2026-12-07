<?php if ($refus): ?>
    <section class="carte etroite large">
        <h1>Impossible de supprimer « <?= e($livre['titre']) ?> »</h1>
        <div class="flash flash-erreur" role="alert"><?= e($refus) ?></div>
        <p><a class="bouton secondaire" href="<?= e(url('/livres/' . $livre['id'])) ?>">Retour a la fiche du livre</a></p>
    </section>
<?php else: ?>
    <?= vue('partials/confirmation', [
        'question' => 'Supprimer definitivement « ' . $livre['titre'] . ' » ?',
        'consequences' => [
            'Le livre « ' . $livre['titre'] . ' » de ' . $livre['auteur'] . ' (n° ' . $livre['id'] . ', ISBN ' . (isbn_lisible($livre['isbn']) ?: 'non renseigne') . ') sera efface de la base, avec ses ' . $livre['exemplaires'] . ' exemplaire(s).',
            "Il n'a jamais ete prete : aucun pret ni aucun adherent n'est touche.",
            "Cette action est definitive : il n'y a pas de corbeille pour une suppression definitive.",
            "L'action sera notee dans le journal avec votre nom et l'heure.",
        ],
        'action' => '/livres/' . $livre['id'] . '/supprimer',
        'bouton' => 'Oui, supprimer definitivement',
        'annuler' => '/livres/' . $livre['id'],
        'danger' => true,
    ]) ?>
<?php endif; ?>
