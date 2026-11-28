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
    angka: angka di belakang teks per pilihan, mis. ['baru' => 2] untuk "Baru 2" di Pesanan online.
    ikon: ikon duotone di depan teks per pilihan, mis. ['ambil' => 'storefront', 'antar' => 'truck'].
    putih: wadah putih dan pilihan aktif daun (Pesanan online, di atas latar halaman).
    penuh: pilihan membagi lebar wadah sama rata (Cara terima di halaman toko publik).
    form: id form pemilik radio, bila segmented berada di luar form itu (mis. dialog Bayar di Catat jual).
--}}
@props([
    'label',
    'name' => null,
    'pilihan' => [],
    'nilai' => null,
    'tautan' => null,
    'tumpukHp' => false,
    'angka' => [],
    'ikon' => [],
    'putih' => false,
    'penuh' => false,
    'form' => null,
])

@php
    $nilai = $name ? old($name, $nilai) : $nilai;
    $kelas = ['s-segmen', 's-segmen--tumpuk' => $tumpukHp, 's-segmen--putih' => $putih, 's-segmen--penuh' => $penuh];
@endphp

@if ($tautan)
    <nav aria-label="{{ $label }}" {{ $attributes->class($kelas) }}>
        @foreach ($pilihan as $kunci => $teks)
            <a href="{{ $tautan[$kunci] ?? '#' }}" class="s-segmen__item" @if ((string) $kunci === (string) $nilai) aria-current="page" @endif>
                <span class="s-segmen__teks">@if (isset($ikon[$kunci]))<i class="ph-duotone ph-{{ $ikon[$kunci] }}" aria-hidden="true"></i>@endif{{ $teks }}@if (! empty($angka[$kunci]))<em class="s-segmen__angka">{{ $angka[$kunci] }}</em>@endif</span>
            </a>
        @endforeach
    </nav>
@else
    <div role="radiogroup" aria-label="{{ $label }}" {{ $attributes->class($kelas) }}>
        @foreach ($pilihan as $kunci => $teks)
            <label class="s-segmen__item">
                <input type="radio" class="s-segmen__input" name="{{ $name }}" value="{{ $kunci }}" @checked((string) $kunci === (string) $nilai) @if ($form) form="{{ $form }}" @endif>
                <span class="s-segmen__teks">@if (isset($ikon[$kunci]))<i class="ph-duotone ph-{{ $ikon[$kunci] }}" aria-hidden="true"></i>@endif{{ $teks }}@if (! empty($angka[$kunci]))<em class="s-segmen__angka">{{ $angka[$kunci] }}</em>@endif</span>
            </label>
        @endforeach
    </div>
@endif
