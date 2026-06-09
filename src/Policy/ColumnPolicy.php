<?php
namespace App\Policy;

/**
 * Policy kolom (SERVER-SIDE): blocked / masked / identifier(visible) / name / visible.
 * Berlaku untuk tampilan DAN export.
 */
final class ColumnPolicy
{
    private array $blockedTokens;
    private array $maskedTokens;
    private array $identifiers;   // exact, case-insensitive
    private array $nameCols;      // exact, case-insensitive
    private string $namePolicy;

    public function __construct(array $wl)
    {
        $this->blockedTokens = array_map('strtolower', $wl['blocked_columns_tokens'] ?? []);
        $this->maskedTokens  = array_map('strtolower', $wl['masked_columns_tokens'] ?? []);
        $this->identifiers   = array_map('strtolower', $wl['identifier_columns'] ?? []);
        $this->nameCols      = array_map('strtolower', $wl['patient_name_columns'] ?? []);
        $this->namePolicy    = $wl['patient_name_policy'] ?? 'visible';
    }

    /** @return 'blocked'|'masked'|'identifier'|'name'|'visible' */
    public function classify(string $col): string
    {
        $c = strtolower($col);
        foreach ($this->blockedTokens as $t) {
            if ($t !== '' && strpos($c, $t) !== false) return 'blocked';
        }
        if (in_array($c, $this->identifiers, true)) return 'identifier';
        if (in_array($c, $this->nameCols, true))    return 'name';
        foreach ($this->maskedTokens as $t) {
            if ($t !== '' && strpos($c, $t) !== false) return 'masked';
        }
        return 'visible';
    }

    public function isExportable(string $col): bool
    {
        return $this->classify($col) !== 'blocked';
    }

    /** Apakah nilai kolom perlu disamarkan saat keluar (UI/CSV)? */
    public function isMasked(string $col): bool
    {
        $k = $this->classify($col);
        if ($k === 'masked') return true;
        if ($k === 'name')   return $this->namePolicy === 'masked';
        return false;
    }

    public function maskValue(string $col, $val): string
    {
        if ($val === null || $val === '') return '';
        $c = strtolower($col);
        if (strpos($c, 'email') !== false) {
            [$u, $d] = array_pad(explode('@', (string)$val, 2), 2, '');
            $tld = $d !== '' ? '.' . (explode('.', $d)[count(explode('.', $d)) - 1]) : '.com';
            return substr($u, 0, 2) . '***@***' . $tld;
        }
        if (strpos($c, 'hp') !== false || strpos($c, 'telp') !== false ||
            strpos($c, 'telepon') !== false || strpos($c, 'phone') !== false) {
            $s = (string)$val;
            return strlen($s) > 8 ? substr($s, 0, 4) . '••••' . substr($s, -4) : '••••';
        }
        // alamat/address dan lainnya: tampilkan kata pertama + samaran
        $first = preg_split('/\s+/', trim((string)$val))[0] ?? '';
        return $first . ' ••••••';
    }

    /** Label untuk tab Struktur. */
    public function label(string $col): string
    {
        switch ($this->classify($col)) {
            case 'blocked':    return '⛔ blocked';
            case 'masked':     return '🔒 masked';
            case 'name':       return $this->namePolicy === 'masked' ? '🔒 masked (nama)' : '👁 visible (nama)';
            case 'identifier': return '👁 visible (identifier)';
            default:           return '👁 visible';
        }
    }
}
