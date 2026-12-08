<?php
$champs = [
    'nom'       => ['Nom', 'text', true],
    'prenom'    => ['Prénom', 'text', true],
    'email'     => ['E-mail', 'email', true],
    'telephone' => ['Téléphone (facultatif)', 'tel', false],
];
?>
<p class="fil"><a href="/adherents">Adhérents</a> › <?= e($titreForm) ?></p>
<h1><?= e($titreForm) ?></h1>

<?php if (!empty($erreurs)): ?>
  <p class="flash flash-erreur" role="alert"><strong>✖ Erreur :</strong> le formulaire contient <?= count($erreurs) ?> erreur(s). Corrigez-les puis réessayez.</p>
<?php endif; ?>

<?php if (!empty($donnees['numero_carte'])): ?>
  <p>Numéro de carte : <strong><?= e($donnees['numero_carte']) ?></strong> (attribué automatiquement)</p>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_champ() ?>
  <?php foreach ($champs as $nom => [$libelle, $type, $requis]): ?>
    <div class="champ">
      <label for="<?= $nom ?>"><?= e($libelle) ?><?= $requis ? ' *' : '' ?></label>
      <input id="<?= $nom ?>" name="<?= $nom ?>" type="<?= $type ?>"
             value="<?= ancien($donnees, $nom) ?>"
             <?= $requis ? 'required' : '' ?>
             <?= isset($erreurs[$nom]) ? 'aria-invalid="true" aria-describedby="err-' . $nom . '"' : '' ?>>
      <?php if (isset($erreurs[$nom])): ?>
        <p class="erreur-champ" id="err-<?= $nom ?>" role="alert">✖ <?= e($erreurs[$nom]) ?></p>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <p class="actions">
    <button type="submit" class="btn btn-principal" data-chargement="Enregistrement…">Enregistrer</button>
    <a class="btn" href="<?= e($retour) ?>">Annuler</a>
  </p>
</form>
