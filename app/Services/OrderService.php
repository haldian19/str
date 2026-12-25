<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly GeoService $geo,
    ) {}

    public function createVisitor(array $data, UploadedFile $proof, ?float $lat, ?float $lng, ?float $accuracy = null): Order
    {
        $this->assertWithinDistance($lat, $lng, $accuracy);

        $path = $proof->store('proofs', 'local');
        if (! $path) {
            throw ValidationException::withMessages([
                'proof' => 'Bukti pembayaran gagal disimpan. Silakan coba lagi.',
            ]);
        }

        try {
            return DB::transaction(function () use ($data, $path): Order {
                $lines = $this->prepareLines($data['items']);
                [$subtotal, $tax, $total] = $this->totals($lines, $this->settings->taxRate());

                $order = Order::create([
                    'code' => $this->generateCode('visitor'),
                    'source' => 'visitor',
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $this->normalizePhone($data['customer_phone']),
                    'customer_address' => $data['customer_address'] ?? null,
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'tax_rate' => $this->settings->taxRate(),
                    'total' => $total,
                    'payment_method' => 'QRIS',
                    'status' => Order::STATUS_PENDING,
                    'payment_proof_path' => $path,
                    'note' => $data['note'] ?? null,
                ]);

                $this->persistItems($order, $lines);
                $this->deductStock($lines);

                return $order->load('items');
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    public function createStaff(array $data, User $user): Order
    {
        $method = $data['payment_method'];
        if (! in_array($method, ['Tunai', 'QRIS'], true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran harus Tunai atau QRIS.',
            ]);
        }

        return DB::transaction(function () use ($data, $user, $method): Order {
            $lines = $this->prepareLines($data['items']);
            [$subtotal, $tax, $total] = $this->totals($lines, $this->settings->taxRate());

            $cashPaid = null;
            $change = null;

            if ($method === 'Tunai') {
                $cashPaid = (int) ($data['cash_paid'] ?? 0);
                if ($cashPaid < $total) {
                    throw ValidationException::withMessages([
                        'cash_paid' => 'Uang tunai yang diterima kurang dari total pembayaran.',
                    ]);
                }
                $change = $cashPaid - $total;
            }

            $order = Order::create([
                'code' => $this->generateCode('staff'),
                'source' => 'staff',
                'customer_name' => $data['customer_name'] ?: 'Pelanggan',
                'customer_phone' => $this->normalizePhone($data['customer_phone'] ?? ''),
                'subtotal' => $subtotal,
                'tax' => $tax,
                'tax_rate' => $this->settings->taxRate(),
                'total' => $total,
                'payment_method' => $method,
                'cash_paid' => $cashPaid,
                'change_amount' => $change,
                'status' => Order::STATUS_COMPLETED,
                'note' => $data['note'] ?? null,
                'cashier_name' => $user->name,
                'verified_by' => $user->name,
                'paid_at' => now(),
                'verified_at' => now(),
            ]);

            $this->persistItems($order, $lines);
            $this->deductStock($lines);

            return $order->load('items');
        });
    }

    public function verify(Order $order, User $user): Order
    {
        if ($order->status !== Order::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan ini tidak sedang menunggu verifikasi pembayaran.',
            ]);
        }

        $order->update([
            'status' => Order::STATUS_PROCESSING,
            'paid_at' => now(),
            'verified_by' => $user->name,
            'verified_at' => now(),
        ]);

        return $order->refresh()->load('items');
    }

    public function complete(Order $order): Order
    {
        if ($order->status !== Order::STATUS_PROCESSING) {
            throw ValidationException::withMessages([
                'order' => 'Hanya pesanan yang sudah diverifikasi yang dapat diselesaikan.',
            ]);
        }

        $order->update(['status' => Order::STATUS_COMPLETED]);

        return $order->refresh()->load('items');
    }

    public function cancel(Order $order): Order
    {
        if (! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_PROCESSING], true)) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan yang sudah selesai tidak dapat dibatalkan.',
            ]);
        }

        DB::transaction(function () use ($order): void {
            $order->load('items');

            foreach ($order->items as $item) {
                if ($item->menu_id) {
                    Menu::query()->whereKey($item->menu_id)->increment('stock', $item->qty);

                    $recipes = Recipe::query()->where('menu_id', $item->menu_id)->get();
                    foreach ($recipes as $recipe) {
                        Ingredient::query()
                            ->whereKey($recipe->ingredient_id)
                            ->increment('stock', (float) $recipe->qty * $item->qty);
                    }
                }
            }

            $order->update(['status' => Order::STATUS_CANCELLED]);
        });

        return $order->refresh()->load('items');
    }

    public function incoming()
    {
        return Order::query()
            ->incoming()
            ->with('items')
            ->latest()
            ->limit(50)
            ->get();
    }

    public function lookupByPhone(string $phone)
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return Order::query()
            ->with('items')
            ->when($digits !== '', fn ($query) => $query->where('customer_phone', 'like', "%{$digits}%"))
            ->latest()
            ->limit(20)
            ->get();
    }

    public function history(?string $search = null)
    {
        $search = trim((string) $search);

        return Order::query()
            ->with('items')
            ->when($search !== '', function ($query) use ($search) {
                $digits = preg_replace('/\D+/', '', $search) ?? '';
                $query->where(function ($inner) use ($search, $digits) {
                    $inner->where('code', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%");
                    if ($digits !== '') {
                        $inner->orWhere('customer_phone', 'like', "%{$digits}%");
                    }
                });
            })
            ->latest()
            ->limit(100)
            ->get();
    }

    public function visitorStatus(?string $code, string $phone, ?string $name = null): ?Order
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $code = trim((string) $code);
        $name = trim((string) $name);

        if ($digits === '' || ($code === '' && $name === '')) {
            return null;
        }

        return Order::query()
            ->with('items')
            ->where('customer_phone', $digits)
            ->where(function ($inner) use ($code, $name) {
                if ($code !== '') {
                    $inner->whereRaw('LOWER(code) = ?', [strtolower($code)])
                        ->orWhereRaw('LOWER(customer_name) = ?', [strtolower($code)]);
                }
                if ($name !== '') {
                    $method = $code !== '' ? 'orWhereRaw' : 'whereRaw';
                    $inner->{$method}('LOWER(customer_name) = ?', [strtolower($name)]);
                }
            })
            ->latest('id')
            ->first();
    }

    /**
     * @return array<int, array{menu: Menu, qty: int, unit_cost: int}>
     */
    private function prepareLines(array $items): array
    {
        $quantities = [];
        foreach ($items as $item) {
            $menuId = (int) ($item['menu_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            if ($menuId <= 0 || $qty <= 0) {
                continue;
            }
            $quantities[$menuId] = ($quantities[$menuId] ?? 0) + $qty;
        }

        if ($quantities === []) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal satu menu untuk dipesan.',
            ]);
        }

        $menus = Menu::query()
            ->with(['recipes.ingredient:id,name,unit,stock,cost_per_unit'])
            ->whereIn('id', array_keys($quantities))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $lines = [];
        foreach ($quantities as $menuId => $qty) {
            $menu = $menus->get($menuId);
            if (! $menu) {
                throw ValidationException::withMessages([
                    'items' => 'Salah satu menu tidak ditemukan.',
                ]);
            }
            if (! $menu->is_active) {
                throw ValidationException::withMessages([
                    'items' => "Menu {$menu->name} sedang tidak tersedia.",
                ]);
            }
            if ((int) $menu->stock < $qty) {
                throw ValidationException::withMessages([
                    'items' => "Stok menu {$menu->name} tidak cukup. Tersedia {$menu->stock} porsi.",
                ]);
            }

            $recipeCost = (int) round($menu->recipes->sum(
                fn (Recipe $recipe): float => (float) $recipe->qty * (int) ($recipe->ingredient?->cost_per_unit ?? 0)
            ));

            $lines[] = [
                'menu' => $menu,
                'qty' => $qty,
                'unit_cost' => $recipeCost > 0 ? $recipeCost : (int) $menu->cost,
            ];
        }

        $this->assertIngredientsAvailable($lines);

        return $lines;
    }

    /**
     * @param  array<int, array{menu: Menu, qty: int, unit_cost: int}>  $lines
     */
    private function assertIngredientsAvailable(array $lines): void
    {
        $required = [];
        foreach ($lines as $line) {
            foreach ($line['menu']->recipes as $recipe) {
                $id = (int) $recipe->ingredient_id;
                $required[$id] = ($required[$id] ?? 0) + (float) $recipe->qty * $line['qty'];
            }
        }

        if ($required === []) {
            return;
        }

        $ingredients = Ingredient::query()
            ->whereIn('id', array_keys($required))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $shortages = [];
        foreach ($required as $id => $qty) {
            $ingredient = $ingredients->get($id);
            if (! $ingredient) {
                continue;
            }
            if ((float) $ingredient->stock < $qty) {
                $shortages[] = sprintf(
                    '%s (butuh %s %s, tersedia %s %s)',
                    $ingredient->name,
                    $this->formatQty($qty),
                    $ingredient->unit,
                    $this->formatQty((float) $ingredient->stock),
                    $ingredient->unit
                );
            }
        }

        if ($shortages !== []) {
            throw ValidationException::withMessages([
                'items' => 'Stok bahan baku tidak cukup: '.implode('; ', $shortages).'.',
            ]);
        }
    }

    private function totals(array $lines, float $taxRate): array
    {
        $subtotal = 0;
        foreach ($lines as $line) {
            $subtotal += (int) $line['menu']->price * (int) $line['qty'];
        }

        $tax = (int) round($subtotal * $taxRate / 100);

        return [$subtotal, $tax, $subtotal + $tax];
    }

    private function persistItems(Order $order, array $lines): void
    {
        foreach ($lines as $line) {
            /** @var Menu $menu */
            $menu = $line['menu'];
            $order->items()->create([
                'menu_id' => $menu->id,
                'menu_name' => $menu->name,
                'unit_price' => (int) $menu->price,
                'unit_cost' => (int) $line['unit_cost'],
                'qty' => (int) $line['qty'],
                'line_total' => (int) $menu->price * (int) $line['qty'],
                'station' => $menu->station,
            ]);
        }
    }

    private function deductStock(array $lines): void
    {
        $required = [];

        foreach ($lines as $line) {
            /** @var Menu $menu */
            $menu = $line['menu'];
            $menu->decrement('stock', $line['qty']);

            foreach ($menu->recipes as $recipe) {
                $id = (int) $recipe->ingredient_id;
                $required[$id] = ($required[$id] ?? 0) + (float) $recipe->qty * $line['qty'];
            }
        }

        foreach ($required as $id => $qty) {
            Ingredient::query()->whereKey($id)->decrement('stock', $qty);
        }
    }

    private function assertWithinDistance(?float $lat, ?float $lng, ?float $accuracy = null): void
    {
        $store = $this->settings->storeCoordinates();
        $hasStoreCoords = $store['lat'] !== null && $store['lng'] !== null;
        if (! $hasStoreCoords) {
            // Kontrol jarak nonaktif sampai owner mengatur koordinat toko.
            return;
        }

        if ($lat === null || $lng === null) {
            throw ValidationException::withMessages([
                'distance' => 'Lokasi Anda diperlukan untuk memesan. Aktifkan izin lokasi browser, lalu coba lagi.',
            ]);
        }

        $distance = $this->geo->distanceMeters($lat, $lng, $store['lat'], $store['lng']);
        if ($distance === null) {
            throw ValidationException::withMessages([
                'distance' => 'Lokasi tidak valid. Aktifkan izin lokasi dan coba lagi.',
            ]);
        }

        $max = $this->settings->maxDistance();
        // Toleransi akurasi GPS browser (indoor/HP bisa meleset). Gunakan accuracy aktual bila tersedia.
        $accuracyBuffer = 75.0;
        if ($accuracy !== null && $accuracy > 0) {
            $accuracyBuffer = max($accuracyBuffer, min((float) $accuracy, 250.0));
        }
        $allowed = $max + $accuracyBuffer;
        if ($distance > $allowed) {
            throw ValidationException::withMessages([
                'distance' => sprintf(
                    'Jarak Anda sekitar %d m dari titik toko (batas %d m + toleransi GPS %d m). Pastikan Anda benar-benar berada di lokasi toko dan GPS akurat. Jika koordinat toko kurang tepat, minta Owner memperbarui titik lokasi di menu Pengaturan lalu Simpan.',
                    (int) round($distance),
                    $max,
                    (int) round($accuracyBuffer)
                ),
            ]);
        }
    }

    /**
     * Simpan bukti pembayaran sebagai gambar yang di-re-encode (menghapus metadata/EXIF) ke disk privat.
     */
    private function storeProofImage(UploadedFile $proof): string
    {
        $raw = @file_get_contents($proof->getRealPath());
        if ($raw === false || $raw === '') {
            throw ValidationException::withMessages(['proof' => 'Bukti pembayaran tidak dapat dibaca.']);
        }

        // Batasi ukuran payload mentah juga (defense-in-depth).
        if (strlen($raw) > 2 * 1024 * 1024) {
            throw ValidationException::withMessages(['proof' => 'Ukuran bukti pembayaran maksimal 2 MB.']);
        }

        $info = @getimagesizefromstring($raw);
        $mime = strtolower((string) ($info['mime'] ?? ''));
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (! $info || ! in_array($mime, $allowed, true)) {
            throw ValidationException::withMessages(['proof' => 'Bukti pembayaran harus berupa gambar JPG, PNG, atau WEBP yang valid.']);
        }

        if (! function_exists('imagecreatefromstring')) {
            $ext = match ($mime) { 'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg' };
            $name = 'proofs/'.now()->format('Ymd').'/'.\Illuminate\Support\Str::uuid()->toString().'.'.$ext;
            Storage::disk('local')->put($name, $raw);
            return $name;
        }

        $src = @imagecreatefromstring($raw);
        if (! $src) {
            throw ValidationException::withMessages(['proof' => 'File bukti pembayaran bukan gambar yang valid.']);
        }

        $width = imagesx($src);
        $height = imagesy($src);
        if ($width < 60 || $height < 60 || $width > 6000 || $height > 6000) {
            imagedestroy($src);
            throw ValidationException::withMessages(['proof' => 'Dimensi gambar bukti pembayaran tidak valid.']);
        }

        $ext = match ($mime) { 'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg' };
        $name = 'proofs/'.now()->format('Ymd').'/'.\Illuminate\Support\Str::uuid()->toString().'.'.$ext;
        $tmp = tempnam(sys_get_temp_dir(), 'sbproof_');
        if ($tmp === false) {
            imagedestroy($src);
            throw ValidationException::withMessages(['proof' => 'Gagal memproses bukti pembayaran.']);
        }

        $ok = false;
        if ($ext === 'png') {
            $dst = imagecreatetruecolor($width, $height);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $width, $height, $transparent);
            imagecopy($dst, $src, 0, 0, 0, 0, $width, $height);
            $ok = imagepng($dst, $tmp, 6);
            imagedestroy($dst);
        } elseif ($ext === 'webp' && function_exists('imagewebp')) {
            $ok = imagewebp($src, $tmp, 85);
        } else {
            // JPEG: normalisasi & buang metadata/EXIF.
            $dst = imagecreatetruecolor($width, $height);
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $width, $height, $white);
            imagecopy($dst, $src, 0, 0, 0, 0, $width, $height);
            $ok = imagejpeg($dst, $tmp, 85);
            imagedestroy($dst);
            $ext = 'jpg';
            $name = preg_replace('/\.[^.]+$/', '.jpg', $name);
        }
        imagedestroy($src);

        if (! $ok || ! is_file($tmp)) {
            @unlink($tmp);
            throw ValidationException::withMessages(['proof' => 'Gagal memproses bukti pembayaran.']);
        }

        $stored = Storage::disk('local')->put($name, file_get_contents($tmp));
        @unlink($tmp);
        if (! $stored) {
            throw ValidationException::withMessages(['proof' => 'Bukti pembayaran gagal disimpan. Silakan coba lagi.']);
        }

        return $name;
    }

    private function generateCode(string $source): string
    {
        $prefix = $source === 'visitor' ? 'QR' : 'INV';
        $date = now()->format('Ymd');
        $sequence = Order::query()
            ->whereDate('created_at', today())
            ->where('code', 'like', "{$prefix}-{$date}-%")
            ->count() + 1;

        do {
            $code = sprintf('%s-%s-%03d', $prefix, $date, $sequence++);
        } while (Order::query()->where('code', $code)->exists());

        return $code;
    }

    private function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return $digits === '' ? null : $digits;
    }

    private function formatQty(float $qty): string
    {
        return rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
    }
}
