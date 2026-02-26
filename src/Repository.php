<?php

class Repository {
    private PDO $db;
    private array $allColumns    = []; // every column except id
    private array $textColumns   = [];
    private array $numericColumns = [];

    public function __construct(PDO $db) {
        $this->db = $db;
        $this->loadSchema();
    }

    // schema awareness
    
    /*
     * Read column names and types directly from the database schema.
     * Splits them into text and numeric groups for use in queries and views.
     * The `id` column is always excluded — it's internal.
     */
    private function loadSchema(): void {
        $cols = $this->db->query("PRAGMA table_info(data)")->fetchAll();
        foreach ($cols as $col) {
            if ($col['name'] === 'id') continue;
            $this->allColumns[] = $col['name'];
            if (strtoupper($col['type']) === 'REAL') {
                $this->numericColumns[] = $col['name'];
            } else {
                $this->textColumns[] = $col['name'];
            }
        }
    }

    // expose schema to views and router
    public function getColumns(): array        { return $this->allColumns; }
    public function getTextColumns(): array    { return $this->textColumns; }
    public function getNumericColumns(): array { return $this->numericColumns; }

    public function isInitialized(): bool {
        return count($this->allColumns) > 0;
    }

    public function getColumnTypes(): array {
        $types = [];
        foreach ($this->allColumns as $col) {
            $types[$col] = in_array($col, $this->numericColumns, true) ? 'REAL' : 'TEXT';
        }
        return $types;
    }

    // reads

    public function findAll(array $filters = [], int $page = 1, int $perPage = 25): array {
        [$where, $params] = $this->buildWhere($filters);
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT * FROM data $where ORDER BY id LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function count(array $filters = []): int {
        [$where, $params] = $this->buildWhere($filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM data $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function find(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM data WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // mutations

    public function create(array $data): int {
        $cols    = $this->allColumns;
        $colList = implode(', ', $cols);
        $phs     = implode(', ', array_map(fn($c) => ":$c", $cols));
        $stmt    = $this->db->prepare("INSERT INTO data ($colList) VALUES ($phs)");
        $stmt->execute($this->sanitize($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void {
        $sets = implode(', ', array_map(fn($c) => "$c = :$c", $this->allColumns));
        $stmt = $this->db->prepare("UPDATE data SET $sets WHERE id = :id");
        $stmt->execute([':id' => $id] + $this->sanitize($data));
    }

    public function delete(int $id): void {
        $this->db->prepare("DELETE FROM data WHERE id = :id")
                 ->execute([':id' => $id]);
    }

    // stats

    public function overallStats(): array {
        // COUNT(*) plus AVG of every numeric column
        $aggs = array_map(
            fn($c) => "ROUND(AVG($c), 1) AS $c",
            $this->numericColumns
        );
        $select = implode(', ', array_merge(['COUNT(*) AS total'], $aggs));
        return $this->db->query("SELECT $select FROM data")->fetch();
    }

    public function statsByGroup(string $col): array {
        $this->assertSafeColumn($col, $this->textColumns);
        $aggs   = array_map(fn($c) => "ROUND(AVG($c), 1) AS $c", $this->numericColumns);
        $select = implode(', ', array_merge(["$col AS label", 'COUNT(*) AS total'], $aggs));
        $stmt   = $this->db->prepare(
            "SELECT $select FROM data
             WHERE $col IS NOT NULL AND $col != ''
             GROUP BY $col
             ORDER BY total DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function distinctValues(string $col): array {
        $this->assertSafeColumn($col, $this->textColumns);
        return array_column(
            $this->db->query(
                "SELECT DISTINCT $col FROM data WHERE $col IS NOT NULL AND $col != '' ORDER BY $col"
            )->fetchAll(),
            $col
        );
    }

    // helpers

    private function buildWhere(array $filters): array {
        $conditions = [];
        $params     = [];
        foreach ($this->textColumns as $col) {
            if (!empty($filters[$col])) {
                $conditions[] = "$col = :$col";
                $params[":$col"] = $filters[$col];
            }
        }
        return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
    }

    private function sanitize(array $data): array {
        $params = [];
        foreach ($this->allColumns as $col) {
            $val = $data[$col] ?? null;
            if (in_array($col, $this->numericColumns, true)) {
                $params[":$col"] = ($val !== null && $val !== '') ? (float)$val : null;
            } else {
                $params[":$col"] = ($val !== '' && $val !== null) ? $val : null;
            }
        }
        return $params;
    }

    private function assertSafeColumn(string $col, array $allowed): void {
        if (!in_array($col, $allowed, true)) {
            throw new InvalidArgumentException("Invalid column: $col");
        }
    }
}
