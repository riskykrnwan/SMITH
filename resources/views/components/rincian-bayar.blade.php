{{--
    Rincian penjualan per metode bayar (tahap 6): Tunai, QRIS, Transfer, dan "Belum tercatat" bila ada.
    Data dari BerandaService::penjualanPerMetode() (dipakai Beranda dan Rekap, satu rumus: penjualanPerMetodeAntara).
    Laptop dan tablet: kotak sebaris; HP: dua kolom.
    Contoh:
        <x-rincian-bayar :rincian="$perMetode" judul="Pembayaran hari ini" />
--}}
@props(['rincian', 'judul' => 'Pembayaran'])

<x-card :judul="$judul" ikon="wallet" {{ $attributes->class('s-rincian-bayar') }}>
    <dl class="s-rincian-bayar__daftar">
        @foreach ($rincian as $r)
            <div @class(['s-rincian-bayar__kotak', 's-rincian-bayar__kotak--belum' => $r['kunci'] === 'belum'])>
                <dt>{{ $r['label'] }}</dt>
                <dd>
                    <strong>{{ \App\Support\Rupiah::tampil($r['total']) }}</strong>
                    <span>{{ $r['transaksi'] }} transaksi</span>
                </dd>
            </div>
        @endforeach
    </dl>
</x-card>
