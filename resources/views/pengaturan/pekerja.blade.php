{{--
    Tambah dan Ubah akun pekerja (pengaturan.md, database.md Keputusan 1 dan 11, keamanan.md kebijakan 2 dan 3).
    Nama pengguna disimpan sebagai <nama pendek>.<slug toko>; nama pendek tidak bisa diubah setelah dibuat.
--}}
@php
    $ubah = $pekerja !== null;
@endphp

<x-app-shell :judul="$ubah ? 'Ubah akun pekerja' : 'Tambah akun pekerja'">
    <div class="s-pengaturan-form">
        <x-page-head :judul="$ubah ? 'Ubah akun pekerja' : 'Tambah akun pekerja'"
            subjudul="Pekerja hanya bisa membuka Catat jual, Pesanan online, Sisa stok, dan Catatan toko."
            :kembali="['url' => route('pengaturan').'#akun-pekerja', 'label' => 'Pengaturan']" />

        <form method="POST" action="{{ $ubah ? route('pengaturan.pekerja.perbarui', $pekerja) : route('pengaturan.pekerja.simpan') }}" novalidate>
            @csrf
            @if ($ubah) @method('PUT') @endif
            <x-card besar class="s-pengaturan-form__kartu">
                <x-field label="Nama pekerja" name="nama" :value="$nilai['nama']" maxlength="120" autocomplete="off" aria-required="true"
                    placeholder="contoh: Budi" />

                @if ($ubah)
                    <div class="s-field">
                        <span class="s-field__label">Nama pengguna</span>
                        <p class="s-pengaturan-form__tetap"><b>{{ $pekerja->nama_pengguna }}</b></p>
                        <p class="s-field__ket">Nama pengguna tidak bisa diubah.</p>
                    </div>
                @else
                    <x-field label="Nama pengguna" name="nama_pendek" :value="$nilai['nama_pendek']" :akhiran="'.'.$slug" maxlength="30"
                        autocapitalize="none" spellcheck="false" autocomplete="off" aria-required="true" placeholder="contoh: kasir2"
                        class="s-pengaturan-form__pendek"
                        keterangan="3 sampai 30 huruf kecil, angka, titik, atau garis bawah. Pekerja masuk dengan nama pengguna lengkap, mis. kasir2.{{ $slug }}." />
                @endif

                <div class="s-pengaturan-form__dua">
                    <x-combobox label="Jabatan" name="jabatan" :opsi="$opsiJabatan" :value="$nilai['jabatan']" tambah="jabatan" format="kalimat"
                        placeholder="Pilih atau ketik jabatan" keterangan="Jabatan tidak mengubah hak akses."
                        keterangan-tambah="Jabatan baru dipakai untuk akun ini." />
                    <x-field label="Nomor HP" name="no_hp" tipe="tel" inputmode="tel" :value="$nilai['no_hp']" opsional maxlength="20"
                        autocomplete="off" placeholder="08xx xxxx xxxx" keterangan="Pekerja juga bisa masuk dengan nomor ini." />
                </div>

                <x-field :label="$ubah ? 'Kata sandi baru' : 'Kata sandi'" name="kata_sandi" sandi autocomplete="new-password"
                    :opsional="$ubah ? '(boleh kosong)' : false"
                    :keterangan="$ubah
                        ? 'Isi bila ingin mengganti. Setelah diganti, akun ini keluar dari semua perangkat.'
                        : 'Paling sedikit 8 karakter, tidak sama dengan nama pengguna atau nomor HP.'" />

                <div class="s-pengaturan-form__aksi">
                    <x-button varian="secondary" :href="route('pengaturan').'#akun-pekerja'">Batal</x-button>
                    <x-button type="submit">{{ $ubah ? 'Simpan akun' : 'Tambah akun' }}</x-button>
                </div>
            </x-card>
        </form>

        @if ($ubah)
            <x-card class="s-pengaturan-form__kartu s-pengaturan-status" aria-labelledby="judul-status-akun">
                <h2 id="judul-status-akun" class="s-kartu__judul">Status akun</h2>
                @if ($pekerja->aktif())
                    <p class="s-pengaturan__teks">Akun ini aktif. Pekerja yang berhenti atau kehilangan HP sebaiknya dinonaktifkan; akunnya langsung keluar dari semua perangkat dan tidak bisa masuk lagi.</p>
                    <div><x-button varian="bahaya" ikon="prohibit" data-bs-toggle="modal" data-bs-target="#dialog-nonaktifkan">Nonaktifkan akun</x-button></div>
                @else
                    <p class="s-pengaturan__teks">Akun ini nonaktif dan tidak bisa masuk. Penjualan yang pernah dicatat tetap tersimpan atas namanya.</p>
                    <form method="POST" action="{{ route('pengaturan.pekerja.status', $pekerja) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="aktif" value="1">
                        <x-button type="submit" ikon="check-circle" data-teks-memuat="Mengaktifkan…">Aktifkan akun</x-button>
                    </form>
                @endif
            </x-card>

            @if ($pekerja->aktif())
                <x-modal id="dialog-nonaktifkan" judul="Nonaktifkan akun {{ \App\Http\Controllers\PengaturanController::namaPendek($pekerja) }}?">
                    Akun ini langsung keluar dari semua perangkat dan tidak bisa masuk sampai diaktifkan lagi. Penjualan yang sudah dicatat tetap tersimpan.
                    <x-slot:aksi>
                        <form method="POST" action="{{ route('pengaturan.pekerja.status', $pekerja) }}" class="w-100">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="aktif" value="0">
                            <x-button type="submit" varian="bahaya" penuh data-teks-memuat="Menonaktifkan…">Nonaktifkan akun</x-button>
                        </form>
                        <x-button varian="text" data-bs-dismiss="modal">Kembali</x-button>
                    </x-slot:aksi>
                </x-modal>
            @endif
        @endif
    </div>
</x-app-shell>
