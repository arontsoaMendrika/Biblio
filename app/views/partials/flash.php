<?php foreach (flash_lire() as $m): ?>
  <?php $ok = $m['type'] === 'succes'; ?>
  <div class="flash <?= $ok ? 'flash-succes' : 'flash-erreur' ?>" role="<?= $ok ? 'status' : 'alert' ?>">
    <strong><?= $ok ? 'Succès :' : 'Erreur :' ?></strong> <?= e($m['message']) ?>
  </div>
<?php endforeach; ?>
