{{--
    Pengaturan (docs/desain/layar/pengaturan.md, screenshot Pengaturan*.png dan baru/PengaturanOnlineLaptop.png).
    Khusus pemilik. Laptop dan tablet: kiri Profil toko, Akun pekerja, Pesanan online, Akun saya; kanan Paket.
    HP: satu kolom dengan urutan yang sama, Paket paling bawah.
--}}
<x-app-shell judul="Pengaturan">
    <div class="s-pengaturan">
        <x-page-head judul="Pengaturan" subjudul="Profil toko, akun pekerja, dan paket langganan." />

        @if (session('pengaturan_kabar'))
            <x-toast>{{ session('pengaturan_kabar') }}</x-toast>
        @endif

        <div class="s-pengaturan__isi">
            <div class="s-pengaturan__kiri">
                {{-- Profil toko --}}
                <x-card judul="Profil toko" class="s-pengaturan__kartu">
                    <x-slot:aksi><x-button varian="secondary" :href="route('pengaturan.profil')">Ubah</x-button></x-slot:aksi>
                    <dl class="s-pengaturan-dl">
                        <div><dt>Nama toko</dt><dd>{{ $toko->nama }}</dd></div>
                        <div><dt>Lokasi</dt><dd>{{ $toko->lokasi ?: 'Belum diisi' }}</dd></div>
                        <div><dt>Jam buka</dt><dd>{{ $jamBuka }}</dd></div>
                        <div><dt>Nomor WhatsApp toko</dt><dd>{{ $nomorToko ?: 'Belum diisi' }}</dd></div>
                    </dl>
                </x-card>

                {{-- Akun pekerja --}}
                <section class="s-kartu s-pengaturan__kartu" id="akun-pekerja" aria-labelledby="judul-akun-pekerja">
                    <div class="s-pengaturan__kepala">
                        <div>
                            <h2 id="judul-akun-pekerja" class="s-kartu__judul">Akun pekerja</h2>
                            <p class="s-pengaturan__keterangan">Pekerja hanya bisa membuka Catat jual, Pesanan online, Sisa stok, dan Catatan toko.</p>
                        </div>
                        <x-button varian="secondary" :href="route('pengaturan.pekerja.tambah')">Tambah akun</x-button>
                    </div>

                    @if (session('akun_baru'))
                        <x-note ikon="user-circle-plus" role="status">
                            Nama pengguna untuk masuk: <b>{{ session('akun_baru') }}</b>. Berikan nama pengguna ini dan kata sandinya kepada pekerja.
                        </x-note>
                    @endif

                    @if (session('akun_ganti_nama'))
                        <x-note ikon="user-circle-plus" role="status">
                            Nama pengguna untuk masuk sekarang <b>{{ session('akun_ganti_nama') }}</b>. Beri tahu pekerja, karena nama lama tidak bisa dipakai lagi.
                        </x-note>
                    @endif

                    @if ($pekerja->isEmpty())
                        <div class="s-kartu__kosong">
                            <p class="s-kartu__kosong-judul">Belum ada akun pekerja</p>
                            <p>Tambahkan akun untuk kasir atau pelayan supaya setiap penjualan tercatat atas nama yang mencatat.</p>
                        </div>
                    @else
                        <x-tabel judul="Akun pekerja" :kolom="['Nama pengguna', 'Jabatan', 'Status', ['label' => 'Aksi', 'tersembunyi' => true]]">
                            @foreach ($pekerja as $p)
                                <tr>
                                    <td class="s-tabel__tebal">{{ $p['nama_pendek'] }}</td>
                                    <td>{{ $p['jabatan'] }}</td>
                                    <td><x-badge :varian="$p['aktif'] ? 'ok' : 'netral'">{{ $p['aktif'] ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                                    <td class="s-tabel__aksi">
                                        <x-button varian="text" :href="route('pengaturan.pekerja.ubah', $p['model'])"
                                            aria-label="Ubah akun {{ $p['nama_pendek'] }}">Ubah</x-button>
                                    </td>
                                </tr>
                            @endforeach

                            <x-slot:hp>
                                @foreach ($pekerja as $p)
                                    <x-tabel.baris-hp :nama="$p['nama_pendek']" :detail="$p['jabatan']" :href="route('pengaturan.pekerja.ubah', $p['model'])"
                                        class="s-pengaturan__baris-hp">
                                        <x-badge :varian="$p['aktif'] ? 'ok' : 'netral'">{{ $p['aktif'] ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                        <span class="s-pengaturan__ubah-hp">Ubah</span>
                                    </x-tabel.baris-hp>
                                @endforeach
                            </x-slot:hp>
                        </x-tabel>
                    @endif
                </section>

                {{-- Pesanan online --}}
                <section class="s-kartu s-pengaturan__kartu" id="pesanan-online" aria-labelledby="judul-pesanan-online">
                    <div class="s-kartu__kepala">
                        <span class="s-ubin"><i class="ph-duotone ph-shopping-bag" aria-hidden="true"></i></span>
                        <h2 id="judul-pesanan-online" class="s-kartu__judul">Pesanan online</h2>
                        <x-sakelar :action="route('pengaturan.pesanan-online')" name="terima" :aktif="$toko->terima_pesanan_online"
                            label="Terima pesanan online" />
                    </div>
                    <p class="s-pengaturan__teks">
                        @if ($toko->terima_pesanan_online)
                            Pelanggan bisa memesan dari halaman toko. Pesanan masuk ke menu Pesanan online dan stok berkurang saat pesanan selesai.
                        @else
                            Halaman toko belum menerima pesanan. Pelanggan yang membuka tautannya melihat "Toko ini belum menerima pesanan online."
                        @endif
                    </p>

                    <div class="s-field">
                        <span class="s-field__label" id="label-alamat-toko">Alamat halaman toko</span>
                        <div class="s-pengaturan-alamat">
                            <span class="s-pengaturan-alamat__isi" aria-labelledby="label-alamat-toko">
                                <span class="s-pengaturan-alamat__awalan">{{ \Illuminate\Support\Str::beforeLast($alamatToko, '/') }}/</span><b>{{ $toko->slug }}</b>
                            </span>
                            <x-button varian="secondary" ikon="copy" data-s-salin="{{ $tautanToko }}" aria-label="Salin alamat halaman toko">Salin</x-button>
                            <x-button varian="secondary" ikon="whatsapp-logo" :href="$bagikan" target="_blank" rel="noopener"
                                aria-label="Bagikan alamat halaman toko lewat WhatsApp">Bagikan</x-button>
                        </div>
                        <p class="s-field__ket">Alamat ini tidak bisa diubah supaya tautan yang sudah dibagikan tetap berlaku.</p>
                    </div>

                    <x-note ikon="tag" netral>
                        <b>{{ $jumlahTampil }} barang</b> tampil di halaman toko.
                        @if ($jumlahTampilHabis > 0)
                            {{ $jumlahTampilHabis }} barang lain dicentang tampil tetapi sisanya 0, jadi disembunyikan sampai barang masuk.
                        @endif
                        Centang "Tampilkan di toko online" ada di <a href="{{ route('barang.index') }}">Data barang</a>.
                    </x-note>
                </section>

                {{-- Akun saya --}}
                <x-card judul="Akun saya" class="s-pengaturan__kartu s-pengaturan__akun-saya" id="akun-saya">
                    <x-slot:aksi>
                        <div class="s-pengaturan__tombol">
                            <x-button varian="secondary" :href="route('pengaturan.akun')">Ubah akun</x-button>
                            <x-button varian="secondary" ikon="lock-key" :href="route('pengaturan.kata-sandi')">Ganti kata sandi</x-button>
                        </div>
                    </x-slot:aksi>
                    <dl class="s-pengaturan-dl">
                        <div><dt>Nama</dt><dd>{{ auth()->user()->nama }}</dd></div>
                        <div><dt>Nama pengguna</dt><dd>{{ auth()->user()->nama_pengguna }}</dd></div>
                        <div><dt>Nomor HP</dt><dd>{{ auth()->user()->no_hp ? \App\Support\TampilanPesanan::nomor(auth()->user()->no_hp) : 'Belum diisi' }}</dd></div>
                    </dl>
                </x-card>
            </div>

            {{-- Paket --}}
            <aside class="s-pengaturan__kanan">
                <section class="s-kartu s-pengaturan-paket" id="paket" aria-labelledby="judul-paket">
                    <div class="s-pengaturan-paket__kepala">
                        <h2 id="judul-paket" class="s-kartu__judul">Paket</h2>
                        <x-badge varian="warn" :titik="false" class="s-pengaturan-paket__badge">{{ $paket }}</x-badge>
                    </div>
                    <p class="s-pengaturan__teks">Semua fitur terbuka selama uji coba. Setelah itu, toko memilih salah satu paket.</p>
                    <ul class="s-pengaturan-paket__daftar">
                        <li><b>Gratis</b><span>Satu akun, jumlah barang dan rekap dibatasi</span></li>
                        <li><b>Toko</b><span>Semua fitur dan beberapa akun pekerja</span></li>
                        <li><b>Pendampingan</b><span>Kami isi data barang dan melatih pekerja</span></li>
                    </ul>
                    <p class="s-pengaturan__keterangan">Harga diumumkan setelah masa uji coba.</p>
                    {{-- Tombol "Tanya lewat WhatsApp" menunggu nomor admin WarungKita (pengaturan.md, sisa pekerjaan). --}}
                </section>
            </aside>
        </div>
    </div>
</x-app-shell>
