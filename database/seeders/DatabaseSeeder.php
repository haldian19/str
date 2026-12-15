<?php

namespace Database\Seeders;

use App\Models\CashEntry;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Recipe;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedUsers();
            $this->seedSettings();
            $this->seedCatalog();
            $this->seedOpeningCapital();
        });
    }

    private function seedUsers(): void
    {
        User::query()->updateOrCreate(
            ['role' => 'owner'],
            ['name' => 'Owner', 'pin' => '1234', 'is_active' => true]
        );

        User::query()->updateOrCreate(
            ['role' => 'kasir'],
            ['name' => 'Kasir', 'pin' => '0000', 'is_active' => true]
        );
    }

    private function seedSettings(): void
    {
        $defaults = [
            'store_name' => 'STARBAS COFFEE',
            'store_address' => 'Jl. Jend. Sudirman Kav. 45, Jakarta',
            'store_phone' => '0812-0000-0000',
            'tax_rate' => '11',
            'max_distance_m' => '20',
            'store_lat' => '',
            'store_lng' => '',
            'receipt_footer' => 'Terima kasih telah berkunjung. Sampai jumpa lagi di Starbas Coffee!',
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function seedCatalog(): void
    {
        if (Menu::query()->exists()) {
            return;
        }

        $categories = [
            'Espresso Based' => 1,
            'Manual Brew' => 2,
            'Non-Coffee' => 3,
            'Pastry & Bakery' => 4,
            'Main Course' => 5,
        ];

        $categoryIds = [];
        foreach ($categories as $name => $sortOrder) {
            $category = Category::query()->updateOrCreate(
                ['name' => $name],
                ['sort_order' => $sortOrder]
            );
            $categoryIds[$name] = $category->id;
        }

        $ingredients = [
            ['name' => 'Biji Kopi Arabica House Blend', 'unit' => 'gram', 'stock' => 6000, 'min_stock' => 1000, 'cost_per_unit' => 240],
            ['name' => 'Fresh Milk Pasteurized', 'unit' => 'ml', 'stock' => 25000, 'min_stock' => 5000, 'cost_per_unit' => 22],
            ['name' => 'Oat Milk Barista Edition', 'unit' => 'ml', 'stock' => 8000, 'min_stock' => 2000, 'cost_per_unit' => 45],
            ['name' => 'Gula Aren Organik Cair', 'unit' => 'ml', 'stock' => 5000, 'min_stock' => 1000, 'cost_per_unit' => 35],
            ['name' => 'Sirup Caramel', 'unit' => 'ml', 'stock' => 3000, 'min_stock' => 600, 'cost_per_unit' => 60],
            ['name' => 'Sirup Vanilla', 'unit' => 'ml', 'stock' => 2500, 'min_stock' => 500, 'cost_per_unit' => 55],
            ['name' => 'Matcha Uji Powder Grade A', 'unit' => 'gram', 'stock' => 1500, 'min_stock' => 300, 'cost_per_unit' => 450],
            ['name' => 'Dark Chocolate Compound', 'unit' => 'gram', 'stock' => 2500, 'min_stock' => 400, 'cost_per_unit' => 180],
            ['name' => 'Lychee Syrup', 'unit' => 'ml', 'stock' => 2500, 'min_stock' => 400, 'cost_per_unit' => 55],
            ['name' => 'Yakult Original', 'unit' => 'pcs', 'stock' => 72, 'min_stock' => 12, 'cost_per_unit' => 4500],
            ['name' => 'Cup 16oz + Lid', 'unit' => 'pcs', 'stock' => 600, 'min_stock' => 100, 'cost_per_unit' => 1200],
            ['name' => 'Cup 12oz + Lid', 'unit' => 'pcs', 'stock' => 600, 'min_stock' => 100, 'cost_per_unit' => 1000],
            ['name' => 'Butter Croissant Frozen Dough', 'unit' => 'pcs', 'stock' => 120, 'min_stock' => 20, 'cost_per_unit' => 9500],
            ['name' => 'Pain au Chocolat Frozen Dough', 'unit' => 'pcs', 'stock' => 120, 'min_stock' => 20, 'cost_per_unit' => 11000],
            ['name' => 'Cinnamon Roll Frozen Dough', 'unit' => 'pcs', 'stock' => 90, 'min_stock' => 15, 'cost_per_unit' => 9000],
            ['name' => 'Spaghetti & Smoked Beef Pack', 'unit' => 'porsi', 'stock' => 60, 'min_stock' => 10, 'cost_per_unit' => 16500],
            ['name' => 'French Fries Frozen', 'unit' => 'gram', 'stock' => 10000, 'min_stock' => 2000, 'cost_per_unit' => 28],
            ['name' => 'Truffle Oil', 'unit' => 'ml', 'stock' => 500, 'min_stock' => 100, 'cost_per_unit' => 120],
            ['name' => 'Almond Flakes', 'unit' => 'gram', 'stock' => 800, 'min_stock' => 150, 'cost_per_unit' => 90],
            ['name' => 'Es Batu Kristal', 'unit' => 'gram', 'stock' => 30000, 'min_stock' => 5000, 'cost_per_unit' => 2],
        ];

        $ingredientIds = [];
        foreach ($ingredients as $data) {
            $ingredient = Ingredient::query()->create($data);
            $ingredientIds[$ingredient->name] = $ingredient->id;
        }

        $menus = [
            [
                'code' => 'MN-01', 'category' => 'Espresso Based', 'name' => 'Es Kopi Susu Starbas',
                'price' => 28000, 'stock' => 80, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Double ristretto house blend, fresh milk, dan gula aren organik.',
                'image_url' => 'https://images.unsplash.com/photo-1559496417-e7f25cb247f3?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Fresh Milk Pasteurized' => 130, 'Gula Aren Organik Cair' => 25, 'Es Batu Kristal' => 100, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-02', 'category' => 'Espresso Based', 'name' => 'Iced Caramel Macchiato',
                'price' => 35000, 'stock' => 60, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Espresso di atas susu dingin dengan sirup caramel dan vanilla.',
                'image_url' => 'https://images.unsplash.com/photo-1517701604599-bb29b565090c?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Fresh Milk Pasteurized' => 150, 'Sirup Caramel' => 20, 'Es Batu Kristal' => 100, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-03', 'category' => 'Espresso Based', 'name' => 'Cappuccino Classic',
                'price' => 30000, 'stock' => 60, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Espresso seimbang dengan microfoam susu yang lembut.',
                'image_url' => 'https://images.unsplash.com/photo-1572442388796-11668fa68d28?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Fresh Milk Pasteurized' => 150, 'Cup 12oz + Lid' => 1],
            ],
            [
                'code' => 'MN-04', 'category' => 'Espresso Based', 'name' => 'Americano On The Rocks',
                'price' => 24000, 'stock' => 70, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Double shot espresso arabica dengan air mineral dingin.',
                'image_url' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Es Batu Kristal' => 120, 'Cup 12oz + Lid' => 1],
            ],
            [
                'code' => 'MN-05', 'category' => 'Manual Brew', 'name' => 'V60 Manual Brew Gayo',
                'price' => 32000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Bar',
                'description' => 'Single origin Aceh Gayo washed, notes floral dan citrus.',
                'image_url' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Biji Kopi Arabica House Blend' => 15, 'Cup 12oz + Lid' => 1],
            ],
            [
                'code' => 'MN-06', 'category' => 'Manual Brew', 'name' => 'Japanese Iced Coffee',
                'price' => 30000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Bar',
                'description' => 'Seduhan kopi panas langsung di atas es untuk aroma yang segar.',
                'image_url' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Es Batu Kristal' => 120, 'Cup 12oz + Lid' => 1],
            ],
            [
                'code' => 'MN-07', 'category' => 'Non-Coffee', 'name' => 'Uji Matcha Oat Latte',
                'price' => 38000, 'stock' => 50, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Pure ceremonial Uji matcha dikocok dengan oat milk creamy.',
                'image_url' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Matcha Uji Powder Grade A' => 12, 'Oat Milk Barista Edition' => 160, 'Es Batu Kristal' => 100, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-08', 'category' => 'Non-Coffee', 'name' => 'Belgian Dark Chocolate',
                'price' => 33000, 'stock' => 50, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Dark chocolate pekat dengan susu segar, hangat atau dingin.',
                'image_url' => 'https://images.unsplash.com/photo-1542990253-0d0f5be5f0ed?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Dark Chocolate Compound' => 25, 'Fresh Milk Pasteurized' => 180, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-09', 'category' => 'Non-Coffee', 'name' => 'Lychee Yakult Breeze',
                'price' => 29000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Bar',
                'description' => 'Lychee segar berpadu yakult dan es, menyegarkan siang hari.',
                'image_url' => 'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Lychee Syrup' => 25, 'Yakult Original' => 1, 'Es Batu Kristal' => 120, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-10', 'category' => 'Pastry & Bakery', 'name' => 'French Butter Croissant',
                'price' => 26000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Kitchen',
                'description' => 'Croissant renyah berlapis mentega Prancis, disajikan hangat.',
                'image_url' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Butter Croissant Frozen Dough' => 1],
            ],
            [
                'code' => 'MN-11', 'category' => 'Pastry & Bakery', 'name' => 'Almond Pain au Chocolat',
                'price' => 30000, 'stock' => 35, 'min_stock' => 8, 'station' => 'Kitchen',
                'description' => 'Pastry cokelat hitam dengan taburan kacang almond panggang.',
                'image_url' => 'https://images.unsplash.com/photo-1530610476181-d83430b64dcd?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Pain au Chocolat Frozen Dough' => 1, 'Almond Flakes' => 8],
            ],
            [
                'code' => 'MN-12', 'category' => 'Pastry & Bakery', 'name' => 'Cinnamon Roll Glaze',
                'price' => 27000, 'stock' => 30, 'min_stock' => 8, 'station' => 'Kitchen',
                'description' => 'Cinnamon roll lembut dengan glaze manis dan aroma kayu manis.',
                'image_url' => 'https://images.unsplash.com/photo-1509365465985-25d11c17e812?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Cinnamon Roll Frozen Dough' => 1],
            ],
            [
                'code' => 'MN-13', 'category' => 'Main Course', 'name' => 'Truffle Smoked Beef Aglio Olio',
                'price' => 48000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Kitchen',
                'description' => 'Spaghetti aglio olio dengan smoked beef dan minyak truffle.',
                'image_url' => 'https://images.unsplash.com/photo-1473093295043-cdd812d0e601?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['Spaghetti & Smoked Beef Pack' => 1, 'Truffle Oil' => 5],
            ],
            [
                'code' => 'MN-14', 'category' => 'Main Course', 'name' => 'Truffle French Fries',
                'price' => 28000, 'stock' => 50, 'min_stock' => 10, 'station' => 'Kitchen',
                'description' => 'Kentang goreng renyah dengan saus truffle dan parmesan.',
                'image_url' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=600&q=80',
                'recipe' => ['French Fries Frozen' => 150, 'Truffle Oil' => 3],
            ],
        ];

        foreach ($menus as $data) {
            $recipe = $data['recipe'];
            unset($data['recipe']);

            $menu = Menu::query()->create([
                'category_id' => $categoryIds[$data['category']],
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'],
                'price' => $data['price'],
                'cost' => 0,
                'stock' => $data['stock'],
                'min_stock' => $data['min_stock'],
                'station' => $data['station'],
                'image_url' => $data['image_url'],
                'is_active' => true,
            ]);

            $cost = 0;
            foreach ($recipe as $ingredientName => $qty) {
                $ingredientId = $ingredientIds[$ingredientName] ?? null;
                if (! $ingredientId) {
                    continue;
                }

                Recipe::query()->create([
                    'menu_id' => $menu->id,
                    'ingredient_id' => $ingredientId,
                    'qty' => $qty,
                ]);

                $costPerUnit = (int) Ingredient::query()->whereKey($ingredientId)->value('cost_per_unit');
                $cost += (int) round($qty * $costPerUnit);
            }

            $menu->update(['cost' => $cost]);
        }
    }

    private function seedOpeningCapital(): void
    {
        if (CashEntry::query()->capital()->exists()) {
            return;
        }

        CashEntry::query()->create([
            'type' => CashEntry::TYPE_CAPITAL,
            'amount' => 500000,
            'note' => 'Modal awal kas operasional',
            'created_by' => 'Raka (Owner)',
            'occurred_on' => now()->toDateString(),
        ]);
    }
}
