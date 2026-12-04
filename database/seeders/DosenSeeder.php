<?php

namespace Database\Seeders;

use App\Models\Dosen;
use Illuminate\Database\Seeder;

class DosenSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'nidn' => '0411018501',
                'nama' => 'Dr. Budi Santoso, M.Kom.',
                'bidang_keahlian' => 'Rekayasa Perangkat Lunak',
                'email' => 'budi.santoso@kampus.ac.id',
                'no_telepon' => '081234567801',
            ],
            [
                'nidn' => '0415048802',
                'nama' => 'Siti Aminah, S.T., M.T.',
                'bidang_keahlian' => 'Basis Data & Sistem Informasi',
                'email' => 'siti.aminah@kampus.ac.id',
                'no_telepon' => '081234567802',
            ],
            [
                'nidn' => '0422099003',
                'nama' => 'Ahmad Fauzi, M.Cs.',
                'bidang_keahlian' => 'Pemrograman Web & Mobile',
                'email' => 'ahmad.fauzi@kampus.ac.id',
                'no_telepon' => '081234567803',
            ],
            [
                'nidn' => '0408128704',
                'nama' => 'Rina Kartika, S.Kom., M.M.',
                'bidang_keahlian' => 'Manajemen Proyek TI',
                'email' => 'rina.kartika@kampus.ac.id',
                'no_telepon' => '081234567804',
            ],
        ];

        foreach ($data as $item) {
            Dosen::updateOrCreate(
                ['nidn' => $item['nidn']],
                $item
            );
        }
    }
}