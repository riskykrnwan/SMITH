<?php

namespace App\Http\Controllers;

use App\Http\Requests\GantiKataSandiRequest;
use App\Http\Requests\PesananOnlineRequest;
use App\Http\Requests\SimpanPekerjaRequest;
use App\Http\Requests\StatusPekerjaRequest;
use App\Http\Requests\UbahAkunRequest;
use App\Http\Requests\UbahProfilTokoRequest;
use App\Models\Barang;
use App\Models\Pengguna;
use App\Services\AkunService;
use App\Services\PesananService;
use App\Support\TampilanPesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Pengaturan (docs/desain/layar/pengaturan.md). Khusus pemilik: semua rute di grup peran:pemilik (pekerja 403).
 * Akun toko lain 404 lewat global scope; hanya akun berperan pekerja yang bisa diubah di sini.
 * Setiap perubahan dicatat di log tanpa kata sandi dan tanpa nomor HP.
 */
class PengaturanController extends Controller
{
    public const JABATAN = ['Kasir', 'Pelayan'];

    public const PAKET = [
        'uji_coba' => 'Masa uji coba',
        'gratis' => 'Gratis',
        'toko' => 'Toko',
        'pendampingan' => 'Pendampingan',
    ];

    public function index(Request $request): View
    {
        $toko = $request->user()->toko;

        return view('pengaturan.index', [
            'toko' => $toko,
            'jamBuka' => self::jam($toko->jam_buka).' sampai '.self::jam($toko->jam_tutup),
            'nomorToko' => $toko->no_whatsapp ? TampilanPesanan::nomor($toko->no_whatsapp) : null,
            'pekerja' => Pengguna::where('peran', Pengguna::PEKERJA)->orderBy('id')->get()->map(fn (Pengguna $p) => [
                'model' => $p,
                'nama_pendek' => self::namaPendek($p),
                'nama' => $p->nama,
                'jabatan' => $p->jabatan ?: '-',
                'aktif' => $p->aktif(),
            ]),
            'paket' => self::PAKET[$toko->paket] ?? $toko->paket,
            'tautanToko' => route('toko.katalog', $toko),
            'alamatToko' => TampilanPesanan::alamatToko($toko),
            'bagikan' => 'https://wa.me/?text='.rawurlencode("Pesan dari {$toko->nama} lewat tautan ini: ".route('toko.katalog', $toko)),
            'jumlahTampil' => PesananService::barangTampil($toko)->count(),
            'jumlahTampilHabis' => Barang::where('tampil_online', true)->where('stok_jual', '<=', 0)->count(),
        ]);
    }

    // ---------------------------------------------------------------- Profil toko

    public function editProfil(Request $request): View
    {
        $toko = $request->user()->toko;

        return view('pengaturan.profil', [
            'toko' => $toko,
            'nilai' => [
                'nama' => $toko->nama,
                'lokasi' => $toko->lokasi,
                'jam_buka' => substr((string) $toko->jam_buka, 0, 5),
                'jam_tutup' => substr((string) $toko->jam_tutup, 0, 5),
                'no_whatsapp' => $toko->no_whatsapp ? TampilanPesanan::nomor($toko->no_whatsapp) : null,
            ],
        ]);
    }

    public function updateProfil(UbahProfilTokoRequest $request): RedirectResponse
    {
        $toko = $request->user()->toko;
        $toko->update($request->dataToko());

        Log::info('Profil toko diubah', ['toko_id' => $toko->id, 'oleh' => $request->user()->id, 'kolom' => array_keys($toko->getChanges())]);

        return redirect()->route('pengaturan')->with('pengaturan_kabar', 'Profil toko disimpan.');
    }

    // ---------------------------------------------------------------- Pesanan online

    public function pesananOnline(PesananOnlineRequest $request): RedirectResponse
    {
        $toko = $request->user()->toko;
        $toko->update(['terima_pesanan_online' => $request->boolean('terima')]);

        Log::info('Pesanan online diubah', ['toko_id' => $toko->id, 'oleh' => $request->user()->id, 'terima' => $toko->terima_pesanan_online]);

        return redirect()->to(route('pengaturan').'#pesanan-online')->with('pengaturan_kabar', $toko->terima_pesanan_online
            ? 'Halaman toko menerima pesanan online.'
            : 'Halaman toko tidak menerima pesanan online. Pesanan yang sudah masuk tetap bisa diproses.');
    }

    // ---------------------------------------------------------------- Akun pekerja

    public function createPekerja(Request $request): View
    {
        return view('pengaturan.pekerja', $this->dataPekerja($request, null));
    }

    public function storePekerja(SimpanPekerjaRequest $request, AkunService $akun): RedirectResponse
    {
        $pekerja = $akun->buatPekerja($request);

        return redirect()->to(route('pengaturan').'#akun-pekerja')
            ->with('pengaturan_kabar', "Akun {$pekerja->nama} dibuat.")
            ->with('akun_baru', $pekerja->nama_pengguna);
    }

    public function editPekerja(Request $request, Pengguna $pengguna): View
    {
        $this->pastikanPekerja($pengguna);

        return view('pengaturan.pekerja', $this->dataPekerja($request, $pengguna));
    }

    public function updatePekerja(SimpanPekerjaRequest $request, Pengguna $pengguna, AkunService $akun): RedirectResponse
    {
        $this->pastikanPekerja($pengguna);
        $v = $request->validated();

        $pengguna->fill(['nama' => $v['nama'], 'jabatan' => $v['jabatan']] + $request->dataMasukBaru());
        $gantiSandi = filled($v['kata_sandi'] ?? null);
        if ($gantiSandi) {
            $pengguna->kata_sandi = $v['kata_sandi'];
        }
        $berubah = array_keys(array_diff_key($pengguna->getDirty(), ['kata_sandi' => true]));
        $akun->simpan($pengguna);

        // Kata sandi diganti: pekerja keluar dari semua perangkat dan masuk lagi dengan kata sandi baru.
        if ($gantiSandi) {
            $akun->keluarkanDariSemuaPerangkat($pengguna);
        }

        Log::info('Akun pekerja diubah', [
            'toko_id' => $pengguna->toko_id, 'pengguna_id' => $pengguna->id, 'oleh' => $request->user()->id,
            'kolom' => $berubah, 'kata_sandi_diganti' => $gantiSandi,
        ]);

        $kembali = redirect()->to(route('pengaturan').'#akun-pekerja')->with('pengaturan_kabar', $gantiSandi
            ? 'Akun diperbarui. Kata sandi baru berlaku dan akun ini keluar dari semua perangkat.'
            : 'Akun diperbarui.');

        return in_array('nama_pengguna', $berubah, true) ? $kembali->with('akun_ganti_nama', $pengguna->nama_pengguna) : $kembali;
    }

    public function statusPekerja(StatusPekerjaRequest $request, Pengguna $pengguna, AkunService $akun): RedirectResponse
    {
        $this->pastikanPekerja($pengguna);
        $aktif = $request->boolean('aktif');

        $pengguna->update(['status' => $aktif ? 'aktif' : 'nonaktif']);
        if (! $aktif) {
            $akun->keluarkanDariSemuaPerangkat($pengguna);
        }

        Log::info($aktif ? 'Akun pekerja diaktifkan' : 'Akun pekerja dinonaktifkan', [
            'toko_id' => $pengguna->toko_id, 'pengguna_id' => $pengguna->id, 'oleh' => $request->user()->id,
        ]);

        return redirect()->to(route('pengaturan').'#akun-pekerja')->with('pengaturan_kabar', $aktif
            ? "Akun {$pengguna->nama} aktif lagi."
            : "Akun {$pengguna->nama} dinonaktifkan dan keluar dari semua perangkat.");
    }

    // ---------------------------------------------------------------- Akun saya

    public function editAkun(Request $request): View
    {
        return view('pengaturan.akun', ['pengguna' => $request->user()]);
    }

    /** Kata sandi tidak berubah, jadi pemilik tetap masuk di perangkat ini. */
    public function updateAkun(UbahAkunRequest $request, AkunService $akun): RedirectResponse
    {
        $pengguna = $request->user();
        $pengguna->fill(['nama' => $request->validated('nama')] + $request->dataMasukBaru());
        $berubah = array_keys($pengguna->getDirty());
        $akun->simpan($pengguna);

        Log::info('Akun pemilik diubah', ['toko_id' => $pengguna->toko_id, 'pengguna_id' => $pengguna->id, 'kolom' => $berubah]);

        return redirect()->to(route('pengaturan').'#akun-saya')->with('pengaturan_kabar', 'Akun diperbarui.');
    }

    public function editKataSandi(Request $request): View
    {
        return view('pengaturan.kata-sandi', ['pengguna' => $request->user()]);
    }

    public function updateKataSandi(GantiKataSandiRequest $request, AkunService $akun): RedirectResponse
    {
        $pengguna = $request->user();
        $pengguna->forceFill(['kata_sandi' => $request->validated('kata_sandi_baru')])->save();

        // Perangkat lain keluar: remember token diganti, baris sesi lain dihapus, dan auth.session menolak sesi yang
        // menyimpan hash kata sandi lama. Perangkat ini tetap masuk (cookie "tetap masuk" dipasang ulang bila dipakai).
        $akun->keluarkanDariSemuaPerangkat($pengguna, $request->session()->getId());
        Auth::guard('web')->logoutOtherDevices($request->validated('kata_sandi_baru'));
        $request->session()->regenerate();

        Log::info('Kata sandi pemilik diganti', ['toko_id' => $pengguna->toko_id, 'pengguna_id' => $pengguna->id]);

        return redirect()->route('pengaturan')->with('pengaturan_kabar', 'Kata sandi diganti. Perangkat lain sudah keluar.');
    }

    // ---------------------------------------------------------------- Bantuan

    /** Hanya akun pekerja yang dikelola di sini; pemilik (termasuk diri sendiri) dijawab 404. */
    private function pastikanPekerja(Pengguna $pengguna): void
    {
        abort_unless($pengguna->adalahPekerja(), 404);
    }

    private function dataPekerja(Request $request, ?Pengguna $p): array
    {
        $opsiJabatan = collect(self::JABATAN)
            ->merge(Pengguna::where('peran', Pengguna::PEKERJA)->whereNotNull('jabatan')->pluck('jabatan'))
            ->unique()->values()->all();

        return [
            'pekerja' => $p,
            'slug' => $request->user()->toko->slug,
            'opsiJabatan' => $opsiJabatan,
            'nilai' => [
                'nama' => $p?->nama,
                'nama_pendek' => $p ? self::namaPendek($p) : null,
                'jabatan' => $p?->jabatan ?? 'Kasir',
                'no_hp' => $p?->no_hp ? TampilanPesanan::nomor($p->no_hp) : null,
            ],
        ];
    }

    /** "kasir1" dari "kasir1.berkah-jaya". */
    public static function namaPendek(Pengguna $p): string
    {
        return $p->namaPendek();
    }

    private static function jam(?string $jam): string
    {
        return $jam ? str_replace(':', '.', substr($jam, 0, 5)) : '-';
    }
}
