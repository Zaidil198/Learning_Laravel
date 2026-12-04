<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $mahasiswaUser;
    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $menuMahasiswa = Permission::create(['name' => 'menu-mahasiswa']);
        $menuDosen = Permission::create(['name' => 'menu-dosen']);
        $menuJadwal = Permission::create(['name' => 'menu-jadwal-kuliah']);
        $menuKrs = Permission::create(['name' => 'menu-krs']);

        $adminRole = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo([$menuMahasiswa, $menuDosen, $menuJadwal, $menuKrs]);

        $mahasiswaRole = Role::create(['name' => 'mahasiswa', 'guard_name' => 'web']);
        $mahasiswaRole->givePermissionTo([$menuMahasiswa, $menuKrs]);

        $this->admin = User::factory()->create(['name' => 'Admin Akademik']);
        $this->admin->assignRole('admin');

        $this->mahasiswaUser = User::factory()->create(['name' => 'Mahasiswa KRS']);
        $this->mahasiswaUser->assignRole('mahasiswa');

        $kelas = Kelas::create([
            'nama_kelas' => 'ASE-11',
            'jurusan' => 'Application Software Engineering',
            'angkatan' => 2026,
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'nim' => '20260001',
            'nama' => 'Budi Santoso',
            'jurusan' => 'Application Software Engineering',
            'angkatan' => 2026,
            'email' => 'budi@example.com',
            'kelas_id' => $kelas->id,
        ]);

        $dosen = Dosen::create([
            'nidn' => '04112233',
            'nama' => 'Dr. Andi Wijaya',
            'bidang_keahlian' => 'Rekayasa Perangkat Lunak',
            'email' => 'andi@example.com',
            'no_telepon' => '08123456789',
        ]);

        $mk = MataKuliah::create([
            'kode' => 'IF101',
            'nama_mata_kuliah' => 'Pemrograman Web',
            'sks' => 3,
            'semester' => 1,
        ]);

        $ruangan = Ruangan::create([
            'kode_ruangan' => 'R101',
            'nama' => 'Lab Komputer 1',
            'gedung' => 'Gedung A',
            'kapasitas' => 30,
        ]);

        JadwalKuliah::create([
            'kelas_id' => $kelas->id,
            'mata_kuliah_id' => $mk->id,
            'dosen_id' => $dosen->id,
            'ruangan_id' => $ruangan->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:30:00',
        ]);
    }

    public function test_admin_bisa_export_semua_mahasiswa_pdf(): void
    {
        $response = $this->actingAs($this->admin)->get(route('mahasiswa.export-pdf'));

        $response->assertOk();
        $response->assertDownload('data-mahasiswa.pdf');
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_bisa_export_semua_mahasiswa_excel(): void
    {
        $response = $this->actingAs($this->admin)->get(route('mahasiswa.export-excel'));

        $response->assertOk();
        $response->assertDownload('data-mahasiswa.xlsx');
    }

    public function test_admin_bisa_export_dosen_pdf_dan_excel(): void
    {
        $this->actingAs($this->admin)
            ->get(route('dosen.export-pdf'))
            ->assertOk()
            ->assertDownload('data-dosen.pdf');

        $this->actingAs($this->admin)
            ->get(route('dosen.export-excel'))
            ->assertOk()
            ->assertDownload('data-dosen.xlsx');
    }

    public function test_admin_bisa_mencetak_kartu_mahasiswa(): void
    {
        $response = $this->actingAs($this->admin)->get(route('mahasiswa.kartu', $this->mahasiswa));

        $response->assertOk();
        $response->assertDownload('kartu-mahasiswa-20260001.pdf');
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_bisa_mencetak_mahasiswa_dan_jadwal(): void
    {
        $response = $this->actingAs($this->admin)->get(route('mahasiswa.jadwal', $this->mahasiswa));

        $response->assertOk();
        $response->assertDownload('jadwal-mahasiswa-20260001.pdf');
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_bisa_export_jadwal_kuliah_pdf(): void
    {
        $response = $this->actingAs($this->admin)->get(route('jadwal-kuliah.export-pdf'));

        $response->assertOk();
        $response->assertDownload('data-jadwal-kuliah.pdf');
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_bisa_export_jadwal_kuliah_excel(): void
    {
        $response = $this->actingAs($this->admin)->get(route('jadwal-kuliah.export-excel'));

        $response->assertOk();
        $response->assertDownload('data-jadwal-kuliah.xlsx');
    }

    public function test_mahasiswa_bisa_mencetak_krs_sendiri(): void
    {
        $mk = MataKuliah::first();

        Krs::create([
            'user_id' => $this->mahasiswaUser->id,
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);

        $response = $this->actingAs($this->mahasiswaUser)->get(route('krs.cetak'));

        $response->assertOk();
        $response->assertDownload('krs-'.$this->mahasiswaUser->id.'.pdf');
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_cetak_krs_ditolak_jika_belum_ada_data(): void
    {
        $response = $this->actingAs($this->mahasiswaUser)->get(route('krs.cetak'));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_mahasiswa_biasa_tidak_boleh_export_data_master(): void
    {
        $this->actingAs($this->mahasiswaUser)
            ->get(route('mahasiswa.export-pdf'))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login_saat_mencetak_krs(): void
    {
        $this->get(route('krs.cetak'))
            ->assertRedirect(route('login'));
    }

    public function test_tamu_diarahkan_ke_login_saat_export_mahasiswa_excel(): void
    {
        $this->get(route('mahasiswa.export-excel'))
            ->assertRedirect(route('login'));
    }
}