<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Services\SettingService;

class SettingController extends Controller
{
    public function index(SettingService $settings)
    {
        return response()->json([
            'settings' => $settings->publicSettings(),
        ]);
    }

    public function update(UpdateSettingsRequest $request, SettingService $settings)
    {
        $updated = $settings->update($request->validated());

        return response()->json([
            'message' => 'Pengaturan berhasil disimpan.',
            'settings' => $updated,
        ]);
    }
}
