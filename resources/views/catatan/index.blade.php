{{--
    Catatan toko (docs/desain/layar/catatan-toko.md, screenshot baru/Catatan*.png). Pemilik dan pekerja.
    Satu markup untuk /catatan (daftar + panel baca catatan pertama) dan /catatan/{id} (modeDetail):
    - laptop dan tablet: daftar di kiri, panel baca di kanan;
    - HP: /catatan hanya daftar; /catatan/{id} hanya halaman baca (CatatanBacaHP) dengan bilah "Ubah catatan".
    Isi catatan teks biasa: semua keluaran lewat {{ }} (IsiCatatan hanya memecah baris dan menandai nama layar).
--}}
@php
    $pemilik = auth()->user()->adalahPemilik();
@endphp

<x-app-shell judul="Catatan toko">
    <div @class(['s-catatan', 's-catatan--baca' => $modeDetail])>
        <x-page-head judul="Catatan toko" class="s-catatan__kepala"
            :subjudul="$pemilik ? 'SOP dan tanya jawab toko. Pemilik menulis, pekerja bisa membaca dan mencari.' : 'SOP dan tanya jawab dari pemilik toko.'">
            @if ($pemilik)
                <x-slot:aksi>
                    <x-button :href="route('catatan.create')" ikon="plus" gaya-ikon="bold">Tulis catatan</x-button>
                </x-slot:aksi>
            @endif
        </x-page-head>

        @if ($baca)
            {{-- HP, /catatan/{id}: kepala layar anak. --}}
            <x-page-head judul="Catatan" :kembali="['url' => route('catatan.index', $kueri), 'label' => 'Catatan toko']"
                class="s-catatan__kepala-baca" />
        @endif

        @if (session('catatan_kabar'))
            <x-toast>{{ session('catatan_kabar') }}</x-toast>
        @endif

        <div class="s-catatan__saring">
            <form method="GET" action="{{ route('catatan.index') }}" role="search" class="s-catatan__cari">
                <label class="s-cari-barang">
                    <i class="ph-bold ph-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ $saring['q'] }}" class="s-cari-barang__isian" placeholder="Cari catatan, mis. retur"
                        aria-label="Cari catatan di judul dan isi" autocomplete="off" enterkeyhint="search" maxlength="100">
                </label>
                @if ($saring['jenis'])<input type="hidden" name="jenis" value="{{ $saring['jenis'] }}">@endif
                @if ($saring['kategori'])<input type="hidden" name="kategori" value="{{ $saring['kategori'] }}">@endif
            </form>

            <x-segmented label="Jenis catatan" :pilihan="$segmen" :angka="$angka" :nilai="$saring['jenis'] ?? 'semua'" putih
                :tautan="$tautanSegmen" class="s-catatan__segmen" />

            @if ($kategori->isNotEmpty())
                <div class="s-chip-baris" role="group" aria-label="Kategori">
                    <x-chip :href="route('catatan.index', array_filter(['q' => $saring['q'], 'jenis' => $saring['jenis']]))"
                        :aktif="$saring['kategori'] === null">Semua kategori</x-chip>
                    @foreach ($kategori as $k)
                        <x-chip :href="route('catatan.index', array_filter(['q' => $saring['q'], 'jenis' => $saring['jenis'], 'kategori' => $k]))"
                            :aktif="$saring['kategori'] === $k">{{ $k }}</x-chip>
                    @endforeach
                </div>
            @endif

            @if ($pemilik)
                <x-button :href="route('catatan.create')" ikon="plus" gaya-ikon="bold" penuh class="s-catatan__tulis-hp">Tulis catatan</x-button>
            @endif
        </div>

        <div class="s-catatan__isi">
            <div class="s-catatan__daftar">
                @if ($daftar->isEmpty())
                    <x-card class="s-catatan__kosong">
                        @if (! $adaCatatan)
                            @if ($pemilik)
                                <p class="s-kartu__kosong-judul">Belum ada catatan</p>
                                <p>Tulis langkah kerja yang sering ditanyakan pekerja, mis. cara menerima barang dari pemasok.</p>
                                <x-button :href="route('catatan.create')" ikon="plus" gaya-ikon="bold">Tulis catatan</x-button>
                            @else
                                <p class="s-kartu__kosong-judul">Pemilik toko belum menulis catatan.</p>
                            @endif
                        @elseif ($saring['q'] !== '')
                            <p>
                                Tidak ada catatan yang cocok dengan "{{ $saring['q'] }}". Coba kata lain atau
                                <a href="{{ route('catatan.index') }}">lihat semua catatan</a>.
                            </p>
                        @else
                            <p>Tidak ada catatan di pilihan ini. <a href="{{ route('catatan.index') }}">Lihat semua catatan</a>.</p>
                        @endif
                    </x-card>
                @else
                    <ul class="s-catatan__item-daftar">
                        @foreach ($daftar as $c)
                            <li>
                                <a href="{{ $c['url'] }}" @class(['s-catatan-item', 'is-terpilih' => $c['terpilih']])
                                    @if ($c['terpilih']) aria-current="true" @endif>
                                    <span class="s-ubin s-catatan-item__ubin" aria-hidden="true"><i class="ph-duotone ph-{{ $c['ikon'] }}"></i></span>
                                    <span class="s-catatan-item__teks">
                                        <b class="s-catatan-item__judul">{{ $c['judul'] }}</b>
                                        <span class="s-catatan-item__info">
                                            <x-badge :varian="$c['sop'] ? 'ok' : 'warn'" :titik="false">{{ $c['jenis'] }}</x-badge>
                                            <span>{{ $c['kategori'] }}</span>
                                            <span>{{ $c['diubah'] }}</span>
                                        </span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($baca)
                <article class="s-kartu s-catatan-baca" aria-labelledby="judul-catatan">
                    <div class="s-catatan-baca__kepala">
                        <div class="s-catatan-baca__teks">
                            <span class="s-catatan-baca__badge">
                                <x-badge :varian="$baca['sop'] ? 'ok' : 'warn'" :titik="false">{{ $baca['jenis'] }}</x-badge>
                                <x-badge :titik="false">{{ $baca['kategori'] }}</x-badge>
                            </span>
                            <h2 id="judul-catatan" class="s-catatan-baca__judul">{{ $baca['judul'] }}</h2>
                            <p class="s-catatan-baca__oleh">{{ $baca['oleh'] }}</p>
                        </div>
                        @if ($baca['bisaUbah'])
                            <x-button :href="route('catatan.edit', $baca['model'])" varian="secondary" ikon="pencil-simple" class="s-catatan-baca__ubah">
                                Ubah
                            </x-button>
                        @endif
                    </div>

                    <div class="s-catatan-baca__isi">
                        @foreach ($baca['blok'] as $blok)
                            @if ($blok['jenis'] === 'langkah')
                                <ol class="s-langkah-kerja">
                                    @foreach ($blok['butir'] as $butir)
                                        <li value="{{ $butir['nomor'] }}">
                                            <span class="s-langkah-kerja__nomor" aria-hidden="true">{{ $butir['nomor'] }}</span>
                                            <span class="s-langkah-kerja__teks"><x-teks-catatan :bagian="$butir['bagian']" /></span>
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                <p><x-teks-catatan :bagian="$blok['bagian']" /></p>
                            @endif
                        @endforeach
                    </div>

                    @if ($baca['layar'])
                        <x-note ikon="link" netral>
                            Terkait layar:
                            @if ($baca['layar']['bisa'])
                                <a href="{{ $baca['layar']['url'] }}" class="s-catatan-baca__layar">{{ $baca['layar']['label'] }}</a>.
                            @else
                                <b>{{ $baca['layar']['label'] }}</b> (khusus pemilik).
                            @endif
                        </x-note>
                    @endif
                </article>
            @endif
        </div>

        @if ($baca && $baca['bisaUbah'])
            {{-- HP, halaman baca: bilah bawah "Ubah catatan" (CatatanBacaHP.png). --}}
            <div class="s-catatan-bilah">
                <x-button :href="route('catatan.edit', $baca['model'])" varian="secondary" ikon="pencil-simple" penuh>Ubah catatan</x-button>
            </div>
        @endif
    </div>
</x-app-shell>
