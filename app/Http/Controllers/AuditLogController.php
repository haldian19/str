<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\PrivacyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuditLogController extends Controller
{
    public function index(Request $request, AuditService $audit): JsonResponse
    {
        $event = $request->query('event');
        if ($event !== null && (! is_string($event) || ! in_array($event, $audit->events(), true))) {
            throw ValidationException::withMessages(['event' => 'Filter log tidak valid.']);
        }

        return response()->json([
            'logs' => $audit->recent(100, is_string($event) ? $event : null),
            'events' => $audit->events(),
            'retention_days' => [
                'orders' => (int) config('starbas.order_retention_days', 90),
                'audit' => (int) config('starbas.audit_retention_days', 180),
            ],
        ]);
    }

    public function purge(Request $request, PrivacyService $privacy): JsonResponse
    {
        $validated = $request->validate([
            'confirm' => ['required', 'accepted'],
        ]);

        $result = $privacy->purge();

        return response()->json([
            'message' => sprintf(
                'Pembersihan selesai: %d pesanan lama dan %d log audit lama dihapus.',
                $result['deleted_orders'],
                $result['deleted_audit_logs']
            ),
            'result' => $result,
        ]);
    }
}
