<?php
namespace App\Audit;

use App\Support\H;

/**
 * Audit APPEND-ONLY. Default driver: file (JSON Lines) untuk dummy.
 * Model export: event 'export_attempt' lalu event BARU 'export_success'/'export_failed'
 * (tanpa update baris lama), ditautkan via event_group_id.
 *
 * Konsep audit_writer (INSERT-only) disiapkan untuk 4B (driver 'mysqli'),
 * tetapi default dummy tidak menyentuh audit produksi.
 */
final class AuditLogger
{
    public function __construct(private array $auditCfg) {}

    /** @throws \RuntimeException bila penulisan audit gagal (fail-closed untuk export). */
    private function write(array $event): void
    {
        $event['ts'] = date('Y-m-d H:i:s');
        $driver = $this->auditCfg['driver'] ?? 'file';
        if ($driver === 'file') {
            $path = $this->auditCfg['file'];
            if (!is_dir(dirname($path))) {
                if (!@mkdir(dirname($path), 0775, true) && !is_dir(dirname($path))) {
                    throw new \RuntimeException('Audit dir tidak dapat dibuat: ' . dirname($path));
                }
            }
            // append-only: hanya FILE_APPEND, tidak pernah menulis ulang
            // @ menekan warning; kegagalan ditangani eksplisit via cek return + throw (fail-closed).
            $bytes = @file_put_contents($path, json_encode($event, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n", FILE_APPEND | LOCK_EX);
            if ($bytes === false) {
                throw new \RuntimeException('Audit gagal ditulis ke: ' . $path);
            }
            return;
        }
        // driver 'mysqli' (audit_writer INSERT-only) belum diimplementasikan.
        // FAIL-CLOSED: jangan biarkan export sukses tanpa audit. (Keputusan: utamakan keamanan.)
        throw new \RuntimeException('Audit driver belum diimplementasikan (fail-closed): ' . $driver);
    }

    /** Akses (browse/struktur/index/filter): best-effort, tidak boleh mematahkan navigasi. */
    public function logAccess(array $ctx, string $eventType, array $extra = []): void
    {
        try {
            $this->write(array_merge($ctx, ['event_type' => $eventType], $extra));
        } catch (\Throwable $e) {
            error_log('[DBX audit] logAccess gagal (best-effort): ' . $e->getMessage());
        }
    }

    /** @return string event_group_id */
    public function exportAttempt(array $ctx, array $extra = []): string
    {
        $gid = H::uuid4();
        $this->write(array_merge($ctx, ['event_type' => 'export_attempt', 'event_group_id' => $gid], $extra));
        return $gid;
    }

    public function exportSuccess(array $ctx, string $gid, array $extra = []): void
    {
        $this->write(array_merge($ctx, ['event_type' => 'export_success', 'event_group_id' => $gid], $extra));
    }

    public function exportFailed(array $ctx, string $gid, string $errorCode, array $extra = []): void
    {
        $this->write(array_merge($ctx, ['event_type' => 'export_failed', 'event_group_id' => $gid, 'error_code' => $errorCode], $extra));
    }
}
