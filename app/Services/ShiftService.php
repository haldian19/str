<?php

namespace App\Services;

use App\Models\Shift;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class ShiftService
{
    public function list(string $filter = 'all'): array
    {
        $query = Shift::query()
            ->orderByDesc('work_date')
            ->orderByDesc('id');

        if ($filter === 'open') {
            $query->whereNull('clock_out');
        } elseif ($filter === 'closed') {
            $query->whereNotNull('clock_out');
        }

        return $query->limit(200)->get()
            ->map(fn (Shift $shift): array => [
                'id' => $shift->id,
                'work_date' => $shift->work_date?->toDateString(),
                'employee_name' => $shift->employee_name,
                'role' => $shift->role,
                'shift_name' => $shift->shift_name,
                'clock_in' => $shift->clock_in,
                'clock_out' => $shift->clock_out,
                'note' => $shift->note,
                'duration' => $this->duration($shift),
            ])->all();
    }

    public function clockIn(array $data): Shift
    {
        $today = CarbonImmutable::now()->toDateString();

        $alreadyOpen = Shift::query()
            ->where('work_date', $today)
            ->where('employee_name', $data['employee_name'])
            ->whereNull('clock_out')
            ->exists();

        if ($alreadyOpen) {
            throw ValidationException::withMessages([
                'employee_name' => 'Karyawan ini masih memiliki shift aktif. Catat jam keluar terlebih dahulu.',
            ]);
        }

        return Shift::create([
            'work_date' => $today,
            'employee_name' => $data['employee_name'],
            'role' => $data['role'],
            'shift_name' => 'Harian',
            'clock_in' => CarbonImmutable::now()->format('H:i'),
            'note' => $data['note'] ?? null,
        ]);
    }

    public function clockOut(int $shiftId, ?string $time = null, ?string $note = null): Shift
    {
        $shift = Shift::find($shiftId);

        if (! $shift) {
            throw ValidationException::withMessages([
                'shift' => 'Data shift tidak ditemukan.',
            ]);
        }

        if ($shift->clock_out) {
            throw ValidationException::withMessages([
                'shift' => 'Shift ini sudah memiliki jam keluar.',
            ]);
        }

        $shift->update([
            'clock_out' => $time ?: CarbonImmutable::now()->format('H:i'),
            'note' => $note ?: $shift->note,
        ]);

        return $shift->refresh();
    }

    private function duration(Shift $shift): string
    {
        if (! $shift->clock_in) {
            return '-';
        }

        if (! $shift->clock_out) {
            return 'Berjalan';
        }

        $in = CarbonImmutable::createFromFormat('H:i', $shift->clock_in);
        $out = CarbonImmutable::createFromFormat('H:i', $shift->clock_out);
        $minutes = max(0, (int) abs($out->diffInMinutes($in)));

        return intdiv($minutes, 60).'j '.($minutes % 60).'m';
    }
}
