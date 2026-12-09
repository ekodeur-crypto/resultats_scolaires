<?php
declare(strict_types=1);

namespace App\Services;

/** Règles des mots de passe + génération des mots de passe temporaires. */
final class PasswordPolicy
{
    /** @return string[] liste des erreurs (vide = mot de passe acceptable) */
    public static function validate(string $password): array
    {
        $errors = [];
        $min = (int) config('app.security.password_min_length', 10);
        if (mb_strlen($password) < $min) {
            $errors[] = "Le mot de passe doit contenir au moins {$min} caractères.";
        }
        // bcrypt ignore tout ce qui dépasse 72 octets : on refuse plutôt que de tronquer en silence.
        if (strlen($password) > 72) {
            $errors[] = 'Le mot de passe est trop long (72 octets maximum).';
        }
        if (!preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) {
            $errors[] = 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
        }
        return $errors;
    }

    /** Mot de passe temporaire lisible (sans 0/O, 1/l/I) : 12 caractères, lettres + chiffres garantis. */
    public static function generateTemporary(): string
    {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
        $digits  = '23456789';
        $all = $letters . $digits;
        $chars = [$letters[random_int(0, strlen($letters) - 1)], $digits[random_int(0, strlen($digits) - 1)]];
        while (count($chars) < 12) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        // mélange de Fisher-Yates avec une source aléatoire sûre
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }
}
