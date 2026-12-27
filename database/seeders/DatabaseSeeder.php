<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data contoh hanya untuk lingkungan lokal, demo, atau uji (database.md bagian Seeder). Di production
     * DataContohSeeder tidak pernah jalan otomatis lewat db:seed, dengan atau tanpa WARUNGKITA_DEMO_PASSWORD.
     * Bila dipanggil langsung (db:seed --class=DataContohSeeder) atau di lingkungan demo, seeder itu sendiri
     * berhenti sebelum membuat data apa pun kecuali WARUNGKITA_DEMO_PASSWORD terisi paling sedikit 12 karakter.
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
