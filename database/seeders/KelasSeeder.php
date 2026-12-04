<?php

namespace Database\Seeders;

use App\Models\Kelas;
use Illuminate\Database\Seeder;

class KelasSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['nama_kelas' => 'ASE-11', 'jurusan' => 'Application Software Engineering', 'angkatan' => 2026],
            ['nama_kelas' => 'ASE-12', 'jurusan' => 'Application Software Engineering', 'angkatan' => 2026],
            ['nama_kelas' => 'IK-11',  'jurusan' => 'Informatika Komputer', 'angkatan' => 2026],
            ['nama_kelas' => 'KA-11',  'jurusan' => 'Komputerisasi Akuntansi', 'angkatan' => 2026],
        ];

        foreach ($data as $item) {
            Kelas::firstOrCreate(
                ['nama_kelas' => $item['nama_kelas']],
                $item
            );
        }
    }
}