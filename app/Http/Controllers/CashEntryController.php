<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCashEntryRequest;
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

    public function store(SaveCashEntryRequest $request, CashEntryService $cashEntries)
    {
        $validated = $request->validated();
        $entry = $cashEntries->add(
            $validated['type'],
            (int) $validated['amount'],
            $validated['note'],
            $request->user()
        );

        return response()->json([
            'message' => $entry->type === 'capital'
                ? 'Modal awal berhasil ditambahkan.'
                : 'Pengeluaran berhasil dicatat.',
            'entry' => $entry,
        ], 201);
    }
}
