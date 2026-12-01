<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! DB::table('users')->where('email', 'admin@demo.local')->exists()) {
            DB::table('users')->insert([
                'name' => 'System Administrator',
                'email' => 'admin@demo.local',
                'password' => Hash::make('Admin123!'),
                'must_change_password' => false,
                'role' => 'admin',
                'phone' => null,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $products = [
            ['SKU-001', 'Premium Juice', 'Beverage', 12.50, 100],
            ['SKU-002', 'Skincare Serum', 'Beauty', 35.00, 50],
            ['SKU-003', 'Health Drink', 'Health', 18.00, 80],
        ];

        foreach ($products as $product) {
            DB::table('products')->updateOrInsert(
                ['sku' => $product[0]],
                [
                    'name' => $product[1],
                    'category' => $product[2],
                    'price' => $product[3],
                    'stock' => $product[4],
                    'status' => 'active',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
