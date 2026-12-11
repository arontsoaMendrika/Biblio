<?php
// Anti doublon des envois de formulaire (niveau 3, partie 2, etape 4).
//
// Le probleme : l'utilisateur envoie le formulaire, le reseau coupe pendant la reponse.
// Il ne sait pas si sa demande est arrivee, donc il reessaie. Si elle etait arrivee, la
// deuxieme fois cree une 2e ligne (un 2e pret sur le meme livre, par exemple).
//
// La solution : la page met dans le formulaire une cle tiree au hasard (champ cache
// `_envoi`). Au premier passage le serveur fait l'action et garde la cle avec l'adresse
// ou il a renvoye l'utilisateur. Si la MEME cle revient, c'est forcement un nouvel essai
// du meme envoi : on ne refait rien, on renvoie au meme endroit avec un message.
//
// Pourquoi pas le jeton CSRF ? Il protege d'un formulaire envoye depuis un autre site, et
// `csrf_valide()` (Mendrika) le rend a usage unique : un nouvel essai legitime finirait en
// 403 « formulaire expire », alors qu'on veut rendre le resultat du premier envoi. Les deux
// jetons ne servent pas a la meme chose, on garde les deux.
//
// Pourquoi pas la session ? Une session peut expirer ou etre perdue pile au moment de la
// coupure, et c'est justement le moment ou on a besoin de la memoire.

// au dela de ce delai on oublie la cle : un nouvel essai aussi tardif n'a plus de sens,
// et la table ne grossit pas sans fin
const HEURES_MEMOIRE_ENVOIS = 24;

function nouvelle_cle_envoi(): string
{
    return bin2hex(random_bytes(16));
}

// champ cache a mettre dans les formulaires qui creent quelque chose
function champ_envoi(?string $cle = null): string
{
    return '<input type="hidden" name="_envoi" value="' . e($cle ?? nouvelle_cle_envoi()) . '">';
}

// adresse ou on avait renvoye l'utilisateur, ou null si cette cle n'a jamais ete traitee
function envoi_deja_traite(string $cle): ?string
{
    if (!preg_match('/^[a-f0-9]{32}$/', $cle)) {
        return null; // cle qui ne vient pas de chez nous : on la traite comme un envoi normal
    }
    $ligne = une_ligne(
        "SELECT redirection FROM envois_formulaire
         WHERE cle = :cle AND fait_le > datetime('now', 'localtime', :duree)",
        ['cle' => $cle, 'duree' => '-' . HEURES_MEMOIRE_ENVOIS . ' hours']
    );
    return $ligne['redirection'] ?? null;
}

function enregistrer_envoi(string $cle, string $action, string $redirection): void
{
    if (!preg_match('/^[a-f0-9]{32}$/', $cle)) {
        return;
    }
    $u = utilisateur_courant();
    requete(
        'INSERT OR IGNORE INTO envois_formulaire (cle, utilisateur_id, action, redirection)
         VALUES (:cle, :u, :action, :redirection)',
        ['cle' => $cle, 'u' => $u ? (int) $u['id'] : null, 'action' => $action, 'redirection' => $redirection]
    );
    // nettoyage au passage : pas besoin d'un travail planifie pour ca
    requete("DELETE FROM envois_formulaire WHERE fait_le <= datetime('now', 'localtime', :duree)",
        ['duree' => '-' . HEURES_MEMOIRE_ENVOIS . ' hours']);
}

// A appeler au DEBUT de la route POST, avant meme le jeton CSRF (le jeton de Mendrika est a
// usage unique : si on le verifiait d'abord, un nouvel essai legitime partirait en 403).
// Ne change rien en base : elle lit seulement notre propre table.
function arreter_si_doublon(): void
{
    $cle = (string) (Flight::request()->data->_envoi ?? '');
    if ($cle === '') {
        return;
    }
    $deja = envoi_deja_traite($cle);
    if ($deja !== null) {
        flash('info', "C'etait deja enregistre : votre premier envoi est bien arrive, malgre la coupure. Rien n'a ete fait en double.");
        rediriger($deja);
    }
}
