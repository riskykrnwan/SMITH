{{-- Ubin barang, nama, dan keterangan sisa ("Sisa 1, batas 2 karung" atau "Habis, batas 3 dus"). --}}
<span class="s-ubin-barang s-pesan__ubin">
    @if ($b['gambar'])
        <img src="{{ $b['gambar'] }}" alt="{{ $b['nama'] }}" width="28" height="28" loading="lazy" decoding="async">
    @else
        <i class="ph-duotone ph-package" aria-hidden="true"></i>
    @endif
</span>
<span class="s-pesan__barang">
    <b>{{ $b['nama'] }}</b>
    <span @class(['s-pesan__ket', 's-pesan__ket--habis' => $b['habis']])>{{ $b['keterangan'] }}</span>
</span>
