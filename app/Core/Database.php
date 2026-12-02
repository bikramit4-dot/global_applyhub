<?php

declare(strict_types=1);

namespace ApplyHub\Core;

use PDO;
use PDOException;

/**
 * PDO connection and thin query helpers.
 *
 * Every query in this application runs through prepared statements.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $driver = (string) env('DB_DRIVER', 'mysql');
        $host = (string) env('DB_HOST', '127.0.0.1');
        $port = (string) env('DB_PORT', '3306');
        $database = (string) env('DB_DATABASE', 'applyhub');
        $username = (string) env('DB_USERNAME', 'root');
        $password = (string) env('DB_PASSWORD', '');

        $dsn = $driver === 'sqlite'
            ? 'sqlite:' . $database
            : sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];

        try {
            self::$pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            error_log('[ApplyHub] Database connection failed: ' . $e->getMessage());
            throw new PDOException('Unable to connect to the database. Check the DB_* values in your .env file.', (int) $e->getCode());
        }

        if ($driver !== 'sqlite') {
            // Keep MySQL's clock on the same timezone as PHP so scheduled
            // content and date filters behave predictably.
            try {
                $tz = new \DateTimeZone((string) env('APP_TIMEZONE', 'Asia/Kathmandu'));
                $offset = (new \DateTimeImmutable('now', $tz))->format('P');
                self::$pdo->exec("SET time_zone = '" . $offset . "'");
            } catch (\Throwable) {
                // Non-fatal: the server default is used.
            }
        }

        return self::$pdo;
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public static function select(string $sql, array $params = []): array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute(self::bind($params));
        return $stmt->fetchAll();
    }

    /**
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    public static function first(string $sql, array $params = []): ?array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute(self::bind($params));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array<string,mixed> $params
     */
    public static function scalar(string $sql, array $params = []): mixed
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute(self::bind($params));
        $value = $stmt->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * @param array<string,mixed> $params
     */
    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute(self::bind($params));
        return $stmt->rowCount();
    }

    /**
     * @param array<string,mixed> $params
     */
    public static function insert(string $sql, array $params = []): int
    {
        self::execute($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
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
     * Accept both ['id' => 1] and [':id' => 1].
     *
     * @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    private static function bind(array $params): array
    {
        if ($params === []) {
            return [];
        }

        // Positional (?, ?, ?) parameters are passed through untouched.
        if (array_is_list($params)) {
            return $params;
        }

        $hasBare = false;
        foreach (array_keys($params) as $key) {
            if (!str_starts_with((string) $key, ':')) {
                $hasBare = true;
                break;
            }
        }

        if (!$hasBare) {
            return $params;
        }

        $out = [];
        foreach ($params as $key => $value) {
            $out[str_starts_with((string) $key, ':') ? $key : ':' . $key] = $value;
        }
        return $out;
    }

    private function __construct()
    {
    }
}
