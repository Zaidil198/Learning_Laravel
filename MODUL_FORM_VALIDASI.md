# Modul Pembelajaran: Form Validation & Registrasi Mahasiswa Bertahap 4 Langkah

<p class="meta"><strong>Project:</strong> <code>belajar-laravel</code> &mdash; Simulasi Penjadwalan Kuliah</p>
<p class="meta"><strong>Stack:</strong> Laravel 12.69.1 &middot; PHP 8.2.12 &middot; MariaDB 10.4.32 <code>db_ase11</code> &middot; Spatie Laravel Permission &middot; Intervention Image</p>
<p class="meta"><strong>Branch:</strong> <code>pertemuan9</code> &middot; <strong>Tanggal:</strong> 7 November 2026</p>
<p class="meta"><strong>Deliverable:</strong> wizard registrasi 4 langkah, FormRequest, controller, model, migration, 7 Blade view, feature test, 6 screenshot, modul Markdown + HTML</p>

<div class="note">
<strong>Inti modul:</strong> belajar menerapkan validasi form berlapis di Laravel untuk beragam tipe data
&mdash; teks, email, telepon, password, tanggal, angka, select, radio, checkbox array, textarea, file gambar,
file PDF, dan checkbox persetujuan &mdash; lewat studi kasus form registrasi mahasiswa baru 4 langkah.
</div>

<h2 id="daftar-isi">Daftar Isi</h2>

<ol class="toc">
  <li><a href="#pendahuluan">Pendahuluan</a></li>
  <li><a href="#konsep">Konsep Dasar Form Validation</a></li>
  <li><a href="#rancangan">Rancangan Studi Kasus</a></li>
  <li><a href="#langkah">Langkah Implementasi</a></li>
  <li><a href="#source">Source Code Lengkap</a></li>
  <li><a href="#pembahasan">Pembahasan Validasi per Tipe Data</a></li>
  <li><a href="#alur">Alur Session &amp; Penyimpanan Final</a></li>
  <li><a href="#screenshot">Screenshot Hasil Program</a></li>
  <li><a href="#file">Daftar File Baru &amp; Dimodifikasi</a></li>
  <li><a href="#perintah">Ringkasan Perintah</a></li>
  <li><a href="#uji">Cara Uji &amp; Skenario Test</a></li>
  <li><a href="#latihan">Soal Latihan</a></li>
  <li value="14"><a href="#referensi">Referensi</a></li>
</ol>

<h2 id="pendahuluan">1. Pendahuluan</h2>

Form registrasi karyawan atau mahasiswa biasanya meminta banyak data: identitas, kontak, pendidikan,
berkas pendukung, minat, dan pernyataan persetujuan. Jika semuanya dimasukkan ke satu halaman panjang,
pengguna mudah lelah, sulit menemukan kesalahan, dan data yang sudah diisi berisiko hilang saat validasi gagal.

Solusi yang dipakai di modul ini adalah **wizard 4 langkah**:

1. **Langkah 1 &mdash; Akun & Kontak:** email, nomor HP, password.
2. **Langkah 2 &mdash; Data Pribadi:** nama, NIK, tempat/tanggal lahir, jenis kelamin, agama, kewarganegaraan, alamat, kode pos.
3. **Langkah 3 &mdash; Pendidikan:** asal sekolah, jurusan, tahun lulus, nilai rata-rata, program studi, jenjang, kelas, prestasi.
4. **Langkah 4 &mdash; Berkas & Konfirmasi:** minat, sumber informasi, catatan, foto, berkas PDF, persetujuan syarat.

Data langkah 1&ndash;3 disimpan sementara di **session**. Penyimpanan permanen dilakukan di langkah 4
di dalam **database transaction**, sehingga tidak ada akun atau pendaftaran setengah jadi.

<h3>Tujuan pembelajaran</h3>

Setelah menyelesaikan modul ini, pembaca diharapkan mampu:

1. Menjelaskan perbedaan validasi sisi client dan sisi server, serta mengapa validasi server wajib.
2. Memahami alur request validasi Laravel: FormRequest &rarr; validator &rarr; error bag &rarr; redirect &rarr; old input.
3. Menerapkan aturan validasi untuk beragam tipe data: string, email, regex, angka, tanggal, array, file, dan boolean.
4. Menggunakan aturan `required`, `nullable`, `confirmed`, `unique`, `exists`, `in`, `digits`, `between`, `dimensions`, `mimes`, `accepted`, dan `required_if`.
5. Membuat validasi bertahap dengan session dan memastikan pengguna tidak bisa melompati langkah.
6. Menangani upload gambar dan PDF dengan aman, termasuk validasi ukuran, MIME, dan dimensi.
7. Menyimpan data lintas tabel (`users` + `pendaftaran_mahasiswa`) secara transaksional.
8. Menulis feature test untuk memverifikasi validasi dan alur registrasi.
9. Menampilkan error validasi yang Ramah pengguna dengan `@error`, ringkasan error, dan `old()`.
10. Menghindari kesalahan umum seperti menaruh aturan file di langkah yang salah, lupa `@csrf`, atau menyimpan data sebelum semua langkah valid.

<h3>Prasyarat</h3>

- PHP 8.2+, Composer, dan MySQL/MariaDB aktif.
- Project Laravel sudah terpasang dan database `db_ase11` sudah dimigrasi.
- Seeder role sudah dijalankan agar role `mahasiswa` tersedia.
- Symlink `public/storage` sudah dibuat (`php artisan storage:link`).
- Pemahaman dasar Blade, route, controller, model, dan migration.

<h2 id="konsep">2. Konsep Dasar Form Validation</h2>

<h3>2.1 Apa yang divalidasi?</h3>

Validasi adalah proses memeriksa apakah data yang dikirim pengguna memenuhi kontrak aplikasi. Kontrak itu mencakup:

- **Kehadiran data:** field wajib atau opsional.
- **Tipe data:** angka, string, array, file, tanggal.
- **Format:** email, nomor HP, NIK, kode pos, password.
- **Rentang dan panjang:** minimal, maksimal, antara dua nilai.
- **Keunikan dan relasi:** email unik, NIK unik, kelas harus ada di tabel `kelas`.
- **Berkas:** MIME, ekstensi, ukuran, dimensi gambar.
- **Konsistensi antar-field:** konfirmasi password, negara asal wajib jika WNA, minimal satu minat.

<h3>2.2 Validasi client vs server</h3>

| Lapisan | Contoh | Kelebihan | Keterbatasan |
|---|---|---|---|
| Client (HTML5) | `required`, `type="email"`, `minlength`, `min`, `max`, `pattern` | Umpan balik cepat, mengurangi request | Bisa dimatikan pengguna, tidak bisa dipercaya |
| Server (Laravel) | `required`, `email`, `regex`, `unique`, `exists`, `mimes` | Wajib, tidak bisa diakali dari browser | Baru terlihat setelah request dikirim |

**Aturan emas:** validasi client hanya untuk kenyamanan; **validasi server adalah sumber kebenaran**.
Di modul ini atribut HTML5 tetap dipasang, tetapi aturan Laravel tetap lengkap karena data bisa dikirim
langsung dengan curl/Postman tanpa melewati browser.

<div class="danger">
<strong>Jangan pernah</strong> mengandalkan `required` atau `type="email"` di HTML saja.
Penyerang dapat mengirim POST langsung ke endpoint Laravel tanpa browser.
</div>

<h3>2.3 Siklus request validasi</h3>

<div class="flow">
Form <code>@csrf</code> &rarr; browser mengirim POST &rarr; route &rarr; middleware <code>web</code> (session + CSRF)
&rarr; <code>PendaftaranRequest</code> memilih aturan sesuai <code>step</code>
&rarr; validator memeriksa data &rarr; jika gagal: <code>ValidationException</code>
&rarr; redirect kembali + error bag + old input &rarr; view menampilkan <code>@error</code>
&rarr; jika lolos: controller menyimpan data langkah &rarr; redirect ke langkah berikutnya.
</div>

<h3>2.4 Error bag, old input, dan redirect</h3>

Saat validasi gagal, Laravel tidak melempar halaman error biasa. Laravel:

1. Menyimpan pesan error ke **error bag** di session.
2. Menyimpan input sebelumnya sebagai **old input**.
3. Mengembalikan redirect ke URL sebelumnya.

Di Blade:

```blade
@error('email')
    <span class="field-error">{{ $message }}</span>
@enderror

<input name="email" value="{{ old('email') }}">
```

- `@error('email')` mengecek error bag untuk field `email`.
- `$message` adalah pesan error yang sudah dipilih Laravel.
- `old('email')` mengembalikan input sebelumnya; jika tidak ada, gunakan nilai default dari session.

<h3>2.5 Kategori aturan validasi Laravel</h3>

| Kategori | Contoh aturan | Kegunaan |
|---|---|---|
| Kehadiran | `required`, `nullable`, `sometimes` | Field wajib, boleh kosong, atau hanya divalidasi jika ada |
| Tipe | `string`, `integer`, `numeric`, `array`, `date`, `file`, `image` | Memastikan tipe data benar |
| Format | `email`, `regex`, `digits`, `in` | Memastikan pola/format tertentu |
| Panjang/rentang | `min`, `max`, `between`, `digits:16` | Membatasi panjang atau nilai |
| Keunikan | `unique:users,email`, `Rule::unique(...)->ignore(...)` | Mencegah duplikasi di database |
| Relasi | `exists:kelas,id` | Memastikan ID yang dipilih benar-benar ada |
| File | `mimes:pdf`, `max:5120`, `dimensions:min_width=200` | Memvalidasi berkas upload |
| Array | `array`, `min:1`, `max:3`, `distinct`, `minat.*` | Validasi checkbox multi-pilih |
| Kondisional | `required_if`, `required_unless`, `exclude_if` | Aturan bergantung pada field lain |
| Konfirmasi | `confirmed` | Mencocokkan `password` dengan `password_confirmation` |
| Persetujuan | `accepted` | Checkbox syarat/ketentuan harus dicentang |
| Pesan | `messages()`, `attributes()` | Pesan Indonesia dan nama field yang ramah |

<h3>2.6 Pesan kustom dan nama atribut</h3>

Pesan bawaan Laravel berbahasa Inggris. Di project ini pesan kustom didefinisikan di `PendaftaranRequest::messages()`,
dan nama field yang ramah di `attributes()`:

```php
'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
'no_hp' => 'nomor HP',
```

Dengan begitu pesan otomatis menjadi lebih manusiawi dan konsisten.

<h3>2.7 Normalisasi input sebelum validasi</h3>

`prepareForValidation()` berguna untuk merapikan input sebelum aturan dijalankan:

```php
protected function prepareForValidation(): void
{
    if ($this->has('email')) {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    if ($this->has('no_hp')) {
        $this->merge(['no_hp' => preg_replace('/[\s-]/', '', (string) $this->input('no_hp'))]);
    }
}
```

Efeknya:

- `  Budi@Example.TEST  ` &rarr; `budi@example.test`
- `0812-3456-7890` &rarr; `081234567890`

Normalisasi membuat aturan `unique` dan `regex` lebih stabil, tetapi **jangan** mengubah data secara diam-diam
untuk field yang memang harus persis seperti yang diketik pengguna (misalnya NIK).

<h3>2.8 Validasi file</h3>

File upload membutuhkan perhatian khusus:

- Gunakan `enctype="multipart/form-data"` pada form.
- Gunakan `image` untuk gambar dan `mimes` untuk membatasi ekstensi/MIME.
- Batasi ukuran dengan `max` (dalam kilobyte).
- Untuk gambar, batasi dimensi dengan `dimensions:min_width=200,min_height=200`.
- Jangan menyimpan file langsung ke database; simpan path-nya.
- Hapus file lama jika update/gagal, agar storage tidak penuh.

Di project ini foto diolah `ImageUploadService` menjadi WebP maksimal 600px, sedangkan PDF disimpan apa adanya.

<h3>2.9 Keamanan yang perlu diperhatikan</h3>

1. **CSRF:** setiap form POST wajib `@csrf`.
2. **Mass assignment:** isi `$fillable` hanya field yang boleh diisi.
3. **Password:** jangan pernah menyimpan plaintext; gunakan cast `hashed` pada model `User`.
4. **File upload:** validasi MIME dan ukuran; jangan percaya ekstensi saja.
5. **SQL injection:** gunakan query builder/Eloquent dan aturan `exists`/`unique`, bukan string SQL mentah.
6. **XSS:** Blade `{{ }}` otomatis meng-escape output; jangan gunakan `{!! !!}` untuk input pengguna.
7. **Transaksi:** gabungkan operasi lintas tabel agar tidak ada data setengah jadi.
8. **Otorisasi:** validasi bukan pengganti otorisasi; pastikan route/aksi memang boleh diakses.

<h3>2.10 Kesalahan umum</h3>

| Kesalahan | Akibat | Perbaikan |
|---|---|---|
| Hanya mengandalkan `required` HTML | Data invalid tetap masuk | Tambahkan aturan server |
| Lupa `@csrf` | 419 Page Expired | Tambahkan `@csrf` |
| Lupa `old()` | Input hilang saat error | Gunakan `old('field', $default)` |
| Aturan file di step yang salah | File tidak terbaca saat validasi | Upload file di step final atau simpan sementara |
| `unique` tanpa `ignore` saat update | Data sendiri dianggap duplikat | Gunakan `Rule::unique(...)->ignore($model)` |
| Menyimpan user sebelum semua langkah valid | Akun setengah jadi | Simpan di akhir dengan transaksi |
| Tidak memvalidasi array checkbox | Error 500 saat `minat` bukan array | Gunakan `array`, `minat.*`, `distinct` |
| Pesan error bahasa Inggris | Pengalaman pengguna kurang baik | Definisikan `messages()` dan `attributes()` |

<h2 id="rancangan">3. Rancangan Studi Kasus</h2>

<h3>3.1 Use case</h3>

**Pendaftaran Mahasiswa Baru** &mdash; calon mahasiswa mengisi data profil lengkap, memilih program studi dan kelas,
mengunggah foto serta berkas, lalu menyetujui syarat. Setelah submit, sistem membuat:

1. Akun `users` dengan role `mahasiswa`.
2. Record `pendaftaran_mahasiswa` dengan nomor pendaftaran unik.
3. File foto (WebP) dan berkas (PDF) di disk `public`.

<h3>3.2 Empat langkah form</h3>

| Langkah | Fokus | Field | Tipe input |
|---|---|---|---|
| 1 | Akun & Kontak | `email`, `no_hp`, `password`, `password_confirmation` | email, tel, password |
| 2 | Data Pribadi | `nama_lengkap`, `nik`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `agama`, `kewarganegaraan`, `negara_asal`, `alamat`, `kode_pos` | text, date, radio, select, textarea |
| 3 | Pendidikan | `asal_sekolah`, `jurusan_sekolah`, `tahun_lulus`, `nilai_rata_rata`, `program_studi`, `jenjang`, `kelas_id`, `prestasi` | text, select, number, radio, textarea |
| 4 | Berkas & Konfirmasi | `minat[]`, `sumber_informasi`, `catatan`, `foto`, `berkas`, `setuju_syarat` | checkbox, radio, textarea, file, checkbox |

<h3>3.3 Cakupan tipe data</h3>

| Tipe data | Field | Input HTML | Aturan utama |
|---|---|---|---|
| Email | `email` | `type="email"` | `required`, `email`, `max:100`, `unique:users,email` |
| Telepon | `no_hp` | `type="tel"` | `required`, `regex` nomor Indonesia, `max:16` |
| Password | `password` | `type="password"` | `required`, `confirmed`, `Password::min(8)->letters()->numbers()` |
| Teks pendek | `nama_lengkap`, `tempat_lahir`, `asal_sekolah` | `type="text"` | `required`, `string`, `max`, `regex` untuk nama |
| Angka identitas | `nik`, `kode_pos` | `type="text" inputmode="numeric"` | `required`, `digits:16` / `digits:5` |
| Tanggal | `tanggal_lahir` | `type="date"` | `required`, `date`, `before_or_equal` usia 15 tahun |
| Tahun | `tahun_lulus` | `type="number"` | `required`, `integer`, `digits:4`, `min:1990`, `max:tahun berjalan` |
| Nilai desimal | `nilai_rata_rata` | `type="number" step="0.01"` | `required`, `numeric`, `between:0,100` |
| Pilihan tunggal | `jenis_kelamin`, `agama`, `kewarganegaraan`, `jurusan_sekolah`, `program_studi`, `jenjang`, `sumber_informasi` | radio/select | `required`, `Rule::in(...)` |
| Relasi database | `kelas_id` | select | `required`, `integer`, `exists:kelas,id` |
| Teks panjang | `alamat`, `prestasi`, `catatan` | textarea | `required`/`nullable`, `string`, `min`/`max` |
| Array checkbox | `minat[]` | checkbox | `required`, `array`, `min:1`, `max:3`, `minat.*`, `distinct` |
| File gambar | `foto` | `type="file"` | `required`, `image`, `mimes`, `max:2048`, `dimensions` |
| File dokumen | `berkas` | `type="file"` | `required`, `file`, `mimes:pdf`, `max:5120` |
| Boolean persetujuan | `setuju_syarat` | checkbox | `accepted` |
| Kondisional | `negara_asal` | text | `nullable`, `required_if:kewarganegaraan,WNA` |

<h3>3.4 Matriks validasi lengkap</h3>

| Field | Aturan | Pesan kunci |
|---|---|---|
| `email` | `required`, `email`, `max:100`, `Rule::unique('users','email')` | Email wajib diisi; format tidak valid; sudah terdaftar |
| `no_hp` | `required`, `string`, `max:16`, `regex:/^(\+62\|62\|0)8[1-9][0-9]{6,11}$/` | Harus format Indonesia |
| `password` | `required`, `string`, `confirmed`, `Password::min(8)->letters()->numbers()` | Konfirmasi tidak sama; minimal 8; harus ada huruf dan angka |
| `nama_lengkap` | `required`, `string`, `max:100`, regex huruf/spasi/titik/apostrof/hyphen | Hanya huruf dan tanda nama |
| `nik` | `required`, `digits:16`, `Rule::unique('pendaftaran_mahasiswa','nik')` | Tepat 16 digit; sudah terdaftar |
| `tempat_lahir` | `required`, `string`, `max:60` | Wajib diisi |
| `tanggal_lahir` | `required`, `date`, `before_or_equal:` tanggal 15 tahun lalu | Usia minimal 15 tahun |
| `jenis_kelamin` | `required`, `Rule::in(['L','P'])` | Wajib dipilih |
| `agama` | `required`, `Rule::in(config('pendaftaran.agama'))` | Wajib dipilih |
| `kewarganegaraan` | `required`, `Rule::in(['WNI','WNA'])` | Wajib dipilih |
| `negara_asal` | `nullable`, `required_if:kewarganegaraan,WNA`, `string`, `max:60` | Wajib untuk WNA |
| `alamat` | `required`, `string`, `min:10`, `max:255` | Minimal 10 karakter |
| `kode_pos` | `required`, `digits:5` | 5 digit angka |
| `asal_sekolah` | `required`, `string`, `max:100` | Wajib diisi |
| `jurusan_sekolah` | `required`, `Rule::in(config('pendaftaran.jurusan_sekolah'))` | Pilihan tidak valid |
| `tahun_lulus` | `required`, `integer`, `digits:4`, `min:1990`, `max:tahun berjalan` | 4 digit; tidak melebihi tahun sekarang |
| `nilai_rata_rata` | `required`, `numeric`, `between:0,100` | Antara 0 sampai 100 |
| `program_studi` | `required`, `Rule::in(config('pendaftaran.program_studi'))` | Pilihan tidak valid |
| `jenjang` | `required`, `Rule::in(['D3','S1','S2'])` | Pilihan tidak valid |
| `kelas_id` | `required`, `integer`, `exists:kelas,id` | Kelas tidak tersedia |
| `prestasi` | `nullable`, `string`, `max:500` | Opsional |
| `minat` | `required`, `array`, `min:1`, `max:3` | Pilih 1&ndash;3 minat |
| `minat.*` | `required`, `string`, `distinct`, `Rule::in(config('pendaftaran.minat'))` | Tidak boleh ganda; harus dari daftar |
| `sumber_informasi` | `required`, `Rule::in(config('pendaftaran.sumber_informasi'))` | Wajib dipilih |
| `catatan` | `nullable`, `string`, `max:500` | Opsional |
| `foto` | `required`, `image`, `mimes:jpg,jpeg,png,webp`, `max:2048`, `dimensions:min_width=200,min_height=200` | Gambar valid; maks 2 MB; minimal 200&times;200 |
| `berkas` | `required`, `file`, `mimes:pdf`, `max:5120` | PDF; maks 5 MB |
| `setuju_syarat` | `accepted` | Harus dicentang |

<h3>3.5 Struktur database</h3>

Tabel baru `pendaftaran_mahasiswa`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | Primary key |
| `user_id` | FK `users` nullable | Akun yang dibuat |
| `nomor_pendaftaran` | varchar(30) unique | Contoh `PMB-2026-HMZDOD` |
| `nama_lengkap` | varchar(100) | Data pribadi |
| `nik` | char(16) unique | Identitas |
| `tempat_lahir` | varchar(60) | Data pribadi |
| `tanggal_lahir` | date | Data pribadi |
| `jenis_kelamin` | varchar(1) | `L`/`P` |
| `agama` | varchar(20) | Pilihan |
| `kewarganegaraan` | varchar(3) | `WNI`/`WNA` |
| `negara_asal` | varchar(60) nullable | Wajib untuk WNA di level validasi |
| `no_hp` | varchar(16) | Kontak |
| `alamat` | text | Data pribadi |
| `kode_pos` | char(5) | Data pribadi |
| `asal_sekolah` | varchar(100) | Pendidikan |
| `jurusan_sekolah` | varchar(50) | Pendidikan |
| `tahun_lulus` | smallint unsigned | Pendidikan |
| `nilai_rata_rata` | decimal(5,2) | Pendidikan |
| `program_studi` | varchar(100) | Pilihan studi |
| `jenjang` | varchar(5) | D3/S1/S2 |
| `kelas_id` | FK `kelas` nullable | Relasi kelas |
| `minat` | json | Array checkbox |
| `sumber_informasi` | varchar(50) | Pilihan |
| `catatan` | text nullable | Opsional |
| `prestasi` | text nullable | Opsional |
| `foto` | varchar(255) nullable | Path WebP |
| `berkas` | varchar(255) nullable | Path PDF |
| `setuju_syarat` | boolean | Persetujuan |
| `status` | varchar(20) | Default `menunggu` |
| `timestamps` | timestamps | created_at/updated_at |

<h3>3.6 Alur arsitektur</h3>

<div class="flow">
<strong>Step 1&ndash;3:</strong> POST &rarr; validasi per step &rarr; simpan ke session
(<code>registrasi.step_1</code>, <code>registrasi.data</code>) &rarr; redirect step berikutnya.<br>
<strong>Step 4:</strong> POST &rarr; validasi step 4 &rarr; gabung data session &rarr; cek ulang email/NIK unik
&rarr; simpan foto + PDF &rarr; <code>DB::transaction</code>: buat user, assign role, buat pendaftaran
&rarr; hapus session &rarr; flash hasil &rarr; redirect halaman sukses.
</div>

<h3>3.7 Mengapa memakai session, bukan langsung database?</h3>

| Pendekatan | Kelebihan | Kekurangan |
|---|---|---|
| Session (dipakai di modul) | Sederhana; tidak ada record setengah jadi; mudah menampilkan old input | Data hilang jika session kedaluwarsa; file belum bisa disimpan di step awal |
| Draft database | Tahan refresh/browser close; bisa dilanjutkan nanti | Perlu kolom status, token, cleanup draft; lebih kompleks |
| Satu form panjang | Paling sederhana | UX buruk; validasi semua field sekaligus; sulit dilacak |

Untuk pembelajaran validasi, session adalah pilihan paling seimbang: konsepnya mudah, tetapi tetap
mendemonstrasikan validasi bertahap, pengecekan urutan, dan penyimpanan final transaksional.

<h3>3.8 Akun dan role</h3>

Saat final submit, sistem membuat user dengan role `mahasiswa` (Spatie). Role ini sudah dibuat oleh
`RolePermissionSeeder`. Jika project dijalankan dari database kosong, jalankan seeder terlebih dahulu:

```bash
php artisan db:seed --class=RolePermissionSeeder
```

<h2 id="langkah">4. Langkah Implementasi</h2>

Berikut urutan kerja yang dipakai. Source code lengkap ada di bagian 5.

<h3>4.1 Siapkan lingkungan</h3>

```bash
php artisan migrate
php artisan storage:link
php artisan optimize:clear
```

Pastikan `public/storage` ada dan database aktif.

<h3>4.2 Buat migration</h3>

```bash
php artisan make:migration create_pendaftaran_mahasiswa_table
```

Migration membuat tabel `pendaftaran_mahasiswa` dengan relasi ke `users` dan `kelas`, kolom `nik` unik,
`nomor_pendaftaran` unik, `minat` bertipe JSON, dan `setuju_syarat` boolean.

<h3>4.3 Buat model</h3>

```bash
php artisan make:model PendaftaranMahasiswa
```

Model mendefinisikan `$fillable`, cast (`tanggal_lahir` &rarr; date, `minat` &rarr; array,
`setuju_syarat` &rarr; boolean, `nilai_rata_rata` &rarr; decimal), relasi `user()` dan `kelas()`,
serta accessor `foto_url` dan `berkas_url`.

<h3>4.4 Buat config pilihan form</h3>

File `config/pendaftaran.php` menyimpan daftar pilihan:

- `agama`
- `jenis_kelamin`
- `kewarganegaraan`
- `jurusan_sekolah`
- `program_studi`
- `jenjang`
- `minat`
- `sumber_informasi`

Dengan config, aturan `Rule::in(config(...))` dan view memakai sumber data yang sama. Tidak ada duplikasi
daftar pilihan di controller dan Blade.

<h3>4.5 Buat FormRequest</h3>

```bash
php artisan make:request PendaftaranRequest
```

`PendaftaranRequest` memilih aturan berdasarkan parameter route `step`:

```php
return match ((int) $this->route('step')) {
    1 => $this->stepOneRules(),
    2 => $this->stepTwoRules(),
    3 => $this->stepThreeRules(),
    4 => $this->stepFourRules(),
    default => [],
};
```

Keuntungan FormRequest:

- Controller tetap tipis.
- Semua aturan, pesan, dan nama atribut terpusat.
- `prepareForValidation()` menormalisasi email dan nomor HP.
- Mudah diuji dan dipakai ulang.

<h3>4.6 Buat controller wizard</h3>

```bash
php artisan make:controller PendaftaranController
```

Method penting:

| Method | Fungsi |
|---|---|
| `start()` | Mengarahkan ke langkah pertama yang belum selesai |
| `show($step)` | Menampilkan form; menolak jika langkah sebelumnya belum selesai |
| `store($step)` | Memvalidasi, menyimpan session, atau finalisasi |
| `success()` | Menampilkan halaman sukses dari flash session |
| `finalize()` | Cek unik ulang, upload file, transaksi user + pendaftaran |
| `ensurePreviousStepsCompleted()` | Mencegah lompat langkah |
| `generateNomorPendaftaran()` | Membuat nomor unik `PMB-YYYY-XXXXXX` |

<div class="note">
<strong>Urutan langkah dijaga dua kali:</strong> di <code>show()</code> dan <code>store()</code>.
Redirect langsung ke <code>/registrasi/step/4</code> tanpa menyelesaikan step 1&ndash;3 akan dikembalikan
ke langkah yang belum selesai.
</div>

<h3>4.7 Daftarkan route</h3>

Route registrasi bersifat publik (di dalam middleware `guest`):

```php
Route::get('/registrasi', [PendaftaranController::class, 'start'])->name('registrasi.start');
Route::get('/registrasi/step/{step}', [PendaftaranController::class, 'show'])
    ->whereNumber('step')->name('registrasi.step');
Route::post('/registrasi/step/{step}', [PendaftaranController::class, 'store'])
    ->whereNumber('step')->name('registrasi.store');
Route::get('/registrasi/sukses', [PendaftaranController::class, 'success'])->name('registrasi.sukses');
```

`whereNumber('step')` mencegah parameter non-angka. Controller tetap memeriksa `1..4` lewat `ensureStepExists()`.

<h3>4.8 Buat view wizard</h3>

Struktur view:

```text
resources/views/registrasi/
├── index.blade.php              # layout wizard + stepper + error summary + form
├── partials/error.blade.php     # komponen kecil @error
├── steps/step-1.blade.php       # akun & kontak
├── steps/step-2.blade.php       # data pribadi + radio WNA + JS toggle
├── steps/step-3.blade.php       # pendidikan + select kelas
├── steps/step-4.blade.php       # ringkasan + checkbox + file + persetujuan
└── success.blade.php            # halaman nomor pendaftaran
```

Detail penting:

- Stepper menautkan langkah yang sudah selesai atau sedang aktif.
- Error summary di atas form menampilkan semua error sekaligus.
- Setiap field punya `@error` inline.
- `old('field', $data['field'] ?? '')` mempertahankan input.
- Radio/checkbox memakai perbandingan nilai.
- `negara_asal` muncul hanya jika WNA (JavaScript kecil di step 2).
- Form memakai `enctype="multipart/form-data"` karena ada file.
- `@csrf` wajib ada.

<h3>4.9 Tambahkan tautan di halaman login</h3>

Di `resources/views/auth/login.blade.php` ditambahkan tautan:

```blade
<p class="hint">
    Belum punya akun?
    <a href="{{ route('registrasi.start') }}">Daftar sebagai mahasiswa baru</a>.
</p>
```

<h3>4.10 Test dan pengaman database</h3>

Feature test `PendaftaranTest` mencakup:

1. Email duplikat, nomor HP tidak valid, password lemah.
2. Password tersimpan terenkripsi di session.
3. Tidak bisa melompat ke langkah 3 tanpa langkah 1.
4. NIK tidak valid dan usia di bawah 15 tahun.
5. WNA wajib mengisi negara asal.
6. File dan persetujuan wajib di langkah 4.
7. Alur lengkap menyimpan user, role, pendaftaran, dan file.

<div class="danger">
<strong>Peringatan penting:</strong> pastikan test selalu memakai SQLite in-memory, bukan MySQL pengembangan.
<code>RefreshDatabase</code> dapat mengosongkan database jika koneksi test salah. Di project ini
<code>phpunit.xml</code> memakai <code>force="true"</code> dan <code>tests/TestCase.php</code> memaksa
<code>APP_ENV=testing</code>, <code>DB_CONNECTION=sqlite</code>, <code>DB_DATABASE=:memory:</code>
sebelum aplikasi di-boot.
</div>

<h3>4.11 Jalankan dan uji</h3>

```bash
php artisan migrate
php artisan optimize:clear
php artisan serve --host=127.0.0.1 --port=8000
php artisan test --filter=PendaftaranTest
```

Buka `http://127.0.0.1:8000/registrasi`, isi 4 langkah, lalu cek halaman sukses dan data di database.

<h2 id="source">5. Source Code Lengkap</h2>

Bagian ini menampilkan isi file yang dibuat dan diubah. Badge <span class="badge badge-new">BARU</span>
berarti file baru, sedangkan <span class="badge badge-updated">DIUBAH</span> berarti file lama yang mengalami perubahan.

### 5.1 Migration tabel pendaftaran <span class="badge badge-new">BARU</span>

**File:** `database/migrations/2026_11_07_000001_create_pendaftaran_mahasiswa_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran_mahasiswa', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nomor_pendaftaran', 30)->unique();
            $table->string('nama_lengkap', 100);
            $table->char('nik', 16)->unique();
            $table->string('tempat_lahir', 60);
            $table->date('tanggal_lahir');
            $table->string('jenis_kelamin', 1);
            $table->string('agama', 20);
            $table->string('kewarganegaraan', 3);
            $table->string('negara_asal', 60)->nullable();
            $table->string('no_hp', 16);
            $table->text('alamat');
            $table->char('kode_pos', 5);
            $table->string('asal_sekolah', 100);
            $table->string('jurusan_sekolah', 50);
            $table->unsignedSmallInteger('tahun_lulus');
            $table->decimal('nilai_rata_rata', 5, 2);
            $table->string('program_studi', 100);
            $table->string('jenjang', 5);
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->json('minat');
            $table->string('sumber_informasi', 50);
            $table->text('catatan')->nullable();
            $table->text('prestasi')->nullable();
            $table->string('foto')->nullable();
            $table->string('berkas')->nullable();
            $table->boolean('setuju_syarat')->default(false);
            $table->string('status', 20)->default('menunggu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_mahasiswa');
    }
};
```

### 5.2 Model PendaftaranMahasiswa <span class="badge badge-new">BARU</span>

**File:** `app/Models/PendaftaranMahasiswa.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranMahasiswa extends Model
{
    protected $table = 'pendaftaran_mahasiswa';

    protected $fillable = [
        'user_id',
        'nomor_pendaftaran',
        'nama_lengkap',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'agama',
        'kewarganegaraan',
        'negara_asal',
        'no_hp',
        'alamat',
        'kode_pos',
        'asal_sekolah',
        'jurusan_sekolah',
        'tahun_lulus',
        'nilai_rata_rata',
        'program_studi',
        'jenjang',
        'kelas_id',
        'minat',
        'sumber_informasi',
        'catatan',
        'prestasi',
        'foto',
        'berkas',
        'setuju_syarat',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'nilai_rata_rata' => 'decimal:2',
            'minat' => 'array',
            'setuju_syarat' => 'boolean',
        ];
    }

    protected function fotoUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->foto ? asset('storage/'.$this->foto) : null
        );
    }

    protected function berkasUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->berkas ? asset('storage/'.$this->berkas) : null
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }
}
```

### 5.3 Config pilihan form <span class="badge badge-new">BARU</span>

**File:** `config/pendaftaran.php`

```php
<?php

return [
    'agama' => [
        'Islam',
        'Kristen',
        'Katolik',
        'Hindu',
        'Buddha',
        'Konghucu',
    ],

    'jenis_kelamin' => [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ],

    'kewarganegaraan' => [
        'WNI' => 'Warga Negara Indonesia',
        'WNA' => 'Warga Negara Asing',
    ],

    'jurusan_sekolah' => [
        'IPA',
        'IPS',
        'Bahasa',
        'SMK Teknik',
        'SMK Bisnis',
        'Lainnya',
    ],

    'program_studi' => [
        'Teknik Informatika',
        'Sistem Informasi',
        'Manajemen',
        'Akuntansi',
    ],

    'jenjang' => [
        'D3',
        'S1',
        'S2',
    ],

    'minat' => [
        'Akademik',
        'Olahraga',
        'Seni',
        'Teknologi',
        'Kewirausahaan',
        'Sosial',
    ],

    'sumber_informasi' => [
        'Website',
        'Media Sosial',
        'Broker',
        'Alumni',
        'Pameran',
        'Lainnya',
    ],
];
```

### 5.4 FormRequest validasi per langkah <span class="badge badge-new">BARU</span>

**File:** `app/Http/Requests/PendaftaranRequest.php`

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge([
                'email' => strtolower(trim((string) $this->input('email'))),
            ]);
        }

        if ($this->has('no_hp')) {
            $this->merge([
                'no_hp' => preg_replace('/[\s-]/', '', (string) $this->input('no_hp')),
            ]);
        }
    }

    public function rules(): array
    {
        return match ((int) $this->route('step')) {
            1 => $this->stepOneRules(),
            2 => $this->stepTwoRules(),
            3 => $this->stepThreeRules(),
            4 => $this->stepFourRules(),
            default => [],
        };
    }

    private function stepOneRules(): array
    {
        return [
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')],
            'no_hp' => ['required', 'string', 'max:16', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    private function stepTwoRules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100', "regex:/^[A-Za-z\\s.'-]+$/u"],
            'nik' => ['required', 'digits:16', Rule::unique('pendaftaran_mahasiswa', 'nik')],
            'tempat_lahir' => ['required', 'string', 'max:60'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:'.now()->subYears(15)->format('Y-m-d')],
            'jenis_kelamin' => ['required', Rule::in(array_keys(config('pendaftaran.jenis_kelamin')))],
            'agama' => ['required', Rule::in(config('pendaftaran.agama'))],
            'kewarganegaraan' => ['required', Rule::in(array_keys(config('pendaftaran.kewarganegaraan')))],
            'negara_asal' => ['nullable', 'required_if:kewarganegaraan,WNA', 'string', 'max:60'],
            'alamat' => ['required', 'string', 'min:10', 'max:255'],
            'kode_pos' => ['required', 'digits:5'],
        ];
    }

    private function stepThreeRules(): array
    {
        return [
            'asal_sekolah' => ['required', 'string', 'max:100'],
            'jurusan_sekolah' => ['required', Rule::in(config('pendaftaran.jurusan_sekolah'))],
            'tahun_lulus' => ['required', 'integer', 'digits:4', 'min:1990', 'max:'.now()->year],
            'nilai_rata_rata' => ['required', 'numeric', 'between:0,100'],
            'program_studi' => ['required', Rule::in(config('pendaftaran.program_studi'))],
            'jenjang' => ['required', Rule::in(config('pendaftaran.jenjang'))],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'prestasi' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function stepFourRules(): array
    {
        return [
            'minat' => ['required', 'array', 'min:1', 'max:3'],
            'minat.*' => ['required', 'string', 'distinct', Rule::in(config('pendaftaran.minat'))],
            'sumber_informasi' => ['required', Rule::in(config('pendaftaran.sumber_informasi'))],
            'catatan' => ['nullable', 'string', 'max:500'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=200,min_height=200'],
            'berkas' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'setuju_syarat' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.max' => 'Nomor HP maksimal 16 karakter.',
            'no_hp.regex' => 'Nomor HP harus berformat Indonesia, contoh 081234567890.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.letters' => 'Password harus mengandung minimal satu huruf.',
            'password.numbers' => 'Password harus mengandung minimal satu angka.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'nama_lengkap.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date' => 'Tanggal lahir tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Usia minimal 15 tahun pada saat pendaftaran.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Pilihan jenis kelamin tidak valid.',
            'agama.required' => 'Agama wajib dipilih.',
            'agama.in' => 'Pilihan agama tidak valid.',
            'kewarganegaraan.required' => 'Kewarganegaraan wajib dipilih.',
            'kewarganegaraan.in' => 'Pilihan kewarganegaraan tidak valid.',
            'negara_asal.required_if' => 'Negara asal wajib diisi untuk WNA.',
            'alamat.required' => 'Alamat wajib diisi.',
            'alamat.min' => 'Alamat minimal 10 karakter.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'kode_pos.required' => 'Kode pos wajib diisi.',
            'kode_pos.digits' => 'Kode pos harus 5 digit angka.',
            'asal_sekolah.required' => 'Asal sekolah wajib diisi.',
            'jurusan_sekolah.required' => 'Jurusan sekolah wajib dipilih.',
            'jurusan_sekolah.in' => 'Pilihan jurusan sekolah tidak valid.',
            'tahun_lulus.required' => 'Tahun lulus wajib diisi.',
            'tahun_lulus.integer' => 'Tahun lulus harus berupa angka.',
            'tahun_lulus.digits' => 'Tahun lulus harus 4 digit.',
            'tahun_lulus.min' => 'Tahun lulus minimal 1990.',
            'tahun_lulus.max' => 'Tahun lulus tidak boleh melebihi tahun berjalan.',
            'nilai_rata_rata.required' => 'Nilai rata-rata wajib diisi.',
            'nilai_rata_rata.numeric' => 'Nilai rata-rata harus berupa angka.',
            'nilai_rata_rata.between' => 'Nilai rata-rata harus antara 0 sampai 100.',
            'program_studi.required' => 'Program studi wajib dipilih.',
            'program_studi.in' => 'Pilihan program studi tidak valid.',
            'jenjang.required' => 'Jenjang wajib dipilih.',
            'jenjang.in' => 'Pilihan jenjang tidak valid.',
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak tersedia.',
            'prestasi.max' => 'Prestasi maksimal 500 karakter.',
            'minat.required' => 'Pilih minimal satu minat.',
            'minat.array' => 'Format minat tidak valid.',
            'minat.min' => 'Pilih minimal satu minat.',
            'minat.max' => 'Minat maksimal tiga pilihan.',
            'minat.*.in' => 'Pilihan minat tidak valid.',
            'minat.*.distinct' => 'Minat tidak boleh dipilih ganda.',
            'sumber_informasi.required' => 'Sumber informasi wajib dipilih.',
            'sumber_informasi.in' => 'Pilihan sumber informasi tidak valid.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
            'foto.required' => 'Foto wajib diunggah.',
            'foto.image' => 'Foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.dimensions' => 'Foto minimal berukuran 200 x 200 piksel.',
            'berkas.required' => 'Berkas pendukung wajib diunggah.',
            'berkas.file' => 'Berkas tidak valid.',
            'berkas.mimes' => 'Berkas harus berformat PDF.',
            'berkas.max' => 'Ukuran berkas maksimal 5 MB.',
            'setuju_syarat.accepted' => 'Anda harus menyetujui syarat dan ketentuan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'no_hp' => 'nomor HP',
            'nama_lengkap' => 'nama lengkap',
            'nik' => 'NIK',
            'tempat_lahir' => 'tempat lahir',
            'tanggal_lahir' => 'tanggal lahir',
            'jenis_kelamin' => 'jenis kelamin',
            'kewarganegaraan' => 'kewarganegaraan',
            'negara_asal' => 'negara asal',
            'kode_pos' => 'kode pos',
            'asal_sekolah' => 'asal sekolah',
            'jurusan_sekolah' => 'jurusan sekolah',
            'tahun_lulus' => 'tahun lulus',
            'nilai_rata_rata' => 'nilai rata-rata',
            'program_studi' => 'program studi',
            'kelas_id' => 'kelas',
            'sumber_informasi' => 'sumber informasi',
        ];
    }
}
```

### 5.5 Controller wizard <span class="badge badge-new">BARU</span>

**File:** `app/Http/Controllers/PendaftaranController.php`

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\PendaftaranRequest;
use App\Models\Kelas;
use App\Models\PendaftaranMahasiswa;
use App\Models\User;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PendaftaranController extends Controller
{
    private const STEPS = [1, 2, 3, 4];

    public function __construct(private ImageUploadService $imageUpload) {}

    public function start(Request $request): RedirectResponse
    {
        for ($step = 1; $step <= 3; $step++) {
            if (! $request->session()->has("registrasi.step_$step")) {
                return redirect()->route('registrasi.step', $step);
            }
        }

        return redirect()->route('registrasi.step', 4);
    }

    public function show(Request $request, int $step): View|RedirectResponse
    {
        $this->ensureStepExists($step);

        if ($redirect = $this->ensurePreviousStepsCompleted($step)) {
            return $redirect;
        }

        return view('registrasi.index', [
            'step' => $step,
            'data' => $request->session()->get('registrasi.data', []),
            'kelas' => Kelas::orderBy('nama_kelas')->get(),
            'completedSteps' => $this->completedSteps($request),
        ]);
    }

    public function store(PendaftaranRequest $request, int $step): RedirectResponse
    {
        $this->ensureStepExists($step);

        if ($redirect = $this->ensurePreviousStepsCompleted($step)) {
            return $redirect;
        }

        $validated = $request->validated();

        if ($step === 1) {
            $validated['password'] = Crypt::encryptString($validated['password']);
        }

        if ($step < 4) {
            $request->session()->put("registrasi.step_$step", $validated);
            $request->session()->put('registrasi.data', array_merge(
                $request->session()->get('registrasi.data', []),
                $validated
            ));

            return redirect()
                ->route('registrasi.step', $step + 1)
                ->with('success', "Langkah $step berhasil disimpan. Silakan lanjutkan.");
        }

        return $this->finalize($request, $validated);
    }

    public function success(Request $request): View|RedirectResponse
    {
        $hasil = $request->session()->get('registrasi_sukses');

        if (! is_array($hasil)) {
            return redirect()->route('registrasi.start');
        }

        return view('registrasi.success', ['hasil' => $hasil]);
    }

    private function finalize(PendaftaranRequest $request, array $stepFour): RedirectResponse
    {
        $data = array_merge(
            $request->session()->get('registrasi.data', []),
            $stepFour
        );

        $request->merge([
            'email' => $data['email'],
            'nik' => $data['nik'],
        ]);

        $request->validate([
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')],
            'nik' => ['required', 'digits:16', Rule::unique('pendaftaran_mahasiswa', 'nik')],
        ], [
            'email.unique' => 'Email sudah terdaftar. Silakan gunakan email lain.',
            'nik.unique' => 'NIK sudah terdaftar. Silakan periksa kembali data Anda.',
        ]);

        $fotoPath = null;
        $berkasPath = null;

        try {
            $fotoPath = $this->imageUpload->store($request->file('foto'), 'pendaftaran');
            $berkasPath = $request->file('berkas')->store('pendaftaran/berkas', 'public');

            $pendaftaran = DB::transaction(function () use ($data, $fotoPath, $berkasPath): PendaftaranMahasiswa {
                $user = User::create([
                    'name' => $data['nama_lengkap'],
                    'email' => $data['email'],
                    'password' => Crypt::decryptString($data['password']),
                ]);

                $user->assignRole('mahasiswa');

                return PendaftaranMahasiswa::create([
                    'user_id' => $user->id,
                    'nomor_pendaftaran' => $this->generateNomorPendaftaran(),
                    'nama_lengkap' => $data['nama_lengkap'],
                    'nik' => $data['nik'],
                    'tempat_lahir' => $data['tempat_lahir'],
                    'tanggal_lahir' => $data['tanggal_lahir'],
                    'jenis_kelamin' => $data['jenis_kelamin'],
                    'agama' => $data['agama'],
                    'kewarganegaraan' => $data['kewarganegaraan'],
                    'negara_asal' => $data['negara_asal'] ?? null,
                    'no_hp' => $data['no_hp'],
                    'alamat' => $data['alamat'],
                    'kode_pos' => $data['kode_pos'],
                    'asal_sekolah' => $data['asal_sekolah'],
                    'jurusan_sekolah' => $data['jurusan_sekolah'],
                    'tahun_lulus' => $data['tahun_lulus'],
                    'nilai_rata_rata' => $data['nilai_rata_rata'],
                    'program_studi' => $data['program_studi'],
                    'jenjang' => $data['jenjang'],
                    'kelas_id' => $data['kelas_id'],
                    'minat' => $data['minat'],
                    'sumber_informasi' => $data['sumber_informasi'],
                    'catatan' => $data['catatan'] ?? null,
                    'prestasi' => $data['prestasi'] ?? null,
                    'foto' => $fotoPath,
                    'berkas' => $berkasPath,
                    'setuju_syarat' => true,
                ]);
            });
        } catch (\Throwable $e) {
            $this->imageUpload->delete($fotoPath);

            if ($berkasPath) {
                Storage::disk('public')->delete($berkasPath);
            }

            throw $e;
        }

        $request->session()->forget('registrasi');
        $request->session()->flash('registrasi_sukses', [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'nama_lengkap' => $pendaftaran->nama_lengkap,
            'email' => $data['email'],
            'program_studi' => $pendaftaran->program_studi,
            'jenjang' => $pendaftaran->jenjang,
        ]);

        return redirect()->route('registrasi.sukses');
    }

    private function ensureStepExists(int $step): void
    {
        abort_unless(in_array($step, self::STEPS, true), 404);
    }

    private function ensurePreviousStepsCompleted(int $step): ?RedirectResponse
    {
        for ($i = 1; $i < $step; $i++) {
            if (! session()->has("registrasi.step_$i")) {
                return redirect()
                    ->route('registrasi.step', $i)
                    ->with('error', "Langkah $i belum selesai. Silakan lengkapi terlebih dahulu.");
            }
        }

        return null;
    }

    private function completedSteps(Request $request): array
    {
        return array_values(array_filter(
            self::STEPS,
            fn (int $step): bool => $request->session()->has("registrasi.step_$step")
        ));
    }

    private function generateNomorPendaftaran(): string
    {
        do {
            $nomor = 'PMB-'.now()->format('Y').'-'.Str::upper(Str::random(6));
        } while (PendaftaranMahasiswa::where('nomor_pendaftaran', $nomor)->exists());

        return $nomor;
    }
}
```

### 5.6 Layout wizard dan stepper <span class="badge badge-new">BARU</span>

**File:** `resources/views/registrasi/index.blade.php`

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Mahasiswa Baru - Langkah {{ $step }}</title>
    <style>
        @include('partials.style')

        body {
            max-width: 900px;
            background-color: #f7f8fa;
        }

        .wizard-shell {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 28px;
            margin-top: 10px;
        }

        .wizard-header h1 {
            margin-bottom: 4px;
        }

        .wizard-header p {
            margin-top: 0;
            color: #555;
        }

        .stepper {
            display: flex;
            gap: 8px;
            list-style: none;
            padding: 0;
            margin: 24px 0 20px;
            flex-wrap: wrap;
        }

        .stepper li {
            flex: 1 1 150px;
            display: flex;
            align-items: center;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: #fafafa;
            color: #777;
            font-size: 14px;
        }

        .stepper li a {
            display: flex;
            align-items: center;
            gap: 8px;
            color: inherit;
            text-decoration: none;
            width: 100%;
        }

        .stepper li.active {
            border-color: #155eef;
            background: #eef4ff;
            color: #0b3ea8;
            font-weight: bold;
        }

        .stepper li.done {
            border-color: #2da44e;
            background: #eef9f0;
            color: #176b2c;
        }

        .step-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            margin-right: 8px;
            border-radius: 50%;
            background: #e6e6e6;
            font-weight: bold;
            flex: 0 0 auto;
        }

        .stepper li a .step-number {
            margin-right: 0;
        }

        .stepper li.active .step-number {
            background: #155eef;
            color: #fff;
        }

        .stepper li.done .step-number {
            background: #2da44e;
            color: #fff;
        }

        .form-card {
            border-top: 4px solid #155eef;
            padding-top: 18px;
        }

        .form-card h2 {
            margin-top: 0;
        }

        .wizard-form {
            display: block;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 4px 18px;
        }

        .field {
            margin-bottom: 14px;
        }

        .field.full {
            grid-column: 1 / -1;
        }

        .field > label {
            display: block;
            margin-bottom: 5px;
        }

        .field input[type="text"],
        .field input[type="email"],
        .field input[type="tel"],
        .field input[type="password"],
        .field input[type="number"],
        .field input[type="date"],
        .field input[type="file"],
        .field select,
        .field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 9px;
            border: 1px solid #b9b9b9;
            border-radius: 4px;
            font-family: inherit;
            font-size: 14px;
            background: #fff;
        }

        .field textarea {
            min-height: 90px;
            resize: vertical;
        }

        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            outline: 2px solid #b6cdf8;
            border-color: #155eef;
        }

        .field input.is-invalid,
        .field select.is-invalid,
        .field textarea.is-invalid {
            border-color: #a40000;
            background: #fff7f7;
        }

        .radio-group,
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 16px;
            padding-top: 4px;
        }

        .radio-group label,
        .checkbox-group label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: normal;
            margin: 0;
            cursor: pointer;
        }

        .field input[type="radio"],
        .field input[type="checkbox"] {
            width: auto;
            margin: 0;
        }

        .field-error {
            display: block;
            margin-top: 4px;
            color: #a40000;
            font-size: 13px;
        }

        .error-summary {
            padding: 12px 12px 12px 16px;
            background: #ffecec;
            border: 1px solid #e0a0a0;
            border-radius: 6px;
            color: #a40000;
            margin-bottom: 18px;
        }

        .error-summary ul {
            margin: 8px 0 0 18px;
            padding: 0;
        }

        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid #e5e5e5;
        }

        .summary-box {
            background: #f8f9fb;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 20px;
        }

        .summary-box h3 {
            margin: 0 0 8px;
            font-size: 16px;
        }

        .summary-list {
            display: grid;
            grid-template-columns: 180px 1fr;
            gap: 4px 12px;
            margin: 0;
            font-size: 14px;
        }

        .summary-list dt {
            color: #555;
        }

        .summary-list dd {
            margin: 0;
            font-weight: 600;
        }

        .required-mark {
            color: #a40000;
        }

        .file-note {
            font-size: 12px;
            color: #666;
            margin-top: 4px;
        }

        @media (max-width: 640px) {
            .wizard-shell {
                padding: 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .summary-list {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column-reverse;
                align-items: stretch;
            }

            .form-actions .btn,
            .form-actions button {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="wizard-shell">
        <div class="wizard-header">
            <h1>Pendaftaran Mahasiswa Baru</h1>
            <p>Lengkapi data dalam 4 langkah. Data sementara disimpan di session sampai Anda mengirim pendaftaran.</p>
        </div>

        @php
            $labels = [
                1 => 'Akun & Kontak',
                2 => 'Data Pribadi',
                3 => 'Pendidikan',
                4 => 'Berkas & Konfirmasi',
            ];
        @endphp

        <ol class="stepper">
            @foreach ($labels as $number => $label)
                @php
                    $isActive = $number === $step;
                    $isDone = in_array($number, $completedSteps, true);
                @endphp

                <li class="{{ $isActive ? 'active' : ($isDone ? 'done' : '') }}">
                    @if ($isDone || $isActive)
                        <a href="{{ route('registrasi.step', $number) }}">
                            <span class="step-number">{{ $isDone && ! $isActive ? '✓' : $number }}</span>
                            <span>{{ $label }}</span>
                        </a>
                    @else
                        <span class="step-number">{{ $number }}</span>
                        <span>{{ $label }}</span>
                    @endif
                </li>
            @endforeach
        </ol>

        @if (session('success'))
            <p class="success">{{ session('success') }}</p>
        @endif

        @if (session('error'))
            <div class="error-summary">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="error-summary">
                <strong>Ada {{ $errors->count() }} data yang perlu diperbaiki:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="form-card">
            <h2>Langkah {{ $step }}: {{ $labels[$step] }}</h2>

            <form class="wizard-form" method="POST" action="{{ route('registrasi.store', $step) }}" enctype="multipart/form-data">
                @csrf

                @include('registrasi.steps.step-'.$step)

                <div class="form-actions">
                    @if ($step > 1)
                        <a href="{{ route('registrasi.step', $step - 1) }}" class="btn">Kembali</a>
                    @else
                        <span></span>
                    @endif

                    <button type="submit">
                        {{ $step === 4 ? 'Kirim Pendaftaran' : 'Lanjut ke Langkah '.($step + 1) }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <p class="hint" style="text-align: center; margin-top: 16px;">
        Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>.
    </p>
</body>
</html>
```

### 5.7 Partial error <span class="badge badge-new">BARU</span>

**File:** `resources/views/registrasi/partials/error.blade.php`

```blade
@error($field)
    <span class="field-error">{{ $message }}</span>
@enderror
```

### 5.8 Step 1: Akun & Kontak <span class="badge badge-new">BARU</span>

**File:** `resources/views/registrasi/steps/step-1.blade.php`

```blade
<div class="form-grid">
    <div class="field full">
        <label for="email">Email <span class="required-mark">*</span></label>
        <input
            type="email"
            id="email"
            name="email"
            value="{{ old('email', $data['email'] ?? '') }}"
            maxlength="100"
            autocomplete="email"
            placeholder="nama@email.com"
            class="@error('email') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'email'])
        <span class="hint">Email ini akan menjadi akun login Anda.</span>
    </div>

    <div class="field">
        <label for="no_hp">Nomor HP <span class="required-mark">*</span></label>
        <input
            type="tel"
            id="no_hp"
            name="no_hp"
            value="{{ old('no_hp', $data['no_hp'] ?? '') }}"
            maxlength="16"
            autocomplete="tel"
            placeholder="081234567890"
            class="@error('no_hp') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'no_hp'])
        <span class="hint">Format: 08..., 628..., atau +628....</span>
    </div>

    <div class="field">
        <label for="password">Password <span class="required-mark">*</span></label>
        <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            autocomplete="new-password"
            class="@error('password') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'password'])
        <span class="hint">Minimal 8 karakter, mengandung huruf dan angka.</span>
    </div>

    <div class="field">
        <label for="password_confirmation">Konfirmasi Password <span class="required-mark">*</span></label>
        <input
            type="password"
            id="password_confirmation"
            name="password_confirmation"
            minlength="8"
            autocomplete="new-password"
            required
        >
        <span class="hint">Ulangi password yang sama.</span>
    </div>
</div>
```

### 5.9 Step 2: Data Pribadi <span class="badge badge-new">BARU</span>

**File:** `resources/views/registrasi/steps/step-2.blade.php`

```blade
<div class="form-grid">
    <div class="field full">
        <label for="nama_lengkap">Nama Lengkap <span class="required-mark">*</span></label>
        <input
            type="text"
            id="nama_lengkap"
            name="nama_lengkap"
            value="{{ old('nama_lengkap', $data['nama_lengkap'] ?? '') }}"
            maxlength="100"
            autocomplete="name"
            class="@error('nama_lengkap') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'nama_lengkap'])
    </div>

    <div class="field">
        <label for="nik">NIK <span class="required-mark">*</span></label>
        <input
            type="text"
            id="nik"
            name="nik"
            value="{{ old('nik', $data['nik'] ?? '') }}"
            maxlength="16"
            inputmode="numeric"
            placeholder="16 digit angka"
            class="@error('nik') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'nik'])
        <span class="hint">Harus tepat 16 digit angka.</span>
    </div>

    <div class="field">
        <label for="tempat_lahir">Tempat Lahir <span class="required-mark">*</span></label>
        <input
            type="text"
            id="tempat_lahir"
            name="tempat_lahir"
            value="{{ old('tempat_lahir', $data['tempat_lahir'] ?? '') }}"
            maxlength="60"
            class="@error('tempat_lahir') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'tempat_lahir'])
    </div>

    <div class="field">
        <label for="tanggal_lahir">Tanggal Lahir <span class="required-mark">*</span></label>
        <input
            type="date"
            id="tanggal_lahir"
            name="tanggal_lahir"
            value="{{ old('tanggal_lahir', $data['tanggal_lahir'] ?? '') }}"
            max="{{ now()->format('Y-m-d') }}"
            class="@error('tanggal_lahir') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'tanggal_lahir'])
        <span class="hint">Usia minimal 15 tahun.</span>
    </div>

    <div class="field">
        <label>Jenis Kelamin <span class="required-mark">*</span></label>
        <div class="radio-group">
            @foreach (config('pendaftaran.jenis_kelamin') as $value => $label)
                <label for="jenis-kelamin-{{ strtolower($value) }}">
                    <input
                        type="radio"
                        id="jenis-kelamin-{{ strtolower($value) }}"
                        name="jenis_kelamin"
                        value="{{ $value }}"
                        {{ old('jenis_kelamin', $data['jenis_kelamin'] ?? '') === $value ? 'checked' : '' }}
                    >
                    {{ $label }}
                </label>
            @endforeach
        </div>
        @include('registrasi.partials.error', ['field' => 'jenis_kelamin'])
    </div>

    <div class="field">
        <label for="agama">Agama <span class="required-mark">*</span></label>
        <select id="agama" name="agama" class="@error('agama') is-invalid @enderror" required>
            <option value="">-- Pilih Agama --</option>
            @foreach (config('pendaftaran.agama') as $agama)
                <option value="{{ $agama }}" {{ old('agama', $data['agama'] ?? '') === $agama ? 'selected' : '' }}>
                    {{ $agama }}
                </option>
            @endforeach
        </select>
        @include('registrasi.partials.error', ['field' => 'agama'])
    </div>

    <div class="field full">
        <label>Kewarganegaraan <span class="required-mark">*</span></label>
        <div class="radio-group">
            @foreach (config('pendaftaran.kewarganegaraan') as $value => $label)
                <label for="kewarganegaraan-{{ strtolower($value) }}">
                    <input
                        type="radio"
                        id="kewarganegaraan-{{ strtolower($value) }}"
                        name="kewarganegaraan"
                        value="{{ $value }}"
                        {{ old('kewarganegaraan', $data['kewarganegaraan'] ?? 'WNI') === $value ? 'checked' : '' }}
                    >
                    {{ $label }}
                </label>
            @endforeach
        </div>
        @include('registrasi.partials.error', ['field' => 'kewarganegaraan'])
    </div>

    <div class="field full" id="negara-asal-field" style="display: none;">
        <label for="negara_asal">Negara Asal</label>
        <input
            type="text"
            id="negara_asal"
            name="negara_asal"
            value="{{ old('negara_asal', $data['negara_asal'] ?? '') }}"
            maxlength="60"
            class="@error('negara_asal') is-invalid @enderror"
        >
        @include('registrasi.partials.error', ['field' => 'negara_asal'])
        <span class="hint">Wajib diisi jika memilih WNA.</span>
    </div>

    <div class="field full">
        <label for="alamat">Alamat Lengkap <span class="required-mark">*</span></label>
        <textarea
            id="alamat"
            name="alamat"
            maxlength="255"
            minlength="10"
            class="@error('alamat') is-invalid @enderror"
            required
        >{{ old('alamat', $data['alamat'] ?? '') }}</textarea>
        @include('registrasi.partials.error', ['field' => 'alamat'])
        <span class="hint">Minimal 10 karakter.</span>
    </div>

    <div class="field">
        <label for="kode_pos">Kode Pos <span class="required-mark">*</span></label>
        <input
            type="text"
            id="kode_pos"
            name="kode_pos"
            value="{{ old('kode_pos', $data['kode_pos'] ?? '') }}"
            maxlength="5"
            inputmode="numeric"
            class="@error('kode_pos') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'kode_pos'])
        <span class="hint">5 digit angka.</span>
    </div>
</div>

<script>
    (function () {
        const wna = document.getElementById('kewarganegaraan-wna');
        const field = document.getElementById('negara-asal-field');

        if (!wna || !field) {
            return;
        }

        const toggle = () => {
            field.style.display = wna.checked ? '' : 'none';
        };

        document.querySelectorAll('input[name="kewarganegaraan"]').forEach((input) => {
            input.addEventListener('change', toggle);
        });

        toggle();
    })();
</script>
```

### 5.10 Step 3: Pendidikan <span class="badge badge-new">BARU</span>

**File:** `resources/views/registrasi/steps/step-3.blade.php`

```blade
<div class="form-grid">
    <div class="field full">
        <label for="asal_sekolah">Asal Sekolah <span class="required-mark">*</span></label>
        <input
            type="text"
            id="asal_sekolah"
            name="asal_sekolah"
            value="{{ old('asal_sekolah', $data['asal_sekolah'] ?? '') }}"
            maxlength="100"
            placeholder="Contoh: SMA Negeri 1 Malang"
            class="@error('asal_sekolah') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'asal_sekolah'])
    </div>

    <div class="field">
        <label for="jurusan_sekolah">Jurusan Sekolah <span class="required-mark">*</span></label>
        <select id="jurusan_sekolah" name="jurusan_sekolah" class="@error('jurusan_sekolah') is-invalid @enderror" required>
            <option value="">-- Pilih Jurusan --</option>
            @foreach (config('pendaftaran.jurusan_sekolah') as $jurusan)
                <option value="{{ $jurusan }}" {{ old('jurusan_sekolah', $data['jurusan_sekolah'] ?? '') === $jurusan ? 'selected' : '' }}>
                    {{ $jurusan }}
                </option>
            @endforeach
        </select>
        @include('registrasi.partials.error', ['field' => 'jurusan_sekolah'])
    </div>

    <div class="field">
        <label for="tahun_lulus">Tahun Lulus <span class="required-mark">*</span></label>
        <input
            type="number"
            id="tahun_lulus"
            name="tahun_lulus"
            value="{{ old('tahun_lulus', $data['tahun_lulus'] ?? '') }}"
            min="1990"
            max="{{ now()->year }}"
            placeholder="{{ now()->year }}"
            class="@error('tahun_lulus') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'tahun_lulus'])
    </div>

    <div class="field">
        <label for="nilai_rata_rata">Nilai Rata-rata <span class="required-mark">*</span></label>
        <input
            type="number"
            id="nilai_rata_rata"
            name="nilai_rata_rata"
            value="{{ old('nilai_rata_rata', $data['nilai_rata_rata'] ?? '') }}"
            min="0"
            max="100"
            step="0.01"
            placeholder="Contoh: 85.50"
            class="@error('nilai_rata_rata') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'nilai_rata_rata'])
        <span class="hint">Skala 0 sampai 100.</span>
    </div>

    <div class="field">
        <label for="program_studi">Program Studi <span class="required-mark">*</span></label>
        <select id="program_studi" name="program_studi" class="@error('program_studi') is-invalid @enderror" required>
            <option value="">-- Pilih Program Studi --</option>
            @foreach (config('pendaftaran.program_studi') as $prodi)
                <option value="{{ $prodi }}" {{ old('program_studi', $data['program_studi'] ?? '') === $prodi ? 'selected' : '' }}>
                    {{ $prodi }}
                </option>
            @endforeach
        </select>
        @include('registrasi.partials.error', ['field' => 'program_studi'])
    </div>

    <div class="field">
        <label>Jenjang <span class="required-mark">*</span></label>
        <div class="radio-group">
            @foreach (config('pendaftaran.jenjang') as $jenjang)
                <label for="jenjang-{{ strtolower($jenjang) }}">
                    <input
                        type="radio"
                        id="jenjang-{{ strtolower($jenjang) }}"
                        name="jenjang"
                        value="{{ $jenjang }}"
                        {{ old('jenjang', $data['jenjang'] ?? '') === $jenjang ? 'checked' : '' }}
                    >
                    {{ $jenjang }}
                </label>
            @endforeach
        </div>
        @include('registrasi.partials.error', ['field' => 'jenjang'])
    </div>

    <div class="field full">
        <label for="kelas_id">Kelas <span class="required-mark">*</span></label>
        <select id="kelas_id" name="kelas_id" class="@error('kelas_id') is-invalid @enderror" required>
            <option value="">-- Pilih Kelas --</option>
            @foreach ($kelas as $k)
                <option value="{{ $k->id }}" {{ (string) old('kelas_id', $data['kelas_id'] ?? '') === (string) $k->id ? 'selected' : '' }}>
                    {{ $k->nama_kelas }} - {{ $k->jurusan }} ({{ $k->angkatan }})
                </option>
            @endforeach
        </select>
        @include('registrasi.partials.error', ['field' => 'kelas_id'])
        <span class="hint">Pilihan ini divalidasi dengan aturan exists ke tabel kelas.</span>
    </div>

    <div class="field full">
        <label for="prestasi">Prestasi / Catatan Pendidikan</label>
        <textarea
            id="prestasi"
            name="prestasi"
            maxlength="500"
            placeholder="Opsional. Contoh: Juara 2 Olimpiade Matematika tingkat provinsi."
            class="@error('prestasi') is-invalid @enderror"
        >{{ old('prestasi', $data['prestasi'] ?? '') }}</textarea>
        @include('registrasi.partials.error', ['field' => 'prestasi'])
        <span class="hint">Opsional, maksimal 500 karakter.</span>
    </div>
</div>
```

### 5.11 Step 4: Berkas & Konfirmasi <span class="badge badge-new">BARU</span>

**File:** `resources/views/registrasi/steps/step-4.blade.php`

```blade
@php
    $kelasTerpilih = $kelas->firstWhere('id', (int) ($data['kelas_id'] ?? 0));
@endphp

<div class="summary-box">
    <h3>Ringkasan Data Sebelumnya</h3>
    <dl class="summary-list">
        <dt>Email</dt>
        <dd>{{ $data['email'] ?? '-' }}</dd>

        <dt>Nomor HP</dt>
        <dd>{{ $data['no_hp'] ?? '-' }}</dd>

        <dt>Nama Lengkap</dt>
        <dd>{{ $data['nama_lengkap'] ?? '-' }}</dd>

        <dt>NIK</dt>
        <dd>{{ $data['nik'] ?? '-' }}</dd>

        <dt>Tanggal Lahir</dt>
        <dd>{{ isset($data['tanggal_lahir']) ? \Illuminate\Support\Carbon::parse($data['tanggal_lahir'])->format('d-m-Y') : '-' }}</dd>

        <dt>Jenis Kelamin</dt>
        <dd>{{ config('pendaftaran.jenis_kelamin.'.($data['jenis_kelamin'] ?? ''), '-') }}</dd>

        <dt>Agama</dt>
        <dd>{{ $data['agama'] ?? '-' }}</dd>

        <dt>Kewarganegaraan</dt>
        <dd>{{ $data['kewarganegaraan'] ?? '-' }}</dd>

        <dt>Program Studi</dt>
        <dd>{{ $data['program_studi'] ?? '-' }} ({{ $data['jenjang'] ?? '-' }})</dd>

        <dt>Kelas</dt>
        <dd>{{ $kelasTerpilih?->nama_kelas ?? '-' }}</dd>
    </dl>
</div>

<div class="form-grid">
    <div class="field full">
        <label>Minat & Bakat <span class="required-mark">*</span></label>
        <div class="checkbox-group">
            @foreach (config('pendaftaran.minat') as $minat)
                <label for="minat-{{ strtolower($minat) }}">
                    <input
                        type="checkbox"
                        id="minat-{{ strtolower($minat) }}"
                        name="minat[]"
                        value="{{ $minat }}"
                        {{ in_array($minat, (array) old('minat', $data['minat'] ?? []), true) ? 'checked' : '' }}
                    >
                    {{ $minat }}
                </label>
            @endforeach
        </div>
        @include('registrasi.partials.error', ['field' => 'minat'])
        <span class="hint">Pilih minimal 1 dan maksimal 3 minat.</span>
    </div>

    <div class="field full">
        <label>Sumber Informasi <span class="required-mark">*</span></label>
        <div class="radio-group">
            @foreach (config('pendaftaran.sumber_informasi') as $sumber)
                <label for="sumber-{{ strtolower(str_replace(' ', '-', $sumber)) }}">
                    <input
                        type="radio"
                        id="sumber-{{ strtolower(str_replace(' ', '-', $sumber)) }}"
                        name="sumber_informasi"
                        value="{{ $sumber }}"
                        {{ old('sumber_informasi', $data['sumber_informasi'] ?? '') === $sumber ? 'checked' : '' }}
                    >
                    {{ $sumber }}
                </label>
            @endforeach
        </div>
        @include('registrasi.partials.error', ['field' => 'sumber_informasi'])
    </div>

    <div class="field full">
        <label for="catatan">Catatan Tambahan</label>
        <textarea
            id="catatan"
            name="catatan"
            maxlength="500"
            placeholder="Opsional. Contoh: membutuhkan informasi beasiswa."
            class="@error('catatan') is-invalid @enderror"
        >{{ old('catatan', $data['catatan'] ?? '') }}</textarea>
        @include('registrasi.partials.error', ['field' => 'catatan'])
        <span class="hint">Opsional, maksimal 500 karakter.</span>
    </div>

    <div class="field">
        <label for="foto">Foto Diri <span class="required-mark">*</span></label>
        <input
            type="file"
            id="foto"
            name="foto"
            accept="image/jpeg,image/png,image/webp"
            class="@error('foto') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'foto'])
        <span class="file-note">JPG/JPEG/PNG/WebP, maksimal 2 MB, minimal 200 x 200 piksel.</span>
    </div>

    <div class="field">
        <label for="berkas">Berkas Pendukung <span class="required-mark">*</span></label>
        <input
            type="file"
            id="berkas"
            name="berkas"
            accept="application/pdf"
            class="@error('berkas') is-invalid @enderror"
            required
        >
        @include('registrasi.partials.error', ['field' => 'berkas'])
        <span class="file-note">PDF, maksimal 5 MB. Contoh: scan ijazah atau rapor.</span>
    </div>

    <div class="field full">
        <label for="setuju_syarat" style="font-weight: normal; display: flex; gap: 8px; align-items: flex-start;">
            <input
                type="checkbox"
                id="setuju_syarat"
                name="setuju_syarat"
                value="1"
                {{ old('setuju_syarat') ? 'checked' : '' }}
                required
            >
            <span>
                Saya menyatakan bahwa data yang saya isi benar dan menyetujui syarat serta ketentuan
                pendaftaran. <span class="required-mark">*</span>
            </span>
        </label>
        @include('registrasi.partials.error', ['field' => 'setuju_syarat'])
    </div>

    <div class="field full">
        <p class="hint" style="margin: 0;">
            Catatan: jika validasi gagal, file yang sudah dipilih harus dipilih ulang karena browser
            tidak mengirim ulang isi file secara otomatis.
        </p>
    </div>
</div>
```

### 5.12 Halaman sukses <span class="badge badge-new">BARU</span>

**File:** `resources/views/registrasi/success.blade.php`

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Berhasil</title>
    <style>
        @include('partials.style')

        body {
            max-width: 640px;
            background-color: #f7f8fa;
        }

        .success-card {
            margin-top: 40px;
            padding: 30px;
            background: #fff;
            border: 1px solid #ddd;
            border-top: 6px solid #2da44e;
            border-radius: 8px;
        }

        .success-card h1 {
            margin-top: 0;
            color: #176b2c;
        }

        .success-card .nomor {
            font-size: 24px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #155eef;
        }

        .success-card table {
            margin-top: 22px;
        }

        .status {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            background: #fff4d6;
            color: #8a6100;
            font-size: 13px;
            font-weight: bold;
        }

        .success-card .btn {
            margin-top: 22px;
        }
    </style>
</head>
<body>
    <div class="success-card">
        <h1>Pendaftaran Berhasil</h1>
        <p>
            Terima kasih, <strong>{{ $hasil['nama_lengkap'] }}</strong>.
            Data pendaftaran Anda sudah kami terima.
        </p>

        <table>
            <tr>
                <th>Nomor Pendaftaran</th>
                <td class="nomor">{{ $hasil['nomor_pendaftaran'] }}</td>
            </tr>
            <tr>
                <th>Email</th>
                <td>{{ $hasil['email'] }}</td>
            </tr>
            <tr>
                <th>Program Studi</th>
                <td>{{ $hasil['program_studi'] }} ({{ $hasil['jenjang'] }})</td>
            </tr>
            <tr>
                <th>Status</th>
                <td><span class="status">Menunggu verifikasi</span></td>
            </tr>
        </table>

        <p class="hint">
            Simpan nomor pendaftaran ini. Akun login sudah dibuat dengan email yang Anda daftarkan.
        </p>

        <a href="{{ route('login') }}" class="btn">Masuk ke Aplikasi</a>
    </div>
</body>
</html>
```

### 5.13 Feature test registrasi <span class="badge badge-new">BARU</span>

**File:** `tests/Feature/PendaftaranTest.php`

```php
<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\PendaftaranMahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'mahasiswa', 'guard_name' => 'web']);
    }

    public function test_langkah_pertama_menolak_email_duplikat_nomor_hp_tidak_valid_dan_password_lemah(): void
    {
        User::factory()->create(['email' => 'admin@example.test']);

        $response = $this->from(route('registrasi.step', 1))
            ->post(route('registrasi.store', 1), [
                'email' => 'admin@example.test',
                'no_hp' => '12345',
                'password' => 'abcdefgh',
                'password_confirmation' => 'abcdefgh',
            ]);

        $response->assertRedirect(route('registrasi.step', 1));
        $response->assertSessionHasErrors(['email', 'no_hp', 'password']);
        $this->assertNull(session('registrasi.step_1'));
    }

    public function test_langkah_pertama_yang_valid_mengenkripsi_password_di_session(): void
    {
        $response = $this->post(route('registrasi.store', 1), $this->stepOneData());

        $response->assertRedirect(route('registrasi.step', 2));
        $response->assertSessionHas('registrasi.step_1');

        $stepOne = session('registrasi.step_1');
        $this->assertNotSame('rahasia123', $stepOne['password']);
    }

    public function test_tidak_bisa_melompati_langkah_sebelumnya(): void
    {
        $response = $this->get(route('registrasi.step', 3));

        $response->assertRedirect(route('registrasi.step', 1));
        $response->assertSessionHas('error');
    }

    public function test_langkah_kedua_menolak_nik_tidak_valid_dan_usia_di_bawah_15_tahun(): void
    {
        $this->post(route('registrasi.store', 1), $this->stepOneData());

        $response = $this->from(route('registrasi.step', 2))
            ->post(route('registrasi.store', 2), $this->stepTwoData([
                'nik' => '123',
                'tanggal_lahir' => now()->subYears(10)->format('Y-m-d'),
            ]));

        $response->assertRedirect(route('registrasi.step', 2));
        $response->assertSessionHasErrors(['nik', 'tanggal_lahir']);
    }

    public function test_wna_wajib_mengisi_negara_asal(): void
    {
        $this->post(route('registrasi.store', 1), $this->stepOneData());

        $response = $this->from(route('registrasi.step', 2))
            ->post(route('registrasi.store', 2), $this->stepTwoData([
                'kewarganegaraan' => 'WNA',
                'negara_asal' => '',
            ]));

        $response->assertRedirect(route('registrasi.step', 2));
        $response->assertSessionHasErrors('negara_asal');

        $response = $this->post(route('registrasi.store', 2), $this->stepTwoData([
            'kewarganegaraan' => 'WNA',
            'negara_asal' => 'Malaysia',
        ]));

        $response->assertRedirect(route('registrasi.step', 3));
    }

    public function test_langkah_keempat_menolak_file_yang_tidak_lengkap(): void
    {
        Storage::fake('public');
        $this->completeFirstThreeSteps();

        $response = $this->from(route('registrasi.step', 4))
            ->post(route('registrasi.store', 4), [
                'minat' => ['Teknologi'],
                'sumber_informasi' => 'Website',
            ]);

        $response->assertRedirect(route('registrasi.step', 4));
        $response->assertSessionHasErrors(['foto', 'berkas', 'setuju_syarat']);
    }

    public function test_pendaftaran_lengkap_menyimpan_user_pendaftaran_file_dan_role(): void
    {
        Storage::fake('public');
        $this->completeFirstThreeSteps();

        $response = $this->post(route('registrasi.store', 4), $this->stepFourData());

        $response->assertRedirect(route('registrasi.sukses'));

        $user = User::where('email', 'calon@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('mahasiswa'));

        $pendaftaran = PendaftaranMahasiswa::firstOrFail();
        $this->assertSame($user->id, $pendaftaran->user_id);
        $this->assertSame('3573010101010001', $pendaftaran->nik);
        $this->assertSame(['Teknologi', 'Olahraga'], $pendaftaran->minat);
        $this->assertTrue($pendaftaran->setuju_syarat);

        Storage::disk('public')->assertExists($pendaftaran->foto);
        Storage::disk('public')->assertExists($pendaftaran->berkas);
        $this->assertNull(session('registrasi'));

        $this->get(route('registrasi.sukses'))
            ->assertOk()
            ->assertSee($pendaftaran->nomor_pendaftaran);
    }

    private function completeFirstThreeSteps(): void
    {
        $this->post(route('registrasi.store', 1), $this->stepOneData());
        $this->post(route('registrasi.store', 2), $this->stepTwoData());

        $kelas = Kelas::create([
            'nama_kelas' => 'ASE11',
            'angkatan' => now()->year,
            'jurusan' => 'Teknik Informatika',
        ]);

        $this->post(route('registrasi.store', 3), $this->stepThreeData($kelas));
    }

    private function stepOneData(array $override = []): array
    {
        return array_merge([
            'email' => 'calon@example.test',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $override);
    }

    private function stepTwoData(array $override = []): array
    {
        return array_merge([
            'nama_lengkap' => 'Budi Santoso',
            'nik' => '3573010101010001',
            'tempat_lahir' => 'Malang',
            'tanggal_lahir' => now()->subYears(20)->format('Y-m-d'),
            'jenis_kelamin' => 'L',
            'agama' => 'Islam',
            'kewarganegaraan' => 'WNI',
            'negara_asal' => '',
            'alamat' => 'Jl. Merdeka No. 10, Malang',
            'kode_pos' => '65111',
        ], $override);
    }

    private function stepThreeData(Kelas $kelas, array $override = []): array
    {
        return array_merge([
            'asal_sekolah' => 'SMA Negeri 1 Malang',
            'jurusan_sekolah' => 'IPA',
            'tahun_lulus' => now()->subYears(2)->year,
            'nilai_rata_rata' => '88.50',
            'program_studi' => 'Teknik Informatika',
            'jenjang' => 'S1',
            'kelas_id' => $kelas->id,
            'prestasi' => 'Juara 1 Olimpiade Matematika',
        ], $override);
    }

    private function stepFourData(array $override = []): array
    {
        return array_merge([
            'minat' => ['Teknologi', 'Olahraga'],
            'sumber_informasi' => 'Website',
            'catatan' => 'Membutuhkan informasi beasiswa.',
            'foto' => UploadedFile::fake()->image('foto.jpg', 600, 600),
            'berkas' => UploadedFile::fake()->create('ijazah.pdf', 200, 'application/pdf'),
            'setuju_syarat' => '1',
        ], $override);
    }
}
```

### 5.14 Route registrasi <span class="badge badge-updated">DIUBAH</span>

**File:** `routes/web.php`

```php
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\JadwalKuliahController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Route Autentikasi
|--------------------------------------------------------------------------
| Halaman login hanya untuk tamu (guest). Logout butuh status login.
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    /*
    |----------------------------------------------------------------------
    | Registrasi mahasiswa baru: 4 langkah, data sementara di session.
    |----------------------------------------------------------------------
    */
    Route::get('/registrasi', [PendaftaranController::class, 'start'])->name('registrasi.start');
    Route::get('/registrasi/step/{step}', [PendaftaranController::class, 'show'])
        ->whereNumber('step')
        ->name('registrasi.step');
    Route::post('/registrasi/step/{step}', [PendaftaranController::class, 'store'])
        ->whereNumber('step')
        ->name('registrasi.store');
    Route::get('/registrasi/sukses', [PendaftaranController::class, 'success'])->name('registrasi.sukses');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Route Menu Konten: dijaga permission "menu-<slug>"
|--------------------------------------------------------------------------
| Menu yang boleh tampil diatur per role lewat permission menu (RBAC Control).
| Aksi tulis (create/store/edit/update/destroy) tetap khusus role admin.
| Grup tulis didaftarkan LEBIH DULU agar "create" tidak tertangkap "{id}".
*/
Route::middleware('auth')->group(function () {
    Route::middleware('permission:menu-mahasiswa')->group(function () {
        Route::resource('mahasiswa', MahasiswaController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('mahasiswa', MahasiswaController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:menu-dosen')->group(function () {
        Route::resource('dosen', DosenController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('dosen', DosenController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:menu-mata-kuliah')->group(function () {
        Route::resource('mata-kuliah', MataKuliahController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('mata-kuliah', MataKuliahController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:menu-ruangan')->group(function () {
        Route::resource('ruangan', RuanganController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('ruangan', RuanganController::class)->only(['index', 'show']);
    });

    Route::middleware('permission:menu-kelas')->group(function () {
        Route::resource('kelas', KelasController::class)->except(['index', 'show'])->middleware('role:admin')->parameters([
            'kelas' => 'kls',
        ]);
        Route::resource('kelas', KelasController::class)->only(['index', 'show'])->parameters([
            'kelas' => 'kls',
        ]);
    });

    Route::middleware('permission:menu-jadwal-kuliah')->group(function () {
        Route::resource('jadwal-kuliah', JadwalKuliahController::class)->except(['index', 'show'])->middleware('role:admin');
        Route::resource('jadwal-kuliah', JadwalKuliahController::class)->only(['index', 'show']);
    });

    /*
    |----------------------------------------------------------------------
    | Manajemen RBAC (role) & pengguna: selalu khusus admin (pengaman)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {
        Route::resource('role', RoleController::class)->except('show');
        Route::resource('pengguna', UserController::class)->except('show');
    });
});
```

### 5.15 Tautan registrasi di halaman login <span class="badge badge-updated">DIUBAH</span>

**File:** `resources/views/auth/login.blade.php`

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        @include('partials.style')

        /* Penyesuaian khusus halaman login */
        .login-box {
            max-width: 400px;
            margin: 60px auto;
            padding: 24px;
            border: 1px solid #999;
            border-radius: 6px;
            background-color: #fafafa;
        }

        .login-box h1 {
            margin-top: 0;
            font-size: 22px;
        }

        .login-box form {
            display: block;
        }

        .login-box .field {
            margin-bottom: 16px;
        }

        .login-box button {
            width: 100%;
        }

        .remember {
            font-weight: normal;
        }

        .hint {
            margin-top: 16px;
            font-size: 13px;
            color: #555;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>Login</h1>

        @if ($errors->any())
            <ul class="errors">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="field">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                >
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                >
            </div>

            <div class="field">
                <label class="remember">
                    <input type="checkbox" name="remember">
                    Ingat saya
                </label>
            </div>

            <button type="submit">Masuk</button>
        </form>

        <p class="hint">
            Belum punya akun?
            <a href="{{ route('registrasi.start') }}">Daftar sebagai mahasiswa baru</a>.
        </p>

        <p class="hint">
            Akun uji coba:<br>
            admin@example.test / password (admin)<br>
            mahasiswa@example.test / password (read-only)
        </p>
    </div>
</body>
</html>
```

### 5.16 Pengaman environment test <span class="badge badge-updated">DIUBAH</span>

**File:** `phpunit.xml`

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory>tests/Feature</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>app</directory>
        </include>
    </source>
    <php>
        <env name="APP_ENV" value="testing" force="true"/>
        <env name="APP_MAINTENANCE_DRIVER" value="file" force="true"/>
        <env name="BCRYPT_ROUNDS" value="4" force="true"/>
        <env name="BROADCAST_CONNECTION" value="null" force="true"/>
        <env name="CACHE_STORE" value="array" force="true"/>
        <env name="DB_CONNECTION" value="sqlite" force="true"/>
        <env name="DB_DATABASE" value=":memory:" force="true"/>
        <env name="DB_URL" value="" force="true"/>
        <env name="MAIL_MAILER" value="array" force="true"/>
        <env name="QUEUE_CONNECTION" value="sync" force="true"/>
        <env name="SESSION_DRIVER" value="array" force="true"/>
        <env name="PULSE_ENABLED" value="false" force="true"/>
        <env name="TELESCOPE_ENABLED" value="false" force="true"/>
        <env name="NIGHTWATCH_ENABLED" value="false" force="true"/>
    </php>
</phpunit>
```

### 5.17 Pengaman SQLite di base TestCase <span class="badge badge-updated">DIUBAH</span>

**File:** `tests/TestCase.php`

```php
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $this->forceTestingEnvironment();

        return parent::createApplication();
    }

    /**
     * Paksa test memakai SQLite in-memory agar tidak pernah menyentuh database
     * pengembangan, termasuk saat environment shell membawa APP_ENV=local.
     */
    private function forceTestingEnvironment(): void
    {
        $values = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'DB_URL' => '',
            'SESSION_DRIVER' => 'array',
            'CACHE_STORE' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
        ];

        foreach ($values as $key => $value) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}
```

<h2 id="pembahasan">6. Pembahasan Validasi per Tipe Data</h2>

Bagian ini membedah aturan yang dipakai di `PendaftaranRequest` dan alasan di baliknya.

### 6.1 Email

```php
'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')],
```

- `required`: email wajib diisi.
- `email`: memakai validator email (bukan sekadar regex sederhana).
- `max:100`: mengikuti panjang kolom database.
- `Rule::unique('users', 'email')`: mencegah dua akun dengan email sama.
- `prepareForValidation()` menurunkan huruf dan menghapus spasi: `Budi@Example.TEST` &rarr; `budi@example.test`.

Contoh:

| Input | Hasil |
|---|---|
| `budi@example.test` | Lolos |
| `budi@example` | Gagal `email` |
| `admin@example.test` (sudah ada) | Gagal `unique` |
| `  Budi@Example.TEST ` | Dinormalisasi lalu lolos |

Pengecekan `unique` diulang di akhir (sebelum transaksi) untuk mengurangi risiko race condition:
user lain bisa mendaftar dengan email yang sama saat wizard masih berjalan.

### 6.2 Nomor HP

```php
'no_hp' => ['required', 'string', 'max:16', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/'],
```

Arti regex:

- `(\+62|62|0)` &rarr; awalan `+62`, `62`, atau `0`.
- `8` &rarr; digit pertama nomor seluler Indonesia.
- `[1-9]` &rarr; digit kedua bukan nol.
- `[0-9]{6,11}` &rarr; 6&ndash;11 digit sisanya.

| Input | Hasil |
|---|---|
| `081234567890` | Lolos |
| `+6281234567890` | Lolos |
| `6281234567890` | Lolos |
| `12345` | Gagal |
| `0812-3456-7890` | Dinormalisasi menjadi `081234567890`, lalu lolos |
| `0712345678` | Gagal (bukan nomor seluler) |

`type="tel"` hanya membantu keyboard di perangkat mobile; validasi tetap di server.

### 6.3 Password

```php
'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
```

- `confirmed` mencari field `password_confirmation` dan memastikan nilainya sama.
- `Password::min(8)->letters()->numbers()` memakai rule object Laravel.
- Pesan kustom memakai key `password.min`, `password.letters`, dan `password.numbers`.

| Input | Hasil |
|---|---|
| `rahasia123` | Lolos |
| `abcdefgh` | Gagal `password.numbers` |
| `12345678` | Gagal `password.letters` |
| `rahasia1` + konfirmasi beda | Gagal `password.confirmed` |

**Penyimpanan sementara:** password tidak disimpan plaintext di session. Controller memakai
`Crypt::encryptString($validated['password'])`. Saat final, password didekripsi lalu diberikan ke
`User::create()`. Model `User` memiliki cast `'password' => 'hashed'`, sehingga database tetap menyimpan hash.

<div class="note">
Jangan menyimpan password plaintext di session, log, atau database. Session server-side tetap bisa
bocor jika server/database dikompromikan, jadi enkripsi tambahan adalah lapisan yang baik.
</div>

### 6.4 Tanggal lahir

```php
'tanggal_lahir' => [
    'required',
    'date',
    'before_or_equal:'.now()->subYears(15)->format('Y-m-d'),
],
```

- `date` memastikan format tanggal valid.
- `before_or_equal` memastikan tanggal lahir tidak lebih baru dari batas usia minimal 15 tahun.
- HTML memakai `max="{{ now()->format('Y-m-d') }}"`, sehingga tanggal masa depan sudah dicegah browser;
  aturan server tetap memeriksa usia.

Contoh dengan tanggal hari ini 7 November 2026:

| Tanggal lahir | Hasil |
|---|---|
| `2005-05-15` | Lolos (usia 21) |
| `2012-01-01` | Lolos (usia 14? tidak, gagal karena belum 15) |
| `2020-01-01` | Gagal |
| `2030-01-01` | Gagal |
| `bukan-tanggal` | Gagal `date` |

### 6.5 Pilihan: select dan radio

```php
'jenis_kelamin' => ['required', Rule::in(array_keys(config('pendaftaran.jenis_kelamin')))],
'agama' => ['required', Rule::in(config('pendaftaran.agama'))],
'kewarganegaraan' => ['required', Rule::in(array_keys(config('pendaftaran.kewarganegaraan')))],
```

- Radio jenis kelamin: `L`/`P`.
- Select agama: daftar dari config.
- Radio kewarganegaraan: `WNI`/`WNA`.
- `Rule::in` memastikan nilai yang dikirim ada di daftar, bukan sekadar string bebas.
- Jika pengguna memanipulasi value di HTML, server tetap menolak.

**Relasi database** berbeda dari `in`:

```php
'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
```

`exists` memeriksa tabel `kelas`. Nilai `9999` akan ditolak walaupun tipenya integer.

### 6.6 Field kondisional: negara asal WNA

```php
'negara_asal' => ['nullable', 'required_if:kewarganegaraan,WNA', 'string', 'max:60'],
```

- Jika `kewarganegaraan = WNI`, field boleh kosong (`nullable`).
- Jika `kewarganegaraan = WNA`, field wajib diisi (`required_if`).
- Di view, field disembunyikan dengan JavaScript saat WNI dan ditampilkan saat WNA.
- JavaScript hanya UX; aturan server tetap berlaku meskipun field disembunyikan.

Urutan aturan penting: `nullable` membuat field kosong dilewati untuk aturan non-implicit, tetapi
`required_if` tetap dijalankan sebagai aturan implicit.

### 6.7 Teks panjang dan opsional

```php
'alamat' => ['required', 'string', 'min:10', 'max:255'],
'prestasi' => ['nullable', 'string', 'max:500'],
'catatan' => ['nullable', 'string', 'max:500'],
```

- `alamat` wajib karena alamat lengkap dibutuhkan untuk verifikasi.
- `prestasi` dan `catatan` opsional, tetapi jika diisi tetap dibatasi 500 karakter.
- `nullable` penting: tanpa itu, field kosong bisa dianggap string kosong yang gagal `min`/`max` tertentu
  atau tetap tersimpan sebagai string kosong.

### 6.8 Checkbox array: minat

```php
'minat' => ['required', 'array', 'min:1', 'max:3'],
'minat.*' => ['required', 'string', 'distinct', Rule::in(config('pendaftaran.minat'))],
```

- `array`: memastikan input berupa array (checkbox `name="minat[]"`).
- `min:1`: minimal satu pilihan.
- `max:3`: maksimal tiga pilihan.
- `minat.*`: aturan diterapkan ke setiap elemen array.
- `distinct`: elemen tidak boleh duplikat.
- `Rule::in`: setiap nilai harus dari daftar yang sah.

Di view:

```blade
<input
    type="checkbox"
    name="minat[]"
    value="{{ $minat }}"
    {{ in_array($minat, (array) old('minat', $data['minat'] ?? []), true) ? 'checked' : '' }}
>
```

Jika validasi gagal, error untuk elemen tertentu bisa muncul dengan key `minat.0`, `minat.1`, dan seterusnya.
Karena itu, ringkasan error di atas form sangat membantu.

### 6.9 File gambar

```php
'foto' => [
    'required',
    'image',
    'mimes:jpg,jpeg,png,webp',
    'max:2048',
    'dimensions:min_width=200,min_height=200',
],
```

- `image`: file harus berupa gambar yang valid.
- `mimes`: batasi format ke JPG/JPEG/PNG/WebP.
- `max:2048`: ukuran maksimal 2.048 KB (2 MB).
- `dimensions`: minimal 200&times;200 piksel.
- `ImageUploadService` membaca gambar, mengecilkan lebar maksimal 600px, lalu menyimpan sebagai WebP.
- Nama file memakai UUID agar tidak bertabrakan dan tidak memakai nama asli pengguna.

Alur file:

```text
UploadedFile sementara
  → validasi
  → Intervention Image resize + WebP
  → Storage::disk('public')->put('pendaftaran/uuid.webp')
  → simpan path di kolom foto
  → tampil lewat asset('storage/...')
```

### 6.10 File PDF

```php
'berkas' => ['required', 'file', 'mimes:pdf', 'max:5120'],
```

- `file`: harus berupa file upload yang valid.
- `mimes:pdf`: hanya PDF.
- `max:5120`: maksimal 5 MB.
- Disimpan dengan `store('pendaftaran/berkas', 'public')`.
- Path disimpan di kolom `berkas`, bukan isi file.

<div class="danger">
Jangan hanya memeriksa ekstensi dari nama file. Penyerang bisa mengganti nama file berbahaya menjadi
<code>.pdf</code>. Aturan <code>mimes</code> memeriksa MIME yang terdeteksi, bukan hanya nama.
</div>

### 6.11 Checkbox persetujuan

```php
'setuju_syarat' => ['accepted'],
```

- `accepted` lolos untuk `"1"`, `"on"`, `"yes"`, `true`, atau `"true"`.
- Checkbox di view memakai `value="1"`.
- Ini berbeda dari `boolean`, yang menerima `0`/`1`/`true`/`false` dan tidak memaksa dicentang.

### 6.12 Unique, exists, dan pengecekan ulang

| Aturan | Kapan dipakai | Contoh |
|---|---|---|
| `unique:users,email` | Saat create | Email belum terdaftar |
| `Rule::unique(...)->ignore($user)` | Saat update | Email sendiri tidak dianggap duplikat |
| `exists:kelas,id` | Saat memilih relasi | Kelas harus ada |
| `Rule::in([...])` | Saat memilih opsi statis | Agama, jenjang, minat |

Di wizard, pengecekan email/NIK dilakukan dua kali:

1. Saat langkah 1/2 (feedback cepat).
2. Saat final submit (mencegah race condition sebelum transaksi).

### 6.13 Ringkasan pesan error yang diuji

| Skenario | Pesan |
|---|---|
| Email duplikat | `Email sudah terdaftar. Gunakan email lain.` |
| Nomor HP salah | `Nomor HP harus berformat Indonesia, contoh 081234567890.` |
| Password tanpa angka | `Password harus mengandung minimal satu angka.` |
| NIK salah | `NIK harus terdiri dari tepat 16 digit angka.` |
| Usia kurang | `Usia minimal 15 tahun pada saat pendaftaran.` |
| WNA tanpa negara | `Negara asal wajib diisi untuk WNA.` |
| Minat kosong | `Pilih minimal satu minat.` |
| Foto terlalu kecil | `Foto minimal berukuran 200 x 200 piksel.` |
| Berkas bukan PDF | `Berkas harus berformat PDF.` |
| Syarat belum dicentang | `Anda harus menyetujui syarat dan ketentuan.` |

<h2 id="alur">7. Alur Session &amp; Penyimpanan Final</h2>

### 7.1 Request per langkah

| Request | Proses | Session yang ditulis | Redirect |
|---|---|---|---|
| `GET /registrasi` | Cari langkah pertama yang belum selesai | &mdash; | `/registrasi/step/1` |
| `GET /registrasi/step/1` | Tampilkan form | &mdash; | &mdash; |
| `POST /registrasi/step/1` | Validasi; enkripsi password | `registrasi.step_1`, `registrasi.data` | `/registrasi/step/2` |
| `POST /registrasi/step/2` | Validasi data pribadi | `registrasi.step_2`, `registrasi.data` | `/registrasi/step/3` |
| `POST /registrasi/step/3` | Validasi pendidikan | `registrasi.step_3`, `registrasi.data` | `/registrasi/step/4` |
| `POST /registrasi/step/4` | Validasi berkas; finalisasi | `registrasi` dihapus, flash `registrasi_sukses` | `/registrasi/sukses` |
| `GET /registrasi/sukses` | Baca flash hasil | &mdash; | &mdash; |

### 7.2 Session key

```text
registrasi.step_1   → data langkah 1 yang sudah valid (password terenkripsi)
registrasi.step_2   → data langkah 2 yang sudah valid
registrasi.step_3   → data langkah 3 yang sudah valid
registrasi.data     → gabungan semua data langkah 1–3
registrasi_sukses   → flash hasil akhir (nomor, nama, email, prodi, jenjang)
```

### 7.3 Penjagaan urutan

`ensurePreviousStepsCompleted($step)` mengecek `registrasi.step_1` sampai `step_{n-1}`.
Jika ada yang belum ada, pengguna diarahkan ke langkah pertama yang belum selesai.

```php
for ($i = 1; $i < $step; $i++) {
    if (! session()->has("registrasi.step_$i")) {
        return redirect()
            ->route('registrasi.step', $i)
            ->with('error', "Langkah $i belum selesai. Silakan lengkapi terlebih dahulu.");
    }
}
```

### 7.4 Finalisasi transaksional

```php
$fotoPath = $this->imageUpload->store($request->file('foto'), 'pendaftaran');
$berkasPath = $request->file('berkas')->store('pendaftaran/berkas', 'public');

$pendaftaran = DB::transaction(function () use ($data, $fotoPath, $berkasPath) {
    $user = User::create([
        'name' => $data['nama_lengkap'],
        'email' => $data['email'],
        'password' => Crypt::decryptString($data['password']),
    ]);

    $user->assignRole('mahasiswa');

    return PendaftaranMahasiswa::create([
        'user_id' => $user->id,
        'nomor_pendaftaran' => $this->generateNomorPendaftaran(),
        // ... field lainnya
        'minat' => $data['minat'],
        'foto' => $fotoPath,
        'berkas' => $berkasPath,
        'setuju_syarat' => true,
    ]);
});
```

Jika salah satu operasi gagal, transaksi rollback. File yang sudah terlanjur disimpan dihapus di
`catch (\Throwable $e)` agar tidak menjadi sampah storage.

### 7.5 Mengapa file di langkah 4?

File upload tidak disimpan di session. Jika file diunggah di langkah 1 lalu validasi langkah 2 gagal,
file sementara sudah hilang dan pengguna harus memilih ulang. Menempatkan file di langkah final membuat
alur lebih sederhana: file baru diproses saat semua data teks sudah valid.

### 7.6 Batasan session wizard

- Session bisa kedaluwarsa (default 120 menit), data hilang.
- Jika browser ditutup, session bisa hilang.
- File yang sudah dipilih harus dipilih ulang jika validasi final gagal.
- Session server-side menyimpan password terenkripsi; tetap jangan log session.

Untuk produksi dengan form sangat panjang, pertimbangkan draft database + token lanjutan.

<h2 id="screenshot">8. Screenshot Hasil Program</h2>

Screenshot diambil dari aplikasi yang berjalan di `http://127.0.0.1:8000` dengan data demo.
Semua gambar tersimpan di folder `screenshots/`.

<figure>
    <img src="screenshots/registrasi-step-1.png" alt="Form registrasi langkah 1">
    <figcaption>Gambar 1. Langkah 1 &mdash; Akun &amp; Kontak. Email, nomor HP, password, dan konfirmasi password.</figcaption>
</figure>

<figure>
    <img src="screenshots/registrasi-step-1-error.png" alt="Error validasi langkah 1">
    <figcaption>Gambar 2. Validasi server menampilkan tiga error sekaligus: email duplikat, nomor HP tidak valid, dan password tanpa angka. Input lama tetap dipertahankan.</figcaption>
</figure>

<figure>
    <img src="screenshots/registrasi-step-2.png" alt="Form registrasi langkah 2">
    <figcaption>Gambar 3. Langkah 2 &mdash; Data Pribadi. Menggabungkan text, date, radio, select, dan textarea.</figcaption>
</figure>

<figure>
    <img src="screenshots/registrasi-step-3.png" alt="Form registrasi langkah 3">
    <figcaption>Gambar 4. Langkah 3 &mdash; Pendidikan. Select jurusan/prodi, number tahun/nilai, radio jenjang, dan select kelas dari database.</figcaption>
</figure>

<figure>
    <img src="screenshots/registrasi-step-4.png" alt="Form registrasi langkah 4">
    <figcaption>Gambar 5. Langkah 4 &mdash; Berkas &amp; Konfirmasi. Checkbox minat, radio sumber informasi, textarea catatan, upload foto/PDF, dan persetujuan syarat.</figcaption>
</figure>

<figure>
    <img src="screenshots/registrasi-sukses.png" alt="Halaman sukses pendaftaran">
    <figcaption>Gambar 6. Halaman sukses menampilkan nomor pendaftaran, email, program studi, dan status.</figcaption>
</figure>

### 8.1 Bukti data tersimpan

Record demo yang dipertahankan setelah pengujian:

| Kolom | Nilai |
|---|---|
| `nomor_pendaftaran` | `PMB-2026-HMZDOD` |
| `email` | `demo.step4b@example.test` |
| `nama_lengkap` | `Rizky Pratama` |
| `nik` | `3573010101010013` |
| `program_studi` | `Teknik Informatika` |
| `jenjang` | `S1` |
| `kelas` | `ase11` |
| `minat` | `["Teknologi","Olahraga"]` |
| `foto` | `pendaftaran/4d7f940e-3561-4b4a-a6ab-924f5d1052e0.webp` |
| `berkas` | `pendaftaran/berkas/ZJyIqrYeFNXkni5o0THdmh2ZcbY3gb5cm6PoBV6X.pdf` |
| `status` | `menunggu` |

Query pembuktian:

```sql
SELECT p.nomor_pendaftaran, u.email, p.nama_lengkap, p.nik,
       p.program_studi, p.jenjang, k.nama_kelas, p.minat, p.status
FROM pendaftaran_mahasiswa p
JOIN users u ON u.id = p.user_id
LEFT JOIN kelas k ON k.id = p.kelas_id;
```

<h2 id="file">9. Daftar File Baru &amp; Dimodifikasi</h2>

### 9.1 File baru <span class="badge badge-new">BARU</span>

| File | Fungsi |
|---|---|
| `database/migrations/2026_11_07_000001_create_pendaftaran_mahasiswa_table.php` | Membuat tabel pendaftaran + relasi + unique NIK/nomor |
| `app/Models/PendaftaranMahasiswa.php` | Model, cast, accessor URL, relasi user/kelas |
| `config/pendaftaran.php` | Daftar pilihan agama, gender, prodi, minat, dll. |
| `app/Http/Requests/PendaftaranRequest.php` | Aturan validasi per langkah + pesan + atribut + normalisasi |
| `app/Http/Controllers/PendaftaranController.php` | Wizard, session, upload, transaksi, halaman sukses |
| `resources/views/registrasi/index.blade.php` | Layout wizard, stepper, error summary, form |
| `resources/views/registrasi/partials/error.blade.php` | Partial `@error` |
| `resources/views/registrasi/steps/step-1.blade.php` | Field akun & kontak |
| `resources/views/registrasi/steps/step-2.blade.php` | Field data pribadi + toggle WNA |
| `resources/views/registrasi/steps/step-3.blade.php` | Field pendidikan + kelas |
| `resources/views/registrasi/steps/step-4.blade.php` | Ringkasan, minat, file, persetujuan |
| `resources/views/registrasi/success.blade.php` | Halaman nomor pendaftaran |
| `tests/Feature/PendaftaranTest.php` | 7 feature test alur & validasi |
| `screenshots/registrasi-step-1.png` | Screenshot langkah 1 |
| `screenshots/registrasi-step-1-error.png` | Screenshot error validasi |
| `screenshots/registrasi-step-2.png` | Screenshot langkah 2 |
| `screenshots/registrasi-step-3.png` | Screenshot langkah 3 |
| `screenshots/registrasi-step-4.png` | Screenshot langkah 4 |
| `screenshots/registrasi-sukses.png` | Screenshot halaman sukses |
| `MODUL_FORM_VALIDASI.md` | Modul ini (Markdown) |
| `MODUL_FORM_VALIDASI.html` | Modul ini (HTML mandiri) |

### 9.2 File dimodifikasi <span class="badge badge-updated">DIUBAH</span>

| File | Perubahan |
|---|---|
| `routes/web.php` | Menambahkan route publik registrasi 4 langkah |
| `resources/views/auth/login.blade.php` | Menambahkan tautan ke halaman registrasi |
| `phpunit.xml` | Menambahkan `force="true"` pada env test agar tidak memakai MySQL |
| `tests/TestCase.php` | Memaksa `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` sebelum boot |

<h2 id="perintah">10. Ringkasan Perintah</h2>

| No | Perintah | Fungsi |
|---|---|---|
| 1 | `php artisan make:migration create_pendaftaran_mahasiswa_table` | Membuat migration tabel pendaftaran |
| 2 | `php artisan make:model PendaftaranMahasiswa` | Membuat model |
| 3 | `php artisan make:request PendaftaranRequest` | Membuat FormRequest |
| 4 | `php artisan make:controller PendaftaranController` | Membuat controller wizard |
| 5 | `php artisan make:test PendaftaranTest` | Membuat feature test |
| 6 | `php artisan migrate` | Menjalankan migration |
| 7 | `php artisan storage:link` | Membuat symlink storage publik |
| 8 | `php artisan optimize:clear` | Membersihkan cache config/route/view |
| 9 | `php artisan route:list --path=registrasi -v` | Memverifikasi route dan middleware |
| 10 | `php artisan serve --host=127.0.0.1 --port=8000` | Menjalankan server lokal |
| 11 | `php artisan test --filter=PendaftaranTest` | Menjalankan test registrasi |
| 12 | `php artisan test` | Menjalankan seluruh test |
| 13 | `vendor/bin/pint app/Http/Controllers/PendaftaranController.php ...` | Merapikan format kode |
| 14 | `php artisan db:seed` | Memulihkan data demo dari seeder |

<div class="note">
<strong>Catatan test:</strong> jalankan <code>php artisan test</code> hanya setelah memastikan
<code>config('database.default')</code> adalah <code>sqlite</code> dan database <code>:memory:</code>.
Pengaman di <code>tests/TestCase.php</code> sudah memaksa hal ini, tetapi tetap periksa sebelum menjalankan
test di lingkungan baru.
</div>

<h2 id="uji">11. Cara Uji &amp; Skenario Test</h2>

### 11.1 Uji manual

1. Jalankan `php artisan serve`.
2. Buka `http://127.0.0.1:8000/registrasi`.
3. Coba skenario di tabel berikut.
4. Setelah sukses, cek database dan folder `storage/app/public/pendaftaran`.

| No | Skenario | Input | Hasil yang diharapkan |
|---|---|---|---|
| 1 | Email duplikat | `admin@example.test` | Error `email.unique` |
| 2 | Nomor HP salah | `12345` | Error `no_hp.regex` |
| 3 | Password tanpa angka | `abcdefgh` | Error `password.numbers` |
| 4 | Konfirmasi beda | `rahasia123` vs `rahasia124` | Error `password.confirmed` |
| 5 | NIK kurang | `123` | Error `nik.digits` |
| 6 | Usia kurang | tanggal 10 tahun lalu | Error `tanggal_lahir.before_or_equal` |
| 7 | WNA tanpa negara | `kewarganegaraan=WNA`, `negara_asal=` | Error `negara_asal.required_if` |
| 8 | Alamat pendek | `Jl. A` | Error `alamat.min` |
| 9 | Kode pos salah | `65` | Error `kode_pos.digits` |
| 10 | Tahun lulus masa depan | `2099` | Error `tahun_lulus.max` |
| 11 | Nilai di luar rentang | `120` | Error `nilai_rata_rata.between` |
| 12 | Kelas tidak ada | POST `kelas_id=9999` | Error `kelas_id.exists` |
| 13 | Minat kosong | tidak centang | Error `minat.required` |
| 14 | Minat lebih dari 3 | centang 4 | Error `minat.max` |
| 15 | Foto bukan gambar | file PDF di field foto | Error `foto.image` / `mimes` |
| 16 | Foto terlalu kecil | 100&times;100 px | Error `foto.dimensions` |
| 17 | Berkas bukan PDF | file JPG di field berkas | Error `berkas.mimes` |
| 18 | Syarat belum dicentang | checkbox kosong | Error `setuju_syarat.accepted` |
| 19 | Lompat ke step 4 | buka `/registrasi/step/4` tanpa step 1 | Redirect ke step 1 |
| 20 | Alur lengkap | isi semua valid + file | Redirect sukses; user, role, pendaftaran, file tersimpan |

<h2 id="latihan">12. Soal Latihan</h2>

1. Tambahkan field `nisn` dengan aturan `required`, `digits:10`, dan `unique`.
2. Tambahkan field `alamat_domisili` yang wajib diisi hanya jika `domisili_berbeda` dicentang.
3. Buat aturan `Rule::unique('users','email')->ignore($user->id)` untuk form edit profil.
4. Buat custom Rule class untuk memvalidasi kode provinsi pada NIK.
5. Tambahkan konfirmasi email (`email_confirmation`) dengan aturan `confirmed`.
6. Tambahkan validasi `after` untuk memastikan `tahun_lulus` tidak lebih awal dari tanggal lahir + 6 tahun.
7. Pecah `PendaftaranRequest` menjadi empat FormRequest terpisah.
8. Tambahkan halaman admin untuk melihat daftar pendaftar dengan filter status dan pencarian NIK.
9. Tambahkan fitur simpan draft ke database agar pendaftaran bisa dilanjutkan setelah browser ditutup.
10. Tambahkan preview foto sebelum upload dengan JavaScript.
11. Tambahkan validasi `mimetypes` selain `mimes` dan bandingkan hasilnya.
12. Tambahkan rate limiting pada route POST registrasi.
13. Tambahkan localized validation messages di `lang/id/validation.php`.
14. Tambahkan test untuk memastikan file lama dihapus saat update foto.
15. Tambahkan notifikasi email setelah pendaftaran berhasil.

<h2 id="referensi">14. Referensi</h2>

- Laravel Validation: <https://laravel.com/docs/12.x/validation>
- Laravel File Storage: <https://laravel.com/docs/12.x/filesystem>
- Laravel Eloquent: <https://laravel.com/docs/12.x/eloquent>
- Laravel Database Transactions: <https://laravel.com/docs/12.x/database#database-transactions>
- Laravel Testing: <https://laravel.com/docs/12.x/testing>
- Spatie Laravel Permission: <https://spatie.be/docs/laravel-permission/v6/introduction>
- Intervention Image: <https://image.intervention.io/v3>
- PHP Password Hashing: <https://www.php.net/manual/en/book.password.php>
- OWASP File Upload Cheat Sheet: <https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html>

<footer>
Modul Form Validation &amp; Registrasi Mahasiswa Bertahap 4 Langkah &middot;
Laravel 12 &middot; dibuat untuk project <code>belajar-laravel</code>.
</footer>


