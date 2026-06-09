<?php
namespace App\Datasource;

use App\Query\OperatorAllowlist;

/** Sumber data MOCK (Tahap 4A) — tanpa DB. Data dari data/dummy/schema.php. */
final class MockDataSource implements DataSource
{
    private array $schema;
    private array $wl;

    public function __construct(array $schema, array $whitelist)
    {
        $this->schema = $schema;
        $this->wl = $whitelist;
    }

    public function listDatabases(): array
    {
        return array_values(array_filter(array_keys($this->schema),
            fn($db) => in_array($db, $this->wl['allowed_databases'] ?? [], true)));
    }

    public function listTables(string $db): array
    {
        $blocked = $this->wl['blocked_tables'] ?? [];
        return array_values(array_filter(array_keys($this->schema[$db]['tables'] ?? []),
            fn($t) => !in_array("$db.$t", $blocked, true)));
    }

    public function getColumns(string $db, string $table): array
    {
        return $this->schema[$db]['tables'][$table]['columns'] ?? [];
    }

    public function getIndexes(string $db, string $table): array
    {
        return $this->schema[$db]['tables'][$table]['indexes'] ?? [];
    }

    public function isBigTable(string $db, string $table): bool
    {
        return in_array("$db.$table", $this->wl['big_tables'] ?? [], true);
    }

    public function browse(string $db, string $table, array $conds, int $limit): array
    {
        $cols = array_map(fn($c) => $c['name'], $this->getColumns($db, $table));
        return $this->browseColumns($db, $table, $cols, $conds, $limit);
    }

    /** @param string[] $columns proyeksi hanya kolom ini (blocked tak pernah ikut). */
    public function browseColumns(string $db, string $table, array $columns, array $conds, int $limit): array
    {
        $rows = $this->schema[$db]['tables'][$table]['rows'] ?? [];
        $out = [];
        foreach ($rows as $r) {
            if (!$this->matches($r, $conds)) continue;
            $proj = [];
            foreach ($columns as $c) { $proj[$c] = $r[$c] ?? null; }
            $out[] = $proj;
            if (count($out) >= $limit) break;
        }
        return $out;
    }

    private function matches(array $row, array $conds): bool
    {
        foreach ($conds as $c) {
            if (!OperatorAllowlist::isAllowed($c['op'])) {
                // Defense-in-depth: controller sudah 422; jika sampai sini, gagalkan tegas (jangan silent-ignore).
                throw new \InvalidArgumentException('Operator tidak diizinkan: ' . (string)$c['op']);
            }
            $v = $row[$c['col']] ?? null;
            $fv = $c['val'];
            switch ($c['op']) {
                case '=':  if ((string)$v !== (string)$fv) return false; break;
                case '!=': if ((string)$v === (string)$fv) return false; break;
                case '<':  if (!($v < $fv)) return false; break;
                case '>':  if (!($v > $fv)) return false; break;
                case '<=': if (!($v <= $fv)) return false; break;
                case '>=': if (!($v >= $fv)) return false; break;
                case 'IS NULL': if (!($v === null || $v === '')) return false; break;
                case 'IN':
                    $items = array_map('trim', explode(',', (string)$fv));
                    if (!in_array((string)$v, $items, true)) return false; break;
                case 'BETWEEN':
                    [$a, $b] = array_pad(array_map('trim', explode(',', (string)$fv, 2)), 2, '');
                    if (!((string)$v >= $a && (string)$v <= $b)) return false; break;
                case 'LIKE':
                    if (!$this->likeMatch((string)$v, (string)$fv)) return false; break;
            }
        }
        return true;
    }

    /** SQL LIKE: % = any, _ = one. 'term%' = prefix (pakai index di backend); '%term%' = contains. */
    private function likeMatch(string $value, string $pattern): bool
    {
        $re = preg_quote($pattern, '/');
        $re = str_replace(['%', '_'], ['.*', '.'], $re);
        return (bool)preg_match('/^' . $re . '$/i', $value);
    }
}
