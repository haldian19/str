<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class PrivacyService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Hapus pesanan lama (beserta bukti bayar/PII) dan log audit lama.
     *
     * @return array<string, int>
     */
    public function purge(?int $orderDays = null, ?int $auditDays = null): array
    {
        $orderCutoff = Carbon::now()->subDays($orderDays ?? (int) config('starbas.order_retention_days', 90));
        $auditCutoff = Carbon::now()->subDays($auditDays ?? (int) config('starbas.audit_retention_days', 180));

        $orders = Order::query()
            ->whereIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->where('created_at', '<', $orderCutoff)
            ->get(['id', 'payment_proof_path']);

        $disk = Storage::disk('local');
        $deletedOrders = 0;
        $deletedProofs = 0;

        foreach ($orders as $order) {
            if ($order->payment_proof_path && $disk->exists($order->payment_proof_path)) {
                if ($disk->delete($order->payment_proof_path)) {
                    $deletedProofs++;
                }
            }
            // Hapus item terkait lebih dulu (FK), lalu pesanan (PII ikut terhapus).
            $order->items()->delete();
            $order->delete();
            $deletedOrders++;
        }

        $deletedAudits = AuditLog::query()->where('created_at', '<', $auditCutoff)->delete();

        $this->audit->record('privacy.purge', [
            'order_days' => $orderDays ?? (int) config('starbas.order_retention_days', 90),
            'audit_days' => $auditDays ?? (int) config('starbas.audit_retention_days', 180),
            'deleted_orders' => $deletedOrders,
            'deleted_proofs' => $deletedProofs,
            'deleted_audit_logs' => $deletedAudits,
        ], null, null, null, 'notice');

        return [
            'deleted_orders' => $deletedOrders,
            'deleted_proofs' => $deletedProofs,
            'deleted_audit_logs' => $deletedAudits,
        ];
    }
}
