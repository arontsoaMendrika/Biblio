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
}
