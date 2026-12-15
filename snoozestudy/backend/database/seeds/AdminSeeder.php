<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Creates the five initial administrator accounts.
 *
 * Existing usernames are skipped, so running the seeder again will not
 * overwrite passwords or create duplicate administrator records.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admins = [
            ['username' => 'Armerola', 'first_name' => 'Daryl', 'last_name' => 'Armerola', 'password' => 'Daryl'],
            ['username' => 'Galos', 'first_name' => 'Carlo', 'last_name' => 'Jay', 'password' => 'Carlo Jay'],
            ['username' => 'Azores', 'first_name' => 'Jesebel', 'last_name' => 'Azores', 'password' => 'Jesebel'],
            ['username' => 'Sumayod', 'first_name' => 'Jules', 'last_name' => 'Sumayod', 'password' => 'Jules'],
            ['username' => 'Magtabog', 'first_name' => 'Ly An', 'last_name' => 'Magtabog', 'password' => 'Ly An'],
        ];

        foreach ($admins as $admin) {
            // Keep an existing account unchanged when the seeder is rerun.
            $alreadyExists = DB::table('users')
                ->where('username', $admin['username'])
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            DB::table('users')->insert([
                'username' => $admin['username'],
                'password_hash' => password_hash($admin['password'], PASSWORD_DEFAULT),
                'first_name' => $admin['first_name'],
                'last_name' => $admin['last_name'],
                'role' => 'admin',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
