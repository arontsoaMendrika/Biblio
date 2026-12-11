<?php foreach (flash_lire() as $m): ?>
  <?php
    $type = in_array($m['type'], ['succes', 'info'], true) ? $m['type'] : 'erreur';
    $libelle = $type === 'succes' ? 'Succès :' : ($type === 'info' ? 'Information :' : 'Erreur :');
    $role = $type === 'erreur' ? 'alert' : 'status';
  ?>
  <div class="flash flash-<?= e($type) ?>" role="<?= e($role) ?>">
    <strong><?= e($libelle) ?></strong> <?= e($m['message']) ?>
  </div>
<?php endforeach; ?>
