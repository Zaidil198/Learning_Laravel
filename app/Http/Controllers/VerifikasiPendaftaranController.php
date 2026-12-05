<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\PendaftaranMahasiswa;
use App\Services\NimGeneratedService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class VerifikasiPendaftaranController extends Controller
{
    private const PER_PAGE = 10;

    public function __construct(private NimGeneratedService $nimGenerated) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');

        $pendaftaran = PendaftaranMahasiswa::with(['user', 'kelas', 'verifikator'])
            ->when(
                in_array($status, [
                    PendaftaranMahasiswa::STATUS_MENUNGGU,
                    PendaftaranMahasiswa::STATUS_DITERIMA,
                    PendaftaranMahasiswa::STATUS_DITOLAK,
                ], true),
                fn ($query) => $query->where('status', $status)
            )
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
            ->withQueryString();
        
        return view('pendaftaran.index', [
            'pendaftaran' => $pendaftaran,
            'status' => $status,
            'jumlahPerStatus' => [
                PendaftaranMahasiswa::STATUS_MENUNGGU => PendaftaranMahasiswa::where('status', PendaftaranMahasiswa::STATUS_MENUNGGU)->count(),
                PendaftaranMahasiswa::STATUS_DITERIMA => PendaftaranMahasiswa::where('status', PendaftaranMahasiswa::STATUS_DITERIMA)->count(),
                PendaftaranMahasiswa::STATUS_DITOLAK => PendaftaranMahasiswa::where('status', PendaftaranMahasiswa::STATUS_DITOLAK)->count(),
        ]
    ]);
    }

    public function show (PendaftaranMahasiswa $pendaftaran): View
    {
        $pendaftaran->load(['user', 'kelas', 'verifikator']);

        return view('pendaftaran.show', compact('pendaftaran'));
    }

    public function setujui(Request $request, PendaftaranMahasiswa $pendaftaran): RedirectResponse
    {
        if ($pendaftaran->status !== PendaftaranMahasiswa::STATUS_MENUNGGU) {
            return redirect()
                ->route('pendaftaran.show', $pendaftaran)
                ->with('error', "Pendaftaran ini sudah diverifikasi sebelumnya.");
        }

        if (! $Pendaftaran->kelas_id) {
            return redirect()
                ->route('pendaftaran.show', $pendaftaran)
                ->with('error', "Kelas ini sudah diverifikasi sebelumnya.");
        }

        try {
            $mahasiswa = DB::transaction(function () use ($request, $pendaftaran): Mahasiswa {
                $nim = $this->nimGenerated->generate($pendaftaran->kelas);

                $mahasiswa = Mahasiswa::create([
                    'nim' => $nim,
                    'nama' => $pendaftaran->nama_lengkap,
                    'jurusan' => $pendaftaran->program_studi,
                    'email' => $pendaftaran->user->email,
                    'angkatan' => $pendaftaran->kelas->angkatan,
                    'kelas_id' => $pendaftaran->kelas_id,
                    'foto' => $this->salinFoto($pendaftaran->foto),
                ]);

                $pendaftaran->update([
                    'status' => PendaftaranMahasiswa::STATUS_DITERIMA,
                    'verifikator_id' => auth()->id(),
                ]);

                return $mahasiswa;
            });
        } catch (RuntimeException $e) {
            return redirect()
                ->route('pendaftaran.show', $pendaftaran)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pendaftaran.show', $pendaftaran)
            ->with('success', "Pendaftaran berhasil disetujui. NIM {$mahasiswa->nim}");
    }
    
    public function tolak(Request $request, PendaftaranMahasiswa $pendaftaran): RedirectResponse
    {
        if ($pendaftaran->status !== PendaftaranMahasiswa::STATUS_MENUNGGU) {
            return redirect()
                ->route('pendaftaran.show', $pendaftaran)
                ->with('error', "Pendaftaran ini sudah diverifikasi sebelumnya.");
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:500'],
        ], [
            'catatan_verifikasi.required' => 'Catatan verifikasi wajib diisi.',
            'catatan_verifikasi.max' => 'Catatan verifikasi maksimal 500 karakter.',
        ]);

        $pendaftaran->update([
            'status' => PendaftaranMahasiswa::STATUS_DITOLAK,
            'catatan_verifikasi' => $validated['catatan_verifikasi'],
            'diverifikasi_oleh' => $request->user()->id,
            'diverifikasi_pada' => now(),
        ]);

        return redirect()
            ->route('pendaftaran.show', $pendaftaran)
            ->with('success', "Pendaftaran ditolak.");
    }

    private function salinFoto(?string $foto): ?string
    {
        if (! $foto || ! Storage::disk('public')->exists($foto)) {
            return null;
        }

        $tujuan = 'mahasiswa/'.basename($foto);

        Storage::disk('public')->copy($foto, $tujuan);

        return $tujuan;
    }
}
