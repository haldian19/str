<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMenuRequest;
use App\Http\Requests\UpdateMenuStockRequest;
use App\Models\Menu;
use App\Services\AuditService;
use App\Services\MenuService;

class MenuController extends Controller
{
    public function store(SaveMenuRequest $request, MenuService $menus, AuditService $audit)
    {
        $menu = $menus->create(
            $request->safe()->except(['image', 'remove_image']),
            $request->file('image'),
        );
        $audit->record('menu.created', ['name' => $menu->name], $request->user(), 'menu', $menu->id);

        return response()->json([
            'message' => 'Menu baru berhasil ditambahkan.',
            'menu' => $menu,
        ], 201);
    }

    public function update(SaveMenuRequest $request, Menu $menu, MenuService $menus, AuditService $audit)
    {
        $updated = $menus->update(
            $menu,
            $request->safe()->except(['image', 'remove_image']),
            $request->file('image'),
            $request->boolean('remove_image'),
        );
        $audit->record('menu.updated', ['name' => $updated->name], $request->user(), 'menu', $menu->id);

        return response()->json([
            'message' => 'Menu berhasil diperbarui.',
            'menu' => $updated,
        ]);
    }

    public function destroy(Menu $menu, MenuService $menus, AuditService $audit)
    {
        $menus->delete($menu);
        $audit->record('menu.deleted', ['name' => $menu->name], null, 'menu', $menu->id, 'warning');

        return response()->json([
            'message' => 'Menu berhasil dihapus.',
        ]);
    }

    public function updateStocks(UpdateMenuStockRequest $request, MenuService $menus, AuditService $audit)
    {
        $items = $request->validated()['items'];
        $menus->updateStocks($items);
        $audit->record('menu.stock_updated', ['count' => count($items)], null, 'menu', null, 'notice');

        return response()->json([
            'message' => 'Stok menu berhasil disimpan.',
        ]);
    }
}