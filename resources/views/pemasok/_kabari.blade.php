{{--
    Sakelar "Kabari otomatis saat stok menipis" satu pemasok (layar/pemasok.md). Bawaan mati, hanya pemilik.
    Keterangan menjelaskan bahwa pemberitahuan hanya sampai bila akun masuk pemasok aktif.
    $p = baris dari PemasokController::index.
--}}
<span class="s-pemasok__kabari">
    <x-sakelar :action="route('pemasok.kabari', $p['pemasok'])" name="kabari" :aktif="$p['kabari']"
        label="Kabari {{ $p['nama'] }} otomatis saat stok menipis" />
    <span class="s-pemasok__kabari-teks">
        @if (! $p['kabari'])
            Mati
        @elseif ($p['akun'] === 'aktif')
            Nyala
        @else
            Nyala, perlu akun aktif
        @endif
    </span>
</span>
