<?php

namespace App\Services;

use App\Models\Setting;

class SettingService
{
    public const DEFAULTS = [
        'store_name' => 'STARBAS COFFEE',
        'store_address' => 'Jl. Jend. Sudirman Kav. 45, Jakarta',
        'store_phone' => '0812-0000-0000',
        'tax_rate' => '11',
        'max_distance_m' => '20',
        'store_lat' => '',
        'store_lng' => '',
        'receipt_footer' => 'Terima kasih telah berkunjung ke Starbas Coffee.',
    ];

    public function all(): array
    {
        $stored = Setting::allKeyed();

        return array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
    }

    public function publicSettings(): array
    {
        $settings = $this->all();

        return [
            'store_name' => $settings['store_name'],
            'store_address' => $settings['store_address'],
            'store_phone' => $settings['store_phone'],
            'tax_rate' => (float) $settings['tax_rate'],
            'max_distance_m' => (int) $settings['max_distance_m'],
            'store_lat' => $this->nullableFloat($settings['store_lat']),
            'store_lng' => $this->nullableFloat($settings['store_lng']),
            'receipt_footer' => $settings['receipt_footer'],
        ];
    }

    public function taxRate(): float
    {
        return (float) $this->all()['tax_rate'];
    }

    public function maxDistance(): int
    {
        return max(1, (int) $this->all()['max_distance_m']);
    }

    /**
     * @return array{lat: ?float, lng: ?float}
     */
    public function storeCoordinates(): array
    {
        $settings = $this->all();

        return [
            'lat' => $this->nullableFloat($settings['store_lat']),
            'lng' => $this->nullableFloat($settings['store_lng']),
        ];
    }

    public function update(array $data): array
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            if (array_key_exists($key, $data)) {
                Setting::putValue($key, $data[$key] === '' ? null : $data[$key]);
            }
        }

        return $this->publicSettings();
    }

    private function nullableFloat(?string $value): ?float
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return (float) $value;
    }
}
