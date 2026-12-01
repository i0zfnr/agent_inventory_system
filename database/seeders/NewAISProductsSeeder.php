<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class NewAISProductsSeeder extends Seeder
{
    /** @var array<int, array{sku:string,name:string,category:string,description:string,price:float,stock:int,status:string,image_path:string}> */
    private const PRODUCTS = [
        [
            'sku' => 'SKU-004',
            'name' => 'JEFFER DRINK SOURSOP',
            'category' => 'Beverage',
            'description' => "VOLUME: 350ML\nTARGET CONSUMER: ALL AGE GROUP BOTH MALE AND FEMALE\nMAIN INGREDIENT: SOURSOP FLAVOUR, FRUCTOSE, TREATED WATER, PERMITTED PRESERVATIVE AND COLORING SUBSTANCES",
            'price' => 50.00,
            'stock' => 100,
            'status' => 'active',
            'image_path' => 'products/jeffer-drink-soursop.png',
        ],
        [
            'sku' => 'SKU-005',
            'name' => 'JEFFER DRINK LEMON',
            'category' => 'Beverage',
            'description' => "VOLUME: 350ML\nTARGET CONSUMER: ALL AGE GROUP BOTH MALE AND FEMALE\nMAIN INGREDIENT: LEMON, FRUCTOSE, TREATED WATER, PERMITTED PRESERVATIVE AND COLORING SUBSTANCES",
            'price' => 50.00,
            'stock' => 100,
            'status' => 'active',
            'image_path' => 'products/jeffer-drink-lemon.png',
        ],
        [
            'sku' => 'SKU-006',
            'name' => 'JEFFER DRINK POMEGRANATE',
            'category' => 'Beverage',
            'description' => "VOLUME: 350ML\nTARGET CONSUMER: ALL AGE GROUP BOTH MALE AND FEMALE\nMAIN INGREDIENT: POMEGRANATE, FRUCTOSE, TREATED WATER, PERMITTED PRESERVATIVE AND COLORING SUBSTANCES",
            'price' => 50.00,
            'stock' => 100,
            'status' => 'active',
            'image_path' => 'products/jeffer-drink-pomegranate.png',
        ],
        [
            'sku' => 'SKU-008',
            'name' => 'JUS MARYAM GOLD',
            'category' => 'Health',
            'description' => "VOLUME: MINIMUM 400ML\nTARGET CONSUMER: WOMEN AGED 20 YEARS OLD\nMAIN INGREDIENT: DATES, COLLAGEN, HONEY DEW FLAVOR, RO WATER, NATURAL INGREDIENTS\nADDITIONAL PRODUCT INFORMATION: CAN BE TAKEN BY: WOMEN WITH POSTNATAL MISCARRIAGE, OFTEN FATIGUE AND GLOOMY FACE, HAVE VAGINAL DISCHARGE PROBLEM, INFERTILE WOMB, SEXUAL PROBLEM, DISTENDED BELLIES AFTER GIVING BIRTH",
            'price' => 50.00,
            'stock' => 100,
            'status' => 'active',
            'image_path' => 'products/jus-maryam-gold.png',
        ],
        [
            'sku' => 'SKU-009',
            'name' => 'DRESELLA',
            'category' => 'Health',
            'description' => "VOLUME: MINIMUM 400ML\nTARGET CONSUMER: WOMEN AGED 20 YEARS OLD ABOVE\nMAIN INGREDIENT: DATES, COLLAGEN, VANILLA FLAVOR, RO WATER, NATURAL INGREDIENTS\nADDITIONAL PRODUCT INFORMATION: CAN BE TAKEN BY: WOMEN WITH POSTNATAL MISCARRIAGE, OFTEN FATIGUE AND GLOOMY FACE, HAVE VAGINAL DISCHARGE PROBLEM, INFERTILE WOMB, SEXUAL PROBLEM, DISTENDED BELLIES AFTER GIVING BIRTH",
            'price' => 50.00,
            'stock' => 100,
            'status' => 'active',
            'image_path' => 'products/dresella.png',
        ],
        [
            'sku' => 'SKU-010',
            'name' => 'PLATINUM LADYXARA WHITE PLUS',
            'category' => 'Health',
            'description' => "VOLUME: MINIMUM 18ML PER SACHET\nTARGET CONSUMER: WOMEN AGED 20 YEARS OLD ABOVE\nMAIN INGREDIENT: DATES, COLLAGEN, STRAWBERRY FLAVOR, RO WATER, NATURAL INGREDIENTS\nADDITIONAL PRODUCT INFORMATION: CAN BE TAKEN BY: WOMEN WITH POSTNATAL MISCARRIAGE, OFTEN FATIGUE AND GLOOMY FACE, HAVE VAGINAL DISCHARGE PROBLEM, INFERTILE WOMB, SEXUAL PROBLEM, DISTENDED BELLIES AFTER GIVING BIRTH",
            'price' => 50.00,
            'stock' => 100,
            'status' => 'active',
            'image_path' => 'products/platinum-ladyxara-white-plus.png',
        ],
    ];

    public function run(): void
    {
        foreach (self::PRODUCTS as $product) {
            if (! Storage::disk('public')->exists($product['image_path'])) {
                throw new RuntimeException("Required product image is missing: {$product['image_path']}");
            }
        }

        DB::transaction(function (): void {
            foreach (self::PRODUCTS as $product) {
                $bySku = DB::table('products')->where('sku', $product['sku'])->first();
                $byName = DB::table('products')->where('name', $product['name'])->first();

                if ($bySku && $bySku->name !== $product['name']) {
                    throw new RuntimeException("SKU {$product['sku']} is already assigned to a different product.");
                }
                if ($byName && (! $bySku || (int) $byName->id !== (int) $bySku->id)) {
                    throw new RuntimeException("Product name {$product['name']} already exists under another SKU.");
                }

                $values = [...$product, 'updated_at' => now()];
                if ($bySku) {
                    DB::table('products')->where('id', $bySku->id)->update($values);
                } else {
                    DB::table('products')->insert($values + ['created_at' => now()]);
                }
            }
        }, 3);
    }
}
