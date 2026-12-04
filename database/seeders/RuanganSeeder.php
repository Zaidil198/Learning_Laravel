<?php

namespace Database\Seeders;

use App\Models\Ruangan;
use Illuminate\Database\Seeder;

class RuanganSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'kode_ruangan' => 'LAB-01',
                'nama' => 'Laboratorium Komputer 1',
                'gedung' => 'Gedung A',
                'kapasitas' => 35,
            ],
            [
                'kode_ruangan' => 'LAB-02',
                'nama' => 'Laboratorium Komputer 2',
                'gedung' => 'Gedung A',
                'kapasitas' => 35,
            ],
            [
                'kode_ruangan' => 'R-201',
                'nama' => 'Ruang Teori 201',
                'gedung' => 'Gedung B',
                'kapasitas' => 40,
            ],
            [
                'kode_ruangan' => 'R-202',
                'nama' => 'Ruang Teori 202',
                'gedung' => 'Gedung B',
                'kapasitas' => 40,
            ],
        ];

        foreach ($data as $item) {
            Ruangan::updateOrCreate(
                ['kode_ruangan' => $item['kode_ruangan']],
                $item
            );
        }
    }
}