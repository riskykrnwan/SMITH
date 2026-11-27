{{--
    Kartu: latar putih, radius 20px, padding 20px (besar 24px), tanpa tepi dan bayangan.
    Bila "judul" diisi, kartu menjadi <section> berkepala: ubin ikon 42px + h2 17px/700 + aksi di kanan (slot "aksi").
    Contoh:
        <x-card>...</x-card>
        <x-card judul="Stok menipis" ikon="package">
            <x-slot:aksi><x-button varian="text" :href="route('stok.index')">Lihat semua</x-button></x-slot:aksi>
            ...
        </x-card>
--}}
@props(['besar' => false, 'judul' => null, 'ikon' => null, 'idJudul' => null, 'aksi' => null])

@if ($judul)
    @php $idJudul ??= 'judul-'.Str::slug($judul); @endphp
    <section {{ $attributes->class(['s-kartu', 's-kartu--besar' => $besar]) }} aria-labelledby="{{ $idJudul }}">
        <div class="s-kartu__kepala">
            @if ($ikon)
                <span class="s-ubin"><i class="ph-duotone ph-{{ $ikon }}" aria-hidden="true"></i></span>
            @endif
            <h2 id="{{ $idJudul }}" class="s-kartu__judul">{{ $judul }}</h2>
            @if ($aksi && $aksi->isNotEmpty())
                <div class="s-kartu__aksi">{{ $aksi }}</div>
            @endif
        </div>
        {{ $slot }}
    </section>
@else
    <div {{ $attributes->class(['s-kartu', 's-kartu--besar' => $besar]) }}>
        {{ $slot }}
    </div>
@endif
