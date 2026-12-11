<h1><?= e(t('Parametres')) ?></h1>
<p class="aide">Tous les reglages de votre compte sont sur cette page. Ils sont enregistres sur le serveur et vous les retrouvez a chaque connexion.</p>

<nav class="sommaire" aria-label="<?= e(t('Sections de la page')) ?>">
    <a href="#compte"><?= e(t('Mon compte')) ?></a>
    <a href="#preferences"><?= e(t('Preferences')) ?></a>
    <a href="#notifications"><?= e(t('Notifications')) ?></a>
</nav>

<?php // les sections "Informations personnelles" et "Mot de passe" (Mendrika) viennent ici ?>

<section class="carte" id="compte">
    <h2><?= e(t('Mon compte')) ?></h2>
    <dl class="infos">
        <dt><?= e(t('Adresse email')) ?></dt><dd><?= e($u['email']) ?></dd>
        <dt><?= e(t('Role')) ?></dt><dd><?= e($u['role']) ?> <small class="aide">(attribue par la bibliotheque, pas modifiable ici)</small></dd>
    </dl>

    <h3><?= e(t("Changer d'adresse email")) ?></h3>
    <?php if ($u['email_en_attente']): ?>
        <p class="flash flash-info" role="status">En attente de confirmation : <strong><?= e($u['email_en_attente']) ?></strong>. Ouvrez le lien recu sur cette adresse. En attendant, vous vous connectez toujours avec <?= e($u['email']) ?>.</p>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/parametres/email')) ?>" novalidate data-valider data-envoi-unique data-garde-saisie>
        <?= champ_csrf() ?>
        <div class="champ">
            <label for="nouvel_email"><?= e(t('Nouvelle adresse')) ?></label>
            <input type="email" id="nouvel_email" name="nouvel_email" value="<?= e($saisie['nouvel_email'] ?? '') ?>" required maxlength="190" autocomplete="email"
                   data-message-requis="Saisissez la nouvelle adresse."
                   data-message-format="Saisissez une adresse email valide (ex : prenom@univ.example)."<?= attr_erreur($erreurs, 'nouvel_email') ?>>
            <?= erreur_champ($erreurs, 'nouvel_email') ?>
        </div>
        <div class="champ">
            <label for="mot_de_passe_actuel"><?= e(t('Mot de passe actuel')) ?></label>
            <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel" required autocomplete="current-password"
                   data-message-requis="Retapez votre mot de passe pour confirmer que c'est bien vous."<?= attr_erreur($erreurs, 'mot_de_passe_actuel') ?>>
            <p class="aide">Pour changer d'adresse il faut retaper le mot de passe.</p>
            <?= erreur_champ($erreurs, 'mot_de_passe_actuel') ?>
        </div>
        <button type="submit" class="bouton"><?= e(t('Recevoir le lien de confirmation')) ?></button>
    </form>
</section>

<section class="carte" id="preferences">
    <h2><?= e(t('Preferences')) ?></h2>
    <form method="post" action="<?= e(url('/parametres/preferences')) ?>" data-envoi-unique>
        <?= champ_csrf() ?>
        <div class="champ">
            <label for="langue"><?= e(t('Langue du menu')) ?></label>
            <select id="langue" name="langue"<?= attr_erreur($erreurs, 'langue') ?>>
                <?php foreach (LANGUES as $code => $nom): ?>
                    <option value="<?= e($code) ?>"<?= $u['langue'] === $code ? ' selected' : '' ?>><?= e($nom) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="aide">Les libelles principaux (menu, titres, boutons, entetes de tableaux) sont traduits. Le detail des pages et les messages restent en francais.</p>
            <?= erreur_champ($erreurs, 'langue') ?>
        </div>
        <div class="champ">
            <label for="par_page"><?= e(t('Lignes par page dans les listes')) ?></label>
            <select id="par_page" name="par_page"<?= attr_erreur($erreurs, 'par_page') ?>>
                <?php foreach (CHOIX_PAR_PAGE as $n): ?>
                    <option value="<?= $n ?>"<?= (int) $u['par_page'] === $n ? ' selected' : '' ?>><?= $n ?></option>
                <?php endforeach; ?>
            </select>
            <?= erreur_champ($erreurs, 'par_page') ?>
        </div>
        <button type="submit" class="bouton"><?= e(t('Enregistrer')) ?></button>
    </form>
</section>

<section class="carte" id="notifications">
    <h2><?= e(t('Notifications')) ?></h2>
    <form method="post" action="<?= e(url('/parametres/notifications')) ?>" data-envoi-unique>
        <?= champ_csrf() ?>
        <div class="champ champ-case">
            <input type="checkbox" id="notif_rappel" name="notif_rappel" value="1"<?= (int) $u['notif_rappel'] ? ' checked' : '' ?>>
            <label for="notif_rappel">M'envoyer un rappel par email 2 jours avant la date de retour d'un livre</label>
        </div>
        <div class="champ champ-case">
            <input type="checkbox" id="notif_retard" name="notif_retard" value="1"<?= (int) $u['notif_retard'] ? ' checked' : '' ?>>
            <label for="notif_retard">M'avertir par email si un livre est en retard</label>
        </div>
        <?php if (!$u['adherent_id']): ?>
            <p class="aide">Votre compte n'a pas de carte d'adherent : vous ne recevrez ces emails que si une carte y est reliee.</p>
        <?php endif; ?>
        <button type="submit" class="bouton"><?= e(t('Enregistrer')) ?></button>
    </form>
</section>
