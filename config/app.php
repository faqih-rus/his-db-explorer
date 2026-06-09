<?php
/**
 * Konfigurasi aplikasi (DUMMY). Tidak ada credential di sini.
 * Sumber koneksi (replica/produksi) di dunia nyata = config server, bukan user.
 */
return (function () {
    $config = [
    // Site/connection profile aktif (MVP: profil tunggal RSPAD Bermis).
    // Tidak ada hot-switch koneksi di halaman Explorer; ganti profil = kembali ke launcher (future).
    'site' => [
        'site_code'        => getenv('DBX_SITE_CODE')  ?: 'RSPAD_BERMIS',
        'site_name'        => getenv('DBX_SITE_NAME')  ?: 'RSPAD Gatot Soebroto - HIS Bermis',
        'environment_type' => getenv('DBX_ENV_TYPE')   ?: 'dummy',   // dummy | replica | operational
        'connection_label' => getenv('DBX_CONN_LABEL') ?: 'RSPAD HIS Bermis / Dummy - 192.168.0.116',
        'db_name'          => getenv('DBX_DB_NAME')    ?: 'rspad23',
        // is_operational diturunkan di bawah (jangan di-set manual).
    ],

    // 'mock'  = tanpa DB sama sekali (Tahap 4A, data dari data/dummy/schema.php)
    // 'mysqli'= integrasi terbatas ke HIS DUMMY read-only (Tahap 4B)
    'datasource' => getenv('DBX_DATASOURCE') ?: 'mock',

    // Label konteks koneksi untuk badge UI (display only).
    'connection_profile' => getenv('DBX_CONN_PROFILE') ?: 'replica', // replica|production_ro

    'limits' => [
        'default_page_size'      => 25,
        'page_size_options'      => [25, 50, 100],
        'browse_hard_cap'        => 100,   // hard cap tampilan browse
        'query_timeout_seconds'  => 5,
        'table_search_min_chars' => 3,
        'table_search_max_results' => 30,
    ],

    'export' => [
        'enabled'        => true,
        'row_options'    => [100, 500, 1000],
        'max_rows'       => 1000,          // hard ceiling v1
        'require_reason' => true,
        'require_filter_for_big_tables'         => true,
        'allow_unfiltered_small_tables'         => true,  // keputusan final: tabel kecil boleh export tanpa filter
        // Soft cap (D11) — penandaan audit, BUKAN blokir (kecuali DBA minta hard cap):
        'soft_cap_exports_per_day' => 20,
        'soft_cap_rows_per_day'    => 5000,
    ],

    'csv' => [
        'separator' => ',',   // konfigurabel: ',' atau ';' (D10)
        'bom'       => true,  // UTF-8 BOM untuk Excel
    ],

    'audit' => [
        // 'file' (default dummy) | 'mysqli' (audit_writer INSERT-only, 4B opsional)
        'driver' => getenv('DBX_AUDIT_DRIVER') ?: 'file',
        'file'   => __DIR__ . '/../storage/audit/audit.jsonl',
    ],
    ];
    // Turunkan flag operasional dari environment_type (jangan di-hardcode).
    $config['site']['is_operational'] = ($config['site']['environment_type'] === 'operational');
    return $config;
})();
