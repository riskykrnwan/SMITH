{{--
    Kartu kondisi stok di Sisa stok: jumlah barang, kapsul "perlu dipesan" dengan ikon bertumpuk,
    bilah tiga segmen (lebar sebanding jumlah per status), dan legenda.
    Contoh:
        <x-stock-condition :aman="2" :menipis="2" :habis="1"
            :perlu-dipesan="[['nama' => 'Air mineral', 'gambar' => '/aset/barang-air.svg'], ...]"
            :href-pesan="route('stok.index', ['saring' => 'pesan'])" />
    perlu-dipesan: barang yang sisanya di bawah batas pesan, urut paling mendesak. Tiga pertama tampil
    sebagai ikon; nama lebih dari tiga diringkas "dan N lainnya". Kapsul tidak tampil bila daftarnya kosong.
    href-pesan: tujuan kapsul (menyaring daftar ke "Perlu dipesan").
--}}
@props(['aman' => 0, 'menipis' => 0, 'habis' => 0, 'perluDipesan' => [], 'hrefPesan' => null])

@php
    $total = $aman + $menipis + $habis;
    $perlu = collect($perluDipesan)->values();
    $nama = $perlu->take(3)->pluck('nama')->map(fn ($n, $i) => $i === 0 ? $n : Str::lower($n));
    $teksNama = $nama->implode(', ').($perlu->count() > 3 ? ', dan '.($perlu->count() - 3).' lainnya' : '');
    $segmen = [
        ['aman', 'Aman', $aman],
        ['menipis', 'Menipis', $menipis],
        ['habis', 'Habis', $habis],
    ];
@endphp

<section {{ $attributes->class('s-kartu s-kondisi') }} aria-labelledby="judul-kondisi">
    <div class="s-kondisi__atas">
        <div class="s-kondisi__jumlah">
            <h2 id="judul-kondisi" class="s-kondisi__judul">Kondisi stok hari ini</h2>
            <p class="s-kondisi__angka">{{ $total }} barang</p>
        </div>

        @if ($perlu->isNotEmpty())
            <a href="{{ $hrefPesan ?? '#' }}" class="s-kondisi__kapsul" data-s-stok-saring="pesan">
                <span class="s-kondisi__ikon" aria-hidden="true">
                    @foreach ($perlu->take(3) as $b)
                        <span class="s-kondisi__bulat">
                            @if ($b['gambar'])
                                <img src="{{ $b['gambar'] }}" alt="{{ $b['nama'] }}" width="24" height="24" loading="lazy" decoding="async">
                            @else
                                <i class="ph-duotone ph-package"></i>
                            @endif
                        </span>
                    @endforeach
                </span>
                <span class="s-kondisi__kapsul-teks">
                    <strong>{{ $perlu->count() }} perlu dipesan</strong>
                    <span>{{ $teksNama }}</span>
                </span>
            </a>
        @endif
    </div>

    @if ($total > 0)
        <div class="s-kondisi__bilah" role="img" aria-label="Dari {{ $total }} barang: {{ $aman }} aman, {{ $menipis }} menipis, {{ $habis }} habis">
            @foreach ($segmen as [$kunci, $label, $n])
                @if ($n > 0)
                    <span class="s-kondisi__segmen s-kondisi__segmen--{{ $kunci }}" style="flex: {{ $n }} 1 0"></span>
                @endif
            @endforeach
        </div>
    @endif

    <ul class="s-kondisi__legenda">
        @foreach ($segmen as [$kunci, $label, $n])
            <li>
                <span class="s-kondisi__kotak s-kondisi__segmen--{{ $kunci }}" aria-hidden="true"></span>
                <strong>{{ $label }}</strong>
                <span>{{ $n }} barang</span>
            </li>
        @endforeach
    </ul>
</section>
