{{--
    Kartu statistik: ubin ikon + label, angka besar, lalu badge kecil + catatan.
    Bungkus beberapa x-stat dengan <div class="s-stat-grup">: di laptop dan tablet tiap statistik jadi kartu
    sendiri, di HP semuanya digabung dalam satu kartu dengan baris dipisah garis.
    Contoh:
        <div class="s-stat-grup">
            <x-stat ikon="money" label="Penjualan hari ini" nilai="Rp2.350.000" badge="+6%" varian-badge="ok" catatan="dari kemarin" />
            <x-stat ikon="tray-arrow-down" label="Barang masuk" nilai="Rp1.150.000" badge="2 nota" catatan="dari 2 pemasok" :catatan-di-hp="false" />
        </div>
    catatan-di-hp=false menyembunyikan catatan di HP sehingga yang tampil hanya isi badge ("2 nota").
--}}
@props([
    'ikon',
    'label',
    'nilai',
    'badge' => null,
    'varianBadge' => 'netral',
    'catatan' => null,
    'catatanDiHp' => true,
])

<section {{ $attributes->class('s-stat') }}>
    <span class="s-ubin s-stat__ubin"><i class="ph-duotone ph-{{ $ikon }}" aria-hidden="true"></i></span>
    <h2 class="s-stat__label">{{ $label }}</h2>
    <p class="s-stat__nilai">{{ $nilai }}</p>
    @if ($badge || $catatan)
        <p class="s-stat__catatan">
            @if ($badge)
                <x-badge :varian="$varianBadge" :titik="false" class="s-stat__badge">{{ $badge }}</x-badge>
            @endif
            @if ($catatan)
                <span @class(['s-stat__teks', 's-stat__teks--lebar' => ! $catatanDiHp])>{{ $catatan }}</span>
            @endif
        </p>
    @endif
</section>
