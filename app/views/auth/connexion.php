<section class="carte etroite">
    <h1>Connexion</h1>

    <?php if ($erreur): ?>
        <?= vue('partials/message', ['type' => 'erreur', 'message' => $erreur]) ?>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/connexion')) ?>" data-envoi-unique>
        <?= champ_csrf() ?>
        <div class="champ">
            <label for="email">Adresse email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus>
        </div>
        <div class="champ">
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password">
        </div>
        <div class="actions">
            <button type="submit" class="bouton">Se connecter</button>
            <a href="<?= e(url('/mot-de-passe-oublie')) ?>">Mot de passe oublie ?</a>
        </div>
    </form>
</section>
