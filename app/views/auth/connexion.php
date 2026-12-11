<section class="carte etroite">
    <h1>Connexion</h1>

    <?php if (!empty($erreurs['identifiants'])): ?>
        <p class="flash flash-erreur" role="alert"><?= e($erreurs['identifiants']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/connexion')) ?>" novalidate data-valider data-envoi-unique>
        <?= champ_csrf() ?>
        <div class="champ">
            <label for="email">Adresse email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="username"
                   data-message-requis="Saisissez votre adresse email."
                   data-message-format="Saisissez une adresse email valide."<?= attr_erreur($erreurs, 'email') ?>>
            <?= erreur_champ($erreurs, 'email') ?>
        </div>

        <div class="champ">
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password"
                   data-message-requis="Saisissez votre mot de passe."<?= attr_erreur($erreurs, 'mot_de_passe') ?>>
            <?= erreur_champ($erreurs, 'mot_de_passe') ?>
        </div>

        <div class="actions">
            <button type="submit" class="bouton">Se connecter</button>
            <a href="<?= e(url('/mot-de-passe-oublie')) ?>">Mot de passe oublié ?</a>
        </div>
    </form>
</section>
