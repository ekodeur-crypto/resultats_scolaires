<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/** Accès à la table admins (requêtes préparées uniquement). */
final class Admin
{
    /** Colonnes publiques : le hachage du mot de passe n'en fait JAMAIS partie. */
    private const PUBLIC_COLUMNS = 'id, nom, prenoms, email, role, peut_publier, peut_deverrouiller, peut_gerer_annees, actif, doit_changer_mdp, cree_par, derniere_connexion, created_at';

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function findById(int $id): ?array
    {
        $row = Database::run('SELECT ' . self::PUBLIC_COLUMNS . ' FROM admins WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $row = Database::run('SELECT ' . self::PUBLIC_COLUMNS . ' FROM admins WHERE email = ?', [$email])->fetch();
        return $row ?: null;
    }

    /** Seule requête qui renvoie le hachage : réservée à la connexion et au changement de mot de passe. */
    public static function findForLogin(string $email): ?array
    {
        $row = Database::run('SELECT ' . self::PUBLIC_COLUMNS . ', mot_de_passe_hash FROM admins WHERE email = ?', [$email])->fetch();
        return $row ?: null;
    }

    public static function findPasswordHash(int $id): ?string
    {
        $hash = Database::run('SELECT mot_de_passe_hash FROM admins WHERE id = ?', [$id])->fetchColumn();
        return $hash === false ? null : (string) $hash;
    }

    /** Le proviseur d'abord, puis par nom. */
    public static function all(): array
    {
        return Database::run('SELECT ' . self::PUBLIC_COLUMNS . " FROM admins ORDER BY role = 'principal' DESC, nom, prenoms")->fetchAll();
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $stmt = Database::run('SELECT COUNT(*) FROM admins WHERE email = ? AND id <> ?', [$email, $exceptId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function principalExists(): bool
    {
        return (int) Database::run("SELECT COUNT(*) FROM admins WHERE role = 'principal'")->fetchColumn() > 0;
    }

    /** Création d'un administrateur ORDINAIRE. Le rôle 'principal' n'est créé que par l'installation. */
    public static function create(array $d): int
    {
        Database::run(
            "INSERT INTO admins (nom, prenoms, email, mot_de_passe_hash, role, peut_publier, peut_deverrouiller, peut_gerer_annees, actif, doit_changer_mdp, cree_par)
            VALUES (?, ?, ?, ?, 'administrateur', ?, ?, ?, 1, 1, ?)",
            [
                $d['nom'], $d['prenoms'], $d['email'], $d['mot_de_passe_hash'],
                (int) $d['peut_publier'], (int) $d['peut_deverrouiller'], (int) $d['peut_gerer_annees'],
                $d['cree_par'],
            ]
        );
        return Database::lastInsertId();
    }

    public static function createPrincipal(string $nom, string $prenoms, string $email, string $hash): int
    {
        Database::run(
            "INSERT INTO admins (nom, prenoms, email, mot_de_passe_hash, role, peut_publier, peut_deverrouiller, actif, doit_changer_mdp)
            VALUES (?, ?, ?, ?, 'principal', 1, 1, 1, 0)",
            [$nom, $prenoms, $email, $hash]
        );
        return Database::lastInsertId();
    }

    public static function updateProfile(int $id, string $nom, string $prenoms, string $email): void
    {
        Database::run('UPDATE admins SET nom = ?, prenoms = ?, email = ? WHERE id = ?', [$nom, $prenoms, $email, $id]);
    }

    public static function updatePermissions(int $id, bool $publier, bool $deverrouiller, bool $gererAnnees): void
    {
        Database::run(
            'UPDATE admins SET peut_publier = ?, peut_deverrouiller = ?, peut_gerer_annees = ? WHERE id = ?',
            [(int) $publier, (int) $deverrouiller, (int) $gererAnnees, $id]
        );
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::run('UPDATE admins SET actif = ? WHERE id = ?', [(int) $active, $id]);
    }

    public static function setPassword(int $id, string $hash, bool $mustChange): void
    {
        Database::run('UPDATE admins SET mot_de_passe_hash = ?, doit_changer_mdp = ? WHERE id = ?', [$hash, (int) $mustChange, $id]);
    }

    public static function touchLogin(int $id): void
    {
        Database::run('UPDATE admins SET derniere_connexion = NOW() WHERE id = ?', [$id]);
    }

    public static function countActive(): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM admins WHERE actif = 1')->fetchColumn();
    }

    
    /** Accorde ou retire le droit « gérer les classes » (sprint 3.2.1). */
    public static function setCanManageClasses(int $id, bool $value): void
    {
        Database::run('UPDATE admins SET peut_gerer_classes = ? WHERE id = ?', [(int) $value, $id]);
    }
}