<section class="carte etroite">
    <h1>Choisir un nouveau mot de passe</h1>

    <form method="post" action="<?= e(url('/reinitialiser/' . $jeton)) ?>" novalidate data-valider data-envoi-unique>
        <?= champ_csrf() ?>
        <div class="champ">
            <label for="mot_de_passe">Nouveau mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required minlength="8" maxlength="72" autocomplete="new-password"
                   data-message-requis="Choisissez un mot de passe."
                   data-message-court="Le mot de passe doit faire au moins 8 caracteres."<?= attr_erreur($erreurs, 'mot_de_passe') ?>>
            <p class="aide">8 caracteres minimum.</p>
            <?= erreur_champ($erreurs, 'mot_de_passe') ?>
        </div>
        <div class="champ">
            <label for="confirmation">Retapez le mot de passe</label>
            <input type="password" id="confirmation" name="confirmation" required autocomplete="new-password"
                   data-identique-a="mot_de_passe"
                   data-message-requis="Retapez le mot de passe."
                   data-message-identique="Les deux mots de passe ne sont pas identiques."<?= attr_erreur($erreurs, 'confirmation') ?>>
            <?= erreur_champ($erreurs, 'confirmation') ?>
        </div>
        <div class="actions">
            <button type="submit" class="bouton">Enregistrer le mot de passe</button>
            <a href="<?= e(url('/connexion')) ?>">Annuler</a>
        </div>
    </form>
</section>
