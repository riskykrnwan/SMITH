{{-- Toko yang belum menerima pesanan online (toko.terima_pesanan_online = false). --}}
<x-layouts.toko :toko="$toko" :buka="$buka" class="s-toko--sempit">
    <x-card besar class="s-galat">
        <span class="s-galat__ubin s-galat__ubin--netral" aria-hidden="true"><i class="ph-duotone ph-storefront"></i></span>
        <h1 class="s-galat__judul">{{ \App\Http\Controllers\TokoPublikController::PESAN_TUTUP }}</h1>
        <p class="s-galat__teks">Silakan hubungi toko langsung atau datang ke toko.</p>
    </x-card>
</x-layouts.toko>
