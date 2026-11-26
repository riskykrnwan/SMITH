{{-- Halaman sementara (tahap 3): kerangka + kepala halaman. Isi layar dibangun di tahap 5. --}}
<x-app-shell :judul="$judul">
    <x-page-head :judul="$judul" :subjudul="$subjudul" :kembali="$kembali" />

    <x-card class="s-sementara">
        <p class="teks-sekunder mb-0">Isi layar ini dibangun di tahap berikutnya.</p>
    </x-card>
</x-app-shell>
