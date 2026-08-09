<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * مكتبة العطور (14 عطرًا) — مصدرها defaultWaxMeltScents في src/data/catalog.ts.
 * id النصي القديم (مثل "vanilla") يُستبدل بـ id عددي تلقائي؛ slug يحمل القيمة نفسها.
 */
class ScentSeeder extends Seeder
{
    public function run(): void
    {
        $scents = [
            ['slug' => 'vanilla', 'name' => 'Vanilla', 'description' => 'Velvety vanilla bean & warm sugar'],
            ['slug' => 'strawberry', 'name' => 'Strawberry', 'description' => 'Sweet ripe strawberries & summer cream'],
            ['slug' => 'lavender', 'name' => 'Lavender', 'description' => 'Calming French lavender & chamomile'],
            ['slug' => 'coconut', 'name' => 'Coconut', 'description' => 'Fresh coconut milk & tropical breeze'],
            ['slug' => 'rose', 'name' => 'Rose', 'description' => 'Bulgarian rose petals & pink peony'],
            ['slug' => 'coffee', 'name' => 'Coffee', 'description' => 'Rich roasted espresso & dark cocoa'],
            ['slug' => 'mango', 'name' => 'Mango', 'description' => 'Juicy Alphonso mango & nectarine'],
            ['slug' => 'peach', 'name' => 'Peach', 'description' => 'Sun-ripened peach & soft blossom'],
            ['slug' => 'caramel', 'name' => 'Caramel', 'description' => 'Warm salted caramel & tonka bean'],
            ['slug' => 'cinnamon', 'name' => 'Cinnamon', 'description' => 'Spiced cinnamon bark & clove'],
            ['slug' => 'cherry', 'name' => 'Cherry', 'description' => 'Black cherry & wild berry'],
            ['slug' => 'jasmine', 'name' => 'Jasmine', 'description' => 'Night-blooming jasmine & white tea'],
            ['slug' => 'amber-wood', 'name' => 'Amber & Wood', 'description' => 'Golden amber & creamy sandalwood'],
            ['slug' => 'eucalyptus', 'name' => 'Eucalyptus Mint', 'description' => 'Crisp eucalyptus & spearmint leaf'],
        ];

        foreach ($scents as $scent) {
            DB::table('scents')->insert([
                'name' => $scent['name'],
                'slug' => $scent['slug'],
                'description' => $scent['description'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
