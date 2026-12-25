<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClockOutShiftRequest;
use App\Http\Requests\StoreShiftRequest;
use App\Services\AuditService;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index(Request $request, ShiftService $shifts)
    {
        $filter = $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'open', 'closed'], true)) {
            $filter = 'all';
        }

        return response()->json([
            'shifts' => $shifts->list($filter),
        ]);
    }

    public function clockIn(StoreShiftRequest $request, ShiftService $shifts, AuditService $audit)
    {
        $shift = $shifts->clockIn($request->validated());
        $audit->record('shift.clock_in', [], null, 'shift', $shift->id);

        return response()->json([
            'message' => 'Jam masuk berhasil dicatat.',
            'shift' => $shift,
        ], 201);
    }

    public function clockOut(ClockOutShiftRequest $request, ShiftService $shifts, AuditService $audit)
    {
        $validated = $request->validated();
        $shift = $shifts->clockOut(
            (int) $validated['shift_id'],
            $validated['clock_out'] ?? null,
            $validated['note'] ?? null
        );
        $audit->record('shift.clock_out', [], null, 'shift', $shift->id);

        return response()->json([
            'message' => 'Jam keluar berhasil dicatat.',
            'shift' => $shift,
        ]);
    }
}
