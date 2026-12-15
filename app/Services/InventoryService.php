<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Recipe;

class InventoryService
{
    public function ingredients(): array
    {
        return Ingredient::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Ingredient $ingredient): array => [
                'id' => $ingredient->id,
                'name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'stock' => (float) $ingredient->stock,
                'min_stock' => (float) $ingredient->min_stock,
                'cost_per_unit' => $ingredient->cost_per_unit,
                'value' => (int) round((float) $ingredient->stock * $ingredient->cost_per_unit),
                'low_stock' => (float) $ingredient->stock <= (float) $ingredient->min_stock,
            ])->all();
    }

    public function recipes(): array
    {
        return Recipe::query()
            ->with(['menu:id,name,price', 'ingredient:id,name,unit,cost_per_unit'])
            ->get()
            ->map(fn (Recipe $recipe): array => [
                'id' => $recipe->id,
                'menu_id' => $recipe->menu_id,
                'menu_name' => $recipe->menu?->name ?? '-',
                'menu_price' => $recipe->menu?->price ?? 0,
                'ingredient_id' => $recipe->ingredient_id,
                'ingredient_name' => $recipe->ingredient?->name ?? '-',
                'unit' => $recipe->ingredient?->unit ?? '',
                'qty' => (float) $recipe->qty,
                'cost_per_unit' => $recipe->ingredient?->cost_per_unit ?? 0,
                'line_cost' => (int) round((float) $recipe->qty * ($recipe->ingredient?->cost_per_unit ?? 0)),
            ])->all();
    }

    public function createIngredient(array $data): Ingredient
    {
        return Ingredient::create($data);
    }

    public function updateIngredient(Ingredient $ingredient, array $data): Ingredient
    {
        $ingredient->update($data);

        return $ingredient->refresh();
    }

    public function adjustStock(Ingredient $ingredient, float $qty): Ingredient
    {
        $ingredient->update(['stock' => (float) $ingredient->stock + $qty]);

        return $ingredient->refresh();
    }

    public function storeRecipe(array $data): Recipe
    {
        $recipe = Recipe::updateOrCreate(
            ['menu_id' => $data['menu_id'], 'ingredient_id' => $data['ingredient_id']],
            ['qty' => $data['qty']]
        );

        $this->syncMenuCost((int) $data['menu_id']);

        return $recipe->load(['menu:id,name,price', 'ingredient:id,name,unit,cost_per_unit']);
    }

    public function deleteRecipe(Recipe $recipe): void
    {
        $menuId = $recipe->menu_id;
        $recipe->delete();
        $this->syncMenuCost((int) $menuId);
    }

    public function syncMenuCost(int $menuId): void
    {
        $menu = Menu::find($menuId);
        if (! $menu) {
            return;
        }

        $cost = (int) round($menu->recipes()->with('ingredient:id,cost_per_unit')->get()->sum(
            fn (Recipe $recipe): float => (float) $recipe->qty * (int) ($recipe->ingredient?->cost_per_unit ?? 0)
        ));

        $menu->update(['cost' => $cost]);
    }

    public function summary(): array
    {
        $ingredients = Ingredient::all();

        return [
            'total_ingredients' => $ingredients->count(),
            'low_stock_count' => $ingredients->filter(
                fn (Ingredient $i): bool => (float) $i->stock <= (float) $i->min_stock
            )->count(),
            'stock_value' => (int) round($ingredients->sum(
                fn (Ingredient $i): float => (float) $i->stock * $i->cost_per_unit
            )),
        ];
    }
}
