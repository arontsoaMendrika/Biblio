<?php
// $chiffres, $evolution et $categories viennent des requetes d'agregation de Mendrika :
// null tant qu'elles n'existent pas (voir app/routes/tableau.php), la partie concernee est alors cachee.
$c = $chiffres;
$aJour = $p['au'] === $aujourdhui; // les listes montrent la situation d'aujourd'hui
$auLe = 'au ' . date_fr($p['au']);
$surPeriode = 'du ' . date_fr($p['du']) . ' au ' . date_fr($p['au']);
?>
<div class="entete-page">
    <h1><?= e(t('Tableau de bord')) ?></h1>
    <p class="aide">Periode : <strong><?= e($p['libelle']) ?></strong> (<?= e($surPeriode) ?>). Calcule le <?= e(date('d/m/Y \a H:i')) ?> en <?= (int) $dureeMs ?> ms.</p>
</div>

<!-- filtres sur une ligne, au dessus des chiffres -->
<form class="filtres carte" method="get" action="<?= e(url('/tableau-de-bord')) ?>">
    <div class="champ">
        <label for="periode"><?= e(t('Periode')) ?></label>
        <select id="periode" name="periode">
            <?php foreach (PERIODES as $cle => $libelle): ?>
                <option value="<?= e($cle) ?>"<?= $p['cle'] === (string) $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <fieldset class="champ dates-perso">
        <legend>ou dates precises</legend>
        <label for="du">Du</label>
        <input type="date" id="du" name="du" value="<?= $p['cle'] === 'perso' ? e($p['du']) : '' ?>" max="<?= e($aujourdhui) ?>">
        <label for="au">au</label>
        <input type="date" id="au" name="au" value="<?= $p['cle'] === 'perso' ? e($p['au']) : '' ?>" max="<?= e($aujourdhui) ?>">
    </fieldset>
    <div class="actions">
        <button type="submit" class="bouton"><?= e(t('Afficher')) ?></button>
    </div>
</form>

<?php if ($c === null || $evolution === null || $categories === null): ?>
    <?= vue('partials/vide', [
        'titre' => 'Une partie des chiffres et des graphiques n\'est pas encore disponible.',
        'texte' => 'Les calculs sur les ouvrages et les prets ne sont pas encore branches. Les alertes et les raccourcis plus bas marchent deja.',
    ]) ?>
<?php endif; ?>

<?php if ($c !== null): ?>
<!-- les 3 chiffres prioritaires, visibles sans defiler -->
<section class="tuiles" aria-label="<?= e(t('Chiffres principaux')) ?>">
    <article class="tuile">
        <h2 class="tuile-label"><?= e(t('Prets en cours (dans les temps)')) ?></h2>
        <p class="tuile-valeur"><?= nombre($c['en_cours']) ?></p>
        <p class="tuile-source"><?= e($auLe) ?> · source : table emprunts</p>
        <?php if ($aJour): ?><a href="<?= e(url('/emprunts', ['statut' => 'en_cours'])) ?>"><?= e(t('Voir la liste')) ?></a><?php endif; ?>
    </article>
    <article class="tuile tuile-critique">
        <h2 class="tuile-label"><?= e(t('Prets en retard')) ?></h2>
        <p class="tuile-valeur"><?= nombre($c['en_retard']) ?></p>
        <p class="tuile-source"><?= e($auLe) ?> · source : table emprunts</p>
        <?php if ($aJour): ?><a href="<?= e(url('/emprunts', ['statut' => 'retard'])) ?>"><?= e(t('Voir la liste')) ?></a><?php endif; ?>
    </article>
    <article class="tuile">
        <h2 class="tuile-label"><?= e(t('Ouvrages au catalogue')) ?></h2>
        <p class="tuile-valeur"><?= nombre($c['ouvrages']) ?></p>
        <p class="tuile-source"><?= e($auLe) ?> · source : table livres<?php if ($aJour): ?> · dont <?= nombre($nbIndisponibles) ?> indisponible<?= $nbIndisponibles > 1 ? 's' : '' ?> aujourd'hui<?php endif; ?></p>
        <?php if ($aJour): ?><a href="<?= e(url('/livres')) ?>"><?= e(t('Voir le catalogue')) ?></a><?php endif; ?>
    </article>
</section>

<section class="tuiles secondaires" aria-label="Activite sur la periode">
    <article class="tuile">
        <h2 class="tuile-label"><?= e(t('Nouveaux prets sur la periode')) ?></h2>
        <p class="tuile-valeur"><?= nombre($c['prets_periode']) ?></p>
        <p class="tuile-source"><?= e($surPeriode) ?> · source : table emprunts</p>
    </article>
    <article class="tuile">
        <h2 class="tuile-label"><?= e(t('Retours sur la periode')) ?></h2>
        <p class="tuile-valeur"><?= nombre($c['retours_periode']) ?></p>
        <p class="tuile-source"><?= e($surPeriode) ?> · dont <?= nombre($c['retours_tardifs']) ?> rendu<?= $c['retours_tardifs'] > 1 ? 's' : '' ?> en retard · source : table emprunts</p>
    </article>
</section>
<?php endif; ?>

<?php if ($evolution !== null || $categories !== null): ?>
<div class="graphiques">
    <?php if ($evolution !== null): ?>
    <?php $g = $evolution['granularite']; $tranches = $evolution['tranches']; ?>
    <section class="carte viz">
        <h2>Prets et retards, par <?= e($g) ?></h2>
        <p class="aide">Prets comptes a la date d'emprunt, retards comptes a la date ou le livre devait etre rendu (rendu en retard ou toujours pas rendu).</p>
        <?php if ($g !== 'jour'): ?>
            <p class="aide">Le premier et le dernier point ne comptent qu'une partie <?= $g === 'mois' ? 'du mois' : 'de la semaine' ?> (la periode commence le <?= e(date_fr($p['du'])) ?> et s'arrete le <?= e(date_fr($p['au'])) ?>), ils sont donc plus bas que les autres.</p>
        <?php endif; ?>
        <ul class="viz-legende">
            <li><span class="viz-cle serie-1" aria-hidden="true"></span> Prets</li>
            <li><span class="viz-cle serie-2" aria-hidden="true"></span> Retards</li>
        </ul>
        <?php
        $etiquettes = []; $infos = []; $prets = []; $retardsSerie = [];
        foreach ($tranches as $date => $v) {
            $etiquettes[] = etiquette_tranche($date, $g);
            $infos[] = ucfirst(etiquette_tranche($date, $g, false)) . ' : ' . $v['prets'] . ' pret(s), ' . $v['retards'] . ' retard(s)';
            $prets[] = $v['prets'];
            $retardsSerie[] = $v['retards'];
        }
        echo svg_courbes('courbe', "Evolution des prets et des retards $surPeriode", $etiquettes, $infos, [
            ['nom' => 'Prets', 'classe' => 'serie-1', 'valeurs' => $prets],
            ['nom' => 'Retards', 'classe' => 'serie-2', 'valeurs' => $retardsSerie],
        ]);
        ?>
        <details>
            <summary>Voir les donnees en tableau</summary>
            <table class="chiffres">
                <thead><tr><th><?= e(ucfirst($g)) ?></th><th>Prets</th><th>Retards</th></tr></thead>
                <tbody>
                <?php foreach ($tranches as $date => $v): ?>
                    <tr><td><?= e(etiquette_tranche($date, $g, false)) ?></td><td><?= $v['prets'] ?></td><td><?= $v['retards'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    </section>
    <?php endif; ?>

    <?php if ($categories !== null): ?>
    <section class="carte viz">
        <h2>Prets par categorie sur la periode</h2>
        <?= svg_barres('barres', "Nombre de prets par categorie $surPeriode", array_map(fn($l) => ['libelle' => $l['categorie'], 'valeur' => $l['nb']], $categories)) ?>
        <details>
            <summary>Voir les donnees en tableau</summary>
            <table class="chiffres">
                <thead><tr><th>Categorie</th><th>Prets</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $l): ?>
                    <tr><td><?= e($l['categorie']) ?></td><td><?= (int) $l['nb'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    </section>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php
// ---- Alertes (niveau 3, partie 2, etape 2) ----
// Chaque alerte : un pictogramme + un texte qui dit la meme chose (jamais la couleur
// seule : en noir et blanc, ou pour quelqu'un qui distingue mal les couleurs, le mot
// « Alerte » et le nombre restent lisibles), et un lien vers la liste filtree qui donne
// exactement le meme nombre.
$alertes = [
    [
        'cle' => 'retards',
        'picto' => '!',
        'etat' => $retards['total'] > 0 ? 'alerte' : 'ok',
        'titre' => t('Prets en retard'),
        'resume' => $retards['total'] > 0
            ? 'Alerte : ' . nombre($retards['total']) . ' pret(s) en retard aujourd\'hui'
            : 'Rien a signaler : aucun pret en retard aujourd\'hui',
        'regle' => 'Regle : pas encore rendu et la date de retour prevue est passee.',
        'lien' => ['Voir les ' . nombre($retards['total']) . ' pret(s) en retard', url('/emprunts', ['statut' => 'retard'])],
    ],
    [
        'cle' => 'stock',
        'picto' => '#',
        'etat' => $stockBas['total'] > 0 ? 'alerte' : 'ok',
        'titre' => t('Stock bas'),
        'resume' => $stockBas['total'] > 0
            ? 'Alerte : ' . nombre($stockBas['total']) . ' ouvrage(s) en stock bas'
            : 'Rien a signaler : tous les ouvrages sont au dessus de leur seuil',
        'regle' => 'Regle : exemplaires disponibles <= seuil d\'alerte (seuil general ' . SEUIL_STOCK_BAS_DEFAUT . ', ou celui du livre s\'il en a un).',
        'lien' => ['Voir les ' . nombre($stockBas['total']) . ' ouvrage(s) en stock bas', url('/livres', ['alerte' => 'stock_bas'])],
    ],
];
?>
<section class="bandeau-alertes" aria-label="<?= e(t('Alertes')) ?>">
    <?php foreach ($alertes as $a): ?>
        <p class="alerte-ligne alerte-<?= e($a['etat']) ?>" <?= $a['etat'] === 'alerte' ? 'role="status"' : '' ?>>
            <span class="picto" aria-hidden="true"><?= e($a['etat'] === 'alerte' ? $a['picto'] : 'v') ?></span>
            <span><strong><?= e($a['titre']) ?> —</strong> <?= e($a['resume']) ?>.
                <?php if ($a['etat'] === 'alerte'): ?>
                    <a href="<?= e($a['lien'][1]) ?>"><?= e($a['lien'][0]) ?></a>
                <?php endif; ?>
            </span>
        </p>
    <?php endforeach; ?>
</section>

<div class="alertes">
    <section class="carte">
        <h2><span class="picto" aria-hidden="true">!</span> Prets en retard aujourd'hui (<?= nombre($retards['total']) ?>)</h2>
        <p class="aide"><?= e($alertes[0]['regle']) ?></p>
        <?php if (!$retards['lignes']): ?>
            <p class="vide">Aucun pret en retard aujourd'hui.</p>
        <?php else: ?>
            <ul class="liste-alertes">
                <?php foreach ($retards['lignes'] as $r): ?>
                    <li>
                        <a href="<?= e(url('/emprunts/' . $r['id'])) ?>"><?= e($r['titre']) ?></a>
                        - <a href="<?= e(url('/adherents/' . $r['adherent_id'])) ?>"><?= e($r['prenom'] . ' ' . $r['nom']) ?></a>
                        <span class="retard">(<?= (int) $r['jours'] ?> jour<?= $r['jours'] > 1 ? 's' : '' ?> de retard)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a href="<?= e(url('/emprunts', ['statut' => 'retard'])) ?>">Tous les prets en retard (<?= nombre($retards['total']) ?>)</a>
        <?php endif; ?>
    </section>

    <section class="carte">
        <h2><span class="picto" aria-hidden="true">#</span> Ouvrages en stock bas (<?= nombre($stockBas['total']) ?>)</h2>
        <p class="aide"><?= e($alertes[1]['regle']) ?></p>
        <?php if (!$stockBas['lignes']): ?>
            <p class="vide">Aucun ouvrage sous son seuil d'alerte.</p>
        <?php else: ?>
            <ul class="liste-alertes">
                <?php foreach ($stockBas['lignes'] as $l): ?>
                    <li>
                        <a href="<?= e(url('/livres/' . $l['id'])) ?>"><?= e($l['titre']) ?></a>
                        <?= (int) $l['disponibles'] ?> dispo sur <?= (int) $l['exemplaires'] ?>,
                        seuil <?= (int) $l['seuil'] ?><?= $l['seuil_du_livre'] ? ' (propre a cet ouvrage)' : '' ?>
                        <?php if ($l['prochain_retour']): ?>
                            - prochain retour le <?= e(date_fr($l['prochain_retour'])) ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a href="<?= e(url('/livres', ['alerte' => 'stock_bas'])) ?>">Tous les ouvrages en stock bas (<?= nombre($stockBas['total']) ?>)</a>
        <?php endif; ?>
    </section>

    <section class="carte">
        <h2><?= e(t('Raccourcis')) ?></h2>
        <ul class="raccourcis">
            <li><a href="<?= e(url('/emprunts')) ?>">Gerer les prets</a></li>
            <li><a href="<?= e(url('/emprunts', ['statut' => 'retard'])) ?>">Relancer les retards</a></li>
            <li><a href="<?= e(url('/livres', ['dispo' => '1'])) ?>">Nouveau pret (livres disponibles)</a></li>
            <li><a href="<?= e(url('/livres', ['alerte' => 'stock_bas'])) ?>">Ouvrages a racheter (stock bas)</a></li>
            <li><a href="<?= e(url('/livres')) ?>">Catalogue</a></li>
            <?php if (peut($u, 'voir_corbeille')): ?><li><a href="<?= e(url('/corbeille')) ?>">Corbeille</a></li><?php endif; ?>
            <?php if (peut($u, 'voir_journal')): ?><li><a href="<?= e(url('/journal')) ?>">Journal des actions</a></li><?php endif; ?>
        </ul>
    </section>
</div>
