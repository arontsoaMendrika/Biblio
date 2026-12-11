<?php
// confirmation generique avant une action qui se rattrape mal
// $question, $consequences (liste de phrases), $action (url du POST), $bouton, $annuler (url), $danger (bool)
?>
<section class="carte confirmation etroite large" role="alertdialog" aria-labelledby="question-confirmation">
    <h1 id="question-confirmation"><?= e($question) ?></h1>
    <?php if (!empty($consequences)): ?>
        <p>Ce qui va se passer :</p>
        <ul>
            <?php foreach ($consequences as $c): ?>
                <li><?= e($c) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form method="post" action="<?= e(url($action)) ?>" data-envoi-unique>
        <?= champ_csrf() ?>
        <input type="hidden" name="confirmer" value="oui">
        <div class="actions">
            <button type="submit" class="bouton<?= !empty($danger) ? ' danger' : '' ?>"><?= e($bouton) ?></button>
            <a class="bouton secondaire" href="<?= e(url($annuler)) ?>" autofocus><?= e(t('Annuler')) ?></a>
        </div>
    </form>
</section>
