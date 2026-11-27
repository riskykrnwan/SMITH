{{--
    Penghitung jumlah: tombol kurang dan tambah bulat di dalam pil abu, angka di tengah.
    Contoh:
        <x-stepper nama="beras" :nilai="2" name="item[0][jumlah]" />
        <x-stepper nama="beras" :nilai="3" satuan="karung" :min="1" />
    nama: nama barang untuk aria-label ("Kurangi beras", "Tambah beras").
    Setiap perubahan memperbarui input tersembunyi (bila name diisi) dan memancarkan event "s-stepper:ubah"
    dengan detail { nilai }. Tombol kurang nonaktif di batas min, tombol tambah nonaktif di batas max.
--}}
@props([
    'nama',
    'nilai' => 1,
    'min' => 0,
    'max' => null,
    'langkah' => 1,
    'satuan' => null,
    'name' => null,
])

@php
    $kurangMati = $nilai <= $min;
    $tambahMati = $max !== null && $nilai >= $max;
@endphp

<div {{ $attributes->class(['s-stepper', 's-stepper--satuan' => $satuan]) }} role="group" aria-label="Jumlah {{ $nama }}"
    data-s-stepper data-nilai="{{ $nilai }}" data-min="{{ $min }}" @if ($max !== null) data-max="{{ $max }}" @endif data-langkah="{{ $langkah }}">
    <button type="button" class="s-stepper__tombol" aria-label="Kurangi {{ $nama }}" data-s-stepper-ubah="-1"
        aria-disabled="{{ $kurangMati ? 'true' : 'false' }}">
        <i class="ph-bold ph-minus" aria-hidden="true"></i>
    </button>
    <span class="s-stepper__angka" aria-live="polite" aria-atomic="true"><span data-s-stepper-angka>{{ $nilai }}</span>@if ($satuan) {{ $satuan }}@endif</span>
    <button type="button" class="s-stepper__tombol" aria-label="Tambah {{ $nama }}" data-s-stepper-ubah="1"
        aria-disabled="{{ $tambahMati ? 'true' : 'false' }}">
        <i class="ph-bold ph-plus" aria-hidden="true"></i>
    </button>
    @if ($name)
        <input type="hidden" name="{{ $name }}" value="{{ $nilai }}" data-s-stepper-nilai>
    @endif
</div>
