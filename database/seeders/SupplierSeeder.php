<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }
        $names = [
            'Bluebell Paper Co',
            'Kaveri Office Supply',
            'Cedar Desk Works',
            'Nimbus Devices',
            'Lotus Cartons',
            'Riverstone Furnishings',
            'Prairie Clean',
            'Fern Stationery',
            'Orchard Plastics',
            'Northgate Packaging',
        ];
        foreach ($names as $index => $name) {
            Supplier::withTrashed()->firstOrCreate(['email' => Str::slug($name).'@example.test'], ['name' => $name, 'phone' => sprintf('+91 00000 %05d', $index + 1)]);
        }
    }
}
