<?php
// Besoin 3 (Mandresy) : verification des liens. On parcourt le site en suivant
// tous les liens internes de chaque page, pour chaque role, et aucun ne doit etre mort.

// pages de Mendrika pas encore faites : les liens vers elles sont normaux, on ne les suit pas.
// L'accueil "/" existe mais renvoie pour l'instant tout le monde vers /adherents (403 pour un etudiant).
const PAGES_MENDRIKA_A_FAIRE = ['#^/$#', '#^/connexion$#', '#^/livres(\?.*)?$#', '#^/livres/\d+$#'];

function page_mendrika_a_faire(string $chemin): bool
{
    foreach (PAGES_MENDRIKA_A_FAIRE as $motif) {
        if (preg_match($motif, $chemin)) {
            return true;
        }
    }
    return false;
}

function parcourir(Navigateur $n, int $max = 150): array
{
    $aVoir = ['/mot-de-passe-oublie'];
    $vus = [];
    $problemes = [];
    while ($aVoir && count($vus) < $max) {
        $chemin = array_shift($aVoir);
        if (isset($vus[$chemin]) || page_mendrika_a_faire($chemin)) {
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

// minimum de pages trouvees (juste pour voir que le parcours marche) : un visiteur n'a pour
// l'instant que les pages de mot de passe oublie, le reste est a Mendrika (accueil, catalogue)
foreach ([[null, 1], ['hery@univ.example', 3], ['gestion@biblio.example', 5], ['admin@biblio.example', 5]] as [$compte, $minimum]) {
    test('aucun lien mort en suivant le site comme ' . ($compte ?? 'visiteur'), function () use ($compte, $minimum) {
        $n = new Navigateur();
        if ($compte) {
            $n->connecter($compte);
        }
        [$vus, $problemes] = parcourir($n);
        verifier(count($vus) >= $minimum, 'trop peu de pages parcourues (' . count($vus) . ')');
        verifier(!$problemes, implode(', ', $problemes));
    });
}

test('chaque ecran a sa propre adresse et le rafraichissement garde la page', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    // (le catalogue et la fiche livre sont a Mendrika, pas encore faits)
    foreach (['/emprunts?statut=retard', '/tableau-de-bord?periode=90', '/emprunts/2', '/parametres'] as $adresse) {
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
