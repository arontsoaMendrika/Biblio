<section class="accueil">
    <h1>Bienvenue a la bibliotheque</h1>
    <p>Cherchez un ouvrage dans le catalogue, regardez s'il est disponible et passez au guichet pour l'emprunter.</p>

    <form class="recherche-rapide" method="get" action="<?= e(url('/livres')) ?>" role="search">
        <label for="q-accueil">Rechercher un titre, un auteur ou un ISBN</label>
        <div class="ligne">
            <input type="search" id="q-accueil" name="q" placeholder="ex : L'Etranger, Camus, 978...">
            <button type="submit" class="bouton">Rechercher</button>
        </div>
    </form>

    <ul class="raccourcis">
        <li><a href="<?= e(url('/livres')) ?>">Tout le catalogue</a></li>
        <?php if (a_le_role($u, 'gestionnaire')): ?>
            <li><a href="<?= e(url('/emprunts')) ?>">Gerer les prets</a></li>
            <li><a href="<?= e(url('/tableau-de-bord')) ?>">Tableau de bord</a></li>
        <?php elseif ($u): ?>
            <li><a href="<?= e(url('/mes-emprunts')) ?>">Mes emprunts</a></li>
        <?php else: ?>
            <li><a href="<?= e(url('/connexion')) ?>">Se connecter</a></li>
        <?php endif; ?>
    </ul>
</section>
