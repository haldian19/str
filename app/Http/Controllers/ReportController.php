<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function summary(Request $request, ReportService $reports)
    {
        $period = (string) $request->query('period', 'daily');
        if (! in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
            $period = 'daily';
        }

        return response()->json($reports->summary($period));
    }

    public function finance(ReportService $reports)
    {
        return response()->json($reports->finance());
    }

    public function lookup(Request $request, OrderService $orders)
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:24'],
        ], [
            'phone.required' => 'Masukkan nomor HP terlebih dahulu.',
        ]);

        return response()->json([
            'orders' => $orders->lookupByPhone($validated['phone']),
        ]);
    }

    public function history(Request $request, OrderService $orders)
    {
        $search = (string) $request->query('q', '');

        return response()->json([
            'orders' => $orders->history($search),
        ]);
    }
}
