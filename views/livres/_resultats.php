<?php if ($total === 0): ?>
    <div class="etat-vide">
        <?php if (filtres_actifs($f)): ?>
            <?php
            $message = 'Aucun ouvrage ne correspond'
                . ($f['q'] !== '' ? ' a « ' . $f['q'] . ' »' : ' a ces filtres')
                . ($f['dispo'] === '1' ? ' parmi les ouvrages disponibles' : '') . '.';
            ?>
            <p class="etat-vide-titre"><?= e($message) ?></p>
            <ul>
                <li>Verifiez l'orthographe, ou essayez seulement un mot du titre ou le nom de l'auteur.</li>
                <?php if ($f['dispo'] === '1'): ?>
                    <li><a href="<?= e(url('/livres', params_filtres($f, ['dispo', 'page']))) ?>">Afficher aussi les ouvrages deja empruntes</a></li>
                <?php endif; ?>
                <?php if ($f['categorie'] > 0): ?>
                    <li><a href="<?= e(url('/livres', params_filtres($f, ['categorie', 'page']))) ?>">Chercher dans toutes les categories</a></li>
                <?php endif; ?>
                <li><a href="<?= e(url('/livres')) ?>">Voir tout le catalogue</a></li>
            </ul>
        <?php else: ?>
            <p class="etat-vide-titre">Le catalogue est vide pour le moment.</p>
            <p>Les ouvrages apparaitront ici des qu'un bibliothecaire les aura ajoutes.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="compteur">
        <?= $total ?> ouvrage<?= $total > 1 ? 's' : '' ?><?= filtres_actifs($f) ? ' trouve' . ($total > 1 ? 's' : '') : ' au catalogue' ?>
        <?php if ($pages > 1): ?> - page <?= $page ?> sur <?= $pages ?><?php endif; ?>
    </p>
    <table class="catalogue">
        <thead>
            <tr><th>Titre</th><th>Auteur</th><th>Categorie</th><th>Annee</th><th>Disponibilite</th></tr>
        </thead>
        <tbody>
        <?php foreach ($livres as $l): ?>
            <tr>
                <td><a href="<?= e(url('/livres/' . $l['id'])) ?>"><?= e($l['titre']) ?></a></td>
                <td><?= e($l['auteur']) ?></td>
                <td><?= e($l['categorie']) ?></td>
                <td><?= e($l['annee']) ?></td>
                <td>
                    <?php if ((int) $l['disponibles'] > 0): ?>
                        <span class="dispo oui">Disponible (<?= (int) $l['disponibles'] ?>/<?= (int) $l['exemplaires'] ?>)</span>
                    <?php else: ?>
                        <span class="dispo non">Indisponible</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= vue('partials/pagination', ['page' => $page, 'pages' => $pages, 'chemin' => '/livres', 'params' => params_filtres($f, ['page'])]) ?>
<?php endif; ?>
