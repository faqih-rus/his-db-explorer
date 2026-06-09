<?php
namespace App\Datasource;

use App\Query\IdentifierWhitelist;
use App\Query\SelectBuilder;

/**
 * Sumber data MySQLi READ-ONLY (Tahap 4B) untuk HIS DUMMY.
 * - Koneksi memakai user SELECT-only (dbexplorer_reader_dummy).
 * - Metadata kolom/index dibaca dari information_schema, dibatasi DB whitelist.
 * - browse() memakai SelectBuilder + prepared statement; LIMIT & timeout berlaku.
 * - JANGAN dipakai untuk HIS operasional.
 */
final class MysqliReadOnlyDataSource implements DataSource
{
    private \mysqli $db;
    private IdentifierWhitelist $idw;
    private SelectBuilder $builder;

    public function __construct(array $conn, private array $wl, private int $timeoutSec = 5)
    {
        $this->idw = new IdentifierWhitelist($wl);
        $this->builder = new SelectBuilder();
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->db = new \mysqli($conn['host'], $conn['username'], $conn['password'], $conn['database'], $conn['port']);
        $this->db->set_charset($conn['charset'] ?? 'utf8mb4');
    }

    public function listDatabases(): array
    {
        return $this->wl['allowed_databases'] ?? [];
    }

    public function listTables(string $db): array
    {
        if (!$this->idw->isDatabaseAllowed($db)) return [];
        $blocked = $this->wl['blocked_tables'] ?? [];
        $out = [];
        $stmt = $this->db->prepare(
            "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME"
        );
        $stmt->bind_param('s', $db);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $t = $row['TABLE_NAME'];
            if (!in_array("$db.$t", $blocked, true) && $this->idw->isTableAllowed($db, $t)) {
                $out[] = $t;
            }
        }
        return $out;
    }

    public function getColumns(string $db, string $table): array
    {
        if (!$this->idw->isTableAllowed($db, $table)) return [];
        $stmt = $this->db->prepare(
            "SELECT COLUMN_NAME, DATA_TYPE, COLUMN_KEY, IS_NULLABLE
             FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION"
        );
        $stmt->bind_param('ss', $db, $table);
        $stmt->execute();
        $res = $stmt->get_result();
        $cols = [];
        while ($row = $res->fetch_assoc()) {
            $key = $row['COLUMN_KEY'] === 'PRI' ? 'PRI' : ($row['COLUMN_KEY'] === 'UNI' ? 'UNI' : ($row['COLUMN_KEY'] === 'MUL' ? 'MUL' : ''));
            $cols[] = ['name' => $row['COLUMN_NAME'], 'type' => $row['DATA_TYPE'], 'key' => $key, 'null' => $row['IS_NULLABLE']];
        }
        return $cols;
    }

    public function getIndexes(string $db, string $table): array
    {
        if (!$this->idw->isTableAllowed($db, $table)) return [];
        $stmt = $this->db->prepare(
            "SELECT INDEX_NAME, NON_UNIQUE, INDEX_TYPE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS COLS
             FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
             GROUP BY INDEX_NAME, NON_UNIQUE, INDEX_TYPE ORDER BY INDEX_NAME"
        );
        $stmt->bind_param('ss', $db, $table);
        $stmt->execute();
        $res = $stmt->get_result();
        $idx = [];
        while ($row = $res->fetch_assoc()) {
            $idx[] = ['name' => $row['INDEX_NAME'], 'cols' => $row['COLS'], 'unique' => ((int)$row['NON_UNIQUE'] === 0), 'type' => $row['INDEX_TYPE']];
        }
        return $idx;
    }

    public function isBigTable(string $db, string $table): bool
    {
        if (in_array("$db.$table", $this->wl['big_tables'] ?? [], true)) return true;
        // estimasi metadata (TANPA COUNT(*) penuh)
        $stmt = $this->db->prepare(
            "SELECT TABLE_ROWS FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?"
        );
        $stmt->bind_param('ss', $db, $table);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $est = (int)($res['TABLE_ROWS'] ?? 0);
        return $est >= (int)($this->wl['big_table_threshold_rows'] ?? 100000);
    }

    /** @param string[] $columns kolom yang sudah lolos policy & whitelist */
    public function browseColumns(string $db, string $table, array $columns, array $conds, int $limit): array
    {
        if (!$this->idw->isTableAllowed($db, $table)) return [];
        $this->applyQueryTimeout();
        $built = $this->builder->build($db, $table, $columns, $conds, $limit);
        $stmt = $this->db->prepare($built['sql']);
        if ($built['params']) {
            $stmt->bind_param($built['types'], ...$built['params']);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) $rows[] = $row;
        return $rows;
    }

    public function browse(string $db, string $table, array $conds, int $limit): array
    {
        $cols = array_map(fn($c) => $c['name'], $this->getColumns($db, $table));
        return $this->browseColumns($db, $table, $cols, $conds, $limit);
    }

    /**
     * Timeout per-query 5 detik. Prioritas MySQL (>=5.7.8): SET SESSION MAX_EXECUTION_TIME (ms).
     * Fallback MariaDB: SET SESSION max_statement_time (detik). Non-fatal bila tak didukung.
     */
    private function applyQueryTimeout(): void
    {
        $ms  = (int)$this->timeoutSec * 1000;
        $sec = (int)$this->timeoutSec;
        $isMaria = stripos($this->db->server_info ?? '', 'mariadb') !== false;
        try {
            if ($isMaria) {
                $this->db->query("SET SESSION max_statement_time=$sec");
            } else {
                $this->db->query("SET SESSION MAX_EXECUTION_TIME=$ms");
            }
        } catch (\Throwable $e) {
            // engine tidak mendukung setting timeout sesi — jangan fatal; catat untuk diagnosa.
            error_log('[DBX timeout] tidak dapat set timeout sesi: ' . $e->getMessage());
        }
    }
}
