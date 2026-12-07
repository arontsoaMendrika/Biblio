<?php
// message de retour (succes / erreur / info) : icone + mot + texte, jamais la couleur seule.
// Il reste affiche jusqu'a ce qu'on le ferme (pas de disparition automatique).
$types = [
    'succes' => ['&#10004;', 'Succes', 'status'],
    'erreur' => ['&#10006;', 'Erreur', 'alert'],
    'info' => ['&#8505;', 'Information', 'status'],
];
[$icone, $mot, $role] = $types[$type] ?? $types['info'];
?>
<div class="flash flash-<?= e($type) ?>" role="<?= $role ?>">
    <span class="flash-icone" aria-hidden="true"><?= $icone ?></span>
    <p class="flash-texte"><strong><?= e($mot) ?> :</strong> <?= e($message) ?></p>
    <button type="button" class="flash-fermer" data-fermer aria-label="Fermer ce message" hidden>&times;</button>
</div>
