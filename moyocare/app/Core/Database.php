<?php
declare(strict_types=1);

namespace MoyoCare\Core;

use PDO;
use PDOStatement;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(string $host, int $port, ?string $name, string $user, string $pass): PDO
    {
        $dsn = "mysql:host={$host};port={$port};" . ($name ? "dbname={$name};" : '') . 'charset=utf8mb4';
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'"); // timestamps are UTC
        return $pdo;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = config('database');
            self::$pdo = self::connect($c['host'], $c['port'], $c['name'], $c['user'], $c['pass']);
        }
        return self::$pdo;
    }

    /** @param array<int,mixed> $params */
    public static function q(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** @param array<int,mixed> $params @return array<string,mixed>|null */
    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::q($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** @param array<int,mixed> $params @return array<int,array<string,mixed>> */
    public static function all(string $sql, array $params = []): array
    {
        return self::q($sql, $params)->fetchAll();
    }

    /** @param array<int,mixed> $params */
    public static function value(string $sql, array $params = []): mixed
    {
        $v = self::q($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** @param array<int,mixed> $params */
    public static function run(string $sql, array $params = []): int
    {
        return self::q($sql, $params)->rowCount();
    }

    /** @param array<string,mixed> $data */
    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        self::q($sql, array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<int,mixed> $params
     * @return array{items:array<int,array<string,mixed>>,total:int,page:int,per_page:int,pages:int}
     */
    public static function paginate(string $sql, array $params, int $page, int $perPage = 20): array
    {
        $page = max(1, $page);
        $total = (int) self::value("SELECT COUNT(*) FROM ({$sql}) AS counted", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;
        $items = self::all($sql . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset, $params);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => $pages];
    }
}
