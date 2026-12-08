<?php
// Besoin 3 (Mandresy) : verification des liens. On parcourt le site en suivant
// tous les liens internes de chaque page, pour chaque role, et aucun ne doit etre mort.

function parcourir(Navigateur $n, int $max = 150): array
{
    $aVoir = ['/'];
    $vus = [];
    $problemes = [];
    while ($aVoir && count($vus) < $max) {
        $chemin = array_shift($aVoir);
        if (isset($vus[$chemin])) {
            continue;
        }
        $vus[$chemin] = true;
        $r = $n->get($chemin);
        if ($r->code !== 200) {
            $problemes[] = "$chemin -> {$r->code}";
            continue;
        }
        preg_match_all('#href="([^"]+)"#', $r->corps, $m);
        foreach ($m[1] as $lien) {
            $lien = html_entity_decode($lien);
            if (!str_starts_with($lien, '/') || str_starts_with($lien, '//') || preg_match('#^/(css|js)/#', $lien)) {
                continue; // externe, ancre ou fichier statique
            }
            // on suit pas toutes les pages de pagination, les 3 premieres suffisent
            if (preg_match('/[?&]page=(\d+)/', $lien, $p) && (int) $p[1] > 3) {
                continue;
            }
            if (!isset($vus[$lien])) {
                $aVoir[] = $lien;
            }
        }
    }
    return [$vus, $problemes];
}

foreach ([null, 'hery@univ.example', 'gestion@biblio.example', 'admin@biblio.example'] as $compte) {
    test('aucun lien mort en suivant le site comme ' . ($compte ?? 'visiteur'), function () use ($compte) {
        $n = new Navigateur();
        if ($compte) {
            $n->connecter($compte);
        }
        [$vus, $problemes] = parcourir($n);
        verifier(count($vus) >= 5, 'trop peu de pages parcourues (' . count($vus) . ')');
        verifier(!$problemes, implode(', ', $problemes));
    });
}

test('chaque ecran a sa propre adresse et le rafraichissement garde la page', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $n->get('/'); // le message "connecte" s'affiche une seule fois, on le consomme avant
    foreach (['/livres?q=camus&dispo=1', '/livres/3', '/emprunts?statut=retard', '/tableau-de-bord?periode=90'] as $adresse) {
        $a = $n->get($adresse);
        $b = $n->get($adresse); // "F5"
        verifier_egal(200, $b->code, $adresse);
        verifier_egal(
            // jetons et nonce CSP changent a chaque requete, normal
            preg_replace('/name="(_csrf|csrf|jeton_formulaire)" value="[^"]+"|nonce="[^"]+"|Calcule le[^<]+/', '', $a->corps),
            preg_replace('/name="(_csrf|csrf|jeton_formulaire)" value="[^"]+"|nonce="[^"]+"|Calcule le[^<]+/', '', $b->corps),
            "meme contenu apres rafraichissement de $adresse"
        );
    }
});

test('le fil d\'ariane permet toujours de remonter', function () {
    $n = new Navigateur();
    $n->connecter('admin@biblio.example');
    $r = $n->get('/livres/2/supprimer');
    // e() echappe l'apostrophe (&#039;) donc on cherche la classe
    verifier(str_contains($r->corps, 'class="ariane"'), 'fil d\'ariane present');
    foreach (['href="/"', 'href="/livres"', 'href="/livres/2"'] as $lien) {
        verifier(str_contains($r->corps, $lien), "lien de remontee $lien");
    }
});
