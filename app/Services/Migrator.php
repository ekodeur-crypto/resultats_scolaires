<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Migrations de la base de données.
 *
 * Chaque fichier database/migrations/NNN_description.sql est appliqué UNE seule fois,
 * dans l'ordre des noms. Les migrations déjà appliquées sont notées dans la table
 * schema_migrations. Utilisation : php database/migrate.php (voir README).
 *
 * Règle d'équipe : toute nouvelle colonne ou table utilisée par le code arrive dans
 * une NOUVELLE migration, dans le même commit que le code. On ne modifie jamais une
 * migration déjà partagée.
 *
 * Attention : MySQL valide automatiquement chaque CREATE / ALTER (pas de retour arrière).
 * Si une migration échoue au milieu, elle n'est pas notée comme appliquée : il faut
 * corriger la base à la main (ou recréer la base de développement) avant de relancer.
 */
final class Migrator
{
    private const TABLE = 'schema_migrations';

    /**
     * Bases créées AVANT l'existence de ce système (import manuel dans phpMyAdmin) :
     * si la table témoin existe déjà, la migration est notée comme appliquée sans être rejouée.
     */
    private const BASELINE = [
        '001_schema_v3.sql'   => 'admins',
        '002_auth_admins.sql' => 'admin_reinitialisations_mdp',
    ];

    public function __construct(private \PDO $pdo, private string $dir)
    {
    }

    /** Crée la base (nom = DB_NAME) si elle n'existe pas encore. */
    public static function ensureDatabase(array $c): void
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $c['database'])) {
            throw new ConfigurationException('DB_NAME ne doit contenir que des lettres, des chiffres et _.');
        }
        $dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $c['host'], $c['port'], $c['charset']);
        $pdo = new \PDO($dsn, (string) $c['username'], (string) $c['password'], [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $c['database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }

    /** @return string[] noms de tous les fichiers de migration, triés */
    public function all(): array
    {
        $files = glob(rtrim($this->dir, '/') . '/*.sql') ?: [];
        $names = array_map('basename', $files);
        sort($names, SORT_STRING);
        return $names;
    }

    /** @return string[] */
    public function applied(): array
    {
        $this->ensureTable();
        return $this->pdo->query('SELECT nom FROM ' . self::TABLE . ' ORDER BY nom')->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** @return string[] */
    public function pending(): array
    {
        return array_values(array_diff($this->all(), $this->applied()));
    }

    /**
     * Applique toutes les migrations en attente.
     * @param callable(string):void $out affichage de la progression
     * @return string[] migrations appliquées
     */
    public function migrate(callable $out): array
    {
        $this->baseline($out);
        $done = [];
        foreach ($this->pending() as $name) {
            $out("→ {$name}");
            $statements = self::split((string) file_get_contents($this->dir . '/' . $name));
            foreach ($statements as $i => $sql) {
                try {
                    $this->pdo->exec($sql);
                } catch (\PDOException $e) {
                    throw new \RuntimeException(sprintf(
                        "Échec de %s (instruction %d/%d) : %s\n--- Instruction ---\n%s",
                        $name, $i + 1, count($statements), $e->getMessage(), mb_substr($sql, 0, 500)
                    ), 0, $e);
                }
            }
            $this->markApplied($name);
            $done[] = $name;
        }
        return $done;
    }

    /** Note une migration comme appliquée SANS l'exécuter (base déjà à jour à la main). */
    public function markApplied(string $name): void
    {
        if (!in_array($name, $this->all(), true)) {
            throw new \InvalidArgumentException("Migration inconnue : {$name}");
        }
        $this->ensureTable();
        $this->pdo->prepare('INSERT IGNORE INTO ' . self::TABLE . ' (nom) VALUES (?)')->execute([$name]);
    }

    /**
     * Découpe un fichier SQL en instructions (séparateur « ; »), en ignorant les « ; »
     * situés dans les chaînes, les identifiants `...` et les commentaires.
     * @return string[]
     */
    public static function split(string $sql): array
    {
        $statements = [];
        $current = '';
        $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            // Commentaires : -- (suivi d'un espace), # et /* ... */ ; ils ne sont pas conservés.
            if (($c === '-' && $next === '-' && in_array($sql[$i + 2] ?? "\n", [' ', "\t", "\n", "\r"], true)) || $c === '#') {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $len : $end;
                $current .= "\n";
                continue;
            }
            if ($c === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $len : $end + 1;
                $current .= ' ';
                continue;
            }

            // Chaînes et identifiants : copiés tels quels jusqu'au délimiteur fermant.
            if ($c === "'" || $c === '"' || $c === '`') {
                $j = $i + 1;
                while ($j < $len) {
                    if ($sql[$j] === '\\' && $c !== '`') {
                        $j += 2;
                        continue;
                    }
                    if ($sql[$j] === $c) {
                        if (($sql[$j + 1] ?? '') === $c) {   // '' ou `` : délimiteur doublé
                            $j += 2;
                            continue;
                        }
                        break;
                    }
                    $j++;
                }
                $current .= substr($sql, $i, $j - $i + 1);
                $i = $j;
                continue;
            }

            if ($c === ';') {
                if (trim($current) !== '') {
                    $statements[] = trim($current);
                }
                $current = '';
                continue;
            }
            $current .= $c;
        }
        if (trim($current) !== '') {
            $statements[] = trim($current);
        }
        return $statements;
    }

    private function ensureTable(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' (
            nom          VARCHAR(190) NOT NULL,
            appliquee_le TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (nom)
        ) ENGINE=InnoDB');
    }

    private function baseline(callable $out): void
    {
        if ($this->applied() !== []) {
            return;
        }
        foreach (self::BASELINE as $name => $table) {
            if ($this->tableExists($table)) {
                $this->markApplied($name);
                $out("= {$name} (déjà présente dans la base : notée comme appliquée)");
            }
        }
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $stmt->execute([$table]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
