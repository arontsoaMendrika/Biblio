<?php
// Langue de l'interface (besoin 9 + niveau 3 partie 2).
//
// Organisation : un fichier par langue dans app/langues/ (app/langues/en.php), qui renvoie
// un tableau « texte francais => traduction ». app/langue.php ne contient que le mecanisme,
// jamais les textes. Le francais n'a pas de fichier : c'est la langue de reference, celle
// qui est ecrite directement dans les vues.
//
// Les vues appellent t('Catalogue'). Un texte qui n'est pas (encore) traduit retombe sur
// le francais, donc l'ecran reste lisible meme a moitie traduit.

const LANGUES = ['fr' => 'Francais', 'en' => 'English'];
const LANGUE_REFERENCE = 'fr';

function traductions(string $langue): array
{
    static $chargees = [];
    if (!isset($chargees[$langue])) {
        $fichier = __DIR__ . '/langues/' . $langue . '.php';
        $chargees[$langue] = ($langue !== LANGUE_REFERENCE && is_file($fichier)) ? require $fichier : [];
    }
    return $chargees[$langue];
}

function langue_courante(): string
{
    $u = utilisateur_courant();
    // un visiteur pas connecte peut choisir la langue pour la duree de sa visite,
    // un compte connecte a la sienne en base (elle suit le compte, pas le navigateur)
    $langue = $u['langue'] ?? ($_SESSION['langue'] ?? LANGUE_REFERENCE);
    return isset(LANGUES[$langue]) ? $langue : LANGUE_REFERENCE;
}

function t(string $texte): string
{
    return traductions(langue_courante())[$texte] ?? $texte;
}
