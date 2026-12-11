<?php
// Etat vide du catalogue (besoins 4 et 10, Mandresy) : a afficher par la page de Mendrika
// quand sa requete ne trouve aucun ouvrage. vue('livres/_vide', ['f' => $f])
// Avec des filtres on dit lesquels et on propose de les enlever, sans filtre c'est que le catalogue est vide.
?>
<?php if (filtres_actifs($f)): ?>
    <?php
    $liens = [];
    if ($f['dispo'] === '1') {
        $liens[] = ['Afficher aussi les ouvrages deja empruntes', url('/livres', params_filtres($f, ['dispo', 'page']))];
    }
    if ($f['alerte'] === 'stock_bas') {
        $liens[] = ['Voir tous les ouvrages, pas seulement ceux en stock bas', url('/livres', params_filtres($f, ['alerte', 'page']))];
    }
    if ($f['categorie'] > 0) {
        $liens[] = ['Chercher dans toutes les categories', url('/livres', params_filtres($f, ['categorie', 'page']))];
    }
    $liens[] = ['Voir tout le catalogue', url('/livres')];
    ?>
    <?= vue('partials/vide', [
        'titre' => 'Aucun ouvrage ne correspond'
            . ($f['q'] !== '' ? ' a « ' . $f['q'] . ' »' : ' a ces filtres')
            . ($f['dispo'] === '1' ? ' parmi les ouvrages disponibles' : '')
            . ($f['alerte'] === 'stock_bas' ? ' parmi les ouvrages en stock bas' : '') . '.',
        'texte' => "Verifiez l'orthographe, ou essayez seulement un mot du titre ou le nom de l'auteur.",
        'liens' => $liens,
    ]) ?>
<?php else: ?>
    <?= vue('partials/vide', [
        'titre' => 'Le catalogue est vide pour le moment.',
        'texte' => "Les ouvrages apparaitront ici des qu'un bibliothecaire les aura ajoutes.",
    ]) ?>
<?php endif; ?>
