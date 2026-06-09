<?php
namespace App\Search;

/**
 * UX wrapper Tab Cari -> kondisi Structured Filter (BUKAN query engine baru).
 * - Identifier (RegID/NoReg/MEDRECID/NIK/NoKA/DepartemenID): '='
 * - Nama pasien: PREFIX -> LIKE 'term%' (bukan contains; agar index bisa dipakai)
 * - Tanggal: BETWEEN (dari,sampai) / >= / <=
 * Hasil diarahkan ke Browse dengan filter aktif.
 */
final class SearchToFilter
{
    public const QUICK_IDENT = ['RegID','NoReg','MEDRECID','NoRM','NIK','NoKA','DepartemenID'];

    /**
     * @param array $quick  mis. ['NoReg'=>'R-1', 'nama_pasien'=>'DIDIN', 'Tanggal_from'=>'2026-06-01','Tanggal_to'=>'2026-06-02']
     * @param array $advanced  daftar {col,op,val}
     * @return array<int,array{col:string,op:string,val:mixed}>
     */
    public static function toConditions(array $quick, array $advanced = []): array
    {
        $conds = [];
        foreach (self::QUICK_IDENT as $f) {
            if (isset($quick[$f]) && trim((string)$quick[$f]) !== '') {
                $conds[] = ['col' => $f, 'op' => '=', 'val' => trim((string)$quick[$f])];
            }
        }
        // Nama pasien: PREFIX
        foreach (['nama_pasien', 'nama'] as $nameCol) {
            if (isset($quick[$nameCol]) && trim((string)$quick[$nameCol]) !== '') {
                $conds[] = ['col' => $nameCol, 'op' => 'LIKE', 'val' => trim((string)$quick[$nameCol]) . '%']; // prefix
                break;
            }
        }
        // Tanggal range
        $from = trim((string)($quick['Tanggal_from'] ?? ''));
        $to   = trim((string)($quick['Tanggal_to'] ?? ''));
        if ($from !== '' && $to !== '') {
            $conds[] = ['col' => 'Tanggal', 'op' => 'BETWEEN', 'val' => "$from,$to"];
        } elseif ($from !== '') {
            $conds[] = ['col' => 'Tanggal', 'op' => '>=', 'val' => $from];
        } elseif ($to !== '') {
            $conds[] = ['col' => 'Tanggal', 'op' => '<=', 'val' => $to];
        }
        // Advanced (passthrough; operator divalidasi di SelectBuilder/allowlist)
        foreach ($advanced as $c) {
            if (!empty($c['col']) && !empty($c['op'])) {
                $conds[] = ['col' => $c['col'], 'op' => $c['op'], 'val' => $c['val'] ?? ''];
            }
        }
        return $conds;
    }
}
