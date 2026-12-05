<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Mahasiswa;
use RuntimeException;

class NimGeneratedService
{
    public function generate(Kelas $kelas): string
    {
        if (blank($kelas->kode_nim)) {
            throw new RuntimeException(
                "Kelas {$kelas->nama_kelas} belum memiliki kode NIM. Lengkapi terlebih dahulu di menu kelas."
            );
        }
    }

    $prefix = $kelas->angkatan.$kelas->kode_nim;

    $nimTerakhir = Mahasiswa::where('nim', 'like', $prefix.'%')
        ->orderByDesc('nim')
        ->value('nim');

    $urutan = $nimTerakhir ? (int) substr($nimTerakhir, strlen($prefix)) + 1 : 1;

    return $prefix.str_pad($urutan, 3, '0', STR_PAD_LEFT);
}
