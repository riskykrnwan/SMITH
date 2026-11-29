{{--
    Satu baris daftar HP pengganti tabel: ubin barang, nama + detail kecil di kiri, nilai tebal + badge (slot) di kanan.
    Bila href diisi, seluruh baris menjadi tautan (mis. ke Riwayat barang).
    Contoh:
        <x-tabel.baris-hp gambar="/aset/barang-minyak.svg" nama="Minyak goreng" detail="36 botol, batas 5 karton"
            nilai="3 karton" href="{{ route('stok.riwayat', $barang) }}">
            <x-badge varian="warn">Menipis</x-badge>
        </x-tabel.baris-hp>
--}}
@props(['gambar' => null, 'nama', 'detail' => null, 'nilai' => null, 'href' => null])

<li {{ $attributes->class('s-baris-hp') }}>
    @if ($href)<a href="{{ $href }}" class="s-baris-hp__isi">@else<div class="s-baris-hp__isi">@endif
        <span class="s-barang">
            @if ($gambar)
                <span class="s-ubin-barang"><img src="{{ $gambar }}" alt="{{ $nama }}" width="28" height="28" loading="lazy" decoding="async"></span>
            @endif
            <span class="s-barang__teks">
                <span class="s-barang__nama">{{ $nama }}</span>
                @if ($detail)<span class="s-barang__detail">{{ $detail }}</span>@endif
            </span>
        </span>
        @if ($nilai || $slot->isNotEmpty())
            <span class="s-baris-hp__kanan">
                @if ($nilai)<span class="s-baris-hp__nilai">{{ $nilai }}</span>@endif
                {{ $slot }}
            </span>
        @endif
    @if ($href)</a>@else</div>@endif
</li>
