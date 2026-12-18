<?php
namespace app\utils;

class Validation
{
    public static function adherent(array $d, \app\models\AdherentModel $model, ?int $idActuel = null): array
    {
        $erreurs = [];
        $nom = trim((string) ($d['nom'] ?? ''));
        $prenom = trim((string) ($d['prenom'] ?? ''));
        $email = trim((string) ($d['email'] ?? ''));
        $tel = trim((string) ($d['telephone'] ?? ''));

        if ($nom === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) > 80) {
            $erreurs['nom'] = 'Le nom ne doit pas dépasser 80 caractères.';
        }

        if ($prenom === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        } elseif (mb_strlen($prenom) > 80) {
            $erreurs['prenom'] = 'Le prénom ne doit pas dépasser 80 caractères.';
        }

        if ($email === '') {
            $erreurs['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = "L'adresse e-mail doit être de la forme nom@domaine.mg (exemple : moi@univ.mg).";
        } elseif ($model->emailExiste($email, $idActuel)) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée par un autre adhérent.';
        }

        if ($tel !== '' && !preg_match('/^[0-9 +]{6,20}$/', $tel)) {
            $erreurs['telephone'] = 'Le téléphone ne doit contenir que des chiffres, des espaces ou un « + » (6 à 20 caractères).';
        }

        return $erreurs;
    }

    public static function emprunt(array $d, \app\models\EmpruntModel $model, string $auj): array
    {
        $erreurs = [];
        $carte = strtoupper(trim((string) ($d['carte'] ?? '')));
        $saisieLivre = trim((string) ($d['livre'] ?? ''));
        $retour = trim((string) ($d['date_retour_prevue'] ?? ''));
        $adherent = null;
        $livre = null;

        if ($carte === '') {
            $erreurs['carte'] = 'Le numéro de carte est obligatoire.';
        } elseif (!preg_match('/^C\d{4,}$/', $carte)) {
            $erreurs['carte'] = 'Le numéro de carte doit être de la forme C0001.';
        } else {
            $adherent = $model->trouverAdherentParCarte($carte);
            if ($adherent === null) {
                $erreurs['carte'] = "Aucun adhérent avec la carte $carte.";
            } elseif ((int) $adherent['actif'] !== 1) {
                $erreurs['carte'] = 'Cet adhérent est désactivé : prêt impossible.';
            } elseif ($model->compterRetards((int) $adherent['id'], $auj) > 0) {
                $erreurs['carte'] = 'Cet adhérent a un livre en retard : il doit le rendre avant d\'emprunter.';
            } elseif ($model->compterEnCours((int) $adherent['id']) >= \app\models\EmpruntModel::MAX_EN_COURS) {
                $erreurs['carte'] = 'Limite atteinte : ' . \app\models\EmpruntModel::MAX_EN_COURS . ' livres en cours au maximum.';
            }
        }

        if ($saisieLivre === '') {
            $erreurs['livre'] = "Indiquez l'identifiant ou l'ISBN du livre.";
        } elseif (!ctype_digit($saisieLivre)) {
            $erreurs['livre'] = "L'identifiant ou l'ISBN ne contient que des chiffres.";
        } else {
            $livre = $model->trouverLivre($saisieLivre);
            if ($livre === null) {
                $erreurs['livre'] = 'Aucun livre ne correspond à cette saisie.';
            } elseif ((int) $livre['disponibles'] <= 0) {
                $erreurs['livre'] = '« ' . $livre['titre'] . ' » n\'a plus d\'exemplaire disponible.';
            } elseif ($adherent !== null && !isset($erreurs['carte'])
                      && $model->dejaEmprunte((int) $adherent['id'], (int) $livre['id'])) {
                $erreurs['livre'] = 'Cet adhérent a déjà ce livre en cours d\'emprunt.';
            }
        }

        $date = \DateTime::createFromFormat('Y-m-d', $retour);
        if ($retour === '') {
            $erreurs['date_retour_prevue'] = 'La date de retour est obligatoire.';
        } elseif (!$date || $date->format('Y-m-d') !== $retour) {
            $erreurs['date_retour_prevue'] = 'La date doit être au format AAAA-MM-JJ.';
        } elseif ($retour <= $auj) {
            $erreurs['date_retour_prevue'] = 'La date de retour doit être postérieure à aujourd\'hui.';
        } elseif ($retour > date('Y-m-d', strtotime($auj . ' +' . \app\models\EmpruntModel::DUREE_MAX . ' days'))) {
            $erreurs['date_retour_prevue'] = 'Un prêt dure ' . \app\models\EmpruntModel::DUREE_MAX . ' jours au maximum.';
        }

        return ['erreurs' => $erreurs, 'adherent' => $adherent, 'livre' => $livre];
    }

    // Prolongation d'un pret (PUT de l'api). Meme forme de retour que les autres :
    // ['erreurs' => [champ => message]]. On la met ici et pas dans le controleur pour
    // que la regle reste a un seul endroit, comme pour emprunt() et adherent().
    public static function prolongation(array $d, array $pret): array
    {
        $erreurs = [];
        $nouvelle = trim((string) ($d['date_retour_prevue'] ?? ''));

        if ($pret['date_retour_effective'] !== null) {
            // Prolonger un livre deja rendu n'a pas de sens : c'est la regle, pas une
            // erreur de saisie, mais on la met quand meme dans les champs pour que
            // l'appelant ait un seul endroit a regarder.
            $erreurs['date_retour_prevue'] = 'Ce pret est deja rendu : il ne peut plus etre prolonge.';

            return ['erreurs' => $erreurs];
        }

        $date = \DateTime::createFromFormat('Y-m-d', $nouvelle);
        $debut = (string) $pret['date_emprunt'];
        $limite = date('Y-m-d', strtotime($debut . ' +' . \app\models\EmpruntModel::DUREE_MAX . ' days'));

        if ($nouvelle === '') {
            $erreurs['date_retour_prevue'] = 'La nouvelle date de retour est obligatoire.';
        } elseif (!$date || $date->format('Y-m-d') !== $nouvelle) {
            $erreurs['date_retour_prevue'] = 'La date doit etre au format AAAA-MM-JJ.';
        } elseif ($nouvelle <= $debut) {
            $erreurs['date_retour_prevue'] = 'La date de retour doit etre apres la date du pret (' . $debut . ').';
        } elseif ($nouvelle > $limite) {
            $erreurs['date_retour_prevue'] = 'Un pret dure ' . \app\models\EmpruntModel::DUREE_MAX
                . ' jours au maximum, soit le ' . $limite . ' au plus tard.';
        }

        return ['erreurs' => $erreurs];
    }
}
