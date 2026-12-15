<?php

namespace App\Services;

class GeoService
{
    private const EARTH_RADIUS_METERS = 6371000;

    /**
     * Hitung jarak dua koordinat (meter) dengan formula Haversine.
     */
    public function distanceMeters(
        ?float $latFrom,
        ?float $lngFrom,
        ?float $latTo,
        ?float $lngTo
    ): ?float {
        if ($latFrom === null || $lngFrom === null || $latTo === null || $lngTo === null) {
            return null;
        }

        $latDelta = deg2rad($latTo - $latFrom);
        $lngDelta = deg2rad($lngTo - $lngFrom);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($latFrom)) * cos(deg2rad($latTo)) * sin($lngDelta / 2) ** 2;

        return self::EARTH_RADIUS_METERS * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
