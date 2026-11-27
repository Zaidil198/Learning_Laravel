<?php

namespace App\Http\Controllers;

use App\Models\JadwalKuliah;
use App\Models\Krs;
use App\Models\KrsDraft;
use App\Models\MataKuliah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KrsController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $tahunAkademik = config('krs.tahun_akademik');
        $semester = config('krs.semester');
        $maxSks = (int) $request->session()->get('krs.max_sks', config('krs.max_sks'));

        if ($request->has('q')) {
            $filter = trim((string) $request->query('q'));
            if ($filter === '') {
                $request->session()->forget('krs.filter');
            } else {
                $request->session()->put('krs.filter', $filter);
            }
        } else {
            $filter = $request->session()->get('krs.filter', '');
        }

        $queryMk = MataKuliah::orderBy('semester')->orderBy('kode');
        if ($filter !== '') {
            $queryMk->where(function ($q) use ($filter) {
                $q->where('kode', 'like', "%{$filter}%")
                  ->orWhere('nama_mata_kuliah', 'like', "%{$filter}%");
            });
        }

        $drafts = KrsDraft::with('mataKuliah.jadwalKuliah.dosen')
            ->where('user_id', $userId)
            ->get();

        $items = [];
        foreach ($drafts as $draft) {
            $mk = $draft->mataKuliah;
            if (!$mk) {
                continue;
            }
            $jadwal = $mk->jadwalKuliah->first();
            $items[$mk->id] = [
                'id' => $mk->id,
                'kode' => $mk->kode,
                'nama_mata_kuliah' => $mk->nama_mata_kuliah,
                'sks' => $mk->sks,
                'dosen_id' => $jadwal?->dosen_id,
                'nama_dosen' => $jadwal?->dosen?->nama ?? 'Belum ditentukan',
            ];
        }

        $tersimpan = Krs::with('mataKuliah')
            ->where('user_id', $userId)
            ->where('tahun_akademik', $tahunAkademik)
            ->where('semester', $semester)
            ->orderBy('id')
            ->get();

        return view('krs.index', [
            'mataKuliah' => $queryMk->get(),
            'filter' => $filter,
            'items' => $items,
            'totalSks' => array_sum(array_column($items, 'sks')),
            'sksTersimpan' => $this->sksTersimpan($request),
            'maxSks' => $maxSks,
            'tersimpan' => $tersimpan,
            'tahunAkademik' => $tahunAkademik,
            'semester' => $semester,
        ]);
    }

    public function add(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $userId = $request->user()->id;
        $maxSks = (int) $request->session()->get('krs.max_sks', config('krs.max_sks'));

        // Cek duplikat di tabel krs_draft
        if (KrsDraft::where('user_id', $userId)->where('mata_kuliah_id', $mataKuliah->id)->exists()) {
            return back()->with('error', "{$mataKuliah->nama_mata_kuliah} sudah ada di keranjang KRS.");
        }

        // Cek sudah tersimpan permanen di tabel krs
        if ($this->sudahTersimpan($request, $mataKuliah)) {
            return back()->with('error', "{$mataKuliah->nama_mata_kuliah} sudah tersimpan di KRS.");
        }

        if ($pesanBentrok = $this->cekBentrokJadwal($request, $mataKuliah)) {
            return back()->with('error', $pesanBentrok);
        }

        // Hitung total SKS tersimpan + SKS di krs_draft
        $sksDraft = (int) KrsDraft::join('mata_kuliah', 'mata_kuliah.id', '=', 'krs_draft.mata_kuliah_id')
            ->where('krs_draft.user_id', $userId)
            ->sum('mata_kuliah.sks');

        $totalSks = $this->sksTersimpan($request) + $sksDraft;

        if ($totalSks + $mataKuliah->sks > $maxSks) {
            return back()->with('error', "Total SKS melebihi batas {$maxSks} SKS. Hapus mata kuliah lain terlebih dahulu.");
        }

        KrsDraft::create([
            'user_id' => $userId,
            'mata_kuliah_id' => $mataKuliah->id,
        ]);

        return back()->with('success', "{$mataKuliah->nama_mata_kuliah} ({$mataKuliah->sks} SKS) ditambahkan ke draft KRS.");
    }

    public function remove(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        KrsDraft::where('user_id', $request->user()->id)
            ->where('mata_kuliah_id', $mataKuliah->id)
            ->delete();

        return back()->with('success', "{$mataKuliah->nama_mata_kuliah} dihapus dari draft KRS.");
    }

    public function clear(Request $request): RedirectResponse
    {
        KrsDraft::where('user_id', $request->user()->id)->delete();

        return back()->with('success', 'Keranjang draft KRS dikosongkan.');
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;
        $drafts = KrsDraft::where('user_id', $userId)->get();

        if ($drafts->isEmpty()) {
            return back()->with('error', 'Keranjang KRS masih kosong. Tambahkan mata kuliah terlebih dahulu.');
        }

        $tahunAkademik = config('krs.tahun_akademik');
        $semester = config('krs.semester');

        DB::transaction(function () use ($userId, $drafts, $tahunAkademik, $semester): void {
            foreach ($drafts as $draft) {
                Krs::firstOrCreate([
                    'user_id' => $userId,
                    'mata_kuliah_id' => $draft->mata_kuliah_id,
                    'tahun_akademik' => $tahunAkademik,
                    'semester' => $semester,
                ]);
            }

            KrsDraft::where('user_id', $userId)->delete();
        });

        $jumlah = $drafts->count();

        return redirect()
            ->route('krs.index')
            ->with('success', "KRS berhasil disimpan ({$jumlah} mata kuliah). Draft keranjang sudah dikosongkan.");
    }

    public function setMaxSks(Request $request): RedirectResponse
    {
        $maxSks = (int) $request->input('max_sks', config('krs.max_sks'));
        $request->session()->put('krs.max_sks', $maxSks);

        return back()->with('success', "Batas maksimal SKS diubah menjadi {$maxSks} SKS.");
    }

    public function duplicateLastSemester(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;
        $tahunSekarang = config('krs.tahun_akademik');
        $semesterSekarang = config('krs.semester');

        if ($semesterSekarang === 'Genap') {
            $tahunLalu = $tahunSekarang;
            $semesterLalu = 'Ganjil';
        } else {
            [$awal, $akhir] = explode('/', $tahunSekarang);
            $tahunLalu = ((int) $awal - 1) . '/' . ((int) $akhir - 1);
            $semesterLalu = 'Genap';
        }

        $krsLalu = Krs::with('mataKuliah')
            ->where('user_id', $userId)
            ->where('tahun_akademik', $tahunLalu)
            ->where('semester', $semesterLalu)
            ->get();

        if ($krsLalu->isEmpty()) {
            return back()->with('error', "Tidak ada data KRS pada periode lalu ({$tahunLalu} {$semesterLalu}).");
        }

        $sksDraft = (int) KrsDraft::join('mata_kuliah', 'mata_kuliah.id', '=', 'krs_draft.mata_kuliah_id')
            ->where('krs_draft.user_id', $userId)
            ->sum('mata_kuliah.sks');

        $totalSks = $this->sksTersimpan($request) + $sksDraft;
        $maxSks = (int) $request->session()->get('krs.max_sks', config('krs.max_sks'));
        $berhasil = 0;

        foreach ($krsLalu as $row) {
            $mk = $row->mataKuliah;
            if (!$mk || $this->sudahTersimpan($request, $mk)) {
                continue;
            }
            if (KrsDraft::where('user_id', $userId)->where('mata_kuliah_id', $mk->id)->exists()) {
                continue;
            }
            if ($totalSks + $mk->sks > $maxSks) {
                break;
            }
            if ($this->cekBentrokJadwal($request, $mk) !== null) {
                continue;
            }

            KrsDraft::create([
                'user_id' => $userId,
                'mata_kuliah_id' => $mk->id,
            ]);

            $totalSks += $mk->sks;
            $berhasil++;
        }

        return back()->with('success', "{$berhasil} mata kuliah dari periode {$tahunLalu} ({$semesterLalu}) disalin ke keranjang draft.");
    }

    private function cekBentrokJadwal(Request $request, MataKuliah $kandidat): ?string
    {
        $jadwalKandidat = $kandidat->jadwalKuliah()->get();
        if ($jadwalKandidat->isEmpty()) {
            return null;
        }

        $userId = $request->user()->id;

        $idDraft = KrsDraft::where('user_id', $userId)
            ->pluck('mata_kuliah_id')
            ->toArray();

        $idTersimpan = Krs::where('user_id', $userId)
            ->where('tahun_akademik', config('krs.tahun_akademik'))
            ->where('semester', config('krs.semester'))
            ->pluck('mata_kuliah_id')
            ->toArray();

        $semuaId = array_unique(array_merge($idDraft, $idTersimpan));
        if (empty($semuaId)) {
            return null;
        }

        $jadwalEksisting = JadwalKuliah::with('mataKuliah')
            ->whereIn('mata_kuliah_id', $semuaId)
            ->get();

        foreach ($jadwalKandidat as $baru) {
            foreach ($jadwalEksisting as $lama) {
                if (
                    $baru->hari === $lama->hari &&
                    $baru->jam_mulai < $lama->jam_selesai &&
                    $baru->jam_selesai > $lama->jam_mulai
                ) {
                    return "Jadwal bentrok dengan {$lama->mataKuliah->nama_mata_kuliah} ({$lama->hari}, {$lama->jam_mulai} - {$lama->jam_selesai}).";
                }
            }
        }

        return null;
    }

    private function sksTersimpan(Request $request): int
    {
        return (int) Krs::query()
            ->join('mata_kuliah', 'mata_kuliah.id', '=', 'krs.mata_kuliah_id')
            ->where('krs.user_id', $request->user()->id)
            ->where('krs.tahun_akademik', config('krs.tahun_akademik'))
            ->where('krs.semester', config('krs.semester'))
            ->sum('mata_kuliah.sks');
    }

    private function sudahTersimpan(Request $request, MataKuliah $mataKuliah): bool
    {
        return Krs::where('user_id', $request->user()->id)
            ->where('mata_kuliah_id', $mataKuliah->id)
            ->where('tahun_akademik', config('krs.tahun_akademik'))
            ->where('semester', config('krs.semester'))
            ->exists();
    }
}