{{--
    Langkah 3: Buat akun pekerja. Aturan sama dengan Tambah akun pekerja di Pengaturan (SimpanPekerjaRequest);
    nama pekerja memakai nama pengguna pendek dan bisa diganti nanti di Pengaturan.
--}}
@if ($pekerja->isNotEmpty())
    <ul class="s-panduan-daftar" aria-label="Akun pekerja yang sudah dibuat">
        @foreach ($pekerja as $i => $p)
            <li class="s-panduan-daftar__baris">
                <span @class(['s-avatar', 's-avatar--kecil', 's-avatar--hijau' => $i % 2 === 0]) aria-hidden="true">{{ \App\Support\PesanPemasok::inisial($p->namaPendek()) }}</span>
                <span class="s-panduan-daftar__teks">
                    <b>{{ $p->nama_pengguna }}</b>
                    <span>{{ $p->jabatan ?? 'Pekerja' }}. Masuk dengan nama pengguna ini dan kata sandi yang Anda buat.</span>
                </span>
            </li>
        @endforeach
    </ul>
@endif

<form id="form-panduan" method="POST" action="{{ route('panduan.pekerja') }}" class="s-panduan__form" novalidate>
    @csrf
    <div class="s-panduan-grid">
        <x-field label="Nama pengguna" name="nama_pendek" :akhiran="'.'.$slug" maxlength="30" autocapitalize="none" spellcheck="false"
            autocomplete="off" placeholder="contoh: kasir2"
            keterangan="3 sampai 30 huruf kecil, angka, titik, atau garis bawah." />
        <x-combobox label="Peran" name="jabatan" :opsi="$opsiJabatan" value="Kasir" tambah="peran" format="kalimat"
            placeholder="Pilih atau ketik peran" keterangan-tambah="Peran baru tersimpan. Hak aksesnya sama dengan pekerja lain." />
        <x-field label="Kata sandi" name="kata_sandi" sandi autocomplete="new-password"
            keterangan="Paling sedikit 8 karakter. Berikan ke pekerja bersama nama penggunanya." />
        <div class="s-panduan-grid__tombol">
            <x-button type="submit" varian="secondary" ikon="user-plus" name="aksi" value="tambah" data-teks-memuat="Membuat akun…">Tambah akun</x-button>
        </div>
    </div>
</form>

<p class="s-panduan__catatan">Pekerja hanya melihat Catat jual, Pesanan online, Sisa stok, dan Catatan toko. Akun bisa ditambah atau dinonaktifkan nanti di Pengaturan.</p>
