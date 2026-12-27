{{--
    Panduan awal (docs/desain/layar/panduan-awal.md; screenshot Onboarding.png, OnboardingHP.png, OnboardingSelesai.png).
    Satu tampilan untuk empat langkah; $langkah = toko, barang, pekerja, atau selesai. Tanpa kerangka aplikasi.
--}}
@php
    $judul = [
        'toko' => 'Kenalkan toko Anda',
        'barang' => 'Isi barang pertama',
        'pekerja' => 'Buat akun pekerja',
        'selesai' => 'Toko siap dipakai',
    ][$langkah];
    $lead = [
        'toko' => 'Dipakai di pesan ke pemasok dan rekap harian.',
        'barang' => 'Mulai dari barang yang paling sering dibeli. Sisanya bisa ditambah kapan saja.',
        'pekerja' => 'Setiap pekerja punya akun sendiri supaya penjualan tercatat atas namanya.',
        'selesai' => 'Bagikan nama pengguna ke pekerja, lalu mulai mencatat penjualan.',
    ][$langkah];
    $label = ['toko' => 'Toko', 'barang' => 'Barang', 'pekerja' => 'Pekerja', 'selesai' => 'Selesai'];
    $formId = 'form-panduan';
@endphp

<x-layouts.dasar :judul="'Panduan awal: '.$label[$langkah]" class="s-badan-panduan">
    <header class="s-panduan-atas">
        <div class="s-panduan-atas__isi">
            <span class="s-panduan-atas__merek">
                <img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" width="40" height="40">
                <span>WarungKita</span>
            </span>
            <span class="s-panduan-atas__pil">Langkah {{ $nomor }} dari 4</span>
        </div>
    </header>

    <main id="isi-utama" class="s-panduan" data-s-panduan>
        <ol class="s-tahap-panduan" aria-label="Langkah panduan">
            @foreach ($label as $kunci => $teks)
                @php $n = \App\Http\Controllers\PanduanController::LANGKAH[$kunci]; @endphp
                <li @class(['s-tahap-panduan__item', 's-tahap-panduan__item--selesai' => $n < $nomor, 's-tahap-panduan__item--aktif' => $n === $nomor])
                    @if ($n === $nomor) aria-current="step" @endif>
                    <span class="s-tahap-panduan__bulat" aria-hidden="true">
                        @if ($n < $nomor)<i class="ph-bold ph-check"></i>@else{{ $n }}@endif
                    </span>
                    <span class="s-tahap-panduan__label">{{ $teks }}<span class="visually-hidden">{{ $n < $nomor ? ', selesai' : '' }}</span></span>
                </li>
            @endforeach
        </ol>

        <section class="s-panduan__kartu" aria-labelledby="judul-panduan">
            <div class="s-panduan__badan">
                <div class="s-panduan__kepala">
                    <div class="s-panduan__teks">
                        <h1 id="judul-panduan" class="s-panduan__judul">{{ $judul }}</h1>
                        <p class="s-panduan__lead">{{ $lead }}</p>
                    </div>
                    <span class="s-panduan__ilustrasi" aria-hidden="true">
                        @switch($langkah)
                            @case('toko')
                                <img src="{{ asset('aset/ilustrasi-toko.svg') }}" alt="" width="150" height="107">
                                @break
                            @case('barang')
                                <img src="{{ asset('aset/ilustrasi-tas-belanja.svg') }}" alt="" width="150" height="116">
                                @break
                            @case('pekerja')
                                <img src="{{ asset('aset/ilustrasi-peran-dua-hp.svg') }}" alt="" width="150" height="124">
                                @break
                            @default
                                <span class="s-panduan__centang" data-s-centang-langsung>{{ new Illuminate\Support\HtmlString(file_get_contents(public_path('aset/animasi-centang-simpan.svg'))) }}</span>
                        @endswitch
                    </span>
                </div>

                @if (session('panduan_kabar'))
                    <x-note ikon="check-circle" role="status">{{ session('panduan_kabar') }}</x-note>
                @endif

                @includeWhen($langkah === 'toko', 'panduan._toko')
                @includeWhen($langkah === 'barang', 'panduan._barang')
                @includeWhen($langkah === 'pekerja', 'panduan._pekerja')
                @includeWhen($langkah === 'selesai', 'panduan._selesai')
            </div>

            @if ($langkah !== 'selesai')
                <div class="s-panduan__dasar">
                    @if ($nomor > 1)
                        <x-button varian="secondary" :href="route('panduan.langkah', array_search($nomor - 1, \App\Http\Controllers\PanduanController::LANGKAH))">Kembali</x-button>
                    @endif
                    <span class="s-panduan__dasar-kanan">
                        @if (in_array($langkah, ['barang', 'pekerja'], true))
                            <x-button varian="text" :href="route('panduan.langkah', $langkah === 'barang' ? 'pekerja' : 'selesai')">Lewati dulu</x-button>
                        @endif
                        <x-button type="submit" :form="$formId" name="aksi" value="lanjut" data-teks-memuat="Menyimpan…">Lanjut</x-button>
                    </span>
                </div>
            @endif
        </section>
    </main>
</x-layouts.dasar>
