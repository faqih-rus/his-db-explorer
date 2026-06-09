<?php
namespace App\Audit;

use App\Policy\ColumnPolicy;

/**
 * Ringkasan filter AMAN untuk AUDIT (bukan untuk tampilan ke user).
 * Aturan:
 *  - blocked  : tidak boleh sampai (condition sudah ditolak 422 di controller); defensif -> [blocked].
 *  - masked   : nilai dimasking via ColumnPolicy.
 *  - sensitive identifier (NIK/NoKA/NoRM/MEDRECID/NIP/NRP/BPJS): tampil sebagian (awalan) + ***.
 *  - lainnya  : nilai apa adanya, tetapi dipotong agar tidak kebablasan.
 *  - reason/keperluan export dipotong maksimal 255 karакter.
 */
final class FilterSummary
{
    /** token nama kolom yang dianggap sensitif (identifier ber-PII). */
    private const SENSITIVE_TOKENS = ['nik', 'noka', 'no_ka', 'bpjs', 'norm', 'medrecid', 'nip', 'nrp', 'noktp'];

    private const MAX_VALUE_LEN = 40;
    public const MAX_REASON_LEN = 255;

    /** panjang & potong yang aman walau mbstring tidak terpasang. */
    private static function len(string $s): int
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
    }
    private static function cut(string $s, int $start, ?int $len = null): string
    {
        if (function_exists('mb_substr')) {
            return $len === null ? mb_substr($s, $start, null, 'UTF-8') : mb_substr($s, $start, $len, 'UTF-8');
        }
        return $len === null ? substr($s, $start) : substr($s, $start, $len);
    }

    public static function safe(array $conds, ColumnPolicy $policy): string
    {
        if (!$conds) return '-';
        $parts = [];
        foreach ($conds as $c) {
            $col = (string)($c['col'] ?? '');
            $op  = (string)($c['op'] ?? '');
            if ($op === 'IS NULL') { $parts[] = "$col IS NULL"; continue; }

            $raw = is_array($c['val'] ?? null) ? implode(',', $c['val']) : (string)($c['val'] ?? '');
            $parts[] = "$col $op " . self::redactValue($col, $raw, $policy);
        }
        return implode(' AND ', $parts);
    }

    private static function redactValue(string $col, string $val, ColumnPolicy $policy): string
    {
        $kind = $policy->classify($col);
        if ($kind === 'blocked') return '[blocked]';                 // defensif; seharusnya sudah ditolak
        if ($policy->isMasked($col)) return $policy->maskValue($col, $val);

        $lc = strtolower($col);
        foreach (self::SENSITIVE_TOKENS as $t) {
            if (strpos($lc, $t) !== false) return self::partial($val);
        }
        // nilai non-sensitif: potong panjang
        $v = trim($val);
        if (self::len($v) > self::MAX_VALUE_LEN) $v = self::cut($v, 0, self::MAX_VALUE_LEN) . '…';
        return $v;
    }

    /** Tampilkan sebagian: awalan ≤4 char + *** (atau hash pendek bila terlalu pendek). */
    private static function partial(string $val): string
    {
        $v = trim($val);
        if ($v === '') return '';
        $clean = rtrim($v, '%');            // buang wildcard prefix nama bila ada
        if (self::len($clean) <= 2) return 'h:' . substr(sha1($v), 0, 8); // terlalu pendek -> hash pendek
        $head = self::cut($clean, 0, 4);
        return $head . '***';
    }

    public static function reason(string $reason): string
    {
        $r = trim($reason);
        if (self::len($r) > self::MAX_REASON_LEN) $r = self::cut($r, 0, self::MAX_REASON_LEN);
        return $r;
    }
}
