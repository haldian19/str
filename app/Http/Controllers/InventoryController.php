<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\SaveIngredientRequest;
use App\Http\Requests\SaveRecipeRequest;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Services\AuditService;
use App\Services\InventoryService;

class InventoryController extends Controller
{
    public function index(InventoryService $inventory)
    {
        return response()->json([
            'ingredients' => $inventory->ingredients(),
            'recipes' => $inventory->recipes(),
            'summary' => $inventory->summary(),
        ]);
    }

    public function storeIngredient(SaveIngredientRequest $request, InventoryService $inventory)
    {
        $ingredient = $inventory->createIngredient($request->validated());

        return response()->json([
            'message' => 'Bahan baku berhasil ditambahkan.',
            'ingredient' => $ingredient,
        ], 201);
    }

    public function updateIngredient(SaveIngredientRequest $request, Ingredient $ingredient, InventoryService $inventory)
    {
        $updated = $inventory->updateIngredient($ingredient, $request->validated());

        return response()->json([
            'message' => 'Bahan baku berhasil diperbarui.',
            'ingredient' => $updated,
        ]);
    }

    public function adjustStock(AdjustStockRequest $request, Ingredient $ingredient, InventoryService $inventory, AuditService $audit)
    {
        $qty = (float) $request->validated()['qty'];
        $updated = $inventory->adjustStock($ingredient, $qty);
        $audit->record('ingredient.stock_adjusted', ['name' => $updated->name, 'qty' => $qty], null, 'ingredient', $ingredient->id, 'notice');

        return response()->json([
            'message' => "Stok {$updated->name} berhasil ditambahkan.",
            'ingredient' => $updated,
        ]);
    }

    public function storeRecipe(SaveRecipeRequest $request, InventoryService $inventory)
    {
        $recipe = $inventory->storeRecipe($request->validated());

        return response()->json([
            'message' => 'Takaran resep berhasil disimpan.',
            'recipe' => $recipe,
        ], 201);
    }

    public function destroyRecipe(Recipe $recipe, InventoryService $inventory)
    {
        $inventory->deleteRecipe($recipe);

        return response()->json([
            'message' => 'Takaran resep berhasil dihapus.',
        ]);
    }
}
