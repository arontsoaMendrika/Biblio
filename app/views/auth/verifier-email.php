<section class="carte etroite">
    <h1>Confirmer mon adresse</h1>
    <p>Vous allez confirmer l'adresse <strong><?= e($email) ?></strong> pour votre compte Biblio.</p>
    <form method="post" action="<?= e(url('/verifier-email/' . $jeton)) ?>" data-envoi-unique>
        <?= champ_csrf() ?>
        <div class="actions">
            <button type="submit" class="bouton">Confirmer cette adresse</button>
            <a href="<?= e(url('/')) ?>">Annuler</a>
        </div>
    </form>
</section>
