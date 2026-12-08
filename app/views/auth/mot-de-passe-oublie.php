<section class="carte etroite">
    <h1>Mot de passe oublie</h1>
    <p>Saisissez l'adresse de votre compte. Si elle existe, vous recevrez un lien pour choisir un nouveau mot de passe (valable 1 heure).</p>

    <form method="post" action="<?= e(url('/mot-de-passe-oublie')) ?>" novalidate data-valider data-envoi-unique>
        <?= champ_csrf() ?>
        <div class="champ">
            <label for="email">Adresse email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email"
                   data-message-requis="Saisissez votre adresse email."
                   data-message-format="Saisissez une adresse email valide (ex : prenom@univ.example)."<?= attr_erreur($erreurs, 'email') ?>>
            <?= erreur_champ($erreurs, 'email') ?>
        </div>
        <div class="actions">
            <button type="submit" class="bouton">Envoyer le lien</button>
            <a href="<?= e(url('/connexion')) ?>">Annuler</a>
        </div>
    </form>
</section>
