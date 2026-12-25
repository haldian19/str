<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuditService
{
    private const SENSITIVE_KEYS = ['pin', 'password', 'token', 'secret', 'authorization', 'proof', 'proof_path', 'payment_proof_path'];

    public function __construct(private readonly Request $request) {}

    public function record(
        string $event,
        array $meta = [],
        ?User $actor = null,
        ?string $targetType = null,
        ?int $targetId = null,
        string $severity = 'info'
    ): ?AuditLog {
        try {
            return AuditLog::create([
                'event' => substr($event, 0, 100),
                'severity' => in_array($severity, ['info', 'notice', 'warning', 'critical'], true) ? $severity : 'info',
                'actor_type' => $actor ? 'staff' : ($this->request->user() ? 'staff' : 'guest'),
                'actor_id' => $actor?->id ?? $this->request->user()?->id,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'ip' => substr((string) $this->request->ip(), 0, 45),
                'user_agent' => substr((string) $this->request->userAgent(), 0, 255),
                'meta' => $this->sanitize($meta),
                'created_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            Log::error('audit.record.failed', ['event' => $event, 'error' => $exception->getMessage()]);

            return null;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 100, ?string $event = null): array
    {
        $query = AuditLog::query()->orderByDesc('id');

        if ($event) {
            $query->where('event', $event);
        }

        return $query->limit(min(max($limit, 1), 200))->get()->map(fn (AuditLog $log) => [
            'id' => $log->id,
            'event' => $log->event,
            'severity' => $log->severity,
            'actor' => $log->actor_type === 'staff' ? 'Staf #'.$log->actor_id : 'Publik',
            'target' => $log->target_type ? $log->target_type.($log->target_id ? '#'.$log->target_id : '') : '',
            'ip' => $log->ip,
            'meta' => $log->meta ?? [],
            'created_at' => $log->created_at?->toIso8601String(),
        ])->all();
    }

    public function events(): array
    {
        return AuditLog::query()->select('event')->distinct()->orderBy('event')->pluck('event')->all();
    }

    private function sanitize(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->sanitize($value) : (is_scalar($value) || $value === null ? $value : null);
        }

        return $clean;
    }
}
