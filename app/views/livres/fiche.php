<p><a href="<?= e(url_retour_catalogue()) ?>">&larr; Retour au catalogue</a></p>

<div class="fiche">
    <section class="carte">
        <h1><?= e($livre['titre']) ?></h1>
        <dl class="infos">
            <dt>Auteur</dt><dd><?= e($livre['auteur']) ?></dd>
            <dt>Categorie</dt><dd><a href="<?= e(url('/livres', ['categorie' => $livre['categorie_id']])) ?>"><?= e($livre['categorie']) ?></a></dd>
            <dt>Annee</dt><dd><?= e($livre['annee'] ?: 'non renseignee') ?></dd>
            <dt>ISBN</dt><dd><?= e(isbn_lisible($livre['isbn']) ?: 'non renseigne') ?></dd>
            <dt>Exemplaires</dt><dd><?= (int) $livre['exemplaires'] ?></dd>
        </dl>
    </section>

    <aside class="carte disponibilite">
        <h2>Disponibilite</h2>
        <?php if ((int) $livre['disponibles'] > 0): ?>
            <p class="dispo oui"><?= (int) $livre['disponibles'] ?> exemplaire<?= $livre['disponibles'] > 1 ? 's' : '' ?> disponible<?= $livre['disponibles'] > 1 ? 's' : '' ?> sur <?= (int) $livre['exemplaires'] ?></p>
        <?php else: ?>
            <p class="dispo non">Aucun exemplaire disponible</p>
            <?php if ($livre['prochain_retour']): ?>
                <p>Prochain retour prevu le <?= e(date_fr($livre['prochain_retour'])) ?>.</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php // ---- actions selon les droits (les routes reverifient de leur cote) ---- ?>
        <div class="actions">
            <?php if (peut($u, 'gerer_prets')): ?>
                <?php if ((int) $livre['disponibles'] > 0): ?>
                    <a class="bouton" href="<?= e(url('/emprunts/nouveau', ['livre' => $livre['id']])) ?>">Enregistrer un pret</a>
                <?php else: ?>
                    <span class="bouton" aria-disabled="true" title="Tous les exemplaires sont pretes">Enregistrer un pret</span>
                <?php endif; ?>
            <?php elseif ($u): ?>
                <p class="aide">Pour emprunter ce livre, passez au guichet avec votre carte d'adherent.</p>
            <?php else: ?>
                <p class="aide"><a href="<?= e(url('/connexion')) ?>">Connectez-vous</a> pour suivre vos emprunts.</p>
            <?php endif; ?>
            <?php if (peut($u, 'supprimer_livre')): ?>
                <a class="bouton danger" href="<?= e(url('/livres/' . $livre['id'] . '/supprimer')) ?>">Supprimer definitivement</a>
            <?php endif; ?>
        </div>
    </aside>
</div>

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
