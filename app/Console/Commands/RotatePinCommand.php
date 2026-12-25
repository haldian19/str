<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Console\Command;

class RotatePinCommand extends Command
{
    protected $signature = 'starbas:pin {role : owner atau kasir} {pin : PIN baru (6 digit)}';

    protected $description = 'Ganti PIN staf (disimpan ter-hash) untuk peran tertentu';

    public function handle(AuditService $audit): int
    {
        $role = strtolower((string) $this->argument('role'));
        $pin = (string) $this->argument('pin');

        if (! in_array($role, ['owner', 'kasir'], true)) {
            $this->error('Peran harus owner atau kasir.');

            return self::FAILURE;
        }

        if (! preg_match('/^\d{6}$/', $pin)) {
            $this->error('PIN harus tepat 6 digit angka.');

            return self::FAILURE;
        }

        if (app()->environment('production') && in_array($pin, ['123456', '000000', '111111', '654321', '112233'], true)) {
            $this->error('PIN terlalu lemah untuk produksi. Gunakan kombinasi 6 digit yang tidak mudah ditebak.');

            return self::FAILURE;
        }

        $user = User::query()->where('role', $role)->first();
        if (! $user) {
            $this->error("Akun untuk peran {$role} tidak ditemukan.");

            return self::FAILURE;
        }

        $user->forceFill(['pin' => $pin])->save();

        $audit->record('auth.pin.rotated', ['role' => $role], $user, 'user', $user->id, 'notice');
        $this->info("PIN {$role} berhasil diperbarui.");

        return self::SUCCESS;
    }
}
