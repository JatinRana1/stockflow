<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }
        foreach (['Writing', 'Paper', 'Filing', 'Desk accessories', 'Packaging', 'Electronics', 'Furniture', 'Cleaning'] as $name) {
            Category::withTrashed()->firstOrCreate(['name' => $name]);
        }
    }
}
