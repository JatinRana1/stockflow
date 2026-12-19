<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }
        $catalog = [
            'Writing' => ['Gel pen', 'Ballpoint pen', 'Highlighter', 'Whiteboard marker', 'Mechanical pencil', 'Eraser', 'Sharpener'],
            'Paper' => ['A4 copier paper', 'A5 notebook', 'Sticky notes', 'Drawing pad', 'Index cards', 'Ledger book', 'Graph pad'],
            'Filing' => ['Ring binder', 'Document folder', 'Box file', 'Sheet protector', 'File divider', 'Expanding wallet'],
            'Desk accessories' => ['Stapler', 'Tape dispenser', 'Pen stand', 'Desk mat', 'Scissors', 'Paper clips'],
            'Packaging' => ['Bubble wrap', 'Packing tape', 'Courier bag', 'Shipping label', 'Kraft envelope', 'Mailing carton'],
            'Electronics' => ['USB hub', 'Wireless mouse', 'USB keyboard', 'HDMI cable', 'Laptop stand', 'Webcam'],
            'Furniture' => ['Office chair', 'Writing desk', 'Filing cabinet', 'Folding stool', 'Bookshelf', 'Footrest'],
            'Cleaning' => ['Glass cleaner', 'Microfiber cloth', 'Dustpan', 'Hand wash', 'Floor cleaner', 'Waste bin'],
        ];
        foreach ($catalog as $name => $items) {
            $category = Category::whereName($name)->first();
            if (! $category) {
                continue;
            }
            foreach ($items as $index => $item) {
                Product::withTrashed()->firstOrCreate(['sku' => 'SF-'.strtoupper(substr($name, 0, 3)).'-'.($index + 101)], [
                    'category_id' => $category->id, 'name' => $item, 'description' => $item.' for workplace use.',
                    'sale_price' => match ($name) {
                        'Furniture' => 1800,
                        'Electronics' => 490,
                        default => 35,
                    } * ($index + 1),
                    'reorder_point' => $index + 2,
                ]);
            }
        }
    }
}
