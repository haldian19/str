<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class MenuService
{
    public function categories(): Collection
    {
        return Category::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'sort_order']);
    }

    /**
     * Katalog menu aktif untuk kasir dan pengunjung.
     */
    public function catalog(bool $onlyActive = true): array
    {
        $query = Menu::query()
            ->with(['category:id,name', 'recipes.ingredient:id,cost_per_unit'])
            ->orderBy('category_id')
            ->orderBy('name');

        if ($onlyActive) {
            $query->active();
        }

        return $query->get()->map(fn (Menu $menu): array => [
            'id' => $menu->id,
            'code' => $menu->code,
            'name' => $menu->name,
            'description' => $menu->description,
            'category' => $menu->category?->name ?? 'Lainnya',
            'category_id' => $menu->category_id,
            'price' => $menu->price,
            'cost' => $this->cogs($menu),
            'has_recipe' => $menu->recipes->isNotEmpty(),
            'stock' => $menu->stock,
            'min_stock' => $menu->min_stock,
            'station' => $menu->station,
            'image_url' => $this->imageUrl($menu),
            'is_active' => $menu->is_active,
        ])->all();
    }

    public function cogs(Menu $menu): int
    {
        $menu->loadMissing('recipes.ingredient');

        $fromRecipe = (int) round($menu->recipes->sum(
            fn ($recipe): float => (float) $recipe->qty * (int) ($recipe->ingredient?->cost_per_unit ?? 0)
        ));

        return $fromRecipe > 0 ? $fromRecipe : (int) $menu->cost;
    }

    public function create(array $data, ?UploadedFile $image = null): Menu
    {
        $data['code'] = $this->generateCode();
        if ($image) {
            $data['image_url'] = $this->storeImage($image);
        }

        return Menu::create($data);
    }

    public function update(Menu $menu, array $data, ?UploadedFile $image = null, bool $removeImage = false): Menu
    {
        if ($image) {
            $this->deleteImage($menu->image_url);
            $data['image_url'] = $this->storeImage($image);
        } elseif ($removeImage) {
            $this->deleteImage($menu->image_url);
            $data['image_url'] = null;
        }

        $menu->update($data);

        return $menu->refresh();
    }

    public function delete(Menu $menu): void
    {
        $this->deleteImage($menu->image_url);
        $menu->delete();
    }

    public function updateStocks(array $rows): void
    {
        foreach ($rows as $row) {
            $menu = Menu::find($row['id'] ?? null);
            if (! $menu) {
                continue;
            }

            $menu->update([
                'cost' => max(0, (int) ($row['cost'] ?? 0)),
                'stock' => max(0, (int) ($row['stock'] ?? 0)),
                'min_stock' => max(0, (int) ($row['min_stock'] ?? 0)),
            ]);
        }
    }

    private function storeImage(UploadedFile $image): string
    {
        return (string) $image->store('menu-images', 'public');
    }

    private function deleteImage(?string $path): void
    {
        if (! $path || filter_var($path, FILTER_VALIDATE_URL)) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function imageUrl(Menu $menu): ?string
    {
        $path = $menu->image_url;
        if (! $path) {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $parts = parse_url($path);
            $host = strtolower((string) ($parts['host'] ?? ''));
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $currentHost = strtolower((string) request()->getHost());
            $pathPart = (string) ($parts['path'] ?? '');

            // Normalisasi URL lokal/legacy ke path relatif agar same-origin dan lolos CSP.
            $isLocalHost = in_array($host, ['127.0.0.1', 'localhost', '::1', $currentHost], true);
            if (in_array($scheme, ['http', 'https'], true) && $isLocalHost && str_starts_with($pathPart, '/storage/')) {
                return $pathPart;
            }

            return $path;
        }

        // Gunakan path relatif agar tetap same-origin (menghindari mismatch localhost vs 127.0.0.1 / APP_URL).
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        return '/storage/'.$normalized;
    }

    private function generateCode(): string
    {
        $next = (int) Menu::query()->max('id') + 1;

        do {
            $code = sprintf('MN-%02d', $next++);
        } while (Menu::query()->where('code', $code)->exists());

        return $code;
    }
}