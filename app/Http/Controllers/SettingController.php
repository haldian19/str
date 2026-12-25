<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Services\AuditService;
use App\Services\SettingService;

class SettingController extends Controller
{
    public function index(SettingService $settings)
    {
        return response()->json([
            'settings' => $settings->publicSettings(),
        ]);
    }

    public function update(UpdateSettingsRequest $request, SettingService $settings, AuditService $audit)
    {
        $updated = $settings->update($request->validated());
        $audit->record('settings.updated', ['keys' => array_keys($request->validated())], $request->user(), 'setting', null, 'notice');

        return response()->json([
            'message' => 'Pengaturan berhasil disimpan.',
            'settings' => $updated,
        ]);
    }
}
