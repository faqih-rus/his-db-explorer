<?php
/**
 * TEMPLATE koneksi. SALIN ke connection.local.php dan isi di server DUMMY.
 * connection.local.php TIDAK boleh di-commit (lihat .gitignore) dan TIDAK
 * boleh berisi credential operasional. Hanya untuk HIS DUMMY.
 *
 * Lebih baik: ambil dari environment variable, bukan hard-code.
 */
return [
    'reader' => [
        'host'     => getenv('DBX_DB_HOST') ?: '127.0.0.1',
        'port'     => (int)(getenv('DBX_DB_PORT') ?: 3306),
        'username' => getenv('DBX_DB_USER') ?: 'dbexplorer_reader_dummy',
        'password' => getenv('DBX_DB_PASS') ?: '',   // diisi via env di server dummy
        'database' => getenv('DBX_DB_NAME') ?: 'rspad23',
        'charset'  => 'utf8mb4',
    ],
    // Opsional 4B: audit_writer INSERT-only (lihat sql/02).
    'audit_writer' => [
        'host'     => getenv('DBX_AUDIT_HOST') ?: '127.0.0.1',
        'port'     => (int)(getenv('DBX_AUDIT_PORT') ?: 3306),
        'username' => getenv('DBX_AUDIT_USER') ?: 'dbexplorer_audit_writer_dummy',
        'password' => getenv('DBX_AUDIT_PASS') ?: '',
        'database' => getenv('DBX_AUDIT_DB') ?: 'dbx_audit_dummy',
        'charset'  => 'utf8mb4',
    ],
];
