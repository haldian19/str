<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCashEntryRequest;
use App\Services\AuditService;
use App\Services\CashEntryService;
use Illuminate\Http\Request;

class CashEntryController extends Controller
{
    public function index(CashEntryService $cashEntries)
    {
        return response()->json([
            'entries' => $cashEntries->list(),
        ]);
    }

    public function store(SaveCashEntryRequest $request, CashEntryService $cashEntries, AuditService $audit)
    {
        $validated = $request->validated();
        $entry = $cashEntries->add(
            $validated['type'],
            (int) $validated['amount'],
            $validated['note'],
            $request->user()
        );
        $audit->record('cash_entry.created', ['type' => $entry->type, 'amount' => $entry->amount], $request->user(), 'cash_entry', $entry->id, 'notice');

        return response()->json([
            'message' => $entry->type === 'capital'
                ? 'Modal awal berhasil ditambahkan.'
                : 'Pengeluaran berhasil dicatat.',
            'entry' => $entry,
        ], 201);
    }
}
