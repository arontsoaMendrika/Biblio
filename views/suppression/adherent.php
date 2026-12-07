<?php $nom = $a['prenom'] . ' ' . $a['nom']; ?>
<?php if ($nonRendus > 0): ?>
    <section class="carte etroite large">
        <h1>Impossible de desactiver <?= e($nom) ?></h1>
        <div class="flash flash-erreur" role="alert">
            <?= e($nom) ?> a encore <?= $nonRendus ?> livre<?= $nonRendus > 1 ? 's' : '' ?> pas rendu<?= $nonRendus > 1 ? 's' : '' ?>. Enregistrez d'abord les retours.
        </div>
        <p><a class="bouton secondaire" href="<?= e(url('/adherents/' . $a['id'])) ?>">Retour a la fiche</a></p>
    </section>
<?php else: ?>
    <?= vue('partials/confirmation', [
        'question' => 'Desactiver la carte ' . $a['numero_carte'] . ' de ' . $nom . ' ?',
        'consequences' => [
            $nom . ' ne pourra plus emprunter de livre.',
            "Rien n'est efface : son historique de prets est garde (suppression logique).",
            'Vous pourrez reactiver la carte a tout moment depuis sa fiche.',
            "L'action sera notee dans le journal avec votre nom et l'heure.",
        ],
        'action' => '/adherents/' . $a['id'] . '/desactiver',
        'bouton' => 'Oui, desactiver la carte',
        'annuler' => '/adherents/' . $a['id'],
        'danger' => true,
    ]) ?>
<?php endif; ?>
