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

    $prefix = 
}
