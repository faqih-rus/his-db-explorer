<?php
namespace App\Export;

use App\Policy\ColumnPolicy;

/**
 * Controlled CSV Export (server-side).
 * - Hanya kolom exportable (blocked di-drop), masked tetap masked.
 * - Sanitasi formula injection: sel diawali = + - @ (atau tab/CR) -> di-prefix '.
 * - Separator konfigurabel, opsi BOM UTF-8.
 * - Nama file: username + timestamp + nama_tabel (pola D12).
 */
final class CsvExporter
{
    public function __construct(private ColumnPolicy $policy, private array $csvCfg) {}

    public function filename(string $username, string $table): string
    {
        $u = preg_replace('/[^A-Za-z0-9_.-]/', '', $username);
        $t = preg_replace('/[^A-Za-z0-9_.-]/', '', $table);
        return $u . '_' . date('Ymd-His') . '_' . $t . '.csv';
    }

    /**
     * @param string[] $columns kolom exportable (tanpa blocked)
     * @param array<int,array<string,mixed>> $rows
     */
    public function build(array $columns, array $rows): string
    {
        $sep = ($this->csvCfg['separator'] ?? ',') === ';' ? ';' : ',';
        $out = ($this->csvCfg['bom'] ?? true) ? "\xEF\xBB\xBF" : '';

        $out .= implode($sep, array_map(fn($c) => $this->cell($c, $sep), $columns)) . "\r\n";
        foreach ($rows as $r) {
            $line = [];
            foreach ($columns as $c) {
                $v = $r[$c] ?? '';
                if ($this->policy->isMasked($c)) {
                    $v = $this->policy->maskValue($c, $v); // masked tetap masked di export
                }
                $line[] = $this->cell($v, $sep);
            }
            $out .= implode($sep, $line) . "\r\n";
        }
        return $out;
    }

    private function cell($v, string $sep): string
    {
        $s = (string)$v;
        // anti CSV/Excel formula injection
        if ($s !== '' && strpbrk($s[0], "=+-@\t\r") !== false) {
            $s = "'" . $s;
        }
        if (strpbrk($s, "\"\n\r" . $sep) !== false) {
            $s = '"' . str_replace('"', '""', $s) . '"';
        }
        return $s;
    }
}
