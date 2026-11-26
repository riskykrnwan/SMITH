<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data contoh hanya untuk lingkungan lokal, demo, atau uji (database.md bagian Seeder).
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'demo', 'testing'])) {
            $this->command?->warn('Data contoh hanya dimuat di lingkungan lokal atau demo. Dilewati.');

            return;
        }

        $this->call(DataContohSeeder::class);
    }
}
