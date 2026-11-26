{{-- Form masuk sementara (tanpa desain). Diganti layar Masuk (docs/desain/layar/masuk-daftar.md). --}}
<x-layouts.dasar judul="Masuk">
    <main style="max-width: 420px; margin: 40px auto; padding: 0 16px">
        <h1>Masuk ke toko Anda</h1>
        <p class="teks-sekunder">Halaman sementara. Tampilan dibangun di layar Masuk.</p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('masuk.kirim') }}" class="d-flex flex-column gap-3">
            @csrf
            <div>
                <label for="nama_pengguna" class="form-label">Nama pengguna atau nomor HP</label>
                <input id="nama_pengguna" name="nama_pengguna" type="text" class="form-control" value="{{ old('nama_pengguna') }}" placeholder="contoh: kasir1" autocomplete="username" required>
                @error('nama_pengguna')
                    <div class="text-danger mt-1">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label for="kata_sandi" class="form-label">Kata sandi</label>
                <input id="kata_sandi" name="kata_sandi" type="password" class="form-control" autocomplete="current-password" required>
                @error('kata_sandi')
                    <div class="text-danger mt-1">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-check">
                <input id="tetap_masuk" name="tetap_masuk" type="checkbox" value="1" class="form-check-input" checked>
                <label for="tetap_masuk" class="form-check-label">Tetap masuk di perangkat ini</label>
            </div>
            <x-button type="submit" penuh>Masuk</x-button>
        </form>
    </main>
</x-layouts.dasar>
