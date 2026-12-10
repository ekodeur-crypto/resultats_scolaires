<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Accès à la table annees_scolaires et règles de changement d'état.
 *
 * Trois statuts (déduits de deux colonnes) :
 *   courante      : est_courante = 1 (une seule à la fois, garanti aussi par la base)
 *   non_courante  : ouverte, mais pas l'année courante
 *   cloturee      : cloturee = 1 (non modifiable librement ; jamais courante)
 *
 * Les changements d'état (activer, clôturer, rouvrir) se font dans une TRANSACTION
 * avec verrouillage des lignes (SELECT ... FOR UPDATE) : deux administrateurs qui
 * agissent en même temps ne peuvent pas créer d'incohérence.
 */
final class AnneeScolaire
{
    public const COURANTE     = 'courante';
    public const NON_COURANTE = 'non_courante';
    public const CLOTUREE     = 'cloturee';

    private const COLUMNS = 'a.id, a.libelle, a.date_debut, a.date_fin, a.est_courante, a.cloturee, a.cloturee_le, a.cloturee_par, a.created_at';

    public static function statut(array $annee): string
    {
        if ((int) $annee['cloturee'] === 1) {
            return self::CLOTUREE;
        }
        return (int) $annee['est_courante'] === 1 ? self::COURANTE : self::NON_COURANTE;
    }

    public static function statutLabel(string $statut): string
    {
        switch ($statut) {
            case self::COURANTE:
                return 'Courante';
            case self::CLOTUREE:
                return 'Clôturée';
            default:
                return 'Non courante';
        }
    }

    // --- Lecture ------------------------------------------------------------------

    /** Toutes les années, la plus récente d'abord. */
    public static function all(): array
    {
        return Database::run(
            'SELECT ' . self::COLUMNS . ", CONCAT(ad.prenoms, ' ', ad.nom) AS cloturee_par_nom
             FROM annees_scolaires a LEFT JOIN admins ad ON ad.id = a.cloturee_par
             ORDER BY a.date_debut DESC, a.libelle DESC"
        )->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $row = Database::run(
            'SELECT ' . self::COLUMNS . ", CONCAT(ad.prenoms, ' ', ad.nom) AS cloturee_par_nom
             FROM annees_scolaires a LEFT JOIN admins ad ON ad.id = a.cloturee_par WHERE a.id = ?",
            [$id]
        )->fetch();
        return $row ?: null;
    }

    public static function current(): ?array
    {
        $row = Database::run('SELECT ' . self::COLUMNS . ' FROM annees_scolaires a WHERE a.est_courante = 1')->fetch();
        return $row ?: null;
    }

    /** Année la plus récente (sert à proposer le libellé et les dates de la suivante). */
    public static function latest(): ?array
    {
        $row = Database::run('SELECT ' . self::COLUMNS . ' FROM annees_scolaires a ORDER BY a.date_debut DESC, a.libelle DESC LIMIT 1')->fetch();
        return $row ?: null;
    }

    public static function libelleExists(string $libelle, ?int $exceptId = null): bool
    {
        $stmt = Database::run('SELECT COUNT(*) FROM annees_scolaires WHERE libelle = ? AND id <> ?', [$libelle, $exceptId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Éléments rattachés à l'année (chiffres réels ; 0 tant que les modules correspondants n'existent pas). */
    public static function counts(int $id): array
    {
        $count = static function (string $sql) use ($id): int {
            return (int) Database::run($sql, [$id])->fetchColumn();
        };
        return [
            'classes'      => $count('SELECT COUNT(*) FROM classes WHERE annee_scolaire_id = ?'),
            'inscriptions' => $count('SELECT COUNT(*) FROM inscriptions WHERE annee_scolaire_id = ?'),
            'examens'      => $count('SELECT COUNT(*) FROM examens WHERE annee_scolaire_id = ?'),
            'non_publies'  => $count("SELECT COUNT(*) FROM examen_classements WHERE annee_scolaire_id = ? AND statut <> 'publie'"),
        ];
    }

    /** Dernières opérations enregistrées dans le journal d'audit pour cette année. */
    public static function history(int $id, int $limit = 15): array
    {
        return Database::run(
            "SELECT j.action, j.details, j.created_at, CONCAT(a.prenoms, ' ', a.nom) AS admin_nom
             FROM journal_audit j LEFT JOIN admins a ON a.id = j.admin_id
             WHERE j.entite = 'annee_scolaire' AND j.entite_id = ?
             ORDER BY j.id DESC LIMIT " . (int) $limit,
            [$id]
        )->fetchAll();
    }

    // --- Écriture ---------------------------------------------------------------------

    /** Crée une année (non courante, ouverte). Peut lever une PDOException 1062 si le libellé existe déjà. */
    public static function create(string $libelle, string $debut, string $fin): int
    {
        Database::run('INSERT INTO annees_scolaires (libelle, date_debut, date_fin) VALUES (?, ?, ?)', [$libelle, $debut, $fin]);
        return Database::lastInsertId();
    }

    /**
     * Modifie libellé et dates d'une année OUVERTE.
     * @return string 'ok' | 'introuvable' | 'cloturee'
     */
    public static function update(int $id, string $libelle, string $debut, string $fin): string
    {
        return self::inTransaction(static function () use ($id, $libelle, $debut, $fin): string {
            $row = Database::run('SELECT id, cloturee FROM annees_scolaires WHERE id = ? FOR UPDATE', [$id])->fetch();
            if (!$row) {
                return 'introuvable';
            }
            if ((int) $row['cloturee'] === 1) {
                return 'cloturee';
            }
            Database::run(
                'UPDATE annees_scolaires SET libelle = ?, date_debut = ?, date_fin = ? WHERE id = ? AND cloturee = 0',
                [$libelle, $debut, $fin, $id]
            );
            return 'ok';
        });
    }

    /**
     * Définit l'année courante : l'ancienne perd ce statut, la nouvelle le reçoit, dans la même transaction.
     * @return array{ok:bool, code:string, previous?:?array, target?:array}
     */
    public static function activate(int $id): array
    {
        return self::inTransaction(static function () use ($id): array {
            // On verrouille toutes les lignes (table minuscule) : personne ne peut changer l'état en même temps.
            $rows = Database::run('SELECT id, libelle, est_courante, cloturee FROM annees_scolaires FOR UPDATE')->fetchAll();
            $target = null;
            $previous = null;
            foreach ($rows as $row) {
                if ((int) $row['id'] === $id) {
                    $target = $row;
                }
                if ((int) $row['est_courante'] === 1) {
                    $previous = $row;
                }
            }
            if ($target === null) {
                return ['ok' => false, 'code' => 'introuvable'];
            }
            if ((int) $target['cloturee'] === 1) {
                return ['ok' => false, 'code' => 'cloturee'];
            }
            if ((int) $target['est_courante'] === 1) {
                return ['ok' => false, 'code' => 'deja_courante'];
            }
            // Ordre important : d'abord retirer l'ancienne (l'index unique n'accepte qu'une année courante).
            Database::run('UPDATE annees_scolaires SET est_courante = 0 WHERE est_courante = 1');
            Database::run('UPDATE annees_scolaires SET est_courante = 1 WHERE id = ? AND cloturee = 0', [$id]);
            return ['ok' => true, 'code' => 'ok', 'previous' => $previous, 'target' => $target];
        });
    }

    /**
     * Clôture une année (elle cesse d'être courante si elle l'était).
     * @return array{ok:bool, code:string, was_current?:bool, target?:array}
     */
    public static function close(int $id, int $adminId): array
    {
        return self::inTransaction(static function () use ($id, $adminId): array {
            $row = Database::run('SELECT id, libelle, est_courante, cloturee FROM annees_scolaires WHERE id = ? FOR UPDATE', [$id])->fetch();
            if (!$row) {
                return ['ok' => false, 'code' => 'introuvable'];
            }
            if ((int) $row['cloturee'] === 1) {
                return ['ok' => false, 'code' => 'deja_cloturee'];
            }
            Database::run(
                'UPDATE annees_scolaires SET cloturee = 1, est_courante = 0, cloturee_le = NOW(), cloturee_par = ? WHERE id = ? AND cloturee = 0',
                [$adminId, $id]
            );
            return ['ok' => true, 'code' => 'ok', 'was_current' => (int) $row['est_courante'] === 1, 'target' => $row];
        });
    }

    /**
     * Rouvre une année clôturée (elle redevient "non courante").
     * @return array{ok:bool, code:string, target?:array}
     */
    public static function reopen(int $id): array
    {
        return self::inTransaction(static function () use ($id): array {
            $row = Database::run('SELECT id, libelle, cloturee FROM annees_scolaires WHERE id = ? FOR UPDATE', [$id])->fetch();
            if (!$row) {
                return ['ok' => false, 'code' => 'introuvable'];
            }
            if ((int) $row['cloturee'] !== 1) {
                return ['ok' => false, 'code' => 'non_cloturee'];
            }
            Database::run('UPDATE annees_scolaires SET cloturee = 0, cloturee_le = NULL, cloturee_par = NULL WHERE id = ? AND cloturee = 1', [$id]);
            return ['ok' => true, 'code' => 'ok', 'target' => $row];
        });
    }

    /** Exécute $work dans une transaction : validée si tout va bien, annulée à la moindre exception. */
    private static function inTransaction(callable $work)
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}