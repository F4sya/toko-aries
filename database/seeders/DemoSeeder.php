<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@tokoaries.test'],
            ['name' => 'Admin Aries', 'password' => 'password']
        );
        $admin->syncRoles('admin');

        $kasir = User::updateOrCreate(
            ['email' => 'kasir@tokoaries.test'],
            ['name' => 'Kasir Demo', 'password' => 'password']
        );
        $kasir->syncRoles('kasir');

        $data = [
            'Kopi' => [
                ['Espresso', 15000, 50],
                ['Latte', 22000, 40],
                ['Cappuccino', 22000, 40],
                ['Kopi Susu Gula Aren', 20000, 60],
            ],
            'Non-Kopi' => [
                ['Teh Tarik', 15000, 30],
                ['Coklat Panas', 18000, 25],
                ['Matcha Latte', 24000, 20],
            ],
            'Makanan' => [
                ['Roti Bakar Coklat', 17000, 20],
                ['Nasi Goreng', 25000, 15],
                ['Mie Goreng', 22000, 15],
            ],
            'Snack' => [
                ['Kentang Goreng', 15000, 25],
                ['Pisang Goreng', 12000, 3],
            ],
        ];

        foreach ($data as $categoryName => $products) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($products as [$name, $price, $stock]) {
                Product::updateOrCreate(
                    ['name' => $name],
                    [
                        'category_id' => $category->id,
                        'price' => $price,
                        'stock' => $stock,
                        'min_stock' => 5,
                    ]
                );
            }
        }
    }
}
