<?php
namespace App\Query;

/**
 * Membangun SELECT view-only: kolom whitelist + WHERE (prepared) + LIMIT.
 * TIDAK PERNAH membentuk statement non-SELECT. Tidak ada raw SQL dari user.
 *
 * Mengembalikan:
 *   - sql      : string dengan placeholder '?'
 *   - params   : array nilai untuk bind
 *   - types    : string tipe mysqli (mis. 'ss')
 *   - preview  : SQL display-only (nilai disisipkan utk preview UI, bukan dieksekusi)
 */
final class SelectBuilder
{
    /**
     * @param string[] $columns  kolom (sudah lolos policy & whitelist)
     * @param array<int,array{col:string,op:string,val:mixed}> $conds
     */
    public function build(string $db, string $table, array $columns, array $conds, int $limit): array
    {
        $qcols = implode(', ', array_map([IdentifierWhitelist::class, 'quote'], $columns));
        $from  = IdentifierWhitelist::quote($db) . '.' . IdentifierWhitelist::quote($table);

        $where = [];
        $params = [];
        $types = '';
        $previewWhere = [];

        foreach ($conds as $c) {
            $op = $c['op'];
            if (!OperatorAllowlist::isAllowed($op)) {
                // Defense-in-depth: controller seharusnya sudah menolak (422). Jika sampai sini,
                // ini bug/abuse -> jangan diam-diam abaikan; gagalkan tegas.
                throw new \InvalidArgumentException('Operator tidak diizinkan: ' . (string)$op);
            }
            $col = IdentifierWhitelist::quote($c['col']);
            if ($op === 'IS NULL') {
                $where[] = "$col IS NULL";
                $previewWhere[] = "{$c['col']} IS NULL";
            } elseif ($op === 'BETWEEN') {
                [$a, $b] = array_pad(array_map('trim', explode(',', (string)$c['val'], 2)), 2, '');
                $where[] = "$col BETWEEN ? AND ?";
                $params[] = $a; $params[] = $b; $types .= 'ss';
                $previewWhere[] = "{$c['col']} BETWEEN '$a' AND '$b'";
            } elseif ($op === 'IN') {
                $items = array_filter(array_map('trim', explode(',', (string)$c['val'])), fn($s) => $s !== '');
                if (!$items) continue;
                $ph = implode(', ', array_fill(0, count($items), '?'));
                $where[] = "$col IN ($ph)";
                foreach ($items as $it) { $params[] = $it; $types .= 's'; }
                $previewWhere[] = "{$c['col']} IN (" . implode(', ', array_map(fn($s) => "'$s'", $items)) . ")";
            } else { // = != < > <= >= LIKE
                $where[] = "$col $op ?";
                $params[] = (string)$c['val']; $types .= 's';
                $previewWhere[] = "{$c['col']} $op '" . (string)$c['val'] . "'";
            }
        }

        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
        $previewWhereSql = $previewWhere ? (' WHERE ' . implode(' AND ', $previewWhere)) : '';
        $limit = max(1, $limit);

        return [
            'sql'     => "SELECT $qcols FROM $from$whereSql LIMIT $limit",
            'params'  => $params,
            'types'   => $types,
            'preview' => "SELECT " . implode(', ', $columns) . " FROM $db.$table$previewWhereSql LIMIT $limit",
        ];
    }
}
