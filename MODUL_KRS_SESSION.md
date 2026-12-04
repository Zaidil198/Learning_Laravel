# Modul Pembelajaran: KRS Sementara dengan Session Laravel

<p class="meta"><strong>Project:</strong> <code>belajar-laravel</code> &mdash; Simulasi Penjadwalan Kuliah</p>
<p class="meta"><strong>Stack:</strong> Laravel 12.69.1 &middot; PHP 8.2.12 &middot; MySQL <code>db_ase11</code> &middot; Spatie Laravel Permission</p>
<p class="meta"><strong>Branch:</strong> <code>pertemuan9</code> &middot; <strong>Tanggal:</strong> 21 November 2026</p>
<p class="meta"><strong>Deliverable:</strong> keranjang KRS berbasis session, tabel <code>krs</code>, 5 route, 5 aksi controller, 1 Blade view, seeder mata kuliah, 9 feature test, 5 screenshot, modul HTML mandiri</p>

<div class="note">
<strong>Inti modul:</strong> memakai <em>session</em> sebagai keranjang sementara untuk memilih mata kuliah
&mdash; menambah, menghapus, mengosongkan, dan membatasi total SKS &mdash; lalu memindahkan isi keranjang
ke tabel database saat tombol <strong>Simpan KRS</strong> ditekan. Setelah itu session dibersihkan.
</div>

## Daftar Isi

1. [Pendahuluan](#pendahuluan)
2. [Konsep Dasar Session Laravel](#konsep)
3. [Rancangan Studi Kasus KRS](#rancangan)
4. [Langkah Implementasi](#langkah)
5. [Source Code Lengkap](#source)
6. [Analisa Code](#analisa)
7. [Alur Session & Penyimpanan](#alur)
8. [Screenshot Hasil Program](#screenshot)
9. [Daftar File Baru & Dimodifikasi](#file)
10. [Ringkasan Perintah](#perintah)
11. [Cara Uji & Skenario Test](#uji)
12. [Soal Latihan](#latihan)
13. [Referensi](#referensi)

## 1. Pendahuluan {#pendahuluan}

Di sistem akademik, **KRS (Kartu Rencana Studi)** adalah daftar mata kuliah yang diambil mahasiswa pada
satu semester. Alur nyatanya tidak sekali jadi: mahasiswa membuka daftar mata kuliah, mencentang beberapa,
melihat total SKS, membatalkan yang keliru, lalu menekan *simpan*.

Kalau setiap klik "tambah" langsung ditulis ke database, data setengah jadi akan menumpuk: mahasiswa
menambah 5 mata kuliah lalu berubah pikiran, dan tabel KRS sudah terisi 5 baris yang harus dihapus satu
per satu. Karena itu pola yang umum dipakai adalah **keranjang sementara**:

1. Pilihan mahasiswa ditampung dulu di **session** (bukan database).
2. Session bisa dibatalkan, dikosongkan, atau ditinggal tanpa mengotori tabel.
3. Saat mahasiswa menekan **Simpan KRS**, isi session dipindahkan ke tabel `krs` dalam satu transaksi,
   lalu session dibersihkan.

Pola ini sama seperti keranjang belanja di toko online: *cart* disimpan di session, *order* baru dibuat
saat checkout.

### Tujuan pembelajaran

- Memahami siklus session di Laravel: `get`, `put`, `forget`, `flash`.
- Menyimpan struktur data *array asosiatif* di session, bukan sekadar string.
- Memakai *dot notation* untuk menghapus satu item di dalam array session.
- Membedakan **state sementara** (session) dan **state permanen** (database).
- Memindahkan session ke database secara aman dengan `DB::transaction` + `firstOrCreate`.
- Menerapkan aturan bisnis (batas SKS, duplikat) di sisi server, bukan hanya di tampilan.
- Menulis feature test untuk membuktikan isi session benar-benar berubah.

### Prasyarat

- Project sudah berjalan, login & RBAC Spatie aktif (modul Pertemuan 6&ndash;8).
- CRUD `mata_kuliah` sudah ada; modul ini hanya membaca tabel tersebut.
- Database `db_ase11` bisa diakses dan `php artisan migrate` berjalan normal.

## 2. Konsep Dasar Session Laravel {#konsep}

### 2.1 Session itu apa?

HTTP bersifat *stateless*: server tidak otomatis ingat siapa yang baru saja mengirim request. Session
adalah tempat penyimpanan milik server yang diikat ke browser lewat sebuah cookie (`laravel_session`).
Cookie hanya berisi *ID*; datanya tetap di server.

```
Browser → cookie berisi session_id → server mencari baris session → data ditemukan → request diproses
```

### 2.2 Di mana session disimpan?

Di project ini driver session adalah `database` (lihat `config/session.php` dan `.env`). Artinya setiap
session adalah satu baris pada tabel `sessions` yang dibuat oleh migration bawaan Laravel.

| Setting | Nilai di project ini | Arti |
|---|---|---|
| `SESSION_DRIVER` | `database` | Data session disimpan di tabel `sessions` |
| `SESSION_LIFETIME` | `120` | Session kedaluwarsa setelah 120 menit idle |
| `SESSION_ENCRYPT` | `false` | Payload session tidak dienkripsi |
| `lottery` | `[2, 100]` | 2% request membersihkan session lama |
| `SESSION_DRIVER` saat test | `array` | Diset di `phpunit.xml` & `tests/TestCase.php` |

> **Penting:** karena `SESSION_ENCRYPT=false`, isi session bisa dibaca siapa pun yang punya akses ke
> database. Jangan pernah menyimpan password mentah, token pembayaran, atau data sensitif lain di session.
> Modul registrasi sebelumnya memakai `Crypt::encryptString()` justru karena alasan ini.

### 2.3 API session yang dipakai

| Method | Fungsi | Contoh di project |
|---|---|---|
| `session()->get($key, $default)` | Ambil nilai; default jika belum ada | `get('krs.items', [])` |
| `session()->put($key, $value)` | Simpan nilai (menimpa) | `put('krs.items', $items)` |
| `session()->has($key)` | Cek keberadaan key | `has("registrasi.step_1")` |
| `session()->forget($key)` | Hapus key tertentu | `forget('krs.items.5')` |
| `session()->flash($key, $value)` | Simpan hanya untuk request berikutnya | `flash('registrasi_sukses', [...])` |
| `->with($key, $value)` | Shortcut flash pada redirect | `back()->with('success', '...')` |
| `session()->regenerate()` | Ganti ID session (cegah session fixation) | `AuthController@login` |

### 2.4 Dot notation

Laravel memperlakukan key session sebagai array bertingkat:

```php
session()->put('krs.items', $items);
session()->put('krs.items.3.sks', 3);
session()->forget('krs.items.3');
```

Dengan `forget('krs.items.3')` kita menghapus satu mata kuliah ber-ID 3 tanpa menyentuh item lain.
Inilah yang membuat tombol **Hapus** di keranjang bisa ditulis sesingkat satu baris.

### 2.5 Session vs database vs cookie

| Aspek | Session | Database | Cookie |
|---|---|---|---|
| Lokasi data | Server (file/DB/redis) | Server | Browser |
| Umur data | Sampai idle/expired/logout | Permanen | Sesuai `expires` |
| Cocok untuk | Keranjang, wizard, flash message | Data final yang harus diaudit | Preferensi ringan, remember me |
| Bisa dibaca user? | Tidak (hanya session ID) | Tidak | Ya (kecuali dienkripsi) |
| Dipakai di modul ini | Keranjang KRS | Tabel `krs` hasil simpan | Cookie session & CSRF |

## 3. Rancangan Studi Kasus KRS {#rancangan}

### 3.1 Use case

| Aktor | Aksi | Data |
|---|---|---|
| Mahasiswa (login, permission `menu-krs`) | Lihat daftar mata kuliah + keranjang | `GET /krs` |
| Mahasiswa | Tambah satu mata kuliah ke keranjang | `POST /krs/{mataKuliah}` |
| Mahasiswa | Hapus satu mata kuliah dari keranjang | `DELETE /krs/{mataKuliah}` |
| Mahasiswa | Kosongkan seluruh keranjang | `DELETE /krs` |
| Mahasiswa | Simpan KRS ke database | `POST /krs` |
| Admin | Ikut bisa membuka KRS (permission admin mencakup semua menu) | sama seperti di atas |

### 3.2 Aturan bisnis

| No | Aturan | Diterapkan di |
|---|---|---|
| 1 | Mata kuliah yang sama tidak boleh dua kali di keranjang | `KrsController@add` &mdash; `isset($items[$id])` |
| 2 | Mata kuliah yang sudah tersimpan tidak boleh ditambah lagi | `KrsController@sudahTersimpan()` |
| 3 | Total SKS (tersimpan + keranjang + kandidat) maksimal 24 | `KrsController@add` & view (`@disabled`) |
| 4 | Keranjang kosong tidak boleh disimpan | `KrsController@store` |
| 5 | Satu user satu mata kuliah satu periode hanya satu baris | Unique index `krs_unik` |
| 6 | Setelah simpan, session dibersihkan | `forget('krs.items')` |

### 3.3 Struktur data di session

Keranjang disimpan sebagai array asosiatif dengan **ID mata kuliah sebagai key**. Ini membuat pengecekan
duplikat dan penghapusan menjadi O(1), tanpa perlu `array_search`.

```php
[
    1 => ['id' => 1, 'kode' => 'IF101', 'nama_mata_kuliah' => 'Algoritma dan Pemrograman', 'sks' => 3],
    2 => ['id' => 2, 'kode' => 'IF102', 'nama_mata_kuliah' => 'Dasar Sistem Komputer', 'sks' => 2],
]
```

Field `kode`, `nama_mata_kuliah`, dan `sks` sengaja "dicopy" ke session supaya halaman keranjang tidak
perlu query database untuk setiap baris. Saat simpan, yang dipakai hanya `id`-nya.

### 3.4 Struktur tabel `krs`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint unsigned, PK | Auto increment |
| `user_id` | bigint unsigned, FK `users.id` | Pemilik KRS, `cascadeOnDelete` |
| `mata_kuliah_id` | bigint unsigned, FK `mata_kuliah.id` | Mata kuliah yang diambil |
| `tahun_akademik` | varchar(9) | Contoh `2026/2027` |
| `semester` | varchar(10) | `Ganjil` / `Genap` |
| `created_at`, `updated_at` | timestamp | Bawaan Eloquent |

Unique gabungan `krs_unik` pada (`user_id`, `mata_kuliah_id`, `tahun_akademik`, `semester`) menjadi
jaring pengaman terakhir: walaupun ada dua request bersamaan, database menolak baris ganda.

### 3.5 Alur arsitektur

```
Daftar MK (tabel mata_kuliah)
    ↓ tombol Tambah
Session krs.items (keranjang)
    ↓ tombol Simpan KRS
DB::transaction → firstOrCreate per item
    ↓
Tabel krs (permanen)  +  forget('krs.items')
```

### 3.6 Mengapa tidak langsung ke database?

| Pendekatan | Kelebihan | Kekurangan |
|---|---|---|
| Langsung insert per klik | Sederhana | Tabel kotor oleh pilihan yang belum final, sulit dibatalkan, banyak query tulis |
| **Session lalu simpan** | Bisa dibatalkan, hemat query, validasi utuh di akhir | Hilang jika session expired atau ganti browser |
| Draft di database | Tahan ganti perangkat | Butuh kolom status & pembersihan draft, lebih rumit |

Untuk latihan, session dipilih karena sesuai dengan pola keranjang dan memperlihatkan API session
secara lengkap.

### 3.7 Akun dan permission

| Email | Password | Role | Akses KRS |
|---|---|---|---|
| `admin@example.test` | `password` | admin | Ya (semua permission menu) |
| `mahasiswa@example.test` | `password` | mahasiswa | Ya (`menu-krs`) |

## 4. Langkah Implementasi {#langkah}

### 4.1 Buat model + migration

```bash
php artisan make:model Krs -m
```

Menghasilkan `app/Models/Krs.php` dan `database/migrations/2026_11_21_014121_create_krs_table.php`.

### 4.2 Buat controller, seeder, dan test

```bash
php artisan make:controller KrsController
php artisan make:seeder MataKuliahSeeder
php artisan make:test KrsTest
```

### 4.3 Isi migration, model, dan config

Isi lengkap ada di bagian Source Code. Migration membuat tabel `krs` beserta unique index; config
menyimpan batas SKS dan periode.

### 4.4 Tulis controller keranjang session

Lima aksi: `index` (tampilkan), `add`, `remove`, `clear`, dan `store` (pindah ke database). Semua memakai
`$request->session()`.

### 4.5 Daftarkan route dengan permission menu

```php
Route::middleware('permission:menu-krs')->group(function () {
    Route::get('krs', [KrsController::class, 'index'])->name('krs.index');
    Route::post('krs', [KrsController::class, 'store'])->name('krs.store');
    Route::delete('krs', [KrsController::class, 'clear'])->name('krs.clear');
    Route::post('krs/{mataKuliah}', [KrsController::class, 'add'])->name('krs.add');
    Route::delete('krs/{mataKuliah}', [KrsController::class, 'remove'])->name('krs.remove');
});
```

### 4.6 Tambahkan menu KRS & permission

`config/menu.php` mendapat entri `krs`, dan `RolePermissionSeeder` membuat permission `menu-krs` lalu
memberikannya ke role admin & mahasiswa. Navbar otomatis menampilkan tautan karena memakai
`@can($menu['permission'])`.

### 4.7 Buat Blade view keranjang

Satu file `resources/views/krs/index.blade.php` berisi tiga bagian: keranjang session, daftar mata kuliah,
dan KRS tersimpan. Gaya visual memakai `@include('partials.style')` seperti halaman lain.

### 4.8 Seed data & jalankan migration

```bash
php artisan migrate
php artisan db:seed --class=MataKuliahSeeder
php artisan db:seed --class=RolePermissionSeeder
```

### 4.9 Verifikasi route

```bash
php artisan route:list --path=krs -v
```

Pastikan setiap route memakai `web`, `auth`, dan `permission:menu-krs`.

### 4.10 Tulis feature test & jalankan

```bash
php artisan test --filter=KrsTest
php artisan test
```

Test membuktikan session berubah, batas SKS berlaku, dan data pindah ke tabel `krs`.

## 5. Source Code Lengkap {#source}

Source code lengkap dari 11 file (`migration`, `model`, `config`, `seeder`, `controller`, `view`, `route`,
`menu`, `RolePermissionSeeder`, `DatabaseSeeder`, `KrsTest`) ada di versi HTML modul ini pada bagian
**Source Code Lengkap** &mdash; semuanya ditampilkan utuh dan siap diketik ulang.

## 6. Analisa Code {#analisa}

### 6.1 `private const SESSION_KEY = 'krs.items'`

Satu-satunya tempat nama key session ditulis. Kalau nanti key ingin diubah (*misal*
`mahasiswa.krs.items` agar tidak bentrok), cukup ubah satu baris.

### 6.2 `get(self::SESSION_KEY, [])` dan default array

```php
$items = $request->session()->get(self::SESSION_KEY, []);
```

Default `[]` membuat kode di bawahnya tidak perlu `if (is_array($items))`. Tanpa default, pemanggilan
pertama (*session masih kosong*) menghasilkan `null` sehingga `array_sum(array_column(null, ...))` memicu
error.

### 6.3 `isset($items[$mataKuliah->id])` &mdash; cegah duplikat

Karena key array adalah ID mata kuliah, pengecekan cukup satu `isset`. Alternatif
`in_array($id, array_column($items, 'id'))` lebih lambat dan lebih panjang.

### 6.4 `array_column($items, 'sks')` + `array_sum()`

```php
'totalSks' => array_sum(array_column($items, 'sks')),
```

`array_column` mengambil kolom `sks` dari setiap item menjadi array datar `[3, 2, 3]`, lalu `array_sum`
menjumlahkannya. Ini menghindari loop manual dan tetap bekerja meskipun session kosong (*hasilnya 0*).

### 6.5 Batas SKS menggabungkan tersimpan + keranjang + kandidat

```php
$totalSks = $this->sksTersimpan($request) + array_sum(array_column($items, 'sks'));

if ($totalSks + $mataKuliah->sks > (int) config('krs.max_sks')) {
    return back()->with('error', 'Total SKS melebihi batas ...');
}
```

Kesalahan umum adalah hanya menghitung isi keranjang. Akibatnya mahasiswa bisa menyimpan 23 SKS, lalu
menambah 20 SKS lagi di keranjang baru dan menyimpannya, sehingga total melebihi batas. Karena itu
`sksTersimpan()` ikut dijumlahkan. Aturan yang sama dipakai di view untuk menonaktifkan tombol, tetapi
**validasi server tetap yang menentukan** &mdash; tombol `disabled` hanyalah kenyamanan UI.

### 6.6 Query `sksTersimpan()` dengan join

```php
return (int) Krs::query()
    ->join('mata_kuliah', 'mata_kuliah.id', '=', 'krs.mata_kuliah_id')
    ->where('krs.user_id', $request->user()->id)
    ->where('krs.tahun_akademik', config('krs.tahun_akademik'))
    ->where('krs.semester', config('krs.semester'))
    ->sum('mata_kuliah.sks');
```

SKS disimpan di `mata_kuliah`, bukan di `krs`. Agar bisa memakai `sum()` di database (*satu query ringan*),
kedua tabel di-join. Alternatif `Krs::with('mataKuliah')->get()->sum(...)` mengambil seluruh baris ke PHP
lebih dulu &mdash; benar, tapi boros. Perhatikan juga prefix `krs.`/`mata_kuliah.` pada `where`: tanpa
prefix, MySQL akan protes *ambiguous column*.

### 6.7 Mengapa `firstOrCreate`, bukan `create`?

`firstOrCreate` mencari baris dengan kunci tersebut; jika tidak ada baru membuat. Membuat aksi ini
**idempoten**: dua kali simpan dengan data sama tidak menimbulkan error unique maupun baris ganda.

### 6.8 `DB::transaction()` di `store()`

Simpan KRS bisa terdiri dari 8 baris insert. Kalau insert ke-6 gagal, transaksi membatalkan semuanya
sehingga tidak ada KRS "setengah jadi". Session baru dibersihkan **setelah** transaksi selesai.

> **Jangan dibalik urutannya.** Kalau `forget()` dipanggil lebih dulu lalu insert gagal, mahasiswa
> kehilangan pilihannya dan harus mengulang dari nol.

### 6.9 `forget('krs.items.'.$id)` &mdash; dot notation dinamis

String menjadi `krs.items.5`; Laravel menelusuri array `krs` → `items` → key `5` lalu menghapusnya. Item
lain tidak tersentuh, dan tidak perlu membaca array, memfilter, lalu menulis ulang.

### 6.10 `back()->with('success'|'error', ...)`

`back()` kembali ke URL sebelumnya; `with()` menaruh pesan sebagai *flash* yang hanya hidup untuk satu
request berikutnya. Itulah sebabnya `session('success')` hilang setelah halaman di-refresh.

### 6.11 `$tersimpan->contains('mata_kuliah_id', $mk->id)`

`$tersimpan` adalah Collection hasil query. `contains()` mengecek apakah ada item dengan `mata_kuliah_id`
tertentu tanpa query tambahan per baris. Ini mencegah *N+1 query problem*.

### 6.12 `@php ... @endphp` di dalam `@forelse`

Tiga variabel bantu dihitung sekali per baris agar blok `@if` di bawahnya tetap pendek dan mudah dibaca.
Logika bisnis tetap dihitung di sini hanya untuk *tampilan*; keputusan akhir tetap di controller.

### 6.13 `@disabled($penuh)`

Direktif Blade ini merender atribut `disabled` jika kondisinya benar. Tombol nonaktif mencegah klik yang
pasti ditolak server, sekaligus memberi sinyal visual dengan teks "SKS tidak cukup".

### 6.14 Unique index `krs_unik`

Validasi di controller bisa terlewati jika ada dua request hampir bersamaan (*race condition*). Unique
index di level database adalah pengaman terakhir. Nama index diberikan eksplisit karena nama otomatis
Laravel melebihi batas 64 karakter identifier MySQL.

### 6.15 `cascadeOnDelete()`

Jika user atau mata kuliah dihapus, baris KRS terkait ikut terhapus otomatis. Tanpa ini, tabel `krs`
menyimpan referensi yatim (*orphan row*) dan halaman KRS akan error saat mengakses
`$krs->mataKuliah->kode` karena relasinya `null`.

### 6.16 Permission `menu-krs` & navbar otomatis

`partials/nav.blade.php` melakukan loop `config('menu')` dengan `@can($menu['permission'])`. Karena entri
`krs` ditambahkan ke config dan permission dibuat di seeder, tautan muncul tanpa mengubah navbar sama
sekali.

### 6.17 `SESSION_DRIVER=array` saat test

Di `phpunit.xml` dan `tests/TestCase.php`, driver session diganti `array`. Session array hidup di memori
proses test, tidak menyentuh tabel `sessions`, dan otomatis bersih tiap test. `assertSessionHas()` dan
`session('krs.items')` tetap bekerja normal.

## 7. Alur Session & Penyimpanan {#alur}

### 7.1 Request per aksi

| Langkah | Route | Perubahan session | Perubahan database |
|---|---|---|---|
| Buka halaman | `GET /krs` | Tidak ada (baca `krs.items`) | Baca `mata_kuliah` & `krs` |
| Tambah MK | `POST /krs/{id}` | `put('krs.items', ...)` + flash `success` | Tidak ada |
| Hapus 1 item | `DELETE /krs/{id}` | `forget('krs.items.{id}')` | Tidak ada |
| Kosongkan | `DELETE /krs` | `forget('krs.items')` | Tidak ada |
| Simpan KRS | `POST /krs` | `forget('krs.items')` | Insert banyak baris dalam transaksi |

### 7.2 Isi session setelah tiap langkah

```
Tambah IF101 (3 SKS)
krs.items = [1 => [id=1, kode=IF101, sks=3]]

Tambah IF102 (2 SKS)
krs.items = [1 => [...], 2 => [id=2, kode=IF102, sks=2]]

Hapus IF101
krs.items = [2 => [id=2, kode=IF102, sks=2]]

Simpan KRS
krs.items hilang · tabel krs bertambah 1 baris
```

### 7.3 Tiga state yang tampil di halaman

| State per mata kuliah | Sumber | Tampilan |
|---|---|---|
| Sudah tersimpan | `$tersimpan->contains(...)` | Badge hijau "Sudah tersimpan" |
| Di keranjang | `isset($items[$mk->id])` | Badge "Di keranjang" |
| Belum dipilih | tidak ada di keduanya | Tombol Tambah (atau nonaktif jika SKS tidak cukup) |

Urutan pengecekan penting: `@if ($sudahTersimpan)` harus lebih dulu daripada `@elseif ($diKeranjang)`,
karena data yang sudah permanen tidak boleh ditawarkan lagi untuk ditambahkan.

### 7.4 Batasan session

| Batasan | Dampak | Mitigasi |
|---|---|---|
| Session kedaluwarsa setelah 120 menit idle | Keranjang hilang | Perpanjang `SESSION_LIFETIME` atau pindah ke draft database |
| Session terikat browser/device | Tidak bisa dilanjutkan dari perangkat lain | Draft di database dengan kolom status |
| Logout menghapus session | Keranjang hilang | Sama seperti di atas |
| Payload session tidak dienkripsi | Bisa dibaca dari tabel `sessions` | Jangan simpan data sensitif; aktifkan `SESSION_ENCRYPT=true` |

### 7.5 Verifikasi isi session lewat database

Karena driver-nya `database`, isi keranjang bisa diperiksa langsung:

```sql
SELECT user_id, LENGTH(payload) AS ukuran, last_activity
FROM sessions
ORDER BY last_activity DESC
LIMIT 5;
```

Payload berbentuk base64 dari serialisasi PHP. Untuk membaca isinya:

```php
// php artisan tinker
$row = DB::table('sessions')->orderByDesc('last_activity')->first();
dump(unserialize(base64_decode($row->payload)));
```

### 7.6 Verifikasi hasil simpan ke tabel krs

```sql
SELECT k.id, u.email, mk.kode, mk.nama_mata_kuliah, mk.sks,
       k.tahun_akademik, k.semester
FROM krs k
JOIN users u ON u.id = k.user_id
JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
ORDER BY k.id;
```

## 8. Screenshot Hasil Program {#screenshot}

![Halaman KRS dengan keranjang kosong](screenshots/krs-01-kosong.png)

*Keranjang session masih kosong. Total SKS 0/24, tombol Simpan/Kosongkan belum muncul, dan daftar 13 mata kuliah siap ditambahkan.*

![Keranjang KRS berisi tiga mata kuliah](screenshots/krs-02-keranjang.png)

*Setelah tiga mata kuliah ditambahkan: total 8 SKS, tiga baris keranjang dengan tombol Hapus, serta tombol Simpan KRS dan Kosongkan. Pada daftar MK, ketiganya berubah menjadi badge "Di keranjang".*

![KRS berhasil disimpan ke database](screenshots/krs-03-tersimpan.png)

*Setelah menekan Simpan KRS: keranjang session dikosongkan (0/24), ketiga mata kuliah berubah menjadi "Sudah tersimpan", dan tabel KRS Tersimpan menampilkan 3 baris dengan total 8 SKS.*

![Peringatan total SKS melebihi batas](screenshots/krs-04-error-sks.png)

*Aturan batas SKS bekerja: 8 SKS tersimpan + 15 SKS di keranjang = 23 SKS. Menambah mata kuliah 2 SKS ditolak dengan pesan merah, dan semua tombol Tambah berubah nonaktif dengan keterangan "SKS tidak cukup".*

![Hasil akhir KRS tersimpan 23 SKS](screenshots/krs-05-hasil-akhir.png)

*Hasil akhir: 8 mata kuliah tersimpan (23 SKS). Kelima mata kuliah sisa tetap nonaktif karena satu-satunya yang muat hanyalah 1 SKS, sementara semua MK sisa berukuran 2&ndash;3 SKS.*

## 9. Daftar File Baru & Dimodifikasi {#file}

### 9.1 File baru

| File | Fungsi |
|---|---|
| `database/migrations/2026_11_21_014121_create_krs_table.php` | Membuat tabel `krs` + foreign key + unique index `krs_unik` |
| `app/Models/Krs.php` | Model KRS, relasi `user()` dan `mataKuliah()` |
| `config/krs.php` | Batas SKS (24), tahun akademik, dan semester |
| `app/Http/Controllers/KrsController.php` | 5 aksi keranjang session + pemindahan ke database |
| `database/seeders/MataKuliahSeeder.php` | 13 data mata kuliah demo |
| `resources/views/krs/index.blade.php` | Tampilan keranjang, daftar MK, dan KRS tersimpan |
| `tests/Feature/KrsTest.php` | 9 feature test session, batas SKS, dan penyimpanan |
| `screenshots/krs-01-kosong.png` | Screenshot keranjang kosong |
| `screenshots/krs-02-keranjang.png` | Screenshot keranjang berisi 3 mata kuliah |
| `screenshots/krs-03-tersimpan.png` | Screenshot setelah simpan batch pertama |
| `screenshots/krs-04-error-sks.png` | Screenshot peringatan batas SKS & tombol nonaktif |
| `screenshots/krs-05-hasil-akhir.png` | Screenshot KRS tersimpan 23 SKS |
| `MODUL_KRS_SESSION.html` | Modul ini (HTML mandiri) |
| `MODUL_KRS_SESSION.md` | Modul ini (Markdown) |

### 9.2 File dimodifikasi

| File | Perubahan |
|---|---|
| `routes/web.php` | Menambah import `KrsController` dan 5 route di grup `permission:menu-krs` |
| `config/menu.php` | Menambah entri menu `krs` agar tautan muncul otomatis di navbar |
| `database/seeders/RolePermissionSeeder.php` | Menambah permission `menu-krs` untuk role admin & mahasiswa |
| `database/seeders/DatabaseSeeder.php` | Memanggil `MataKuliahSeeder` |
| `catatan.md` | Bagian baru: perintah fitur KRS + tabel ringkasan |

> **Cek inventaris:** jalankan `git status --short` lalu bandingkan setiap path dengan dua tabel di atas.
> Setiap file harus muncul sebagai barisnya sendiri &mdash; tidak digabung dengan pola seperti
> `screenshots/{a,b,c}.png`.

## 10. Ringkasan Perintah {#perintah}

| No | Perintah | Fungsi |
|---|---|---|
| 1 | `php artisan make:model Krs -m` | Buat model + migration `krs` |
| 2 | `php artisan make:controller KrsController` | Buat controller KRS |
| 3 | `php artisan make:seeder MataKuliahSeeder` | Buat seeder mata kuliah |
| 4 | `php artisan make:test KrsTest` | Buat feature test KRS |
| 5 | `php artisan migrate` | Menjalankan migration tabel `krs` |
| 6 | `php artisan db:seed --class=MataKuliahSeeder` | Mengisi 13 mata kuliah |
| 7 | `php artisan db:seed --class=RolePermissionSeeder` | Membuat permission `menu-krs` |
| 8 | `php artisan permission:cache-reset` | Reset cache permission Spatie |
| 9 | `php artisan route:list --path=krs -v` | Verifikasi route & middleware |
| 10 | `php artisan serve --host=127.0.0.1 --port=8000` | Jalankan server untuk pengujian |
| 11 | `php artisan test --filter=KrsTest` | Test fitur KRS (9 test) |
| 12 | `php artisan test` | Test regresi seluruh fitur (18 test) |

## 11. Cara Uji & Skenario Test {#uji}

### 11.1 Uji manual

1. Login sebagai `mahasiswa@example.test` / `password`.
2. Buka menu **KRS**. Keranjang harus kosong dan total 0/24.
3. Klik **Tambah** pada IF101, IF102, IF103. Total menjadi 8 SKS.
4. Klik **Hapus** pada salah satu item; total berkurang dan tombol Tambah MK itu muncul lagi.
5. Klik **Kosongkan**; keranjang kembali kosong.
6. Tambah lagi beberapa MK lalu klik **Simpan KRS**. Keranjang kosong, bagian "KRS Tersimpan"
   bertambah, dan muncul pesan hijau.
7. Refresh halaman: pesan flash hilang, data tersimpan tetap ada.
8. Tambah MK sampai total mendekati 24 SKS; tombol Tambah berikutnya menjadi nonaktif.
9. Buka `/krs` di browser lain (*session berbeda*); keranjang kosong tetapi KRS tersimpan tetap terlihat
   karena berasal dari database.

### 11.2 Skenario test otomatis

| Nama test | Yang dibuktikan |
|---|---|
| `test_mahasiswa_bisa_menambah_mata_kuliah_ke_session` | Session `krs.items` terisi dengan SKS yang benar |
| `test_mata_kuliah_yang_sama_tidak_bisa_ditambahkan_dua_kali` | Duplikat ditolak, jumlah item tetap 1 |
| `test_total_sks_tidak_boleh_melebihi_batas` | Batas dari config dipatuhi |
| `test_batas_sks_menghitung_yang_sudah_tersimpan` | SKS di database ikut dihitung |
| `test_hapus_satu_item_dan_kosongkan_keranjang` | Dot notation & `forget` bekerja |
| `test_simpan_krs_memindahkan_session_ke_database` | Baris masuk tabel `krs`, session bersih |
| `test_simpan_krs_ditolak_jika_keranjang_kosong` | Tidak ada baris dibuat saat kosong |
| `test_mata_kuliah_yang_sudah_tersimpan_tidak_bisa_ditambahkan_lagi` | Pengecekan `sudahTersimpan()` |
| `test_halaman_krs_menampilkan_keranjang_dan_krs_tersimpan` | View merender keranjang & total SKS |

### 11.3 Hasil eksekusi

```bash
php artisan test --filter=KrsTest
# Tests: 9 passed (24 assertions)

php artisan test
# Tests: 18 passed (69 assertions)
```

## 12. Soal Latihan {#latihan}

Kerjakan minimal empat soal. Setiap jawaban harus disertai kode dan bukti (screenshot atau output test).

1. **(10)** Tambahkan tombol *naikkan SKS* dengan mengubah `config/krs.php` menjadi 20, lalu buktikan
   tombol Tambah kembali aktif/nonaktif pada batas yang baru.
2. **(15)** Tambahkan fitur *pencarian mata kuliah* yang menyaring daftar berdasarkan `kode` atau
   `nama_mata_kuliah`. Simpan kata kunci terakhir di session (`krs.filter`) dan pulihkan saat halaman
   dibuka kembali.
3. **(15)** Tambahkan kolom `dosen_id` pada keranjang (ambil dari relasi `jadwal_kuliah`). Tampilkan nama
   dosen pada tabel keranjang.
4. **(20)** Buat fitur *duplikat KRS semester lalu*: tombol yang menyalin seluruh isi tabel `krs` periode
   sebelumnya ke keranjang session (bukan langsung ke database), sehingga mahasiswa bisa meninjau ulang
   sebelum menyimpan.
5. **(15)** Tambahkan validasi bentrok jadwal: dua mata kuliah pada hari & jam yang sama tidak boleh masuk
   keranjang. Gunakan data `jadwal_kuliah`.
6. **(10)** Tambahkan test yang memastikan session **tidak** berubah ketika penambahan ditolak karena
   batas SKS.
7. **(15)** Ganti penyimpanan keranjang dari session ke tabel `krs_draft`. Bandingkan kelebihan/kekurangannya
   dengan pendekatan session dalam 1 paragraf.
8. **(10)** Aktifkan `SESSION_ENCRYPT=true`, lalu buktikan payload di tabel `sessions` tidak lagi bisa dibaca
   dengan `base64_decode` + `unserialize`.

**Rubrik:** kebenaran fungsi 50%, kualitas kode (penamaan, struktur, tanpa duplikasi) 25%, bukti
pengujian/screenshot 15%, penjelasan analisa 10%.

**Tips:** kerjakan satu soal sampai lulus test sebelum pindah soal; gunakan `assertSessionHas` untuk
membuktikan isi session, dan `assertDatabaseHas` untuk membuktikan isi database.

## 13. Referensi {#referensi}

- Laravel Session: <https://laravel.com/docs/12.x/session>
- Laravel HTTP Session (request): <https://laravel.com/docs/12.x/requests#session>
- Laravel Redirects & Flash Data: <https://laravel.com/docs/12.x/responses#redirects>
- Laravel Database Transactions: <https://laravel.com/docs/12.x/database#database-transactions>
- Laravel Eloquent Relationships: <https://laravel.com/docs/12.x/eloquent-relationships>
- Laravel Migrations & Indexes: <https://laravel.com/docs/12.x/migrations#creating-indexes>
- Laravel Testing: <https://laravel.com/docs/12.x/testing>
- Spatie Laravel Permission: <https://spatie.be/docs/laravel-permission/v6/introduction>
- PHP `array_column`: <https://www.php.net/manual/en/function.array-column.php>
- PHP `array_sum`: <https://www.php.net/manual/en/function.array-sum.php>
