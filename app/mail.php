<?php
// Pas de serveur SMTP en local : les mails sont ecrits dans un fichier
// (storage/mails.log par defaut). On ouvre le fichier pour cliquer sur les liens.

function fichier_mails(): string
{
    return config('BIBLIO_MAIL_LOG', RACINE . '/storage/mails.log');
}

function envoyer_mail(string $destinataire, string $sujet, string $corps): void
{
    $texte = "==== " . date('Y-m-d H:i:s') . "\n"
        . "A : $destinataire\n"
        . "Sujet : $sujet\n\n"
        . $corps . "\n\n";
    file_put_contents(fichier_mails(), $texte, FILE_APPEND | LOCK_EX);
}

// lien complet pour mettre dans un mail (BIBLIO_URL = adresse de base du site)
function lien_absolu(string $chemin): string
{
    $base = config('BIBLIO_URL');
    if ($base) {
        return rtrim($base, '/') . '/' . ltrim($chemin, '/');
    }
    $req = Flight::request();
    return $req->scheme . '://' . $req->host . url($chemin);
}
