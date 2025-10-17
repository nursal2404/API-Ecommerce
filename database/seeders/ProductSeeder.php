<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::insert([
            [
                'name' => 'Laptop Asus Zenbook 14',
                'price' => 12500000,
                'stock' => 10,
                'description' => 'Laptop ringan dengan Intel i7 dan RAM 16GB.'
            ],
            [
                'name' => 'Keyboard Logitech MX Keys',
                'price' => 1500000,
                'stock' => 20,
                'description' => 'Keyboard premium wireless dengan backlight.'
            ],
            [
                'name' => 'Mouse Logitech MX Master 3',
                'price' => 1200000,
                'stock' => 15,
                'description' => 'Mouse ergonomis dengan scroll wheel canggih.'
            ],
            [
                'name' => 'Monitor LG Ultragear 27"',
                'price' => 4500000,
                'stock' => 8,
                'description' => 'Monitor gaming IPS 144Hz 1ms.'
            ],
            [
                'name' => 'Headset Razer BlackShark V2',
                'price' => 1800000,
                'stock' => 12,
                'description' => 'Headset gaming dengan kualitas suara tinggi.'
            ]
        ]);
    }
}
