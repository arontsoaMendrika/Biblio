<?php
$champs = [
    'carte'              => ['Numéro de carte de l\'adhérent', 'text', 'Exemple : C0004'],
    'livre'              => ['Identifiant ou ISBN du livre', 'text', 'Exemple : 10 ou 9782000000010'],
    'date_retour_prevue' => ['Date de retour prévue (' . (int) $dureeMax . ' jours maximum)', 'date', ''],
];
?>
<p class="fil"><a href="/emprunts">Emprunts</a> › <?= e($titreForm) ?></p>
<h1><?= e($titreForm) ?></h1>

<?php if (!empty($erreurs)): ?>
  <p class="flash flash-erreur" role="alert"><strong>Erreur :</strong> le formulaire contient <?= count($erreurs) ?> erreur(s). Corrigez-les puis réessayez.</p>
<?php endif; ?>

<?php // data-garde-saisie : en cas de coupure reseau la page ne bouge pas, la saisie reste
      // champ_envoi() : cle unique de cet envoi, pour qu'un nouvel essai ne cree pas 2 prets ?>
<form method="post" action="<?= e($action) ?>" novalidate data-garde-saisie data-envoi-unique>
  <?= csrf_champ() ?>
  <?= champ_envoi($donnees['_envoi'] ?? null) ?>
  <?php foreach ($champs as $nom => [$libelle, $type, $aide]): ?>
    <div class="champ">
      <label for="<?= $nom ?>"><?= e($libelle) ?> *</label>
      <input id="<?= $nom ?>" name="<?= $nom ?>" type="<?= $type ?>" required
             value="<?= ancien($donnees, $nom) ?>"
             <?= isset($erreurs[$nom]) ? 'aria-invalid="true" aria-describedby="err-' . $nom . '"' : '' ?>>
      <?php if ($aide !== ''): ?><small><?= e($aide) ?></small><?php endif; ?>
      <?php if (isset($erreurs[$nom])): ?>
        <p class="erreur-champ" id="err-<?= $nom ?>" role="alert"><?= e($erreurs[$nom]) ?></p>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <p class="actions">
    <button type="submit" class="btn btn-principal" data-chargement="Enregistrement…">Enregistrer le prêt</button>
    <a class="btn" href="<?= e($retour) ?>">Annuler</a>
  </p>
</form>
