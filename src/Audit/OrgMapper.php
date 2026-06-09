<?php
namespace App\Audit;

/**
 * Mapping asal organisasi untuk AUDIT (audit-only, BUKAN otorisasi).
 * Aturan: domain email perusahaan -> organization_type.
 *   @sismedika.com -> sismedika / "Sismedika"
 *   selain itu     -> internal_rs (atau unknown sesuai keputusan DBA)
 * Fallback: mapping manual (daftar user) bila email tak tersedia/konsisten.
 *
 * PENTING: nilai ini TIDAK pernah memengaruhi hak akses.
 */
final class OrgMapper
{
    /** @param array<string,array{type:string,name:string}> $manualMap username=>org (opsional) */
    public function __construct(private array $manualMap = []) {}

    /** @return array{user_origin:string,organization_type:string,organization_name:string} */
    public function map(?string $email, ?string $username = null): array
    {
        $email = strtolower(trim((string)$email));
        if ($email !== '' && str_ends_with($email, '@sismedika.com')) {
            return $this->res('sismedika', 'Sismedika');
        }
        if ($username !== null && isset($this->manualMap[$username])) {
            $m = $this->manualMap[$username];
            return $this->res($m['type'] ?? 'unknown', $m['name'] ?? 'Unknown');
        }
        if ($email !== '') {
            // domain dikenal non-sismedika -> anggap internal_rs (dapat disesuaikan DBA)
            return $this->res('internal_rs', 'RS (internal)');
        }
        return $this->res('unknown', 'Unknown');
    }

    private function res(string $type, string $name): array
    {
        return ['user_origin' => $type, 'organization_type' => $type, 'organization_name' => $name];
    }
}
