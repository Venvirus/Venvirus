<?php
declare(strict_types=1);

namespace MoyoCare\Core;

use PDO;

final class Migrator
{
    /**
     * Apply every pending .sql file in database/migrations, in filename order.
     * Note: MySQL commits DDL statements immediately, so a failed file is not rolled back;
     * fix the cause and re-run (completed files are never repeated).
     * @return array<int,string> human-readable log lines
     */
    public static function migrate(PDO $pdo, string $dir): array
    {
        $log = [];
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            filename VARCHAR(190) NOT NULL,
            batch INT UNSIGNED NOT NULL,
            applied_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_migrations_filename (filename)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $done = $pdo->query('SELECT filename FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $batch = (int) $pdo->query('SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations')->fetchColumn();

        $files = glob(rtrim($dir, '/') . '/*.sql') ?: [];
        sort($files);

        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $done, true)) {
                continue;
            }
            foreach (self::statements((string) file_get_contents($file)) as $sql) {
                try {
                    $pdo->exec($sql);
                } catch (\PDOException $e) {
                    if (stripos(ltrim($sql), 'CREATE TRIGGER') === 0) {
                        $log[] = "  warning: could not create trigger ({$e->getMessage()}); the audit log will not be append-only at database level.";
                        continue;
                    }
                    throw new \RuntimeException("Migration {$name} failed: " . $e->getMessage(), 0, $e);
                }
            }
            $stmt = $pdo->prepare('INSERT INTO migrations (filename, batch, applied_at) VALUES (?, ?, ?)');
            $stmt->execute([$name, $batch, gmdate('Y-m-d H:i:s')]);
            $log[] = "Applied {$name}";
        }
        if ($log === []) {
            $log[] = 'Nothing to migrate: database is up to date.';
        }
        return $log;
    }

    /** @return array<int,string> */
    private static function statements(string $sql): array
    {
        $lines = array_filter(explode("\n", $sql), static fn ($l) => !str_starts_with(ltrim($l), '--'));
        $parts = preg_split('/;\s*(?:\r?\n|$)/', implode("\n", $lines)) ?: [];
        return array_values(array_filter(array_map('trim', $parts), static fn ($s) => $s !== ''));
    }
}
