{{--
    Combobox: kolom ketik + daftar pilihan yang tersaring. Bila "tambah" diisi, nilai yang belum ada di daftar
    bisa ditambahkan ("Tambah satuan "sisir""). Perilaku di resources/js/komponen.js, spesifikasi di komponen.md.
    Contoh:
        <x-combobox label="Dibeli per" name="satuan_beli" :opsi="$satuanBeli" value="dus" tambah="satuan"
            judul-grup="Satuan yang sering dipakai" keterangan="Satuan saat barang datang dari pemasok." />
        <x-combobox label="Pemasok" name="pemasok" :opsi="$pemasok" tambah="pemasok" />
        <x-combobox label="Barang" name="barang_id" :opsi="[1 => 'Beras', 2 => 'Minyak goreng']" placeholder="Cari barang" />

    opsi: daftar teks (['dus', 'karton']) atau peta nilai => teks ([3 => 'Beras']).
    Yang dikirim ke server adalah nilai di input tersembunyi bernama "name". Nilai baru hasil "Tambah" dikirim
    sebagai teksnya (sudah dirapikan), jadi server mencocokkan atau membuat baris berdasarkan nama per toko.
    tambah: satuan, kategori, pemasok (atau jenis lain). Kosong = tidak bisa menambah.
    format: kecil (bawaan satuan), judul (huruf kapital di awal kata, bawaan kategori dan pemasok), atau kalimat
        (hanya huruf pertama kapital, kategori Catatan toko).
    kosong-tanpa-opsi: teks di daftar saat belum ada pilihan sama sekali (mis. "Pilih barang dulu.").
    Saat nilai baru ditambahkan, elemen memancarkan event "s-combobox:tambah" dengan detail { nama, jenis }.
    Daftar bisa diganti skrip lain lewat event "s-combobox:opsi" (lihat resources/js/komponen.js).
--}}
@props([
    'label',
    'name',
    'id' => null,
    'opsi' => [],
    'value' => null,
    'tambah' => null,
    'judulGrup' => null,
    'keterangan' => null,
    'keteranganTambah' => null,
    'format' => null,
    'placeholder' => 'Pilih atau ketik',
    'kosongTanpaOpsi' => null,
    'galat' => null,
])

@php
    $kunci = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id ??= 'combo-'.str_replace('.', '-', $kunci);
    $nilai = old($kunci, $value);
    $galat ??= isset($errors) ? ($errors->first($kunci) ?: null) : null;

    // Normalkan opsi jadi [[nilai, teks], ...].
    $daftar = [];
    foreach ($opsi as $k => $teks) {
        $daftar[] = [array_is_list($opsi) ? (string) $teks : (string) $k, (string) $teks];
    }
    // Nilai yang belum ada di daftar (mis. baru ditambah lalu form gagal divalidasi) tetap ditampilkan.
    if (filled($nilai) && ! collect($daftar)->contains(fn ($o) => $o[0] === (string) $nilai)) {
        $daftar[] = [(string) $nilai, (string) $nilai];
    }
    $teksTerpilih = collect($daftar)->first(fn ($o) => $o[0] === (string) $nilai)[1] ?? '';

    $format ??= $tambah === 'satuan' ? 'kecil' : 'judul';
    $keteranganTambah ??= match ($tambah) {
        'satuan' => 'Satuan baru tersimpan di daftar toko Anda.',
        'kategori' => 'Kategori baru tersimpan dan bisa dipakai untuk barang lain.',
        'pemasok' => 'Pemasok baru ditambahkan. Nomor WhatsApp-nya bisa dilengkapi di halaman Pemasok.',
        null => null,
        default => 'Pilihan baru tersimpan di daftar toko Anda.',
    };

    $idKet = $id.'-ket';
    $idGalat = $id.'-galat';
    $terangkan = trim(($keterangan || $tambah ? $idKet : '').' '.($galat ? $idGalat : '')) ?: null;
@endphp

<div {{ $attributes->only('class')->class('s-field s-combo') }}
    data-s-combobox
    data-format="{{ $format }}"
    @if ($tambah)
        data-tambah="{{ $tambah }}"
        data-label-tambah="Tambah {{ $tambah }}"
        data-ket-tambah="{{ $keteranganTambah }}"
    @endif
    data-ket-awal="{{ $keterangan }}"
    @if ($kosongTanpaOpsi) data-kosong-tanpa-opsi="{{ $kosongTanpaOpsi }}" @endif>
    <label id="{{ $id }}-label" for="{{ $id }}" class="s-field__label">{{ $label }}</label>

    <div class="s-combo__kolom">
        <input {{ $attributes->except('class')->merge([
            'id' => $id,
            'type' => 'text',
            'value' => $teksTerpilih,
            'placeholder' => $placeholder,
            'autocomplete' => 'off',
            'spellcheck' => 'false',
            'aria-describedby' => $terangkan,
            'aria-invalid' => $galat ? 'true' : null,
        ])->class('s-isian s-combo__isian') }}
            role="combobox"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="{{ $id }}-daftar"
            data-s-combobox-isian>
        <button type="button" class="s-combo__panah" tabindex="-1" aria-label="Tampilkan pilihan {{ Str::lower($label) }}"
            aria-controls="{{ $id }}-daftar" aria-expanded="false" data-s-combobox-panah>
            <i class="ph-bold ph-caret-down" aria-hidden="true"></i>
        </button>
        <input type="hidden" name="{{ $name }}" value="{{ $nilai }}" data-s-combobox-nilai>

        <div class="s-combo__daftar" hidden data-s-combobox-wadah>
            @if ($judulGrup)
                <p class="s-combo__grup" data-s-combobox-grup>{{ $judulGrup }}</p>
            @endif
            <p class="s-combo__kosong" hidden data-s-combobox-kosong>{{ $tambah ? 'Belum ada di daftar.' : 'Tidak ada yang cocok.' }}</p>
            <ul id="{{ $id }}-daftar" class="s-combo__opsi-daftar" role="listbox" aria-labelledby="{{ $id }}-label" data-s-combobox-daftar>
                @foreach ($daftar as $i => [$nilaiOpsi, $teks])
                    <li id="{{ $id }}-opsi-{{ $i }}" class="s-combo__opsi" role="option" aria-selected="false"
                        data-nilai="{{ $nilaiOpsi }}" @if ($nilaiOpsi === (string) $nilai) data-terpilih @endif>
                        <span class="s-combo__opsi-teks">{{ $teks }}</span>
                        <i class="ph-bold ph-check s-combo__centang" aria-hidden="true"></i>
                    </li>
                @endforeach
                @if ($tambah)
                    <li id="{{ $id }}-tambah" class="s-combo__opsi s-combo__opsi--tambah" role="option" aria-selected="false" hidden data-s-combobox-tambah>
                        <span class="s-combo__plus" aria-hidden="true"><i class="ph-bold ph-plus"></i></span>
                        <span class="s-combo__opsi-teks" data-s-combobox-tambah-teks></span>
                    </li>
                @endif
            </ul>
        </div>
    </div>

    @if ($keterangan || $tambah)
        <p id="{{ $idKet }}" class="s-field__ket" @if (! $keterangan) hidden @endif data-s-combobox-ket>{{ $keterangan }}</p>
    @endif
    @if ($galat)
        <p id="{{ $idGalat }}" class="s-field__galat"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $galat }}</span></p>
    @endif
    <p class="visually-hidden" aria-live="polite" data-s-combobox-status></p>
</div>
