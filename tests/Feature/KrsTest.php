<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsDraft;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KrsTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['name' => 'mahasiswa', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create(['name' => 'menu-krs']));

        $this->mahasiswa = User::factory()->create();
        $this->mahasiswa->assignRole('mahasiswa');
    }

    public function test_mahasiswa_bisa_menambah_mata_kuliah_ke_draft(): void
    {
        $mataKuliah = MataKuliah::create([
            'kode' => 'IF101',
            'nama_mata_kuliah' => 'Algoritma dan Pemrograman',
            'sks' => 3,
            'semester' => 1,
        ]);

        $response = $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', $mataKuliah));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('krs_draft', [
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $mataKuliah->id,
        ]);
    }

    public function test_mata_kuliah_yang_sama_tidak_bisa_ditambahkan_dua_kali(): void
    {
        $mataKuliah = MataKuliah::create([
            'kode' => 'IF102',
            'nama_mata_kuliah' => 'Dasar Sistem Komputer',
            'sks' => 2,
            'semester' => 1,
        ]);

        $this->actingAs($this->mahasiswa)->post(route('krs.add', $mataKuliah));

        $response = $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', $mataKuliah));

        $response->assertSessionHas('error');
        $this->assertSame(1, KrsDraft::where('user_id', $this->mahasiswa->id)->count());
    }

    public function test_total_sks_tidak_boleh_melebihi_batas(): void
    {
        config(['krs.max_sks' => 4]);

        $mkPertama = MataKuliah::create([
            'kode' => 'IF103',
            'nama_mata_kuliah' => 'Matematika Diskrit',
            'sks' => 3,
            'semester' => 1,
        ]);

        $mkKedua = MataKuliah::create([
            'kode' => 'IF104',
            'nama_mata_kuliah' => 'Praktikum',
            'sks' => 2,
            'semester' => 1,
        ]);

        KrsDraft::create([
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $mkPertama->id,
        ]);

        $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', $mkKedua))
            ->assertSessionHas('error');
    }

    // Soal 6: Memastikan keranjang tidak berubah ketika penambahan ditolak karena batas SKS
    public function test_keranjang_dan_session_tidak_berubah_ketika_penambahan_ditolak_karena_batas_sks(): void
    {
        config(['krs.max_sks' => 4]);

        $mkPertama = MataKuliah::create([
            'kode' => 'IF101',
            'nama_mata_kuliah' => 'Algoritma',
            'sks' => 3,
            'semester' => 1,
        ]);

        $mkKedua = MataKuliah::create([
            'kode' => 'IF102',
            'nama_mata_kuliah' => 'Basis Data',
            'sks' => 3,
            'semester' => 1,
        ]);

        KrsDraft::create([
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $mkPertama->id,
        ]);

        $draftAwal = KrsDraft::where('user_id', $this->mahasiswa->id)
            ->pluck('mata_kuliah_id')
            ->toArray();

        $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', $mkKedua))
            ->assertSessionHas('error');

        $draftSesudah = KrsDraft::where('user_id', $this->mahasiswa->id)
            ->pluck('mata_kuliah_id')
            ->toArray();

        // Buktikan isi keranjang tetap sama persis & session tidak ketambahan item baru
        $this->assertSame($draftAwal, $draftSesudah);
        $this->assertNull(session('krs.items'));
    }

    public function test_batas_sks_menghitung_yang_sudah_tersimpan(): void
    {
        config(['krs.max_sks' => 5]);

        $tersimpan = MataKuliah::create(['kode' => 'IF105', 'nama_mata_kuliah' => 'Kalkulus', 'sks' => 3, 'semester' => 1]);

        Krs::create([
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $tersimpan->id,
            'tahun_akademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);

        $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', MataKuliah::create([
                'kode' => 'IF106',
                'nama_mata_kuliah' => 'Fisika Dasar',
                'sks' => 3,
                'semester' => 1,
            ])))
            ->assertSessionHas('error');

        $this->assertSame(0, KrsDraft::where('user_id', $this->mahasiswa->id)->count());
    }

    public function test_hapus_satu_item_dan_kosongkan_keranjang(): void
    {
        $pertama = MataKuliah::create(['kode' => 'IF201', 'nama_mata_kuliah' => 'Struktur Data', 'sks' => 3, 'semester' => 2]);
        $kedua = MataKuliah::create(['kode' => 'IF202', 'nama_mata_kuliah' => 'Pemrograman Web', 'sks' => 3, 'semester' => 2]);

        $this->actingAs($this->mahasiswa)->post(route('krs.add', $pertama));
        $this->actingAs($this->mahasiswa)->post(route('krs.add', $kedua));

        $this->actingAs($this->mahasiswa)
            ->delete(route('krs.remove', $pertama))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('krs_draft', [
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $pertama->id,
        ]);

        $this->actingAs($this->mahasiswa)
            ->delete(route('krs.clear'))
            ->assertSessionHas('success');

        $this->assertSame(0, KrsDraft::where('user_id', $this->mahasiswa->id)->count());
    }

    public function test_simpan_krs_memindahkan_draft_ke_database(): void
    {
        $mataKuliah = MataKuliah::create([
            'kode' => 'IF203',
            'nama_mata_kuliah' => 'Basis Data',
            'sks' => 3,
            'semester' => 2,
        ]);

        $this->actingAs($this->mahasiswa)->post(route('krs.add', $mataKuliah));

        $this->actingAs($this->mahasiswa)
            ->post(route('krs.store'))
            ->assertRedirect(route('krs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('krs', [
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);
        $this->assertSame(0, KrsDraft::where('user_id', $this->mahasiswa->id)->count());
    }

    public function test_simpan_krs_ditolak_jika_keranjang_kosong(): void
    {
        $this->actingAs($this->mahasiswa)
            ->post(route('krs.store'))
            ->assertSessionHas('error');

        $this->assertSame(0, Krs::count());
    }

    public function test_mata_kuliah_yang_sudah_tersimpan_tidak_bisa_ditambahkan_lagi(): void
    {
        $mataKuliah = MataKuliah::create([
            'kode' => 'IF301',
            'nama_mata_kuliah' => 'Pemrograman Berorientasi Objek',
            'sks' => 3,
            'semester' => 3,
        ]);

        Krs::create([
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $mataKuliah->id,
            'tahun_akademik' => config('krs.tahun_akademik'),
            'semester' => config('krs.semester'),
        ]);

        $this->actingAs($this->mahasiswa)
            ->post(route('krs.add', $mataKuliah))
            ->assertSessionHas('error');
    }

    public function test_halaman_krs_menampilkan_keranjang_dan_krs_tersimpan(): void
    {
        config(['krs.max_sks' => 20]);
        
        $mataKuliah = MataKuliah::create([
            'kode' => 'IF302',
            'nama_mata_kuliah' => 'Jaringan Komputer',
            'sks' => 3,
            'semester' => 3,
        ]);

        KrsDraft::create([
            'user_id' => $this->mahasiswa->id,
            'mata_kuliah_id' => $mataKuliah->id,
        ]);

        $this->actingAs($this->mahasiswa)
            ->get(route('krs.index'))
            ->assertOk()
            ->assertSee('Kartu Rencana Studi')
            ->assertSee('Jaringan Komputer')
            ->assertSee('3 / 20');
    }
}