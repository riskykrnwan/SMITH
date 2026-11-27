{{--
    Isian berlabel: input, select, atau textarea, dengan keterangan dan pesan galat di bawahnya.
    Nilai lama (old) dan galat validasi diambil otomatis dari nama kolom.
    Contoh:
        <x-field label="Nama barang" name="nama" value="Air mineral 600 ml" required />
        <x-field label="Kode barcode" name="barcode" opsional placeholder="Ketik atau scan" />
        <x-field label="Isi satu dus" name="isi" angka inputmode="numeric" value="24" />
        <x-field label="Keterangan" name="keterangan" tipe="textarea" placeholder="Contoh: botol bocor" />
        <x-field label="Rentang" name="rentang" tipe="select" :pilihan="['7' => '7 hari', '30' => '30 hari']" value="7" />
        <x-field label="Pesan ulang kalau sisa" name="batas_pesan" value="3" akhiran="dus" />
    akhiran: satuan di sisi kanan kolom (teks biasa, ikut dibaca lewat aria-describedby).
    Atribut lain (required, autocomplete, inputmode, maxlength, disabled) diteruskan ke kolom.
    Atribut class diteruskan ke pembungkus.
--}}
@props([
    'label',
    'name',
    'id' => null,
    'tipe' => 'text',
    'value' => null,
    'keterangan' => null,
    'galat' => null,
    'opsional' => false,
    'angka' => false,
    'pilihan' => [],
    'akhiran' => null,
])

@php
    $kunci = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id ??= 'isian-'.str_replace('.', '-', $kunci);
    $nilai = old($kunci, $value);
    $galat ??= isset($errors) ? ($errors->first($kunci) ?: null) : null;
    $idKet = $keterangan ? $id.'-ket' : null;
    $idGalat = $galat ? $id.'-galat' : null;
    $idAkhiran = $akhiran !== null ? $id.'-akhiran' : null;
    $terangkan = trim($idAkhiran.' '.$idKet.' '.$idGalat) ?: null;

    $kolom = $attributes->except('class')->merge([
        'id' => $id,
        'name' => $name,
        'aria-describedby' => $terangkan,
        'aria-invalid' => $galat ? 'true' : null,
    ]);
    $kelas = ['s-isian', 's-isian--angka' => $angka, 's-isian--berakhiran' => $akhiran !== null];
@endphp

<div {{ $attributes->only('class')->class('s-field') }}>
    <label for="{{ $id }}" class="s-field__label">
        {{ $label }}@if ($opsional) <span class="s-field__opsional">(opsional)</span>@endif
    </label>

    <div class="s-field__kolom">
        @if ($tipe === 'textarea')
            <textarea {{ $kolom->merge(['rows' => 3])->class([...$kelas, 's-isian--teks-panjang']) }}>{{ $nilai }}</textarea>
        @elseif ($tipe === 'select')
            <select {{ $kolom->class([...$kelas, 's-isian--pilih']) }}>
                {{ $slot }}
                @foreach ($pilihan as $kunciPilihan => $teks)
                    <option value="{{ $kunciPilihan }}" @selected((string) $kunciPilihan === (string) $nilai)>{{ $teks }}</option>
                @endforeach
            </select>
            <i class="ph-bold ph-caret-down s-isian-panah" aria-hidden="true"></i>
        @else
            <input {{ $kolom->merge(['type' => $tipe, 'value' => $nilai])->class($kelas) }}>
            @if ($akhiran !== null)
                <span id="{{ $idAkhiran }}" class="s-field__akhiran" data-s-field-akhiran>{{ $akhiran }}</span>
            @endif
        @endif
    </div>

    @if ($keterangan)
        <p id="{{ $idKet }}" class="s-field__ket">{{ $keterangan }}</p>
    @endif
    @if ($galat)
        <p id="{{ $idGalat }}" class="s-field__galat"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $galat }}</span></p>
    @endif
</div>
