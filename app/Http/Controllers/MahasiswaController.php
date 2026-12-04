<?php

namespace App\Http\Controllers;

use App\Exports\GenericTableExport;
use App\Models\JadwalKuliah;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Services\ImageUploadService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class MahasiswaController extends Controller
{
    private const EXPORT_HEADINGS_PDF = ['No', 'NIM', 'Nama', 'Jurusan', 'Angkatan', 'Email', 'Kelas'];
    private const EXPORT_HEADINGS_EXCEL = ['No', 'NIM', 'Nama', 'Jurusan', 'Angkatan', 'Email', 'Kelas', 'Foto'];

    public function __construct(private ImageUploadService $imageUpload) {}

    public function index(Request $request)
    {
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $mahasiswa = Mahasiswa::with('kelas')
            ->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', $request->query('kelas_id')))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('mahasiswa.index', compact('mahasiswa', 'kelas'));
    }

    public function show(Mahasiswa $mahasiswa)
    {
        $mahasiswa->load('kelas');

        return view('mahasiswa.show', compact('mahasiswa'));
    }

    public function create()
    {
        $kelas = Kelas::orderBy('nama_kelas')->get();

        return view('mahasiswa.create', compact('kelas'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateMahasiswa($request);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $this->imageUpload->store($request->file('foto'));
        }

        Mahasiswa::create($validated);

        return redirect()->route('mahasiswa.index')->with('success', 'Data mahasiswa berhasil ditambahkan.');
    }

    public function edit(Mahasiswa $mahasiswa)
    {
        $kelas = Kelas::orderBy('nama_kelas')->get();

        return view('mahasiswa.edit', compact('mahasiswa', 'kelas'));
    }

    public function update(Request $request, Mahasiswa $mahasiswa)
    {
        $validated = $this->validateMahasiswa($request, $mahasiswa);
        $fotoLama = $mahasiswa->foto;

        if ($request->hasFile('foto')) {
            $validated['foto'] = $this->imageUpload->store($request->file('foto'));
        }

        $mahasiswa->update($validated);

        if ($request->hasFile('foto')) {
            $this->imageUpload->delete($fotoLama);
        }

        return redirect()->route('mahasiswa.index')->with('success', 'Data mahasiswa berhasil diubah.');
    }

    public function destroy(Mahasiswa $mahasiswa)
    {
        $this->imageUpload->delete($mahasiswa->foto);
        $mahasiswa->delete();

        return redirect()->route('mahasiswa.index')->with('success', 'Data mahasiswa berhasil dihapus.');
    }

    public function exportPdf(Request $request): Response
    {
        $mahasiswa = $this->queryMahasiswaExport($request)->get();

        return Pdf::loadView('exports.table', [
            'title' => 'Data Mahasiswa',
            'subtitle' => $mahasiswa->count().' mahasiswa',
            'headings' => self::EXPORT_HEADINGS_PDF,
            'rows' => $this->mahasiswaRowsPdf($mahasiswa),
            'printedBy' => auth()->user()->name,
        ])->setPaper('a4', 'landscape')->download('data-mahasiswa.pdf');
    }

    public function exportExcel(Request $request): Response
    {
        $mahasiswa = $this->queryMahasiswaExport($request)->get();

        return Excel::download(
            new GenericTableExport(self::EXPORT_HEADINGS_EXCEL, $this->mahasiswaRowsExcel($mahasiswa)),
            'data-mahasiswa.xlsx'
        );
    }

    public function kartu(Mahasiswa $mahasiswa): Response
    {
        $mahasiswa->load('kelas');

        return Pdf::loadView('exports.kartu-mahasiswa', [
            'mahasiswa' => $mahasiswa,
            'fotoDataUri' => $this->fotoDataUri($mahasiswa->foto),
        ])->setPaper([0, 0, 255.12, 170.08], 'portrait')
            ->download('kartu-mahasiswa-'.$mahasiswa->nim.'.pdf');
    }

    public function mahasiswaJadwal(Mahasiswa $mahasiswa): Response
    {
        $mahasiswa->load('kelas');

        $jadwal = JadwalKuliah::with(['mataKuliah', 'dosen', 'ruangan'])
            ->where('kelas_id', $mahasiswa->kelas_id)
            ->get()
            ->sortBy(fn (JadwalKuliah $item) => [
                array_search($item->hari, JadwalKuliah::HARI, true),
                substr($item->jam_mulai, 0, 5),
            ])
            ->values();

        return Pdf::loadView('exports.mahasiswa-jadwal', compact('mahasiswa', 'jadwal'))
            ->setPaper('a4', 'portrait')
            ->download('jadwal-mahasiswa-'.$mahasiswa->nim.'.pdf');
    }

    private function queryMahasiswaExport(Request $request): Builder
    {
        return Mahasiswa::with('kelas')
            ->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', $request->query('kelas_id')))
            ->orderBy('id');
    }

    private function mahasiswaRowsPdf(Collection $mahasiswa): array
    {
        return $mahasiswa->values()
            ->map(fn (Mahasiswa $item, int $index) => [
                $index + 1,
                $item->nim,
                $item->nama,
                $item->jurusan,
                $item->angkatan,
                $item->email ?? '-',
                $item->kelas->nama_kelas ?? '-',
            ])
            ->all();
    }

    private function mahasiswaRowsExcel(Collection $mahasiswa): array
    {
        return $mahasiswa->values()
            ->map(fn (Mahasiswa $item, int $index) => [
                $index + 1,
                $item->nim,
                $item->nama,
                $item->jurusan,
                $item->angkatan,
                $item->email ?? '-',
                $item->kelas->nama_kelas ?? '-',
                $item->foto ? Storage::disk('public')->url($item->foto) : '-',
            ])
            ->all();
    }

    private function fotoDataUri(?string $foto): ?string
    {
        if (! $foto || ! Storage::disk('public')->exists($foto)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($foto) ?: 'image/webp';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($foto));
    }

    private function validateMahasiswa(Request $request, ?Mahasiswa $mahasiswa = null): array
    {
        return $request->validate([
            'nim' => ['required', 'string', 'max:20', Rule::unique('mahasiswa', 'nim')->ignore($mahasiswa)],
            'nama' => ['required', 'string', 'max:100'],
            'jurusan' => ['required', 'string', 'max:100'],
            'angkatan' => ['required', 'integer', 'min:2000', 'max:2099'],
            'email' => ['nullable', 'email', 'max:100'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}