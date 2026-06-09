<?php
namespace App\Query;

/**
 * Validasi identifier (db/tabel/kolom) terhadap whitelist & skema.
 * Identifier TIDAK bisa di-parameterkan, jadi harus divalidasi lalu di-quote backtick.
 */
final class IdentifierWhitelist
{
    public function __construct(private array $wl) {}

    public function isDatabaseAllowed(string $db): bool
    {
        return in_array($db, $this->wl['allowed_databases'] ?? [], true);
    }

    public function isTableAllowed(string $db, string $table): bool
    {
        if (!$this->isDatabaseAllowed($db)) return false;
        $mode = ($this->wl['table_access_mode'][$db] ?? 'blocklist');
        $fqt  = "$db.$table";
        if ($mode === 'whitelist') {
            return in_array($fqt, $this->wl['allowed_tables'] ?? [], true);
        }
        return !in_array($fqt, $this->wl['blocked_tables'] ?? [], true);
    }

    /** Kolom valid jika ada di daftar kolom tabel (dari datasource) dan namanya aman. */
    public function isColumnValid(string $col, array $knownColumns): bool
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $col)) return false;
        return in_array($col, $knownColumns, true);
    }

    public static function quote(string $ident): string
    {
        // hanya dipanggil SETELAH validasi; escape backtick utk jaga-jaga
        return '`' . str_replace('`', '``', $ident) . '`';
    }
}
