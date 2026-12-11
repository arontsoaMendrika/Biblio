<?php
// Envoi des notifications par email (besoin 9). A lancer une fois par jour,
// par exemple avec le planificateur de taches de Windows ou cron :
//     php scripts/rappels.php
// - rappel 2 jours avant la date de retour (si notif_rappel = 1)
// - avertissement le lendemain de la date de retour si le livre est pas rendu (si notif_retard = 1)
// Chaque email part une seule fois par pret car on vise un jour precis.

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/mail.php';

date_default_timezone_set('Indian/Antananarivo');
$aujourdhui = date('Y-m-d');
$site = rtrim(config('BIBLIO_URL', 'http://localhost:8000'), '/');

function prets_a_signaler(string $echeance, string $colonneNotif): array
{
    return toutes_lignes(
        // les preferences sont dans preferences_utilisateur depuis le niveau 3 partie 2.
        // LEFT JOIN + COALESCE(..., 1) : un compte qui n'a jamais ouvert la page
        // Parametres recoit les notifications (c'est la valeur par defaut).
        "SELECT e.id, e.date_retour_prevue, l.titre, u.email
         FROM emprunts e
         JOIN livres l ON l.id = e.livre_id
         JOIN utilisateurs u ON u.adherent_id = e.adherent_id
         LEFT JOIN preferences_utilisateur p ON p.utilisateur_id = u.id
         WHERE e.date_retour_effective IS NULL AND e.date_retour_prevue = :echeance
           AND COALESCE(p.$colonneNotif, 1) = 1",
        ['echeance' => $echeance]
    );
}

$nb = 0;
foreach (prets_a_signaler(date('Y-m-d', strtotime("$aujourdhui +2 days")), 'notif_rappel') as $p) {
    envoyer_mail($p['email'], 'Biblio - rappel : livre a rendre bientot',
        "Bonjour,\n\nPensez a rendre « {$p['titre']} » avant le " . date('d/m/Y', strtotime($p['date_retour_prevue'])) . ".\n"
        . "Le detail de vos emprunts : $site/mes-emprunts\n\nPour ne plus recevoir ces rappels : $site/parametres");
    $nb++;
}
foreach (prets_a_signaler(date('Y-m-d', strtotime("$aujourdhui -1 day")), 'notif_retard') as $p) {
    envoyer_mail($p['email'], 'Biblio - livre en retard',
        "Bonjour,\n\n« {$p['titre']} » devait etre rendu le " . date('d/m/Y', strtotime($p['date_retour_prevue'])) . ".\n"
        . "Merci de le rapporter rapidement : tant qu'il est en retard vous ne pouvez pas emprunter d'autre livre.\n\n"
        . "Pour ne plus recevoir ces messages : $site/parametres");
    $nb++;
}
echo "$nb notification(s) envoyee(s)\n";
