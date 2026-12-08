<?php
// Historique des prets d'un livre (besoin 5, Mandresy), pour la fiche de Mendrika :
// vue('livres/_historique', ['historique' => historique_livre($livre['id'], utilisateur_courant())])
// Un etudiant ne voit pas les noms des autres lecteurs, seulement "Vous" pour ses propres prets.
?>
<section class="carte">
    <h2>Historique des prets</h2>
    <?php if ($historique['total'] === 0): ?>
        <?= vue('partials/vide', ['icone' => '&#128218;', 'titre' => "Ce livre n'a encore jamais ete emprunte.", 'texte' => 'Les prets apparaitront ici, du plus recent au plus ancien.']) ?>
    <?php else: ?>
        <p class="compteur">
            <?= $historique['total'] ?> pret<?= $historique['total'] > 1 ? 's' : '' ?> au total<?= $historique['total'] > count($historique['lignes']) ? ', voici les ' . count($historique['lignes']) . ' derniers' : '' ?>.
            <?php if (!$historique['voirNoms']): ?>Les noms des lecteurs ne sont pas affiches.<?php endif; ?>
        </p>
        <table>
            <thead>
                <tr>
                    <th>Emprunte le</th><th>Retour prevu</th><th>Rendu le</th><th>Statut</th>
                    <th><?= $historique['voirNoms'] ? 'Adherent' : 'Lecteur' ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($historique['lignes'] as $h): ?>
                <tr>
                    <td><?= e(date_fr($h['date_emprunt'])) ?></td>
                    <td><?= e(date_fr($h['date_retour_prevue'])) ?></td>
                    <td><?= e(date_fr($h['date_retour_effective']) ?: '-') ?></td>
                    <td><span class="statut statut-<?= e($h['statut']) ?>"><?= e(libelle_statut($h['statut'])) ?></span></td>
                    <td>
                        <?php if ($historique['voirNoms']): ?>
                            <a href="<?= e(url('/adherents/' . $h['adherent_id'])) ?>"><?= e($h['prenom'] . ' ' . $h['nom']) ?></a> <small>(<?= e($h['numero_carte']) ?>)</small>
                        <?php elseif ((int) $h['est_moi']): ?>
                            <a href="<?= e(url('/emprunts/' . $h['id'])) ?>">Vous</a>
                        <?php else: ?>
                            Un lecteur
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
