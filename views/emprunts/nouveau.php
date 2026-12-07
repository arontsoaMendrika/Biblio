<section class="carte etroite large">
    <h1>Nouveau pret</h1>
    <p class="aide">Tous les champs sont obligatoires. Un pret dure <?= DUREE_PRET_DEFAUT ?> jours par defaut, <?= DUREE_PRET_MAX ?> jours maximum, et un adherent peut avoir <?= MAX_PRETS_EN_COURS ?> livres en meme temps.</p>

    <?php if ($erreurs): ?>
        <div class="flash flash-erreur" role="alert" tabindex="-1" id="resume-erreurs">
            Le pret n'a pas ete enregistre, corrigez <?= count($erreurs) > 1 ? 'les ' . count($erreurs) . ' champs signales' : 'le champ signale' ?> ci-dessous.
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/emprunts')) ?>" novalidate data-valider data-envoi-unique>
        <?= champ_csrf() ?>
        <input type="hidden" name="jeton_formulaire" value="<?= e($jeton) ?>">

        <div class="champ">
            <label for="livre">Livre (numero ou ISBN)</label>
            <input type="text" id="livre" name="livre" value="<?= e($saisie['livre']) ?>" required maxlength="20"
                   pattern="[0-9\s-]{1,20}" inputmode="numeric"
                   data-message-requis="Indiquez le livre (son numero ou son ISBN)."
                   data-message-format="Le numero ou l'ISBN ne contient que des chiffres (et des tirets)."<?= attr_erreur($erreurs, 'livre') ?>>
            <?php if ($livre && empty($erreurs['livre'])): ?>
                <p class="aide">&rarr; <?= e($livre['titre']) ?> (<?= e($livre['auteur']) ?>), <?= (int) $livre['disponibles'] ?> exemplaire<?= $livre['disponibles'] > 1 ? 's' : '' ?> disponible<?= $livre['disponibles'] > 1 ? 's' : '' ?></p>
            <?php endif; ?>
            <?= erreur_champ($erreurs, 'livre') ?>
        </div>

        <div class="champ">
            <label for="carte">Numero de carte de l'adherent</label>
            <input type="text" id="carte" name="carte" value="<?= e($saisie['carte']) ?>" required maxlength="10"
                   pattern="[Cc][0-9]{4,}" placeholder="C0001" autocomplete="off"
                   data-message-requis="Indiquez le numero de carte de l'adherent."
                   data-message-format="Le numero de carte commence par C suivi de chiffres (ex : C0001)."<?= attr_erreur($erreurs, 'carte') ?>>
            <?= erreur_champ($erreurs, 'carte') ?>
        </div>

        <div class="champ">
            <label for="date_retour_prevue">A rendre au plus tard le</label>
            <input type="date" id="date_retour_prevue" name="date_retour_prevue" value="<?= e($saisie['date_retour_prevue']) ?>" required
                   min="<?= e($dateMin) ?>" max="<?= e($dateMax) ?>"
                   data-message-requis="Indiquez la date de retour prevue."
                   data-message-min="La date de retour doit etre apres aujourd'hui."
                   data-message-max="Un pret dure <?= DUREE_PRET_MAX ?> jours maximum (au plus tard le <?= e(date_fr($dateMax)) ?>)."<?= attr_erreur($erreurs, 'date_retour_prevue') ?>>
            <?= erreur_champ($erreurs, 'date_retour_prevue') ?>
        </div>

        <div class="actions">
            <button type="submit" class="bouton">Enregistrer le pret</button>
            <a href="<?= e($livre ? url('/livres/' . $livre['id']) : url('/emprunts')) ?>">Annuler</a>
        </div>
    </form>
</section>
