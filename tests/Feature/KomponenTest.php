<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Komponen Blade (komponen.md): markup, atribut aksesibilitas, nilai terkirim, dan escaping. */
class KomponenTest extends TestCase
{
    public function test_field_menampilkan_label_opsional_keterangan_dan_galat_dari_validasi(): void
    {
        $html = (string) $this->withViewErrors(['barcode' => 'Kode barcode sudah dipakai barang lain.'])
            ->blade('<x-field label="Kode barcode" name="barcode" opsional keterangan="Bisa dikosongkan." />');

        $this->assertStringContainsString('<span class="s-field__opsional">(opsional)</span>', $html);
        $this->assertStringContainsString('for="isian-barcode"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="isian-barcode-ket isian-barcode-galat"', $html);
        $this->assertStringContainsString('Kode barcode sudah dipakai barang lain.', $html);
    }

    public function test_field_angka_rata_kanan_dan_nama_bertingkat_memakai_kunci_titik(): void
    {
        $this->withViewErrors(['item.0.jumlah' => 'Jumlah harus lebih dari 0.'])
            ->blade('<x-field label="Jumlah" name="item[0][jumlah]" angka value="2" />')
            ->assertSee('s-isian--angka', false)
            ->assertSee('id="isian-item-0-jumlah"', false)
            ->assertSee('Jumlah harus lebih dari 0.');
    }

    public function test_field_select_memilih_nilai_dan_textarea_berisi_nilai(): void
    {
        $this->blade('<x-field label="Rentang" name="rentang" tipe="select" :pilihan="[\'7\' => \'7 hari\', \'30\' => \'30 hari\']" value="30" />')
            ->assertSee('<option value="30" selected>30 hari</option>', false)
            ->assertSee('ph-caret-down', false);

        $this->blade('<x-field label="Keterangan" name="keterangan" tipe="textarea" value="Botol bocor" />')
            ->assertSee('Botol bocor</textarea>', false);
    }

    public function test_combobox_satuan_bisa_tumbuh_dengan_atribut_aria_lengkap(): void
    {
        $view = $this->blade(
            '<x-combobox id="cb-beli" label="Dibeli per" name="satuan_beli" :opsi="[\'karton\', \'dus\']" value="dus" tambah="satuan" judul-grup="Satuan yang sering dipakai" />'
        );

        $view->assertSee('role="combobox"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-controls="cb-beli-daftar"', false)
            ->assertSee('role="listbox"', false)
            ->assertSee('<input type="hidden" name="satuan_beli" value="dus" data-s-combobox-nilai>', false)
            ->assertSee('value="dus"', false)
            ->assertSee('data-nilai="dus"  data-terpilih', false)
            ->assertSee('data-format="kecil"', false)
            ->assertSee('data-label-tambah="Tambah satuan"', false)
            ->assertSee('data-ket-tambah="Satuan baru tersimpan di daftar toko Anda."', false)
            ->assertSee('Belum ada di daftar.')
            ->assertSee('data-s-combobox-tambah', false);
    }

    public function test_combobox_tanpa_tambah_mengirim_kunci_dan_tidak_punya_baris_tambah(): void
    {
        $view = $this->blade('<x-combobox label="Barang" name="barang_id" :opsi="[3 => \'Beras\', 7 => \'Minyak goreng\']" value="7" placeholder="Cari barang" />');

        $view->assertSee('name="barang_id" value="7"', false)
            ->assertSee('value="Minyak goreng"', false)
            ->assertSee('Tidak ada yang cocok.')
            ->assertDontSee('data-s-combobox-tambah', false)
            ->assertDontSee('data-label-tambah', false);
    }

    public function test_combobox_kategori_dan_pemasok_berformat_judul_dengan_keterangan_masing_masing(): void
    {
        $this->blade('<x-combobox label="Kategori" name="kategori" :opsi="[\'Sembako\']" tambah="kategori" />')
            ->assertSee('data-format="judul"', false)
            ->assertSee('Kategori baru tersimpan dan bisa dipakai untuk barang lain.');

        $this->blade('<x-combobox label="Pemasok" name="pemasok" :opsi="[\'Agen Sembako Maju\']" tambah="pemasok" />')
            ->assertSee('Pemasok baru ditambahkan. Nomor WhatsApp-nya bisa dilengkapi di halaman Pemasok.');
    }

    public function test_combobox_tetap_menampilkan_nilai_baru_yang_belum_ada_di_daftar(): void
    {
        // Mis. satuan "sisir" baru ditambahkan lalu form gagal divalidasi dan dikembalikan.
        $this->blade('<x-combobox label="Dibeli per" name="satuan_beli" :opsi="[\'dus\']" value="sisir" tambah="satuan" />')
            ->assertSee('data-nilai="sisir"  data-terpilih', false)
            ->assertSee('value="sisir"', false);
    }

    public function test_combobox_meloloskan_teks_pengguna(): void
    {
        $this->blade('<x-combobox label="Pemasok" name="pemasok" :opsi="[\'<script>alert(1)</script>\']" tambah="pemasok" />')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_segmented_radio_dan_versi_tautan(): void
    {
        $this->blade('<x-segmented label="Saring" name="saring" :pilihan="[\'semua\' => \'Semua 5\', \'pesan\' => \'Perlu dipesan 3\']" nilai="pesan" tumpuk-hp />')
            ->assertSee('role="radiogroup"', false)
            ->assertSee('aria-label="Saring"', false)
            ->assertSee('value="pesan" checked', false)
            ->assertSee('s-segmen--tumpuk', false);

        $this->blade('<x-segmented label="Masuk atau daftar" :pilihan="[\'masuk\' => \'Masuk\', \'daftar\' => \'Daftar toko baru\']" :tautan="[\'masuk\' => \'/masuk\', \'daftar\' => \'/daftar\']" nilai="masuk" />')
            ->assertSee('<nav aria-label="Masuk atau daftar"', false)
            ->assertSee('href="/masuk" class="s-segmen__item"  aria-current="page"', false)
            ->assertDontSee('type="radio"', false);
    }

    public function test_chip_aktif_bertanda_aria_pressed(): void
    {
        $this->blade('<x-chip value="semua" aktif>Semua</x-chip><x-chip value="sembako">Sembako</x-chip>')
            ->assertSee('aria-pressed="true">Semua', false)
            ->assertSee('aria-pressed="false">Sembako', false);
    }

    public function test_tabel_dengan_kolom_aksi_tersembunyi_dan_daftar_hp(): void
    {
        $view = $this->blade(<<<'BLADE'
            <x-tabel judul="Sisa stok" :kolom="['Barang', ['label' => 'Sisa', 'kanan' => true], ['label' => 'Aksi', 'tersembunyi' => true]]">
                <tr><td>Beras</td><td class="s-tabel__angka">1 karung</td><td></td></tr>
                <x-slot:hp>
                    <x-tabel.baris-hp nama="Beras" detail="25 kg, batas 2 karung" nilai="1 karung" href="/stok/1/riwayat">
                        <x-badge varian="warn">Menipis</x-badge>
                    </x-tabel.baris-hp>
                </x-slot:hp>
            </x-tabel>
            BLADE);

        $view->assertSee('<caption class="visually-hidden">Sisa stok</caption>', false)
            ->assertSee('<th scope="col" class="s-tabel__angka">', false)
            ->assertSee('<span class="visually-hidden">Aksi</span>', false)
            ->assertSee('s-tabel--punya-hp', false)
            ->assertSee('<a href="/stok/1/riwayat" class="s-baris-hp__isi">', false)
            ->assertSeeInOrder(['Beras', '25 kg, batas 2 karung', '1 karung', 'Menipis']);
    }

    public function test_tabel_tanpa_daftar_hp_tetap_tampil_di_hp(): void
    {
        $this->blade('<x-tabel :kolom="[\'Nama\']"><tr><td>kasir1</td></tr></x-tabel>')
            ->assertDontSee('s-tabel--punya-hp', false)
            ->assertDontSee('s-tabel__hp', false);
    }

    public function test_stepper_berlabel_nama_barang_dan_tombol_kurang_mati_di_batas_min(): void
    {
        $this->blade('<x-stepper nama="air mineral" :nilai="0" name="jumlah" />')
            ->assertSee('aria-label="Jumlah air mineral"', false)
            ->assertSee('aria-label="Kurangi air mineral" data-s-stepper-ubah="-1"', false)
            ->assertSee('aria-label="Tambah air mineral"', false)
            ->assertSeeInOrder(['data-s-stepper-ubah="-1"', 'aria-disabled="true"', 'data-s-stepper-ubah="1"', 'aria-disabled="false"'], false)
            ->assertSee('<input type="hidden" name="jumlah" value="0" data-s-stepper-nilai>', false);

        $this->blade('<x-stepper nama="beras" :nilai="5" :max="5" satuan="karung" />')
            ->assertSee('s-stepper--satuan', false)
            ->assertSee('5</span> karung', false)
            ->assertSeeInOrder(['data-s-stepper-ubah="1"', 'aria-disabled="true"'], false);
    }

    public function test_modal_berjudul_dengan_centang_dan_aksi(): void
    {
        $view = $this->blade(<<<'BLADE'
            <x-modal id="dialog-simpan" judul="Penjualan disimpan" centang buka>
                Rp46.000, 3 barang. Stok sudah dikurangi.
                <x-slot:aksi><x-button penuh data-bs-dismiss="modal">Catat penjualan baru</x-button></x-slot:aksi>
            </x-modal>
            BLADE);

        $view->assertSee('aria-labelledby="dialog-simpan-judul"', false)
            ->assertSee('<h2 id="dialog-simpan-judul" class="s-dialog__judul">Penjualan disimpan</h2>', false)
            ->assertSee('data-s-modal-buka', false)
            ->assertSee('<svg', false)
            ->assertSee('Catat penjualan baru');
    }

    public function test_stat_menampilkan_badge_dan_catatan_yang_bisa_disembunyikan_di_hp(): void
    {
        $this->blade('<x-stat ikon="tray-arrow-down" label="Barang masuk" nilai="Rp1.150.000" badge="2 nota" catatan="dari 2 pemasok" :catatan-di-hp="false" />')
            ->assertSee('<h2 class="s-stat__label">Barang masuk</h2>', false)
            ->assertSee('ph-tray-arrow-down', false)
            ->assertSee('s-badge--netral', false)
            ->assertSee('s-stat__teks--lebar', false)
            ->assertSeeInOrder(['Rp1.150.000', '2 nota', 'dari 2 pemasok']);
    }

    public function test_note_berikon_info(): void
    {
        $this->blade('<x-note tebal>Stok minyak goreng berubah dari 36 botol menjadi 35 botol.</x-note>')
            ->assertSee('s-info s-info--tebal', false)
            ->assertSee('ph-duotone ph-info', false)
            ->assertSee('Stok minyak goreng berubah dari 36 botol menjadi 35 botol.');
    }
}
