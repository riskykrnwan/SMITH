<?php

namespace Tests\Unit;

use App\Support\Jumlah;
use PHPUnit\Framework\TestCase;

class JumlahTest extends TestCase
{
    public function test_hitungan_desimal_tanpa_galat_float(): void
    {
        $this->assertSame('0.300', Jumlah::tambah('0.1', '0.2'));
        $this->assertSame('60.000', Jumlah::kali(5, '12.000'));
        $this->assertSame('3.000', Jumlah::bagi('36.000', 12));
        $this->assertSame('-1.000', Jumlah::kurang(2, 3));
    }

    public function test_tampilan_indonesia(): void
    {
        $this->assertSame('36', Jumlah::tampil('36.000'));
        $this->assertSame('1,5', Jumlah::tampil('1.500'));
        $this->assertSame('-2', Jumlah::tampil('-2.000'));
        $this->assertSame('1.250', Jumlah::tampil('1250'));
        $this->assertSame('0', Jumlah::tampil('-0.000'));
    }

    public function test_jumlah_sah(): void
    {
        $this->assertTrue(Jumlah::positifSah(1));
        $this->assertTrue(Jumlah::positifSah('0.125'));
        $this->assertFalse(Jumlah::positifSah(0));
        $this->assertFalse(Jumlah::positifSah('-1'));
        $this->assertFalse(Jumlah::positifSah('1.2345'));
        $this->assertFalse(Jumlah::positifSah('satu'));
    }

    public function test_rupiah_dibulatkan_ke_rupiah_terdekat(): void
    {
        $this->assertSame(21_000, Jumlah::rupiah('1.5', 14_000));
        $this->assertSame(1_166, Jumlah::rupiah('0.333', 3_500)); // 1.165,5 dibulatkan ke atas
    }
}
