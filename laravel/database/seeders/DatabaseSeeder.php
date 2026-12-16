<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BaseDataSeeder::class,     // settings, roles, permissions, delivery zones, couriers, menus, pages (database/sql/seed.sql)
            CategorySeeder::class,     // full 3-level category tree
            PageSeeder::class,         // policy text
            ProductSeeder::class,      // demo products (replace with real ones later)
            BannerSeeder::class,
        ]);
        if (app()->environment('local') || env('SEED_DEMO')) {
            $this->call(DemoSeeder::class); // demo admin + demo orders for the dashboard
        }
    }
}
