<?php
// etat "liste vide" commun a toutes les listes (besoin 10)
// $titre, $texte (optionnel), $liens (optionnel : [[libelle, url], ...]), $icone (optionnel)
?>
<div class="etat-vide" role="status">
    <span class="etat-vide-icone" aria-hidden="true"><?= $icone ?? '&#128214;' ?></span>
    <div>
        <p class="etat-vide-titre"><?= e($titre) ?></p>
        <?php if (!empty($texte)): ?><p><?= e($texte) ?></p><?php endif; ?>
        <?php if (!empty($liens)): ?>
            <ul class="etat-vide-liens">
                <?php foreach ($liens as [$libelle, $lien]): ?>
                    <li><a href="<?= e($lien) ?>"><?= e($libelle) ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
