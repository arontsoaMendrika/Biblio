<?php
// Formulaire de recherche et de filtres du catalogue (besoin 4, Mandresy).
// A inclure dans la page catalogue de Mendrika : vue('livres/_filtres', ['f' => $f, 'categories' => toutes_categories()])
// Recherche "en direct" (app.js) : seulement si sa page met la liste dans <div id="resultats">
// et renvoie juste cette zone quand l'adresse contient partiel=1. Sinon le formulaire marche normalement (GET).
?>
<form id="form-catalogue" class="filtres carte" method="get" action="<?= e(url('/livres')) ?>" role="search" data-recherche-live data-cible="resultats">
    <div class="champ champ-recherche">
        <label for="q"><?= e(t('Titre, auteur ou ISBN')) ?></label>
        <input type="search" id="q" name="q" value="<?= e($f['q']) ?>" maxlength="100" placeholder="ex : etranger, Camus, 9782070360024" autocomplete="off">
    </div>
    <div class="champ">
        <label for="categorie"><?= e(t('Categorie')) ?></label>
        <select id="categorie" name="categorie">
            <option value=""><?= e(t('Toutes')) ?></option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['id']) ?>"<?= (int) $c['id'] === $f['categorie'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="champ champ-case">
        <label for="dispo"><?= e(t('Seulement les disponibles')) ?></label>
        <input type="checkbox" id="dispo" name="dispo" value="1"<?= $f['dispo'] === '1' ? ' checked' : '' ?>>
    </div>
    <?php if ($f['alerte'] !== ''): ?>
        <?php // on garde le filtre de l'alerte quand on relance une recherche dedans ?>
        <input type="hidden" name="alerte" value="<?= e($f['alerte']) ?>">
    <?php endif; ?>
    <div class="actions">
        <button type="submit" class="bouton"><?= e(t('Rechercher')) ?></button>
        <?php if (filtres_actifs($f)): ?>
            <a href="<?= e(url('/livres')) ?>"><?= e(t('Effacer les filtres')) ?></a>
        <?php endif; ?>
    </div>
</form>
