<?php
/**
 * Skema + data DUMMY (Tahap 4A). Tidak ada koneksi DB.
 * Bila lingkungan dummy nyata berisi salinan PII pasien, masking/blocked tetap
 * berlaku via ColumnPolicy (server-side) — data di sini hanya contoh sintetis.
 */
return [
  'rspad23' => [
    'label' => 'HIS dummy (non-operasional)',
    'tables' => [
      'pasien' => [
        'columns' => [
          ['name'=>'MEDRECID','type'=>'varchar(15)','key'=>'PRI'],
          ['name'=>'NIK','type'=>'varchar(16)','key'=>'MUL'],
          ['name'=>'NoKA','type'=>'varchar(13)','key'=>'MUL'],
          ['name'=>'nama_pasien','type'=>'varchar(60)','key'=>'MUL'],
          ['name'=>'tgl_lahir','type'=>'date','key'=>''],
          ['name'=>'alamat','type'=>'varchar(120)','key'=>''],
          ['name'=>'no_hp','type'=>'varchar(20)','key'=>''],
          ['name'=>'email','type'=>'varchar(60)','key'=>''],
          ['name'=>'DepartemenID','type'=>'int','key'=>''],
          ['name'=>'password_portal','type'=>'varchar(255)','key'=>''],
        ],
        'indexes' => [
          ['name'=>'PRIMARY','cols'=>'MEDRECID','unique'=>true,'type'=>'BTREE'],
          ['name'=>'idx_nik','cols'=>'NIK','unique'=>false,'type'=>'BTREE'],
          ['name'=>'idx_noka','cols'=>'NoKA','unique'=>false,'type'=>'BTREE'],
          ['name'=>'idx_nama','cols'=>'nama_pasien','unique'=>false,'type'=>'BTREE'],
        ],
        'rows' => [
          ['MEDRECID'=>'RM-000123','NIK'=>'3273010101900001','NoKA'=>'0001234567890','nama_pasien'=>'Budi Santoso','tgl_lahir'=>'1990-01-01','alamat'=>'Jl. Merdeka No. 12','no_hp'=>'081234567890','email'=>'budi.s@example.com','DepartemenID'=>3,'password_portal'=>'x'],
          ['MEDRECID'=>'RM-000124','NIK'=>'3273010202910002','NoKA'=>'0001234567891','nama_pasien'=>'Didin Hidayat','tgl_lahir'=>'1991-02-02','alamat'=>'Jl. Asia Afrika No. 5','no_hp'=>'081298765432','email'=>'didin.h@example.com','DepartemenID'=>5,'password_portal'=>'x'],
          ['MEDRECID'=>'RM-000125','NIK'=>'3273010303920003','NoKA'=>'0001234567892','nama_pasien'=>'Agus Wijaya','tgl_lahir'=>'1992-03-03','alamat'=>'Jl. Braga No. 99','no_hp'=>'081211112222','email'=>'agus.w@example.com','DepartemenID'=>3,'password_portal'=>'x'],
          ['MEDRECID'=>'RM-000126','NIK'=>'3273010404930004','NoKA'=>'0001234567893','nama_pasien'=>'Dewi Lestari','tgl_lahir'=>'1993-04-04','alamat'=>'Jl. Dago No. 21','no_hp'=>'081233334444','email'=>'dewi.l@example.com','DepartemenID'=>7,'password_portal'=>'x'],
        ],
      ],
      'transaksi' => [
        'columns' => [
          ['name'=>'RegID','type'=>'int','key'=>'PRI'],
          ['name'=>'NoReg','type'=>'varchar(20)','key'=>'UNI'],
          ['name'=>'MEDRECID','type'=>'varchar(15)','key'=>'MUL'],
          ['name'=>'nama_pasien','type'=>'varchar(60)','key'=>''],
          ['name'=>'NIK','type'=>'varchar(16)','key'=>''],
          ['name'=>'NoKA','type'=>'varchar(13)','key'=>''],
          ['name'=>'DepartemenID','type'=>'int','key'=>'MUL'],
          ['name'=>'DokterID','type'=>'int','key'=>'MUL'],
          ['name'=>'status','type'=>'varchar(12)','key'=>''],
          ['name'=>'total','type'=>'decimal(12,2)','key'=>''],
          ['name'=>'Tanggal','type'=>'datetime','key'=>'MUL'],
          ['name'=>'token_sync','type'=>'varchar(255)','key'=>''],
        ],
        'indexes' => [
          ['name'=>'PRIMARY','cols'=>'RegID','unique'=>true,'type'=>'BTREE'],
          ['name'=>'uq_noreg','cols'=>'NoReg','unique'=>true,'type'=>'BTREE'],
          ['name'=>'idx_medrec','cols'=>'MEDRECID','unique'=>false,'type'=>'BTREE'],
          ['name'=>'idx_tanggal','cols'=>'Tanggal','unique'=>false,'type'=>'BTREE'],
          ['name'=>'idx_dept_tgl','cols'=>'DepartemenID,Tanggal','unique'=>false,'type'=>'BTREE'],
        ],
        'rows' => [
          ['RegID'=>240001,'NoReg'=>'R-240001','MEDRECID'=>'RM-000123','nama_pasien'=>'Budi Santoso','NIK'=>'3273010101900001','NoKA'=>'0001234567890','DepartemenID'=>3,'DokterID'=>11,'status'=>'open','total'=>'250000.00','Tanggal'=>'2026-06-01 09:14','token_sync'=>'x'],
          ['RegID'=>240002,'NoReg'=>'R-240002','MEDRECID'=>'RM-000124','nama_pasien'=>'Didin Hidayat','NIK'=>'3273010202910002','NoKA'=>'0001234567891','DepartemenID'=>5,'DokterID'=>14,'status'=>'closed','total'=>'180000.00','Tanggal'=>'2026-06-01 10:02','token_sync'=>'x'],
          ['RegID'=>240003,'NoReg'=>'R-240003','MEDRECID'=>'RM-000125','nama_pasien'=>'Agus Wijaya','NIK'=>'3273010303920003','NoKA'=>'0001234567892','DepartemenID'=>3,'DokterID'=>11,'status'=>'pending','total'=>'420000.00','Tanggal'=>'2026-06-01 11:30','token_sync'=>'x'],
          ['RegID'=>240004,'NoReg'=>'R-240004','MEDRECID'=>'RM-000126','nama_pasien'=>'Dewi Lestari','NIK'=>'3273010404930004','NoKA'=>'0001234567893','DepartemenID'=>7,'DokterID'=>21,'status'=>'open','total'=>'95000.00','Tanggal'=>'2026-06-02 13:05','token_sync'=>'x'],
        ],
      ],
      'departemen' => [
        'columns' => [
          ['name'=>'DepartemenID','type'=>'int','key'=>'PRI'],
          ['name'=>'nama_departemen','type'=>'varchar(50)','key'=>''],
          ['name'=>'kode','type'=>'varchar(10)','key'=>''],
        ],
        'indexes' => [['name'=>'PRIMARY','cols'=>'DepartemenID','unique'=>true,'type'=>'BTREE']],
        'rows' => [
          ['DepartemenID'=>3,'nama_departemen'=>'IGD','kode'=>'IGD'],
          ['DepartemenID'=>5,'nama_departemen'=>'Poli Umum','kode'=>'POLI'],
          ['DepartemenID'=>7,'nama_departemen'=>'Radiologi','kode'=>'RAD'],
        ],
      ],
      // contoh tabel yang DIBLOKIR (tidak akan muncul karena ada di blocked_tables)
      'app_config' => [
        'columns' => [['name'=>'k','type'=>'varchar(64)','key'=>'PRI'],['name'=>'v','type'=>'text','key'=>'']],
        'indexes' => [], 'rows' => [],
      ],
    ],
  ],
];
