<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Generates 200 sample student accounts for testing and demonstrations.
 *
 * Student numbers are allocated using the lowest currently unused number,
 * matching the automatic ID rule used by the student registration API.
 */
class DemoStudentSeeder extends Seeder
{
    public function run(): void
    {
        $firstNames = [
            'Alex', 'Jamie', 'Taylor', 'Morgan', 'Jordan', 'Casey',
            'Riley', 'Avery', 'Cameron', 'Sam', 'Mika', 'Pat',
        ];

        $lastNames = [
            'Santos', 'Reyes', 'Cruz', 'Garcia', 'Mendoza', 'Dela Cruz',
            'Ramos', 'Flores', 'Castillo', 'Aquino', 'Torres', 'Bautista',
        ];

        // Generate student001 through student200. Existing usernames are skipped.
        for ($i = 1; $i <= 200; $i++) {
            $username = 'student'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);

            if (DB::table('users')->where('username', $username)->exists()) {
                continue;
            }

            // Reuse the lowest free student number if a previous student was deleted.
            $usedNumbers = DB::table('users')
                ->where('role', 'student')
                ->whereNotNull('student_number')
                ->orderBy('student_number')
                ->pluck('student_number')
                ->map(function ($number) {
                    return (int) $number;
                })
                ->all();

            $studentNumber = 1;
            foreach ($usedNumbers as $usedNumber) {
                if ($usedNumber === $studentNumber) {
                    $studentNumber++;
                } elseif ($usedNumber > $studentNumber) {
                    break;
                }
            }

            DB::table('users')->insert([
                'student_number' => $studentNumber,
                'username' => $username,
                'password_hash' => password_hash('Student123', PASSWORD_DEFAULT),
                'first_name' => $firstNames[($i - 1) % count($firstNames)],
                'last_name' => $lastNames[($i * 3) % count($lastNames)],
                'age' => 18 + ($i % 8),
                'gender' => $i % 2 ? 'Female' : 'Male',
                'role' => 'student',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
