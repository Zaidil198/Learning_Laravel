<?php

namespace App\Http\Controllers;

use App\Exports\GenericTableExport;
use App\Models\Dosen;
use App\Services\ImageUploadService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class DosenController extends Controller
{
    private const EXPORT_HEADINGS = ['No', 'NIDN', 'Nama', 'Bidang Keahlian', 'Email', 'No. Telepon'];

    public function __construct(private ImageUploadService $imageUpload) {}

    public function index()
    {
        $dosen = Dosen::orderBy('id')->paginate(10);

        return view('dosen.index', compact('dosen'));
    }

    public function create()
    {
        return view('dosen.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateDosen($request);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $this->imageUpload->store($request->file('foto'));
        }

        Dosen::create($validated);

        return redirect()->route('dosen.index')->with('success', 'Data dosen berhasil ditambahkan.');
    }

    public function edit(Dosen $dosen)
    {
        return view('dosen.edit', compact('dosen'));
    }

    public function update(Request $request, Dosen $dosen)
    {
        $validated = $this->validateDosen($request, $dosen);
        $fotoLama = $dosen->foto;

        if ($request->hasFile('foto')) {
            $validated['foto'] = $this->imageUpload->store($request->file('foto'));
        }

        $dosen->update($validated);

        if ($request->hasFile('foto')) {
            $this->imageUpload->delete($fotoLama);
        }

        return redirect()->route('dosen.index')->with('success', 'Data dosen berhasil diubah.');
    }

    public function destroy(Dosen $dosen)
    {
        $this->imageUpload->delete($dosen->foto);
        $dosen->delete();

        return redirect()->route('dosen.index')->with('success', 'Data dosen berhasil dihapus.');
    }

    public function exportPdf(): Response
    {
        $dosen = Dosen::orderBy('id')->get();

        return Pdf::loadView('exports.table', [
            'title' => 'Data Dosen',
            'subtitle' => $dosen->count().' dosen',
            'headings' => self::EXPORT_HEADINGS,
            'rows' => $this->dosenRows($dosen),
            'printedBy' => auth()->user()->name,
        ])->setPaper('a4', 'landscape')->download('data-dosen.pdf');
    }

    public function exportExcel(): Response
    {
        $dosen = Dosen::orderBy('id')->get();

        return Excel::download(
            new GenericTableExport(self::EXPORT_HEADINGS, $this->dosenRows($dosen)),
            'data-dosen.xlsx'
        );
    }

    private function dosenRows(Collection $dosen): array
    {
        return $dosen->values()
            ->map(fn (Dosen $item, int $index) => [
                $index + 1,
                $item->nidn,
                $item->nama,
                $item->bidang_keahlian ?? '-',
                $item->email ?? '-',
                $item->no_telepon ?? '-',
            ])
            ->all();
    }

    private function validateDosen(Request $request, ?Dosen $dosen = null): array
    {
        return $request->validate([
            'nidn' => ['required', 'string', 'max:20', Rule::unique('dosen', 'nidn')->ignore($dosen)],
            'nama' => ['required', 'string', 'max:100'],
            'bidang_keahlian' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:100'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nidn.required' => 'NIDN wajib diisi.',
            'nidn.unique' => 'NIDN sudah digunakan.',
            'nama.required' => 'Nama wajib diisi.',
            'bidang_keahlian.required' => 'Bidang Keahlian wajib diisi.',
            'foto.image' => 'Foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);
    }
}