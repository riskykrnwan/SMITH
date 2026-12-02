{{--
    Grafik batang (komponen.md): batang SVG radius atas 4px, warna daun, batang terakhir (hari ini) hijau.
    Sumbu y bergaris putus-putus dengan langkah rapi (App\Support\SkalaGrafik). Tooltip putih menempel di batang
    yang disorot, diketuk, atau difokus; bawaannya batang terakhir. Perilaku di resources/js/grafik.js.
    Pembaca layar mendapat tabel data yang tersembunyi secara visual.

    data: [['label' => 'Sel', 'judul' => 'Selasa, 1 Des', 'nilai' => 1900000, 'teks' => 'Rp1.900.000'], ...]
    judul: keterangan tabel untuk pembaca layar. kolom: judul dua kolom tabel.
    aktif: urutan batang yang disorot dan berwarna hijau (bawaan: batang terakhir, yaitu hari ini di Beranda).
    label kosong ('') tidak ditulis di bawah batang, untuk grafik berbatang banyak (Rekap: 24 jam, 31 tanggal).
    Lebih dari 12 batang: jarak antarbatang dirapatkan supaya muat di HP.
    Contoh:
        <x-bar-chart :data="$grafik" judul="Penjualan 7 hari terakhir" :kolom="['Hari', 'Penjualan']" />
--}}
@props(['data' => [], 'judul', 'kolom' => ['Hari', 'Nilai'], 'aktif' => null])

@php
    $data = array_values($data);
    $skala = \App\Support\SkalaGrafik::untuk((int) collect($data)->max('nilai'));
    $n = count($data);
    $persen = fn (int $nilai) => $skala['maks'] > 0 ? round($nilai / $skala['maks'] * 100, 2) : 0;
    // Tooltip dua batang pertama rata kiri, dua terakhir rata kanan, sisanya di tengah (beranda.md).
    $posisi = fn (int $i) => $i < 2 ? 'kiri' : ($i >= $n - 2 ? 'kanan' : 'tengah');
    $aktif = $aktif !== null && $aktif >= 0 && $aktif < $n ? (int) $aktif : $n - 1;
@endphp

<div {{ $attributes->class(['s-grafik', 's-grafik--rapat' => $n > 12]) }} data-s-grafik data-aktif="{{ $aktif }}">
    <div class="s-grafik__area">
        <div class="s-grafik__sumbu" aria-hidden="true">
            @foreach ($skala['garis'] as $g)
                <span class="s-grafik__sumbu-label" style="bottom: {{ $persen($g['nilai']) }}%">{{ $g['label'] }}</span>
            @endforeach
        </div>
        <svg class="s-grafik__garis" width="100%" height="100%" aria-hidden="true" focusable="false">
            @foreach ($skala['garis'] as $g)
                <line x1="0" x2="100%" y1="{{ 100 - $persen($g['nilai']) }}%" y2="{{ 100 - $persen($g['nilai']) }}%" />
            @endforeach
        </svg>

        <div class="s-grafik__batang-daftar" style="--s-n: {{ max($n, 1) }}">
            @foreach ($data as $i => $d)
                <button type="button" @class(['s-grafik__kolom', 's-grafik__kolom--utama' => $i === $aktif])
                    style="--s-tinggi: {{ $persen($d['nilai']) }}%" aria-label="{{ $d['judul'] }}: {{ $d['teks'] }}"
                    data-s-grafik-kolom="{{ $i }}" data-judul="{{ $d['judul'] }}" data-teks="{{ $d['teks'] }}" data-posisi="{{ $posisi($i) }}">
                    @if ($d['nilai'] > 0)
                        <svg class="s-grafik__batang" width="100%" height="100%" aria-hidden="true" focusable="false">
                            <rect width="100%" height="100%" rx="4" />
                            <rect y="50%" width="100%" height="50%" />
                        </svg>
                    @endif
                </button>
            @endforeach

            @if ($n > 0)
                <div class="s-grafik__tooltip" data-s-grafik-tooltip data-posisi="{{ $posisi($aktif) }}"
                    style="--s-kolom: {{ $aktif }}; --s-tinggi: {{ $persen($data[$aktif]['nilai']) }}%" aria-hidden="true">
                    <span class="s-grafik__tooltip-judul" data-s-grafik-tooltip-judul>{{ $data[$aktif]['judul'] }}</span>
                    <strong data-s-grafik-tooltip-teks>{{ $data[$aktif]['teks'] }}</strong>
                </div>
            @endif
        </div>
    </div>

    <div class="s-grafik__label" aria-hidden="true">
        @foreach ($data as $i => $d)
            <span @class(['s-grafik__label-utama' => $i === $aktif])>{{ $d['label'] }}</span>
        @endforeach
    </div>

    <table class="visually-hidden">
        <caption>{{ $judul }}</caption>
        <thead>
            <tr><th scope="col">{{ $kolom[0] }}</th><th scope="col">{{ $kolom[1] }}</th></tr>
        </thead>
        <tbody>
            @foreach ($data as $d)
                <tr><th scope="row">{{ $d['judul'] }}</th><td>{{ $d['teks'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
</div>
