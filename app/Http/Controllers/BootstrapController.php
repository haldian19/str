<?php

namespace App\Http\Controllers;

use App\Services\CashEntryService;
use App\Services\InventoryService;
use App\Services\MenuService;
use App\Services\OrderService;
use App\Services\SettingService;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class BootstrapController extends Controller
{
    public function staff(
        Request $request,
        MenuService $menus,
        InventoryService $inventory,
        OrderService $orders,
        ShiftService $shifts,
        SettingService $settings,
        CashEntryService $cashEntries
    ) {
        $user = $request->user();
        $ingredients = $inventory->ingredients();

        $menuCatalog = $menus->catalog();
        if (! $user->isOwner()) {
            $menuCatalog = array_map(function (array $menu): array {
                unset($menu['cost']);

                return $menu;
            }, $menuCatalog);
        }

        $payload = [
            'user' => [
                'name' => $user->name,
                'role' => $user->role,
            ],
            'settings' => $settings->publicSettings(),
            'categories' => $menus->categories(),
            'menus' => $menuCatalog,
            'incoming' => $orders->incoming(),
            'shifts' => $shifts->list('all'),
            'inventory_summary' => $inventory->summary(),
            'low_stock' => array_values(array_filter(
                $ingredients,
                fn (array $ingredient): bool => $ingredient['low_stock']
            )),
            'can' => [
                'manage' => $user->isOwner(),
                'reports' => $user->isOwner(),
            ],
        ];

        if ($user->isOwner()) {
            $payload['ingredients'] = $ingredients;
            $payload['recipes'] = $inventory->recipes();
            $payload['cash_entries'] = $cashEntries->list();
        }

        return response()->json($payload);
    }

    public function visitor(MenuService $menus, SettingService $settings)
    {
        $catalog = array_map(function (array $menu): array {
            unset($menu['cost']);

            return $menu;
        }, $menus->catalog());

        return response()->json([
            'settings' => $settings->publicSettings(),
            'categories' => $menus->categories(),
            'menus' => $catalog,
        ]);
    }
}
