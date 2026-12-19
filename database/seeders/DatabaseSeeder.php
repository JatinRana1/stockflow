<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $this->call(CategorySeeder::class);
        $this->call(ProductSeeder::class);
        $this->call(SupplierSeeder::class);
        $this->call(CustomerSeeder::class);
        foreach (['admin', 'staff'] as $role) {
            $email = $role.'@example.test';
            if (User::where('email', $email)->exists()) {
                continue;
            }

            $password = Str::password(20);
            User::factory()->create([
                'role' => $role, 'email' => $email, 'name' => ucfirst($role).' Demo', 'password' => $password,
            ]);
            $this->command?->info("$email  $password");
        }
    }
}
