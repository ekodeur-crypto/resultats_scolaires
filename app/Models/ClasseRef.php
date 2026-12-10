<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Référentiel des classes de l'établissement (table classes_ref).
 * Une classe n'est JAMAIS supprimée : on la désactive. Aucune méthode de suppression n'existe.
 */
final class ClasseRef
{
    private const COLUMNS = 'c.id, c.nom, c.description, c.actif, c.desactivee_le, c.created_at, c.cree_par';

    /** @param string $statut 'toutes' | 'actives' | 'desactivees' */
    public static function all(string $q = '', string $statut = 'toutes'): array
    {
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = 'c.nom LIKE ?';
            $params[] = '%' . addcslashes($q, '%_\\') . '%';   // % et _ saisis par l'utilisateur sont pris littéralement
        }
        if ($statut === 'actives') {
            $where[] = 'c.actif = 1';
        } elseif ($statut === 'desactivees') {
            $where[] = 'c.actif = 0';
        }
        $sql = 'SELECT ' . self::COLUMNS . ' FROM classes_ref c'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY c.actif DESC, c.nom';
        return Database::run($sql, $params)->fetchAll();
    }

    public static function counts(): array
    {
        $row = Database::run('SELECT COALESCE(SUM(actif = 1), 0) AS actives, COALESCE(SUM(actif = 0), 0) AS desactivees FROM classes_ref')->fetch();
        return ['actives' => (int) $row['actives'], 'desactivees' => (int) $row['desactivees']];
    }

    public static function findById(int $id): ?array
    {
        $row = Database::run(
            'SELECT ' . self::COLUMNS . ", CONCAT(a.prenoms, ' ', a.nom) AS cree_par_nom
             FROM classes_ref c LEFT JOIN admins a ON a.id = c.cree_par WHERE c.id = ?",
            [$id]
        )->fetch();
        return $row ?: null;
    }

    public static function nomExists(string $nom, ?int $exceptId = null): bool
    {
        return (int) Database::run('SELECT COUNT(*) FROM classes_ref WHERE nom = ? AND id <> ?', [$nom, $exceptId ?? 0])->fetchColumn() > 0;
    }

    /** Peut lever une PDOException 1062 si le nom existe déjà (course entre deux administrateurs). */
    public static function create(string $nom, ?string $description, int $adminId): int
    {
        Database::run('INSERT INTO classes_ref (nom, description, cree_par) VALUES (?, ?, ?)', [$nom, $description, $adminId]);
        return Database::lastInsertId();
    }

    public static function update(int $id, string $nom, ?string $description): void
    {
        Database::run('UPDATE classes_ref SET nom = ?, description = ? WHERE id = ?', [$nom, $description, $id]);
    }

    /** @return bool true si l'état a réellement changé (false = déjà désactivée) */
    public static function deactivate(int $id): bool
    {
        return Database::run('UPDATE classes_ref SET actif = 0, desactivee_le = NOW() WHERE id = ? AND actif = 1', [$id])->rowCount() === 1;
    }

    /** @return bool true si l'état a réellement changé (false = déjà active) */
    public static function reactivate(int $id): bool
    {
        return Database::run('UPDATE classes_ref SET actif = 1, desactivee_le = NULL WHERE id = ? AND actif = 0', [$id])->rowCount() === 1;
    }

    /** Dernières opérations enregistrées dans le journal d'audit pour cette classe. */
    public static function history(int $id, int $limit = 15): array
    {
        return Database::run(
            "SELECT j.action, j.created_at, CONCAT(a.prenoms, ' ', a.nom) AS admin_nom
             FROM journal_audit j LEFT JOIN admins a ON a.id = j.admin_id
             WHERE j.entite = 'classe' AND j.entite_id = ?
             ORDER BY j.id DESC LIMIT " . (int) $limit,
            [$id]
        )->fetchAll();
    }
}