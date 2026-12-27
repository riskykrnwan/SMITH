<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Toko;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanToko;
use Tests\TestCase;

/** Halaman depan untuk tamu (layar/landing.md) dan tautan "Halaman depan" di Masuk dan Daftar. */
class LandingTest extends TestCase
{
    use MenyiapkanToko, RefreshDatabase;

    public function test_tamu_melihat_landing_di_akar(): void
    {
        $respons = $this->get('/')->assertOk();

        $respons->assertSeeTextInOrder([
            'Fitur', 'Cara kerja', 'Paket', 'Pertanyaan', 'Masuk', 'Daftar toko',
            'Catat jualan, stok toko terhitung sendiri',
            'Daftar toko gratis', 'Lihat cara kerja',
            'Gratis selama masa uji coba. Bisa dibuka di HP, tablet, dan laptop.',
            'Dari lapak ke layar pemilik', 'Angka di atas hanya contoh tampilan.',
            'Yang dikerjakan WarungKita setiap hari',
            'Penjualan tercatat dalam beberapa ketukan', 'Beli per karton, jual per botol',
            'Pesan ke pemasok tanpa mengetik ulang', 'Rekap harian saat toko tutup',
            'Satu hari di toko pasar', '07.00', 'Toko buka', '21.00', 'Toko tutup',
            'Pemilik dan pekerja melihat menu yang berbeda',
            'Paket', 'Gratis', 'Toko', 'Pendampingan',
            'Pertanyaan yang sering muncul', 'Berapa harganya?',
            'Coba WarungKita di toko Anda selama masa uji coba',
            '© 2026 WarungKita',
        ]);

        // Tanpa kerangka aplikasi (tidak ada menu samping) dan tanpa sisa halaman bawaan Laravel.
        $respons->assertDontSee('s-samping', false)->assertDontSee('Laravel');
    }

    public function test_tombol_daftar_dan_masuk_menuju_halaman_yang_benar(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertGreaterThanOrEqual(4, substr_count($html, 'href="'.route('daftar').'"'));
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'href="'.route('masuk').'"'));
        $this->assertStringContainsString('href="#cara-kerja"', $html);
        foreach (['fitur', 'cara-kerja', 'paket', 'tanya'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html);
        }
    }

    public function test_paket_tanpa_angka_harga_dan_teks_paket_apa_adanya(): void
    {
        $respons = $this->get('/');

        // Keputusan 10: tidak ada angka harga atau batas paket yang dikarang.
        $this->assertSame(3, substr_count($respons->getContent(), 'Harga menyusul'));
        $respons->assertSeeText('Selama masa uji coba semua fitur terbuka tanpa biaya. Harga setiap paket diumumkan setelah uji coba selesai.')
            ->assertSeeText('Jumlah barang dibatasi');

        preg_match('/id="paket".*?<\/section>/s', $respons->getContent(), $paket);
        $this->assertDoesNotMatchRegularExpression('/Rp\s?\d/', $paket[0]);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*barang/', $paket[0]);
    }

    public function test_gambar_dan_ikon_lokal_tanpa_cdn(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertDoesNotMatchRegularExpression('/(src|href)="https?:\/\/(?!localhost)[^"]*\.(svg|png|jpg|css|js|woff2?)/', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringContainsString(asset('aset/ilustrasi-peran-dua-hp.svg'), $html);
        // Ilustrasi pasar ditanam langsung (animasi SMIL bisa dihentikan bila gerak dikurangi).
        $this->assertStringContainsString('data-s-landing-pasar', $html);
        $this->assertStringContainsString('<animateTransform', $html);
    }

    public function test_tanya_lewat_whatsapp_memakai_nomor_tim_dari_konfigurasi(): void
    {
        config(['warungkita.whatsapp_tim' => '6281200000000']);
        $this->get('/')->assertSee('href="https://wa.me/6281200000000?text=', false)->assertSeeText('WhatsApp 081200000000');

        // Nomor belum diatur: tidak ada tautan WhatsApp yang dikarang.
        config(['warungkita.whatsapp_tim' => null]);
        $this->get('/')->assertDontSee('wa.me', false)->assertSeeText('Kontak tim menyusul');
    }

    public function test_pengguna_yang_sudah_masuk_diarahkan_ke_halaman_awal_perannya(): void
    {
        $toko = $this->buatToko();

        $this->actingAs($toko['pemilik'])->get('/')->assertRedirect(route('beranda'));
        $this->actingAs($toko['pekerja'])->get('/')->assertRedirect(route('jual'));

        // Pemilik yang panduannya belum selesai ke Panduan awal.
        $baru = Pengguna::factory()->pemilik()->create(['toko_id' => Toko::factory()->belumDipandu()->create()->id]);
        $this->actingAs($baru)->get('/')->assertRedirect(route('panduan'));
    }

    public function test_tautan_halaman_depan_tampil_di_masuk_dan_daftar(): void
    {
        foreach (['/masuk', '/daftar'] as $url) {
            $html = $this->get($url)->assertOk()->assertSeeText('Halaman depan')->getContent();
            $this->assertMatchesRegularExpression('/<a href="'.preg_quote(route('awal'), '/').'" class="s-tamu__depan">/', $html);
            // Logo di HP juga menuju halaman depan.
            $this->assertStringContainsString('class="s-tamu__merek s-tamu__merek--hp" aria-label="WarungKita, halaman depan"', $html);
        }
    }
}
