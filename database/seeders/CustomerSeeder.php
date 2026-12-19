<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }
        $names = [
            'Aarav Nair',
            'Diya Shah',
            'Isha Rao',
            'Vikram Mehta',
            'Neha Patel',
            'Tara Bhat',
            'Ira Menon',
            'Kabir Sinha',
            'Riya Das',
            'Mira Jain',
            'Arjun Roy',
            'Pooja Sen',
            'Dev Kumar',
            'Aditya Bose',
            'Asha Rao',
            'Meera Iyer',
            'Rohan Gupta',
            'Kavya Singh',
            'Priya Malik',
            'Anil Joshi',
        ];
        foreach ($names as $index => $name) {
            Customer::withTrashed()->firstOrCreate(['email' => Str::slug($name).'@example.test'], ['name' => $name, 'phone' => sprintf('+91 00000 %05d', $index + 1)]);
        }
    }
}
