{{--
    Satu baris barang di nota. $i = indeks baris (atau "__i__" di templat "Tambah baris").
    $b = ['barang_id', 'jumlah', 'satuan', 'harga'] (nilai lama setelah gagal validasi).
    Pilihan Satuan hanya satuan beli dan satuan jual barang di baris itu (tanpa "Tambah satuan");
    masuk.js menggantinya saat barang berganti. Server tetap memvalidasi (SimpanBarangMasukRequest).
    Kalimat "Stok bertambah ...", label "Harga per ...", dan subtotal diisi resources/js/masuk.js.
--}}
@php
    $nomor = is_int($i) ? $i + 1 : '';
    $barangBaris = $dataBarang[$b['barang_id']] ?? null;
    $opsiSatuan = $barangBaris
        ? collect([$barangBaris['beli'], $barangBaris['jual']])->unique('id')->pluck('nama', 'id')->all()
        : [];
@endphp

<div class="s-masuk__baris" data-s-masuk-baris>
    <div class="s-masuk__kolom">
        <x-combobox label="Barang" name="item[{{ $i }}][barang_id]" :opsi="$opsiBarang" :value="$b['barang_id']"
            placeholder="Cari barang" class="s-masuk__barang" data-s-masuk-barang />
        <x-field label="Jumlah" name="item[{{ $i }}][jumlah]" :value="$b['jumlah']" angka inputmode="decimal"
            autocomplete="off" class="s-masuk__jumlah" data-s-masuk-jumlah />
        <x-combobox label="Satuan" name="item[{{ $i }}][satuan]" :opsi="$opsiSatuan" :value="$b['satuan']" placeholder="Pilih"
            kosong-tanpa-opsi="Pilih barang dulu." class="s-masuk__satuan" data-s-masuk-satuan />
        <x-field label="Harga per satuan" name="item[{{ $i }}][harga]" :value="$b['harga']" angka inputmode="numeric"
            autocomplete="off" placeholder="Rp0" class="s-masuk__harga" data-s-masuk-harga />
    </div>

    <div class="s-masuk__kaki">
        <p class="s-masuk__tambah" data-s-masuk-stok>
            <i class="ph-bold ph-plus" aria-hidden="true"></i><span data-s-masuk-stok-teks>Pilih barang untuk melihat tambahan stok.</span>
        </p>
        <p class="s-masuk__subtotal">Subtotal <span data-s-masuk-subtotal>Rp0</span></p>
        <button type="button" class="s-masuk__hapus" aria-label="Hapus baris {{ $nomor }}" data-s-masuk-hapus>
            <i class="ph-duotone ph-trash" aria-hidden="true"></i>
        </button>
    </div>
</div>
