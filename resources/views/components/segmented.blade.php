{{--
    Tab segmen: wadah abu, pilihan aktif putih. Satu pilihan aktif dalam satu waktu.
    Bawaan berupa grup radio (ikut terkirim di form, panah kiri/kanan berpindah pilihan).
    Bila "tautan" diisi, tiap pilihan menjadi tautan dan yang aktif bertanda aria-current.
    Contoh:
        <x-segmented label="Saring barang" name="saring" :pilihan="['semua' => 'Semua 5', 'pesan' => 'Perlu dipesan 3']" nilai="semua" />
        <x-segmented label="Jenis penyesuaian" name="jenis" tumpuk-hp
            :pilihan="['retur' => 'Retur ke pemasok', 'rusak' => 'Rusak atau kedaluwarsa', 'hitung' => 'Hitung ulang']" nilai="retur" />
        <x-segmented label="Masuk atau daftar" :pilihan="['masuk' => 'Masuk', 'daftar' => 'Daftar toko baru']"
            :tautan="['masuk' => route('masuk'), 'daftar' => '#']" nilai="masuk" />
    tumpuk-hp: di HP pilihan tersusun vertikal selebar kolom (untuk tiga tab panjang).
--}}
@props([
    'label',
    'name' => null,
    'pilihan' => [],
    'nilai' => null,
    'tautan' => null,
    'tumpukHp' => false,
])

@php
    $nilai = $name ? old($name, $nilai) : $nilai;
    $kelas = ['s-segmen', 's-segmen--tumpuk' => $tumpukHp];
@endphp

@if ($tautan)
    <nav aria-label="{{ $label }}" {{ $attributes->class($kelas) }}>
        @foreach ($pilihan as $kunci => $teks)
            <a href="{{ $tautan[$kunci] ?? '#' }}" class="s-segmen__item" @if ((string) $kunci === (string) $nilai) aria-current="page" @endif>
                <span class="s-segmen__teks">{{ $teks }}</span>
            </a>
        @endforeach
    </nav>
@else
    <div role="radiogroup" aria-label="{{ $label }}" {{ $attributes->class($kelas) }}>
        @foreach ($pilihan as $kunci => $teks)
            <label class="s-segmen__item">
                <input type="radio" class="s-segmen__input" name="{{ $name }}" value="{{ $kunci }}" @checked((string) $kunci === (string) $nilai)>
                <span class="s-segmen__teks">{{ $teks }}</span>
            </label>
        @endforeach
    </div>
@endif
