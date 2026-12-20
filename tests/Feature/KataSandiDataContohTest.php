<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Scopes\TokoScope;
use App\Models\Toko;
use Database\Seeders\DataContohSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

/**
 * Kata sandi akun data contoh dari SMITH_DEMO_PASSWORD (config smith.demo_password), paling sedikit 12 karakter.
 * Di luar local dan testing wajib diisi; bila tidak sah, seeder berhenti sebelum membuat data apa pun.
 */
class KataSandiDataContohTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI_SAH = 'demo-toko-2026!';

    private function lingkungan(string $nama, ?string $sandi): void
    {
        $this->app['env'] = $nama;
        config(['smith.demo_password' => $sandi]);
    }

    private function seedContoh(): string
    {
        Artisan::call('db:seed', ['--class' => DataContohSeeder::class, '--force' => true]);

        return Artisan::output();
    }

    private function assertTanpaData(): void
    {
        $this->assertSame(0, Toko::count());
        $this->assertSame(0, Pengguna::withoutGlobalScope(TokoScope::class)->count());
        $this->assertSame(0, Barang::withoutGlobalScope(TokoScope::class)->count());
    }

    public function test_production_tanpa_kata_sandi_berhenti_tanpa_membuat_data(): void
    {
        foreach ([null, ''] as $kosong) {
            $this->lingkungan('production', $kosong);

            try {
                $this->seedContoh();
                $this->fail('Seeder seharusnya berhenti.');
            } catch (RuntimeException $e) {
                $this->assertStringStartsWith('Data contoh tidak dimuat: SMITH_DEMO_PASSWORD belum diisi di .env (lingkungan production).', $e->getMessage());
                $this->assertStringContainsString('Tidak ada akun atau data yang dibuat.', $e->getMessage());
            }

            $this->assertTanpaData();
        }
    }

    public function test_kata_sandi_kurang_dari_12_karakter_ditolak_di_lingkungan_mana_pun(): void
    {
        foreach (['production', 'demo', 'local', 'testing'] as $nama) {
            $this->lingkungan($nama, 'sebelas-kar');   // 11 karakter

            try {
                $this->seedContoh();
                $this->fail("Seeder seharusnya berhenti di {$nama}.");
            } catch (RuntimeException $e) {
                $this->assertSame('Data contoh tidak dimuat: SMITH_DEMO_PASSWORD terlalu pendek (11 karakter). '
                    .'Pakai paling sedikit 12 karakter. Tidak ada akun atau data yang dibuat.', $e->getMessage());
            }

            $this->assertTanpaData();
        }
    }

    public function test_production_dengan_kata_sandi_sah_memakai_nilai_itu_dan_tidak_menampilkannya(): void
    {
        $this->lingkungan('production', self::SANDI_SAH);

        $keluaran = $this->seedContoh();

        $this->assertSame(4, Pengguna::withoutGlobalScope(TokoScope::class)->count());
        foreach (Pengguna::withoutGlobalScope(TokoScope::class)->get() as $akun) {
            $this->assertTrue(Hash::check(self::SANDI_SAH, $akun->kata_sandi), $akun->nama_pengguna);
            $this->assertFalse(Hash::check(DataContohSeeder::KATA_SANDI_LOKAL, $akun->kata_sandi), $akun->nama_pengguna);
        }
        $this->assertStringNotContainsString(self::SANDI_SAH, $keluaran);
        $this->assertStringContainsString('nilai SMITH_DEMO_PASSWORD di .env', $keluaran);

        // Masuk diuji di lingkungan testing (pemeriksaan CSRF hanya dilewati di sana); data tetap dari seed production.
        $this->app['env'] = 'testing';
        $this->post('/masuk', ['nama_pengguna' => 'pemilik.berkah-jaya', 'kata_sandi' => self::SANDI_SAH])->assertRedirect('/beranda');
    }

    public function test_local_dan_testing_tanpa_kata_sandi_memakai_bawaan_selain_itu_wajib(): void
    {
        foreach (['local', 'testing'] as $nama) {
            $this->lingkungan($nama, null);
            $this->assertSame(DataContohSeeder::KATA_SANDI_LOKAL, DataContohSeeder::kataSandi(), $nama);
        }

        foreach (['production', 'demo', 'staging'] as $nama) {
            $this->lingkungan($nama, null);
            try {
                DataContohSeeder::kataSandi();
                $this->fail("Kata sandi bawaan seharusnya ditolak di {$nama}.");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString("(lingkungan {$nama})", $e->getMessage());
            }
        }

        $this->lingkungan('local', null);
        $keluaran = $this->seedContoh();
        $this->assertStringContainsString('Kata sandi semua akun contoh: '.DataContohSeeder::KATA_SANDI_LOKAL, $keluaran);
        $this->app['env'] = 'testing';
        $this->post('/masuk', ['nama_pengguna' => 'kasir1.berkah-jaya', 'kata_sandi' => DataContohSeeder::KATA_SANDI_LOKAL])->assertRedirect('/jual');
    }

    public function test_database_seeder_tidak_menjalankan_data_contoh_di_production(): void
    {
        foreach ([null, self::SANDI_SAH] as $sandi) {
            $this->lingkungan('production', $sandi);
            Artisan::call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

            $this->assertStringContainsString('Data contoh hanya dimuat di lingkungan lokal atau demo. Dilewati.', Artisan::output());
            $this->assertTanpaData();
        }
    }

    public function test_database_seeder_di_demo_tanpa_kata_sandi_berhenti_tanpa_data(): void
    {
        $this->lingkungan('demo', null);

        $this->expectException(RuntimeException::class);
        try {
            Artisan::call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
        } finally {
            $this->assertTanpaData();
        }
    }
}
