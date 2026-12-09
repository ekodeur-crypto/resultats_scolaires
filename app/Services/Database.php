<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Logger;

/**
 * Connexion PDO unique (une seule par requête).
 *  - exceptions PDO activées ;
 *  - requêtes préparées RÉELLES (EMULATE_PREPARES = false) : les paramètres ne sont
 *    jamais collés dans le texte SQL, ce qui bloque les injections SQL ;
 *  - UTF-8 (utf8mb4) ;
 *  - le message d'erreur de connexion (qui peut contenir l'hôte et l'utilisateur)
 *    est écrit dans le journal, jamais montré à l'utilisateur.
 */
final class Database
{
    private static ?\PDO $pdo = null;

    public static function pdo(): \PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $c = config('database');
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['database'], $c['charset']);
        try {
            $pdo = new \PDO($dsn, (string) $c['username'], (string) $c['password'], [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES   => false,
                \PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            // Même fuseau horaire que PHP, pour que NOW() de MySQL et date() de PHP concordent.
            $offset = (new \DateTimeImmutable('now', new \DateTimeZone((string) config('app.timezone'))))->format('P');
            $pdo->exec("SET time_zone = '" . $offset . "'");
        } catch (\PDOException $e) {
            Logger::error('Connexion base de données impossible : ' . $e->getMessage());
            throw new DatabaseConnectionException('Connexion à la base de données impossible.');
        }
        return self::$pdo = $pdo;
    }

    /** Prépare et exécute une requête : Database::run('SELECT ... WHERE id = ?', [$id]). */
    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function lastInsertId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }
}
