{{--
    Pesanan online (docs/desain/layar/pesanan-online.md, screenshot baru/Pesanan*.png). Pemilik dan pekerja.
    Satu markup untuk /pesanan (daftar + detail pesanan pertama) dan /pesanan/{id} (modeDetail):
    - laptop dan tablet: daftar di kiri, kartu detail di kanan;
    - HP: /pesanan hanya daftar; /pesanan/{id} hanya detail dengan tombol kembali dan bilah bawah.
--}}
<x-app-shell judul="Pesanan online">
    <div @class(['s-pesanan', 's-pesanan--detail' => $modeDetail]) data-s-pesanan
        data-s-pesanan-cek="{{ route('pesanan.cek') }}" data-s-pesanan-terbaru="{{ $terbaru }}">

        <x-page-head judul="Pesanan online" subjudul="Pesanan pelanggan dari halaman toko. Stok berkurang saat pesanan selesai."
            class="s-pesanan__kepala">
            <x-slot:aksi>
                <x-button varian="secondary" ikon="link" data-s-salin="{{ $tautanToko }}">Salin tautan toko</x-button>
            </x-slot:aksi>
        </x-page-head>

        @if ($detail)
            {{-- HP, /pesanan/{id}: kepala layar anak. --}}
            <x-page-head :judul="$detail['kode']" subjudul="Masuk {{ $detail['waktu'] }} lewat halaman toko."
                :kembali="['url' => route('pesanan.index', ['status' => $status]), 'label' => 'Pesanan online']"
                class="s-pesanan__kepala-detail" />
        @endif

        @if (session('pesanan_kabar'))
            <x-toast>{{ session('pesanan_kabar') }}</x-toast>
        @endif
        @if (session('pesanan_galat'))
            <x-note bahaya ikon="warning" role="alert" class="s-pesanan__galat">{{ session('pesanan_galat') }}</x-note>
        @endif

        <x-segmented label="Status pesanan" :pilihan="$segmen" :angka="$angka" :nilai="$status" putih class="s-pesanan__segmen"
            :tautan="collect($segmen)->mapWithKeys(fn ($t, $s) => [$s => route('pesanan.index', ['status' => $s])])->all()" />

        <div class="s-pesanan__isi">
            {{-- Daftar pesanan --}}
            <div class="s-pesanan__daftar">
                @if ($daftar->isEmpty())
                    <x-card class="s-pesanan__kosong">
                        @if ($status === \App\Models\Pesanan::BARU)
                            <p class="s-kartu__kosong-judul">Belum ada pesanan baru</p>
                            <p>Bagikan tautan toko ke pelanggan lewat WhatsApp.</p>
                            <x-button varian="secondary" ikon="link" data-s-salin="{{ $tautanToko }}">Salin tautan toko</x-button>
                        @else
                            <p class="s-kartu__kosong-judul">Belum ada pesanan {{ mb_strtolower($segmen[$status]) }}</p>
                        @endif
                    </x-card>
                @else
                    <ul class="s-pesanan__kartu-daftar">
                        @foreach ($daftar as $p)
                            <li>
                                <a href="{{ $p['url'] }}" @class(['s-pesanan-kartu', 'is-terpilih' => $p['terpilih']])
                                    @if ($p['terpilih']) aria-current="true" @endif>
                                    <span class="s-pesanan-kartu__atas">
                                        <b class="s-pesanan-kartu__nama">{{ $p['nama'] }}</b>
                                        <x-badge :varian="$p['varian']">{{ $p['label'] }}</x-badge>
                                    </span>
                                    <span class="s-pesanan-kartu__kode"><span>{{ $p['kode'] }}</span><span>Masuk {{ $p['jam'] }}</span></span>
                                    <span class="s-pesanan-kartu__bawah">
                                        <x-badge :titik="false" class="s-pesanan-kartu__cara">
                                            <i class="ph-duotone ph-{{ $p['antar'] ? 'truck' : 'storefront' }}" aria-hidden="true"></i>{{ $p['cara'] }}
                                        </x-badge>
                                        <span class="s-pesanan-kartu__barang">{{ $p['barang'] }}</span>
                                        <b class="s-pesanan-kartu__total">{{ $p['total'] }}</b>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <x-note ikon="link" netral class="s-pesanan__tautan">
                    @if ($tokoAktif)
                        <span class="s-pesanan__tautan-hp">Halaman toko Anda:</span><span class="s-pesanan__tautan-lebar">Halaman toko:</span>
                        <b class="s-pesanan__alamat">{{ $alamatToko }}</b><span class="s-pesanan__tautan-hp">. Bagikan ke pelanggan lewat WhatsApp.</span>
                    @else
                        Halaman toko <b class="s-pesanan__alamat">{{ $alamatToko }}</b> belum menerima pesanan online.
                    @endif
                </x-note>
            </div>

            {{-- Kartu detail --}}
            @if ($detail)
                <section class="s-kartu s-pesanan-detail" aria-labelledby="judul-pesanan">
                    <div class="s-pesanan-detail__kepala">
                        <div>
                            <p class="s-pesanan-detail__waktu">Pesanan {{ $detail['kode'] }}, {{ $detail['waktu'] }}</p>
                            <h2 id="judul-pesanan" class="s-pesanan-detail__nama">{{ $detail['nama'] }}</h2>
                        </div>
                        <x-badge :varian="$detail['varian']">{{ $detail['label'] }}</x-badge>
                    </div>

                    @if ($detail['langkah'] >= 0)
                        <ol class="s-langkah" aria-label="Tahap pesanan">
                            @foreach (\App\Support\TampilanPesanan::LANGKAH as $i => $s)
                                <li @class(['s-langkah__item', 'is-aktif' => $i <= $detail['langkah']])
                                    @if ($i === $detail['langkah']) aria-current="step" @endif>
                                    <span class="s-langkah__bilah" aria-hidden="true"></span>
                                    <span class="s-langkah__label">{{ \App\Support\TampilanPesanan::label($s) }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    <dl class="s-pesanan-info">
                        <div><i class="ph-duotone ph-user" aria-hidden="true"></i><dt>Pelanggan</dt><dd>{{ $detail['nama'] }}</dd></div>
                        <div><i class="ph-duotone ph-phone" aria-hidden="true"></i><dt>Nomor HP</dt><dd>{{ $detail['nomor'] }}</dd></div>
                        <div><i class="ph-duotone ph-{{ $detail['antar'] ? 'truck' : 'storefront' }}" aria-hidden="true"></i><dt>Cara terima</dt><dd>{{ $detail['cara'] }}</dd></div>
                        <div><i class="ph-duotone ph-note-pencil" aria-hidden="true"></i><dt>Catatan pelanggan</dt><dd>{{ $detail['catatan'] ?? 'Tidak ada' }}</dd></div>
                    </dl>

                    <div class="s-pesanan-detail__barang">
                        <h3 class="s-pesanan-detail__subjudul">Barang dipesan</h3>
                        <ul class="s-pesanan-barang">
                            @foreach ($detail['barang'] as $b)
                                <li>
                                    <span class="s-ubin-barang">
                                        @if ($b['gambar'])
                                            <img src="{{ $b['gambar'] }}" alt="{{ $b['nama'] }}" width="24" height="24" loading="lazy" decoding="async">
                                        @else
                                            <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span class="s-pesanan-barang__teks"><b>{{ $b['nama'] }}</b><span>{{ $b['rincian'] }}</span></span>
                                    <b class="s-pesanan-barang__subtotal">{{ $b['subtotal'] }}</b>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="s-pesanan-detail__total">
                        <span>Total, dibayar saat diterima</span>
                        <b>{{ $detail['total'] }}</b>
                    </div>

                    @switch ($detail['status'])
                        @case (\App\Models\Pesanan::SELESAI)
                            <x-note ikon="check-circle">
                                Stok sudah berkurang. {{ $detail['penjualan']['teks'] ?? '' }}
                                @if ($detail['penjualan']['url'] ?? null)
                                    <a href="{{ $detail['penjualan']['url'] }}" class="s-pesanan-detail__tautan">Lihat penjualan</a>
                                @endif
                                @if ($detail['penjualan']['struk'] ?? null)
                                    <a href="{{ $detail['penjualan']['struk'] }}" class="s-pesanan-detail__tautan">Cetak struk</a>
                                @endif
                            </x-note>
                            @break
                        @case (\App\Models\Pesanan::DIBATALKAN)
                            <x-note netral ikon="x-circle">Pesanan dibatalkan. Stok tidak berubah. {{ $detail['pembatalan'] }}</x-note>
                            @break
                        @default
                            <x-note netral>Stok belum berkurang. Saat pesanan ditandai <b>Selesai</b>, pesanan dicatat sebagai penjualan dan stok berkurang otomatis.</x-note>
                    @endswitch

                    @if ($detail['aksi'] || $detail['bisaBatal'] || $detail['wa'])
                        <div class="s-pesanan-aksi">
                            @if ($detail['aksi'])
                                <form method="POST" action="{{ route($detail['aksi']['rute'], $detail['model']) }}" class="s-pesanan-aksi__utama" id="form-status-pesanan">
                                    @csrf
                                    @if ($detail['status'] === \App\Models\Pesanan::SIAP)
                                        {{-- Dibayar saat diterima: Tandai selesai menanyakan metode bayar dulu (dialog Bayar, tahap 6). --}}
                                        <x-button ikon="check" gaya-ikon="bold" penuh data-bs-toggle="modal" data-bs-target="#dialog-bayar">
                                            {{ $detail['aksi']['teks'] }}
                                        </x-button>
                                    @else
                                        <x-button type="submit" ikon="check" gaya-ikon="bold" penuh data-teks-memuat="{{ $detail['aksi']['memuat'] }}">
                                            {{ $detail['aksi']['teks'] }}
                                        </x-button>
                                    @endif
                                </form>
                            @endif
                            <div class="s-pesanan-aksi__lain">
                                @if ($detail['wa'])
                                    <x-button :href="$detail['wa']" varian="secondary" ikon="whatsapp-logo" target="_blank" rel="noopener">Hubungi</x-button>
                                @else
                                    <x-button varian="secondary" ikon="whatsapp-logo" disabled title="Nomor HP pelanggan tidak lengkap">Hubungi</x-button>
                                @endif
                                @if ($detail['bisaBatal'])
                                    <x-button varian="bahaya" data-bs-toggle="modal" data-bs-target="#dialog-batal-pesanan">Batalkan</x-button>
                                @endif
                            </div>
                        </div>
                    @endif
                </section>
            @endif
        </div>

        <button type="button" class="s-toast s-pesanan__kabar-baru" hidden data-s-pesanan-kabar>
            <i class="ph-duotone ph-bell-ringing s-toast__ikon" aria-hidden="true"></i>
            <span class="s-toast__teks">Ada pesanan baru. Ketuk untuk memuat.</span>
        </button>
    </div>

    @if ($detail && $detail['bisaBatal'])
        <x-modal id="dialog-batal-pesanan" judul="Batalkan pesanan {{ $detail['kode'] }}?">
            <p>Stok tidak berubah. Pesanan yang dibatalkan tidak bisa diproses lagi.</p>
            <form method="POST" action="{{ route('pesanan.batal', $detail['model']) }}" id="form-batal-pesanan" class="s-pesanan-batal">
                @csrf
                <x-field label="Alasan singkat" name="alasan" opsional="(boleh kosong)" maxlength="255"
                    placeholder="Contoh: barang habis" autocomplete="off" />
            </form>
            <x-slot:aksi>
                <x-button type="submit" form="form-batal-pesanan" varian="bahaya" penuh data-teks-memuat="Membatalkan…">Batalkan pesanan</x-button>
                <x-button varian="text" data-bs-dismiss="modal">Kembali</x-button>
            </x-slot:aksi>
        </x-modal>
    @endif

    {{-- Tahap 6: Tandai selesai menanyakan metode bayar; isian ikut form-status-pesanan. --}}
    @if ($detail && $detail['status'] === \App\Models\Pesanan::SIAP)
        <x-dialog-bayar form="form-status-pesanan" :total="$detail['model']->total" judul="Pembayaran pesanan" tombol="Tandai selesai"
            :buka="$bayarBuka && ! $stokKurang" />
    @endif

    {{-- Keputusan 3: stok kurang saat Tandai selesai, sama dengan Catat jual. Isian Bayar ikut terkirim. --}}
    @if ($stokKurang && $detail)
        <x-modal id="dialog-stok-kurang" judul="Tetap catat?" buka>
            @foreach ($stokKurang as $k)
                <p>{{ $k['nama'] }}: stok tercatat {{ $k['teks'] }}, dipesan {{ $k['diminta_teks'] }}.</p>
            @endforeach
            <p class="mt-2">Bila tetap dicatat, stok menjadi minus dan ditandai perlu dicek di Sisa stok.</p>
            <x-slot:aksi>
                <x-button type="submit" form="form-status-pesanan" name="tetap_catat" value="1" varian="primary" penuh data-teks-memuat="Mencatat…">Tetap catat</x-button>
                <x-button varian="text" data-bs-dismiss="modal">Kembali</x-button>
            </x-slot:aksi>
        </x-modal>
    @endif
</x-app-shell>
