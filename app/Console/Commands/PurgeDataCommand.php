<?php

namespace App\Console\Commands;

use App\Services\PrivacyService;
use Illuminate\Console\Command;

class PurgeDataCommand extends Command
{
    protected $signature = 'starbas:purge-data
        {--order-days= : Hari retensi pesanan selesai/batal (default dari config/starbas.php)}
        {--audit-days= : Hari retensi log audit (default dari config/starbas.php)}';

    protected $description = 'Hapus pesanan lama beserta bukti bayar/PII dan log audit sesuai kebijakan retensi';

    public function handle(PrivacyService $privacy): int
    {
        $orderDays = $this->option('order-days') !== null ? (int) $this->option('order-days') : null;
        $auditDays = $this->option('audit-days') !== null ? (int) $this->option('audit-days') : null;

        if (($orderDays !== null && $orderDays < 1) || ($auditDays !== null && $auditDays < 1)) {
            $this->error('Jumlah hari retensi minimal 1.');

            return self::FAILURE;
        }

        $result = $privacy->purge($orderDays, $auditDays);

        $this->info(sprintf(
            'Selesai: %d pesanan, %d bukti bayar, %d log audit dihapus.',
            $result['deleted_orders'],
            $result['deleted_proofs'],
            $result['deleted_audit_logs']
        ));

        return self::SUCCESS;
    }
}
