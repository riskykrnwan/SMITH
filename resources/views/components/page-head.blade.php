{{--
    Kepala halaman: tombol kembali (layar anak), h1, subjudul, dan aksi di kanan (laptop dan tablet).
    Contoh:
        <x-page-head judul="Riwayat minyak goreng" subjudul="..." :kembali="['url' => route('stok.index'), 'label' => 'Sisa stok']">
            <x-slot:aksi><x-button varian="dark" ikon="download-simple">Unduh rekap</x-button></x-slot:aksi>
        </x-page-head>
--}}
@props(['judul', 'subjudul' => null, 'kembali' => null, 'aksi' => null])

<div {{ $attributes->class('s-kepala-halaman') }}>
    <div class="s-kepala-halaman__teks">
        @if ($kembali)
            <a href="{{ $kembali['url'] }}" class="s-kembali">
                <i class="ph-bold ph-caret-left" aria-hidden="true"></i>{{ $kembali['label'] }}
            </a>
        @endif
        <h1 class="s-kepala-halaman__judul">{{ $judul }}</h1>
        @if ($subjudul)
            <p class="s-kepala-halaman__sub">{{ $subjudul }}</p>
        @endif
    </div>
    @if ($aksi && $aksi->isNotEmpty())
        <div class="s-kepala-halaman__aksi">{{ $aksi }}</div>
    @endif
</div>
