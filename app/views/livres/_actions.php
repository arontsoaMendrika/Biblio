<?php
// Actions sur un livre selon les droits (besoin 5, Mandresy), pour la fiche de Mendrika :
// vue('livres/_actions', ['livre' => livre_par_id($id), 'u' => utilisateur_courant()])
// Cacher un bouton ne protege rien : les routes reverifient les droits de leur cote.
?>
<div class="actions">
    <?php if (peut($u, 'gerer_prets')): ?>
        <?php if ((int) $livre['disponibles'] > 0): ?>
            <a class="bouton" href="<?= e(url('/emprunts/nouveau', ['livre' => $livre['id']])) ?>">Enregistrer un pret</a>
        <?php else: ?>
            <span class="bouton" aria-disabled="true" title="Tous les exemplaires sont pretes">Enregistrer un pret</span>
        <?php endif; ?>
    <?php elseif ($u): ?>
        <p class="aide">Pour emprunter ce livre, passez au guichet avec votre carte d'adherent.</p>
    <?php else: ?>
        <p class="aide"><a href="<?= e(url('/connexion')) ?>">Connectez-vous</a> pour suivre vos emprunts.</p>
    <?php endif; ?>
    <?php if (peut($u, 'supprimer_livre')): ?>
        <a class="bouton danger" href="<?= e(url('/livres/' . $livre['id'] . '/supprimer')) ?>">Supprimer definitivement</a>
    <?php endif; ?>
</div>
