<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanCatatanRequest;
use App\Models\Pengetahuan;
use App\Support\IsiCatatan;
use App\Support\Menu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Catatan toko: SOP dan tanya jawab (docs/desain/layar/catatan-toko.md, tugas MIS 11).
 * Pemilik menulis, mengubah, menghapus; pekerja membaca dan mencari (PengetahuanPolicy, rute tulis di
 * grup peran:pemilik). Catatan toko lain 404 lewat global scope dan Policy.
 */
class CatatanController extends Controller
{
    public const JENIS = ['sop' => 'SOP', 'faq' => 'Tanya jawab'];

    public function index(Request $request): View
    {
        $saring = $this->saring($request);
        $daftar = $this->daftar($saring);

        return view('catatan.index', $this->data($request, $saring, $daftar, $daftar->first(), false));
    }

    public function show(Request $request, Pengetahuan $pengetahuan): View
    {
        Gate::authorize('view', $pengetahuan);
        $saring = $this->saring($request);

        return view('catatan.index', $this->data($request, $saring, $this->daftar($saring), $pengetahuan, true));
    }

    public function create(): View
    {
        Gate::authorize('create', Pengetahuan::class);

        return view('catatan.form', $this->dataForm(null));
    }

    public function store(SimpanCatatanRequest $request): RedirectResponse
    {
        Gate::authorize('create', Pengetahuan::class);

        $catatan = Pengetahuan::create($request->dataCatatan() + [
            'toko_id' => $request->user()->toko_id,
            'dibuat_oleh' => $request->user()->id,
        ]);

        return redirect()->route('catatan.show', $catatan)->with('catatan_kabar', 'Catatan disimpan. Pekerja sudah bisa membacanya.');
    }

    public function edit(Pengetahuan $pengetahuan): View
    {
        Gate::authorize('update', $pengetahuan);

        return view('catatan.form', $this->dataForm($pengetahuan));
    }

    public function update(SimpanCatatanRequest $request, Pengetahuan $pengetahuan): RedirectResponse
    {
        Gate::authorize('update', $pengetahuan);

        $pengetahuan->update($request->dataCatatan() + ['diubah_oleh' => $request->user()->id]);

        return redirect()->route('catatan.show', $pengetahuan)->with('catatan_kabar', 'Perubahan catatan disimpan.');
    }

    public function destroy(Pengetahuan $pengetahuan): RedirectResponse
    {
        Gate::authorize('delete', $pengetahuan);

        $judul = $pengetahuan->judul;
        $pengetahuan->delete();

        return redirect()->route('catatan.index')->with('catatan_kabar', "Catatan \"{$judul}\" dihapus.");
    }

    // ---------------------------------------------------------------- Bantuan

    /** @return array{q: string, jenis: ?string, kategori: ?string} */
    private function saring(Request $request): array
    {
        $q = $request->query('q');
        $jenis = $request->query('jenis');
        $kategori = $request->query('kategori');

        return [
            'q' => is_string($q) ? Str::limit(trim(preg_replace('/\s+/u', ' ', $q)), 100, '') : '',
            'jenis' => is_string($jenis) && isset(self::JENIS[$jenis]) ? $jenis : null,
            'kategori' => is_string($kategori) && $kategori !== '' ? Str::limit($kategori, 40, '') : null,
        ];
    }

    /** Cari di judul dan isi dengan LIKE; %, _, dan \ dari pengguna dibaca sebagai huruf biasa. */
    private function cari(Builder $query, string $q): Builder
    {
        if ($q === '') {
            return $query;
        }

        $pola = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';

        return $query->where(fn (Builder $w) => $w->where('judul', 'like', $pola)->orWhere('isi', 'like', $pola));
    }

    private function daftar(array $saring)
    {
        return $this->cari(Pengetahuan::query(), $saring['q'])
            ->when($saring['jenis'], fn ($q, $j) => $q->where('jenis', $j))
            ->when($saring['kategori'], fn ($q, $k) => $q->where('kategori', $k))
            ->orderBy('id')
            ->get();
    }

    private function data(Request $request, array $saring, $daftar, ?Pengetahuan $terpilih, bool $modeDetail): array
    {
        $pengguna = $request->user();
        $kueri = array_filter($saring, fn ($v) => $v !== null && $v !== '');

        // Angka segmented mengikuti kata cari dan kategori yang sedang dipakai.
        $angka = $this->cari(Pengetahuan::query(), $saring['q'])
            ->when($saring['kategori'], fn ($q, $k) => $q->where('kategori', $k))
            ->selectRaw('jenis, COUNT(*) as n')->groupBy('jenis')->pluck('n', 'jenis');

        return [
            'saring' => $saring,
            'modeDetail' => $modeDetail,
            'adaCatatan' => Pengetahuan::exists(),
            'segmen' => ['semua' => 'Semua'] + self::JENIS,
            'angka' => [
                'semua' => (int) $angka->sum(),
                'sop' => (int) ($angka['sop'] ?? 0),
                'faq' => (int) ($angka['faq'] ?? 0),
            ],
            'tautanSegmen' => collect(['semua', 'sop', 'faq'])->mapWithKeys(fn ($j) => [
                $j => route('catatan.index', array_filter(['q' => $saring['q'], 'kategori' => $saring['kategori'], 'jenis' => $j === 'semua' ? null : $j])),
            ])->all(),
            'kategori' => Pengetahuan::query()->select('kategori')->groupBy('kategori')->orderByRaw('MIN(id)')->pluck('kategori'),
            'kueri' => $kueri,
            'daftar' => $daftar->map(fn (Pengetahuan $c) => $this->ringkas($c, $kueri, $terpilih)),
            'baca' => $terpilih ? $this->baca($terpilih, $pengguna) : null,
        ];
    }

    private function ringkas(Pengetahuan $c, array $kueri, ?Pengetahuan $terpilih): array
    {
        return [
            'judul' => $c->judul,
            'url' => route('catatan.show', ['pengetahuan' => $c] + $kueri),
            'ikon' => self::ikon($c),
            'jenis' => self::JENIS[$c->jenis],
            'sop' => $c->jenis === 'sop',
            'kategori' => $c->kategori,
            'diubah' => 'Diubah '.self::tanggal($c->updated_at, false),
            'terpilih' => $terpilih !== null && $terpilih->id === $c->id,
        ];
    }

    private function baca(Pengetahuan $c, $pengguna): array
    {
        $c->loadMissing(['penulis', 'pengubah']);
        $layar = Menu::layar($c->terkait_layar);

        $oleh = 'Ditulis '.($c->penulis?->nama ?? '-').'.';
        $oleh .= $c->pengubah && $c->pengubah->id !== $c->penulis?->id
            ? ' Diubah '.$c->pengubah->nama.', '.self::tanggal($c->updated_at, true).'.'
            : ' Diubah '.self::tanggal($c->updated_at, true).'.';

        return [
            'model' => $c,
            'judul' => $c->judul,
            'jenis' => self::JENIS[$c->jenis],
            'sop' => $c->jenis === 'sop',
            'kategori' => $c->kategori,
            'oleh' => $oleh,
            'blok' => IsiCatatan::urai($c->isi),
            'layar' => $layar ? $layar + ['bisa' => $layar['url'] && Menu::bolehDibuka($layar['kunci'], $pengguna)] : null,
            'bisaUbah' => Gate::forUser($pengguna)->allows('update', $c),
        ];
    }

    /** Ikon item daftar: tanya jawab "question"; SOP mengikuti ikon layar terkait. */
    public static function ikon(Pengetahuan $c): string
    {
        if ($c->jenis === 'faq') {
            return 'question';
        }

        return Menu::layar($c->terkait_layar)['ikon'] ?? 'book-open-text';
    }

    /** "3 Des" (tahun ini) atau "3 Des 2025"; lengkap: "3 Des 2026". */
    private static function tanggal(?Carbon $waktu, bool $lengkap): string
    {
        if ($waktu === null) {
            return '-';
        }
        $waktu = $waktu->copy()->locale('id');

        return $lengkap || ! $waktu->isCurrentYear() ? $waktu->translatedFormat('j M Y') : $waktu->translatedFormat('j M');
    }

    private function dataForm(?Pengetahuan $c): array
    {
        return [
            'catatan' => $c,
            'opsiKategori' => Pengetahuan::query()->select('kategori')->groupBy('kategori')->orderByRaw('MIN(id)')->pluck('kategori')->all(),
            'opsiLayar' => Menu::layarTerkait(),
            'nilai' => [
                'jenis' => $c?->jenis ?? 'sop',
                'kategori' => $c?->kategori,
                'terkait_layar' => $c?->terkait_layar,
                'judul' => $c?->judul,
                'isi' => $c?->isi,
            ],
        ];
    }
}
