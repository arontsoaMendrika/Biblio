<?php
// Limite de tentatives de connexion (besoin 1, Mandresy)
// - 5 echecs en 15 min pour un meme email depuis une meme ip -> bloque
// - 20 echecs en 15 min depuis une meme ip (tous emails) -> bloque aussi
// On bloque par email+ip et pas juste par email, sinon n'importe qui pourrait
// bloquer le compte de quelqu'un d'autre en tapant des faux mots de passe.

const MAX_ECHECS_EMAIL = 5;
const MAX_ECHECS_IP = 20;
const FENETRE_MINUTES = 15;

function ip_client(): string
{
    return Flight::request()->ip ?: '0.0.0.0';
}

function normaliser_email(string $email): string
{
    return mb_strtolower(trim($email));
}

// renvoie le nombre de minutes a attendre, 0 si on peut essayer
function minutes_blocage(string $email, string $ip): int
{
    $fenetre = '-' . FENETRE_MINUTES . ' minutes';

    $regles = [
        ['email = :email AND ip = :ip', ['email' => $email, 'ip' => $ip], MAX_ECHECS_EMAIL],
        ['ip = :ip', ['ip' => $ip], MAX_ECHECS_IP],
    ];
    $attente = 0;
    foreach ($regles as [$condition, $params, $max]) {
        // le max-ieme echec le plus recent : quand il sort de la fenetre, on est debloquer
        $repere = une_valeur(
            "SELECT tente_le FROM tentatives_connexion
             WHERE $condition AND tente_le > datetime('now', :fenetre)
             ORDER BY tente_le DESC LIMIT 1 OFFSET :decalage",
            $params + ['fenetre' => $fenetre, 'decalage' => $max - 1]
        );
        if ($repere !== null) {
            $fin = strtotime($repere . ' UTC') + FENETRE_MINUTES * 60;
            $attente = max($attente, (int) ceil(($fin - time()) / 60));
        }
    }
    return max(0, $attente);
}

function noter_echec(string $email, string $ip): void
{
    requete('INSERT INTO tentatives_connexion (email, ip) VALUES (:email, :ip)', ['email' => $email, 'ip' => $ip]);
    // menage : on garde pas les vieilles lignes
    requete("DELETE FROM tentatives_connexion WHERE tente_le < datetime('now', '-1 day')");
}

function effacer_echecs(string $email, ?string $ip = null): void
{
    if ($ip === null) {
        requete('DELETE FROM tentatives_connexion WHERE email = :email', ['email' => $email]);
    } else {
        requete('DELETE FROM tentatives_connexion WHERE email = :email AND ip = :ip', ['email' => $email, 'ip' => $ip]);
    }
}
