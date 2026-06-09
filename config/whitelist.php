<?php
/**
 * Whitelist/blacklist/masking (DUMMY).
 * ISI BERDASARKAN HASIL INVENTORY (sql/90_schema_inventory_queries.sql).
 * Semua penegakan dilakukan SERVER-SIDE.
 *
 * Pencocokan kolom (blocked/masked/identifier/name) bersifat case-insensitive
 * dan berbasis "token" pada nama kolom (lihat ColumnPolicy).
 */
$db = getenv('DBX_DB_NAME') ?: 'rspad23'; // nama DB nyata (dummy & operasional sama), dari env
return [
    // Kontrol utama: hanya database ini yang boleh diakses.
    'allowed_databases' => [$db],

    // Mode akses tabel per-database: 'blocklist' (default) | 'whitelist'
    'table_access_mode' => [$db => 'blocklist'],

    // Tabel diblokir total (tidak muncul, tidak bisa di-browse/search/export).
    'blocked_tables' => [
        "$db.sys_credential",
        "$db.app_config",
        "$db.db_connection",
        "$db.user_session",
        "$db.key_bridging",
    ],

    // Dipakai hanya bila table_access_mode = 'whitelist'
    'allowed_tables' => [],

    // Kolom diblokir total (token, dicocokkan ke nama kolom; case-insensitive).
    'blocked_columns_tokens' => [
        'password', 'passwd', 'token', 'secret', 'api_key', 'apikey',
        'credential', 'session', 'config', 'koneksi', 'bridge', 'bridging',
    ],

    // Kolom dimasking default (kontak pasien).
    'masked_columns_tokens' => [
        'alamat', 'address', 'no_hp', 'nohp', 'telepon', 'telp', 'phone', 'email',
    ],

    // Identifier operasional/audit yang VISIBLE (termasuk NIK/NoKA).
    'identifier_columns' => [
        'RegID', 'NoReg', 'MEDRECID', 'NoRM', 'NIK', 'NoKTP', 'NoKA',
        'DepartemenID', 'DokterID', 'Tanggal', 'status',
    ],

    // Nama pasien: visible default (config-driven).
    'patient_name_columns' => ['nama_pasien', 'nama'],
    'patient_name_policy'  => 'visible', // 'visible' | 'masked'

    // Tabel besar: daftar manual dan/atau ambang baris (estimasi metadata, tanpa COUNT(*) penuh).
    'big_tables' => ["$db.transaksi"],
    'big_table_threshold_rows' => 100000,

    // Quick Search Nama Pasien: prefix-only (LIKE 'term%'). contains (%term%) butuh izin DBA (D14).
    'name_search_mode' => 'prefix', // 'prefix' | 'contains_allowed_small_tables'
];
