<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use Illuminate\Database\Seeder;

class JadwalKuliahSeeder extends Seeder
{
    public function run(): void
    {
        $kelas = Kelas::orderBy('id')->get();
        $mataKuliah = MataKuliah::orderBy('id')->get();
        $dosen = Dosen::orderBy('id')->get();
        $ruangan = Ruangan::orderBy('id')->get();

        if ($kelas->isEmpty() || $mataKuliah->isEmpty() || $dosen->isEmpty() || $ruangan->isEmpty()) {
            $this->command?->warn('Data kelas, mata kuliah, dosen, atau ruangan masih kosong. Jadwal kuliah dilewati.');
            return;
        }

        $slotJadwal = [
            ['hari' => 'Senin',  'jam_mulai' => '08:00:00', 'jam_selesai' => '10:30:00'],
            ['hari' => 'Senin',  'jam_mulai' => '13:00:00', 'jam_selesai' => '15:30:00'],
            ['hari' => 'Selasa', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:30:00'],
            ['hari' => 'Rabu',   'jam_mulai' => '10:30:00', 'jam_selesai' => '13:00:00'],
            ['hari' => 'Kamis',  'jam_mulai' => '08:00:00', 'jam_selesai' => '10:30:00'],
            ['hari' => 'Jumat',  'jam_mulai' => '08:30:00', 'jam_selesai' => '11:00:00'],
        ];

        foreach ($kelas as $indexKelas => $kls) {
            foreach ($mataKuliah->take(4) as $indexMk => $mk) {
                $slot = $slotJadwal[($indexKelas + $indexMk) % count($slotJadwal)];
                $dsn = $dosen[$indexMk % $dosen->count()];
                $rng = $ruangan[($indexKelas + $indexMk) % $ruangan->count()];

                JadwalKuliah::firstOrCreate(
                    [
                        'kelas_id' => $kls->id,
                        'mata_kuliah_id' => $mk->id,
                    ],
                    [
                        'dosen_id' => $dsn->id,
                        'ruangan_id' => $rng->id,
                        'hari' => $slot['hari'],
                        'jam_mulai' => $slot['jam_mulai'],
                        'jam_selesai' => $slot['jam_selesai'],
                    ]
                );
            }
        }
    }
}