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
            ['name' => 'Owner', 'pin' => '123456', 'is_active' => true]
        );

        User::query()->updateOrCreate(
            ['role' => 'kasir'],
            ['name' => 'Kasir', 'pin' => '000000', 'is_active' => true]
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
        $this->publishSeedMenuImages();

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
                'image_url' => 'menu-images/db2220f3a6925384.jpg',
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Fresh Milk Pasteurized' => 130, 'Gula Aren Organik Cair' => 25, 'Es Batu Kristal' => 100, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-02', 'category' => 'Espresso Based', 'name' => 'Iced Caramel Macchiato',
                'price' => 35000, 'stock' => 60, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Espresso di atas susu dingin dengan sirup caramel dan vanilla.',
                'image_url' => 'menu-images/b3ced28bac462130.jpg',
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Fresh Milk Pasteurized' => 150, 'Sirup Caramel' => 20, 'Es Batu Kristal' => 100, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-03', 'category' => 'Espresso Based', 'name' => 'Cappuccino Classic',
                'price' => 30000, 'stock' => 60, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Espresso seimbang dengan microfoam susu yang lembut.',
                'image_url' => null,
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Fresh Milk Pasteurized' => 150, 'Cup 12oz + Lid' => 1],
            ],
            [
                'code' => 'MN-04', 'category' => 'Espresso Based', 'name' => 'Americano On The Rocks',
                'price' => 24000, 'stock' => 70, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Double shot espresso arabica dengan air mineral dingin.',
                'image_url' => 'menu-images/400405528d1fb212.jpg',
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Es Batu Kristal' => 120, 'Cup 12oz + Lid' => 1],
            ],
            [
                'code' => 'MN-05', 'category' => 'Manual Brew', 'name' => 'V60 Manual Brew Gayo',
                'price' => 32000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Bar',
                'description' => 'Single origin Aceh Gayo washed, notes floral dan citrus.',
                'image_url' => 'menu-images/1887b349937d699c.jpg',
                'recipe' => ['Biji Kopi Arabica House Blend' => 15, 'Cup 12oz + Lid' => 1],
            ],
            [
                'code' => 'MN-06', 'category' => 'Manual Brew', 'name' => 'Japanese Iced Coffee',
                'price' => 30000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Bar',
                'description' => 'Seduhan kopi panas langsung di atas es untuk aroma yang segar.',
                'image_url' => 'menu-images/3e7676a419e3096d.jpg',
                'recipe' => ['Biji Kopi Arabica House Blend' => 18, 'Es Batu Kristal' => 120, 'Cup 12oz + Lid' => 1],
            ],
            [
                'code' => 'MN-07', 'category' => 'Non-Coffee', 'name' => 'Uji Matcha Oat Latte',
                'price' => 38000, 'stock' => 50, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Pure ceremonial Uji matcha dikocok dengan oat milk creamy.',
                'image_url' => 'menu-images/1a23ef2492223cee.jpg',
                'recipe' => ['Matcha Uji Powder Grade A' => 12, 'Oat Milk Barista Edition' => 160, 'Es Batu Kristal' => 100, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-08', 'category' => 'Non-Coffee', 'name' => 'Belgian Dark Chocolate',
                'price' => 33000, 'stock' => 50, 'min_stock' => 10, 'station' => 'Bar',
                'description' => 'Dark chocolate pekat dengan susu segar, hangat atau dingin.',
                'image_url' => 'menu-images/4df3f70e1153c0b4.jpg',
                'recipe' => ['Dark Chocolate Compound' => 25, 'Fresh Milk Pasteurized' => 180, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-09', 'category' => 'Non-Coffee', 'name' => 'Lychee Yakult Breeze',
                'price' => 29000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Bar',
                'description' => 'Lychee segar berpadu yakult dan es, menyegarkan siang hari.',
                'image_url' => 'menu-images/0c91f83b7ca748f9.jpg',
                'recipe' => ['Lychee Syrup' => 25, 'Yakult Original' => 1, 'Es Batu Kristal' => 120, 'Cup 16oz + Lid' => 1],
            ],
            [
                'code' => 'MN-10', 'category' => 'Pastry & Bakery', 'name' => 'French Butter Croissant',
                'price' => 26000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Kitchen',
                'description' => 'Croissant renyah berlapis mentega Prancis, disajikan hangat.',
                'image_url' => 'menu-images/ecba709750f0a735.jpg',
                'recipe' => ['Butter Croissant Frozen Dough' => 1],
            ],
            [
                'code' => 'MN-11', 'category' => 'Pastry & Bakery', 'name' => 'Almond Pain au Chocolat',
                'price' => 30000, 'stock' => 35, 'min_stock' => 8, 'station' => 'Kitchen',
                'description' => 'Pastry cokelat hitam dengan taburan kacang almond panggang.',
                'image_url' => 'menu-images/b470d75cbf3be9e2.jpg',
                'recipe' => ['Pain au Chocolat Frozen Dough' => 1, 'Almond Flakes' => 8],
            ],
            [
                'code' => 'MN-12', 'category' => 'Pastry & Bakery', 'name' => 'Cinnamon Roll Glaze',
                'price' => 27000, 'stock' => 30, 'min_stock' => 8, 'station' => 'Kitchen',
                'description' => 'Cinnamon roll lembut dengan glaze manis dan aroma kayu manis.',
                'image_url' => 'menu-images/50db51b3789e6e42.jpg',
                'recipe' => ['Cinnamon Roll Frozen Dough' => 1],
            ],
            [
                'code' => 'MN-13', 'category' => 'Main Course', 'name' => 'Truffle Smoked Beef Aglio Olio',
                'price' => 48000, 'stock' => 40, 'min_stock' => 8, 'station' => 'Kitchen',
                'description' => 'Spaghetti aglio olio dengan smoked beef dan minyak truffle.',
                'image_url' => 'menu-images/fd81021c7b3f57c5.jpg',
                'recipe' => ['Spaghetti & Smoked Beef Pack' => 1, 'Truffle Oil' => 5],
            ],
            [
                'code' => 'MN-14', 'category' => 'Main Course', 'name' => 'Truffle French Fries',
                'price' => 28000, 'stock' => 50, 'min_stock' => 10, 'station' => 'Kitchen',
                'description' => 'Kentang goreng renyah dengan saus truffle dan parmesan.',
                'image_url' => 'menu-images/dbd4e65f6d2407fb.jpg',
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

    /**
     * Salin file gambar seed ke storage publik agar seeder bisa dipakai di mesin/DB baru.
     */
    private function publishSeedMenuImages(): void
    {
        $source = database_path('seeders/assets/menu-images');
        if (! is_dir($source)) {
            return;
        }

        $target = storage_path('app/public/menu-images');
        if (! is_dir($target)) {
            mkdir($target, 0775, true);
        }

        $files = [];
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $files = array_merge($files, glob($source.'/*.'.$ext) ?: []);
        }

        foreach ($files as $file) {
            $destination = $target.DIRECTORY_SEPARATOR.basename($file);
            if (! is_file($destination)) {
                copy($file, $destination);
            }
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
