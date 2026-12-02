<?php

declare(strict_types=1);

namespace ApplyHub\Core;

/**
 * Generic table repository used by the admin CRUD controller.
 *
 * Column names are always supplied by configuration (config/admin/resources.php),
 * never by request input, and values are bound as parameters.
 */
final class Repository
{
    /**
     * @param array<int,string> $columns writable columns
     */
    public function __construct(
        private string $table,
        private array $columns,
        private string $primaryKey = 'id'
    ) {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/', $table)) {
            throw new \InvalidArgumentException('Invalid table name.');
        }
    }

    /** @return array<int,array<string,mixed>> */
    public function all(string $orderBy = 'id DESC', int $limit = 0, int $offset = 0): array
    {
        $sql = "SELECT * FROM `{$this->table}` ORDER BY {$this->safeOrder($orderBy)}";
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        }
        return Database::select($sql);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return Database::first(
            "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id LIMIT 1",
            ['id' => $id]
        );
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $data = $this->filter($data);
        if ($data === []) {
            throw new \InvalidArgumentException('No valid columns supplied.');
        }

        $columns = array_keys($data);
        $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);

        $sql = "INSERT INTO `{$this->table}` (`" . implode('`,`', $columns) . '`) VALUES ('
            . implode(',', $placeholders) . ')';

        return Database::insert($sql, $data);
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): int
    {
        $data = $this->filter($data);
        unset($data[$this->primaryKey]);

        if ($data === []) {
            return 0;
        }

        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "`{$column}` = :{$column}";
        }

        $data['__pk'] = $id;
        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $sets) . " WHERE `{$this->primaryKey}` = :__pk";

        return Database::execute($sql, $data);
    }

    public function delete(int $id): int
    {
        return Database::execute(
            "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id",
            ['id' => $id]
        );
    }

    /** @param array<string,mixed> $where */
    public function count(array $where = []): int
    {
        [$clause, $params] = $this->whereClause($where);
        return (int) Database::scalar("SELECT COUNT(*) FROM `{$this->table}`{$clause}", $params);
    }

    /**
     * @param array<string,mixed> $where
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public function query(string $sql, array $params = []): array
    {
        return Database::select($sql, $params);
    }

    /** @return array<int,string> */
    public function columns(): array
    {
        return $this->columns;
    }

    public function table(): string
    {
        return $this->table;
    }

    /**
     * Allowed keys only — protects against mass-assignment of id/role fields.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function filter(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (in_array($key, $this->columns, true)) {
                $out[$key] = $value;
            }
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $where
     * @return array{0:string,1:array<string,mixed>}
     */
    private function whereClause(array $where): array
    {
        if ($where === []) {
            return ['', []];
        }

        $parts = [];
        $params = [];
        $i = 0;
        foreach ($where as $column => $value) {
            if (!preg_match('/^[a-z_][a-z0-9_]*$/', $column)) {
                continue;
            }
            $key = 'w' . $i++;
            $parts[] = "`{$column}` = :{$key}";
            $params[$key] = $value;
        }

        return $parts === [] ? ['', []] : [' WHERE ' . implode(' AND ', $parts), $params];
    }

    /**
     * Allow "column ASC|DESC" pairs only.
     */
    private function safeOrder(string $orderBy): string
    {
        $parts = [];
        foreach (explode(',', $orderBy) as $chunk) {
            $chunk = trim($chunk);
            if (preg_match('/^([a-z_][a-z0-9_]*)(?:\s+(ASC|DESC))?$/i', $chunk, $m)) {
                $parts[] = '`' . $m[1] . '` ' . (strtoupper($m[2] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC');
            }
        }
        return $parts === [] ? '`' . $this->primaryKey . '` DESC' : implode(', ', $parts);
    }
}
