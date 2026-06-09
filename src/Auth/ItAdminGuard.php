<?php
namespace App\Auth;

/**
 * GERBANG OTORISASI — SATU LEVEL: keanggotaan grup IT Administrator.
 *
 * STATUS: STUB DUMMY (Tahap 4A/4B). D1a produksi BELUM selesai.
 * Di dummy, user distub sebagai anggota IT Administrator.
 * JANGAN dipakai di produksi sampai field session HIS asli (D1a) dipastikan.
 *
 * Catatan: asal organisasi (user_origin) HANYA metadata audit — TIDAK dipakai
 * untuk keputusan otorisasi apa pun di kelas ini.
 */
final class ItAdminGuard
{
    /** @return array{username:string,nama_lengkap:string,email:string,is_it_admin:bool} */
    public static function currentUser(): array
    {
        // ====== STUB DUMMY ======
        // Produksi (nanti, setelah D1a): baca dari session HIS dan tentukan
        // keanggotaan grup IT Administrator dari field/role yang otoritatif.
        return [
            'username'     => 'dummy_admin',
            'nama_lengkap' => 'Dummy IT Administrator',
            'email'        => 'dummy_admin@sismedika.com', // contoh generik untuk uji OrgMapper (audit-only)
            'is_it_admin'  => true,
            'group_level'  => 'IT Administrator',
        ];
    }

    /** Otorisasi: anggota IT Administrator -> true; selain itu -> false (tolak total). */
    public static function authorize(): bool
    {
        return self::currentUser()['is_it_admin'] === true;
    }
}
