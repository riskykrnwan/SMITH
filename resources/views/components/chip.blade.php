{{--
    Chip kategori: tombol bertepi, aktif hijau. Letakkan beberapa chip di dalam pembungkus
    <div class="s-chip-baris" role="group" aria-label="..." data-s-chip-tunggal>. Di HP baris itu digulir mendatar.
    data-s-chip-tunggal: hanya satu chip aktif; klik memindahkan aria-pressed dan memancarkan event
    "s-chip:pilih" dengan detail { nilai } dari atribut value chip.
    Contoh:
        <div class="s-chip-baris" role="group" aria-label="Kategori" data-s-chip-tunggal>
            <x-chip value="semua" aktif>Semua</x-chip>
            <x-chip value="sembako">Sembako</x-chip>
        </div>
        <x-chip href="{{ route('jual', ['kategori' => 'sembako']) }}">Sembako</x-chip>
--}}
@props(['aktif' => false, 'href' => null])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class('s-chip') }} @if ($aktif) aria-current="page" @endif>{{ $slot }}</a>
@else
    <button type="button" {{ $attributes->class('s-chip') }} aria-pressed="{{ $aktif ? 'true' : 'false' }}">{{ $slot }}</button>
@endif
