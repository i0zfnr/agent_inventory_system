<?php

namespace Tests\Feature;

use Database\Seeders\NewAISProductsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewAISProductsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_catalog_products_seed_idempotently_with_the_supplied_information_and_images(): void
    {
        Storage::fake('public');
        foreach ([
            'products/jeffer-drink-soursop.png',
            'products/jeffer-drink-lemon.png',
            'products/jeffer-drink-pomegranate.png',
            'products/jus-maryam-gold.png',
            'products/dresella.png',
            'products/platinum-ladyxara-white-plus.png',
        ] as $path) {
            Storage::disk('public')->put($path, 'image fixture');
        }

        app(NewAISProductsSeeder::class)->run();
        app(NewAISProductsSeeder::class)->run();

        $this->assertDatabaseCount('products', 6);
        $this->assertDatabaseHas('products', [
            'sku' => 'SKU-004', 'name' => 'JEFFER DRINK SOURSOP', 'category' => 'Beverage',
            'price' => 50, 'stock' => 100, 'image_path' => 'products/jeffer-drink-soursop.png',
        ]);
        $this->assertDatabaseHas('products', [
            'sku' => 'SKU-008', 'name' => 'JUS MARYAM GOLD', 'category' => 'Health',
            'price' => 50, 'stock' => 100,
        ]);
        $this->assertSame(6, DB::table('products')->whereIn('sku', [
            'SKU-004', 'SKU-005', 'SKU-006', 'SKU-008', 'SKU-009', 'SKU-010',
        ])->count());
    }
}
