<?php

namespace App\Services;

use App\Models\CashEntry;
use App\Models\User;
use Carbon\CarbonImmutable;

class CashEntryService
{
    public function add(string $type, int $amount, string $note, User $user): CashEntry
    {
        return CashEntry::create([
            'type' => $type,
            'amount' => $amount,
            'note' => $note,
            'created_by' => $user->name,
            'occurred_on' => CarbonImmutable::now()->toDateString(),
        ]);
    }

    public function list(int $limit = 60): array
    {
        return CashEntry::query()
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (CashEntry $entry): array => [
                'id' => $entry->id,
                'type' => $entry->type,
                'amount' => $entry->amount,
                'note' => $entry->note,
                'created_by' => $entry->created_by,
                'occurred_on' => $entry->occurred_on?->toDateString(),
            ])->all();
    }
}
