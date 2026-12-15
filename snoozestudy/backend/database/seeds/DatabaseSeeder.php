<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;

/**
 * Main database seeder.
 *
 * Run this class to create both administrator and sample student accounts.
 * Keep the individual seeders separate so each type of sample data is easy
 * to understand and maintain.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        (new AdminSeeder())->run();
        (new DemoStudentSeeder())->run();
    }
}
