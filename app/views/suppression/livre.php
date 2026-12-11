<?php
// Confirmation : depuis le niveau 3 partie 2 on met le livre a la corbeille, on ne l'efface pas.
// $livre, $refus, $liens
$nbRendus = (int) $liens['total'] - (int) $liens['en_cours'];
?>
<?php if ($refus): ?>
    <section class="carte etroite large">
        <h1>Impossible de supprimer « <?= e($livre['titre']) ?> »</h1>
        <div class="flash flash-erreur" role="alert"><?= e($refus) ?></div>
        <p><a class="bouton secondaire" href="<?= e(url('/livres/' . $livre['id'])) ?>">Retour a la fiche du livre</a></p>
    </section>
<?php else: ?>
    <?= vue('partials/confirmation', [
        'question' => 'Mettre « ' . $livre['titre'] . ' » a la corbeille ?',
        'consequences' => array_values(array_filter([
            'Le livre « ' . $livre['titre'] . ' » de ' . $livre['auteur'] . ' (n° ' . $livre['id'] . ', ISBN ' . (isbn_lisible($livre['isbn']) ?: 'non renseigne') . ') sort du catalogue et ne peut plus etre prete.',
            $nbRendus > 0
                ? "Ses $nbRendus pret(s) deja rendu(s) ne bougent pas : l'historique des adherents reste complet."
                : "Il n'a jamais ete prete : aucun pret ni aucun adherent n'est touche.",
            "Rien n'est efface : il apparait dans la corbeille et un gestionnaire peut le restaurer.",
            "Seul un administrateur peut ensuite le vider pour de bon, depuis la corbeille.",
            "L'action sera notee dans le journal avec votre email et l'heure.",
        ])),
        'action' => '/livres/' . $livre['id'] . '/supprimer',
        'bouton' => 'Oui, mettre a la corbeille',
        'annuler' => '/livres/' . $livre['id'],
        'danger' => true,
    ]) ?>
<?php endif; ?>
