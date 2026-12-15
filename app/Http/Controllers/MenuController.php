<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMenuRequest;
use App\Http\Requests\UpdateMenuStockRequest;
use App\Models\Menu;
use App\Services\MenuService;

class MenuController extends Controller
{
    public function store(SaveMenuRequest $request, MenuService $menus)
    {
        $menu = $menus->create(
            $request->safe()->except(['image', 'remove_image']),
            $request->file('image'),
        );

        return response()->json([
            'message' => 'Menu baru berhasil ditambahkan.',
            'menu' => $menu,
        ], 201);
    }

    public function update(SaveMenuRequest $request, Menu $menu, MenuService $menus)
    {
        $updated = $menus->update(
            $menu,
            $request->safe()->except(['image', 'remove_image']),
            $request->file('image'),
            $request->boolean('remove_image'),
        );

        return response()->json([
            'message' => 'Menu berhasil diperbarui.',
            'menu' => $updated,
        ]);
    }

    public function destroy(Menu $menu, MenuService $menus)
    {
        $menus->delete($menu);

        return response()->json([
            'message' => 'Menu berhasil dihapus.',
        ]);
    }

    public function updateStocks(UpdateMenuStockRequest $request, MenuService $menus)
    {
        $menus->updateStocks($request->validated()['items']);

        return response()->json([
            'message' => 'Stok menu berhasil disimpan.',
        ]);
    }
}