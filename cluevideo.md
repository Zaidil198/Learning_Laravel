# Clue Video Promosi Project `belajar-laravel`

Dokumen ini berisi panduan produksi video promosi untuk project **Simulasi Penjadwalan Kuliah**
(`belajar-laravel`) — Laravel 12 + RBAC Spatie + wizard registrasi + upload gambar + KRS berbasis session.

> **Status: dua video sudah dirender** (21 November 2026)
>
> | File | Rasio | Durasi | Ukuran | Untuk |
> |---|---|---|---|---|
> | `promo-krs-session-9x16.mp4` | 1080×1920, 25 fps | 32,2 dtk | 1,0 MB | TikTok / Reels / Shorts |
> | `promo-krs-session-16x9.mp4` | 1920×1080, 30 fps | 36 dtk | 858 KB | LinkedIn / X / YouTube |
>
> Keduanya H.264 + `faststart`, tanpa audio, dirakit dari screenshot asli project ini
> (bukan mockup) memakai ffmpeg 9.1. Screenshot di dalam video adalah tangkapan fitur KRS yang
> benar-benar berjalan.
>
> Yang **belum** ada di file itu: musik, voice over, dan subtitle terbakar. Itu ditambahkan di
> CapCut/Canva, atau via ffmpeg (lihat bagian 7.4).

> **Jawaban singkat soal "bisa generate video?"**
>
> - **Bisa merender MP4 tanpa editor video**: ffmpeg 9.1 sudah terpasang lewat `winget install Gyan.FFmpeg`,
>   dan dua file di atas adalah hasilnya.
> - **Bisa rekam layar mentah**: `agent-browser record start demo.webm` → `agent-browser record stop`.
> - **Bisa bikin video dari screenshot**: 25 screenshot di `screenshots/` cukup untuk *slideshow* bergerak.
> - Musik, subtitle, dan transisi tetap lebih cepat dikerjakan di CapCut/Canva/Clipchamp.

---

## 1. Pilih platform dulu, baru bentuk video

| Platform | Rasio | Durasi ideal | Gaya yang menang |
|---|---|---|---|
| TikTok / Reels / Shorts | 9:16 (1080×1920) | 21–34 detik | Hook cepat, teks besar, tanpa intro |
| Instagram Feed / carousel video | 4:5 (1080×1350) | 20–40 detik | Rapi, satu pesan |
| LinkedIn / X | 16:9 (1920×1080) | 45–90 detik | Narasi teknis, stack, arsitektur |
| YouTube (demo) | 16:9 | 2–5 menit | Walkthrough lengkap + suara |

Saran realistis: **buat satu master 9:16 (30 detik)**, lalu versi 16:9 dipotong dari rekaman layar
yang sama. Jangan bikin dua produksi terpisah.

---

## 2. Angle promosi (pilih satu, jangan campur)

Project ini punya beberapa "jualan". Pilih satu sebagai benang merah:

1. **"SIAKAD mini yang benar-benar jalan"** — CRUD 6 entitas + relasi + pagination.
2. **"RBAC per menu, bukan hardcode"** — admin bisa atur menu tiap role dari UI; URL langsung tetap 403.
3. **"Wizard registrasi 4 langkah"** — validasi 13 tipe input, upload gambar + PDF, transaksi database.
4. **"KRS pakai session"** — keranjang sementara, batas 24 SKS, baru masuk database saat simpan.
5. **"Belajar Laravel dari nol per pertemuan"** — angle *edukasi*, paling cocok untuk audiens mahasiswa.

Rekomendasi: **angle 4 atau 5**. Angle 4 punya momen visual paling jelas
(total SKS berubah, tombol jadi nonaktif, keranjang kosong setelah simpan).

---

## 3. Hook 3 detik pertama (paling menentukan)

Contoh kalimat pembuka yang bisa langsung dipakai:

- "Bikin KRS di Laravel tanpa nyentuh database dulu? Bisa."
- "Session bukan cuma buat login. Ini cara pakainya buat keranjang KRS."
- "Aku bikin SIAKAD mini pakai Laravel. Ini hasilnya."
- "Kenapa tombol Tambah ini tiba-tiba mati? Karena batas 24 SKS."
- "Dosen minta CRUD, aku kasih sistem RBAC per menu."

Aturan: **jangan** buka dengan "Halo semuanya, kali ini saya akan…". Mulai dari hasil/keanehan.

---

## 4. Naskah 30 detik (9:16) — versi KRS/session

Format tabel: detik → visual → teks di layar → voice over.

| Detik | Visual | Teks di layar | Voice over |
|---|---|---|---|
| 0–3 | Layar KRS kosong, kursor hover tombol Tambah | "KRS tanpa nyentuh DB dulu" | "Bikin KRS di Laravel, tapi belum nyentuh database." |
| 3–8 | Klik Tambah 3 mata kuliah, angka total naik 0→8 | "0 / 24 SKS → 8 / 24" | "Semua pilihan masuk session dulu." |
| 8–13 | Klik Hapus satu item, total turun | "`forget('krs.items.5')`" | "Hapus satu item? Cukup satu baris dot notation." |
| 13–19 | Tambah sampai 23 SKS, tombol lain jadi abu-abu | "Batas 24 SKS" | "Lewat batas, tombol otomatis mati." |
| 19–24 | Klik Simpan KRS, keranjang kosong, tabel bawah terisi | "Simpan → tabel krs" | "Baru saat simpan, semuanya pindah ke database." |
| 24–30 | Potong ke navbar + badge role | "Laravel 12 · RBAC per menu" | "Dan menunya diatur per role. Bukan hardcode." |

Naskah 45 detik: sisipkan 10 detik di tengah untuk **login sebagai mahasiswa vs admin**
(navbar berbeda, URL langsung dapat 403).

Naskah 60 detik (LinkedIn): tambahkan 20 detik penutup berisi stack + struktur folder
(`Controller → Session → DB::transaction → tabel krs`) sebagai teks statis.

---

## 5. Shot list dari aset yang sudah ada

25 screenshot di folder `screenshots/` — semuanya bisa jadi bahan, tidak perlu rekam ulang.

| Scene | File | Dipakai untuk | Lama |
|---|---|---|---|
| 1 | `krs-01-kosong.png` | Pembuka, keranjang 0 SKS | 3 dtk |
| 2 | `krs-02-keranjang.png` | "Di keranjang", total 8 SKS | 4 dtk |
| 3 | `krs-04-error-sks.png` | Momen konflik: batas SKS | 4 dtk |
| 4 | `krs-03-tersimpan.png` | Resolusi: keranjang kosong | 3 dtk |
| 5 | `krs-05-hasil-akhir.png` | Hasil akhir 23 SKS | 3 dtk |
| 6 | `nav-admin-full.png` | RBAC: menu admin lengkap | 3 dtk |
| 7 | `nav-mahasiswa.png` | RBAC: menu mahasiswa sedikit | 3 dtk |
| 8 | `forbidden-dosen.png` | 403 saat akses langsung | 4 dtk |
| 9 | `registrasi-step-1.png` .. `registrasi-step-4.png` | Wizard 4 langkah (timelapse cepat) | 4×1,5 dtk |
| 10 | `registrasi-step-1-error.png` | Validasi error | 3 dtk |
| 11 | `registrasi-sukses.png` | Nomor pendaftaran | 3 dtk |
| 12 | `upload-create-form.png`, `upload-index.png`, `upload-validation.png` | Upload gambar + validasi | 2×2 dtk |
| 13 | `role-index.png`, `pengguna-index.png` | CRUD RBAC | 2×2 dtk |

Total ±55 detik kalau dipakai semua → potong jadi 30–34 detik untuk Reels.
**Aturan**: satu scene = satu pesan. Jangan tampilkan dua tabel penuh dalam satu detik.

Kalau ingin rekam ulang dengan gerakan kursor (lebih hidup daripada screenshot diam):

```bash
php artisan serve --host=127.0.0.1 --port=8000
agent-browser open http://127.0.0.1:8000/login
agent-browser record start demo.webm
# lakukan alur: login → KRS → tambah 3 MK → hapus → simpan
agent-browser record stop
agent-browser close
```

Hasilnya `demo.webm`. Konversi ke MP4 9:16 (perlu ffmpeg):

```bash
ffmpeg -i demo.webm -vf "scale=1080:-2,pad=1080:1920:(ow-iw)/2:(oh-ih)/2:color=0x0f172a" \
  -c:v libx264 -crf 20 -pix_fmt yuv420p -movflags +faststart demo-vertical.mp4
```

Tips rekam:

- Resolusi browser 1280×800, zoom 100% — teks tetap kebaca setelah di-crop vertikal.
- Matikan notifikasi & tab lain.
- Gerakkan kursor pelan; klik sekali per aksi supaya editor mudah memotong.
- Rekam per adegan (login, KRS, RBAC), bukan satu take 3 menit — lebih gampang dipotong.

---

## 6. Alat yang dipakai

| Kebutuhan | Pilihan gratis | Catatan |
|---|---|---|
| Rekam layar | OBS Studio | Bisa 1080p60, pisahkan kursor |
| Edit + subtitle otomatis | CapCut (PC/HP) | Auto-caption bahasa Indonesia cukup akurat |
| Tanpa install | Canva (web), Clipchamp (Windows) | Template 9:16 siap pakai |
| Render dari screenshot | **ffmpeg 9.1** | Sudah terpasang di mesin ini (winget, `Gyan.FFmpeg`) |
| Musik bebas royalti | YouTube Audio Library, Pixabay Music | Hindari musik populer, bisa kena muted |

ffmpeg di mesin ini sudah terpasang:

```powershell
winget install --id Gyan.FFmpeg -e --accept-source-agreements --accept-package-agreements
```

Hasil pemasangan (terverifikasi):

```text
ffmpeg version 9.1-full_build-www.gyan.dev
ffprobe version 9.1-full_build-www.gyan.dev
```

Catatan penting: `Gyan.FFmpeg` adalah paket **portable (zip)**, bukan installer. Winget mengekstraknya ke
`%LOCALAPPDATA%\Microsoft\WinGet\Packages\Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe\ffmpeg-9.1-full_build\bin`
dan menambahkan folder itu ke PATH **user**. Shell yang sudah terbuka sebelum instalasi belum membaca PATH
baru — tutup dan buka terminal baru, lalu cek `ffmpeg -version`.

Kalau shim `WinGet\Links` kosong (terjadi di mesin ini), panggil binernya langsung:

```powershell
& "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe\ffmpeg-9.1-full_build\bin\ffmpeg.exe" -version
```

Alternatif build lebih kecil: `Gyan.FFmpeg.Essentials` (cukup untuk semua resep di dokumen ini).

---

## 7. Resep ffmpeg: dari 25 screenshot jadi video

### 7.0 Struktur yang dipakai di dua video jadi

Kedua MP4 yang sudah dirender memakai pola yang sama: setiap scene = latar warna `color=`, satu
screenshot yang di-*scale* agar muat di area aman, border tipis, judul + subjudul `drawtext`,
lalu fade in/out. Hasilnya di-concat tanpa re-encode.

| Rasio | Kanvas | Area aman gambar | Posisi |
|---|---|---|---|
| 9:16 | 1080×1920 | maks 1000×1290, mulai y=316 | gambar di tengah, judul di atas |
| 16:9 | 1920×1080 | maks 950×900 | gambar kanan, judul kiri (x=90) |

Scene KRS 9:16 (32,2 detik):

| # | Screenshot | Judul di layar | Durasi |
|---|---|---|---|
| 1 | `krs-01-kosong.png` | KRS pakai Session / Belum menyentuh database | 3,2 dtk |
| 2 | `krs-02-keranjang.png` | Keranjang 8 / 24 SKS / Tambah dan hapus di session | 4,6 dtk |
| 3 | `krs-04-error-sks.png` | Batas 24 SKS / Lewat batas, tombol mati | 4,2 dtk |
| 4 | `krs-03-tersimpan.png` | Simpan KRS / DB transaction ke tabel krs | 4,0 dtk |
| 5 | `krs-05-hasil-akhir.png` | 23 SKS tersimpan / Keranjang otomatis kosong | 3,6 dtk |
| 6 | `nav-mahasiswa.png` | Role mahasiswa / Menu terbatas | 2,6 dtk |
| 7 | `nav-admin-full.png` | Role admin / Semua menu | 2,6 dtk |
| 8 | `forbidden-dosen.png` | URL langsung? 403 / Bukan cuma link disembunyikan | 4,0 dtk |
| 9 | — | SIAKAD mini / Laravel 12 \| PHP 8.2 \| MySQL | 3,4 dtk |

Pola perintah per scene (yang dipakai, disederhanakan):

```bash
FF="$LOCALAPPDATA/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/ffmpeg-9.1-full_build/bin/ffmpeg.exe"

"$FF" -framerate 25 -loop 1 -t 4.6 -i screenshots/krs-02-keranjang.png \
  -filter_complex "color=c=0x0b1220:s=1080x1920:d=4.6:r=25[bg]; \
    [0:v]scale=1000:1238:flags=lanczos,setsar=1[fg]; \
    [bg][fg]overlay=40:357:shortest=1[base]; \
    [base]drawbox=x=38:y=355:w=1004:h=1242:color=0x24334a:t=2, \
    drawtext=fontfile='C\:/Windows/Fonts/arialbd.ttf':text='Keranjang 8 / 24 SKS':fontcolor=white:fontsize=64:x=40:y=150, \
    drawbox=x=40:y=242:w=130:h=6:color=0x155eef:t=fill, \
    drawtext=fontfile='C\:/Windows/Fonts/arial.ttf':text='Tambah dan hapus di session':fontcolor=0xc9d4e3:fontsize=37:x=40:y=266, \
    fade=t=in:st=0:d=0.3,fade=t=out:st=4.25:d=0.35,format=yuv420p[out]" \
  -map "[out]" -t 4.6 -c:v libx264 -preset medium -crf 20 -pix_fmt yuv420p -r 25 \
  -an -movflags +faststart -y scene02.mp4
```

Kunci yang sering bikin gagal:

- **Setiap filter setelah `overlay` harus diberi label input.** Tanpa `[base]` di depan `drawbox`,
  ffmpeg error *"Cannot find an unused video input stream to feed the unlabeled input pad"*.
- **`drawtext` di Windows butuh `fontfile`** dengan colon di-escape: `C\:/Windows/Fonts/arialbd.ttf`.
- **Ukuran gambar harus genap** (`-2` atau pembulatan ke angka genap) agar `libx264` tidak menolak.
- **`pad` lebih dulu, bukan `overlay`** kalau ingin satu kanvas penuh; untuk layout kanan/kiri pakai
  `overlay=x` eksplisit seperti contoh di atas.

### 7.1 Satu scene dengan efek zoom halus (Ken Burns)

Jalankan per scene, hasilkan `scene01.mp4`, `scene02.mp4`, dst.

```bash
ffmpeg -loop 1 -i screenshots/krs-01-kosong.png -t 3 \
  -vf "scale=1080:-2,pad=1080:1920:(ow-iw)/2:(oh-ih)/2:color=0x0f172a,zoompan=z='min(zoom+0.0008,1.10)':x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':d=75:s=1080x1920:fps=25,format=yuv420p" \
  -c:v libx264 -crf 20 -r 25 scene01.mp4
```

Keterangan: `-t 3` durasi 3 detik, `pad` menaruh screenshot di tengah latar gelap,
`zoompan ... d=75` = 3 detik × 25 fps, `min(zoom+0.0008,1.10)` = zoom maksimal 10%.

### 7.2 Gabungkan semua scene

Buat `list.txt`:

```text
file 'scene01.mp4'
file 'scene02.mp4'
file 'scene03.mp4'
file 'scene04.mp4'
file 'scene05.mp4'
```

```bash
ffmpeg -f concat -safe 0 -i list.txt -c copy gabung.mp4
```

### 7.3 Tambah teks di layar (tanpa editor)

```bash
ffmpeg -i gabung.mp4 \
  -vf "drawtext=text='KRS pakai Session':fontcolor=white:fontsize=64:x=(w-text_w)/2:y=140:box=1:boxcolor=black@0.55:boxborderw=18:enable='between(t,0,4)'" \
  -c:a copy -c:v libx264 -crf 20 -pix_fmt yuv420p hasil-teks.mp4
```

Di Windows, tambahkan font secara eksplisit agar tidak error:
`fontfile='C\:/Windows/Fonts/arialbd.ttf'`.

### 7.4 Tambah musik + normalisasi volume

```bash
ffmpeg -i hasil-teks.mp4 -i musik.mp3 -shortest \
  -c:v copy -c:a aac -b:a 192k -af "loudnorm=I=-14:TP=-1.5:LRA=11" final.mp4
```

`loudnorm I=-14` = standar kenyaringan sosial media (Reels/TikTok), supaya tidak tiba-tiba lebih
pelan/keras dibanding video lain.

### 7.5 Export akhir

```bash
ffmpeg -i final.mp4 -c:v libx264 -profile:v high -crf 20 -pix_fmt yuv420p \
  -movflags +faststart -c:a aac -b:a 192k posting.mp4
```

Target aman: **1080×1920, 25–30 fps, H.264, ≤ 60 MB** untuk 30 detik.

---

## 8. Teks & caption siap tempel

### 8.1 Caption TikTok / Reels (pendek)

```text
Session bukan cuma buat login 😅

Bikin keranjang KRS: tambah MK → cek total SKS → simpan baru masuk database.
Batas 24 SKS dijaga di server, bukan cuma tombolnya dimatikan.

Laravel 12 · RBAC per menu · #laravel #webdev #mahasiswa #coding
```

### 8.2 Caption LinkedIn (teknis)

```text
Sering lihat CRUD Laravel, jarang lihat RBAC yang benar-benar bisa dikonfigurasi.

Di project SIAKAD mini ini:
• Menu tiap role disimpan sebagai permission (Spatie), diatur dari UI — bukan role:admin hardcode
• Akses URL langsung ke menu terlarang tetap 403, bukan sekadar link disembunyikan
• Wizard registrasi 4 langkah: data sementara di session, finalisasi dalam DB::transaction
• KRS: keranjang di session, batas 24 SKS dihitung dari yang sudah tersimpan,
  simpan → firstOrCreate + unique index sebagai pengaman terakhir
• 18 feature test, termasuk bukti session benar-benar dibersihkan setelah simpan

Stack: Laravel 12, PHP 8.2, MySQL, Spatie Permission, Intervention Image.
```

### 8.3 Hashtag

`#laravel #php #webdevelopment #backend #rbac #session #codingindonesia #mahasiswainformatika #buildinpublic`

---

## 9. Struktur video yang bikin orang bertahan

1. **0–3 dtk**: hook berupa hasil atau keanehan (tombol mati, angka berubah).
2. **3–10 dtk**: konteks singkat — ini fitur apa.
3. **10–22 dtk**: demo. Satu aksi per 2–3 detik. Perlihatkan *perubahan angka/status*.
4. **22–27 dtk**: twist teknis ("ternyata datanya belum masuk database").
5. **27–30 dtk**: penutup + CTA ringan ("mau modul lengkapnya? ada di komentar" / "part 2: RBAC").

Yang membuat video terasa "mahal" tanpa alat mahal:

- Subtitle **selalu** ada (85% orang menonton tanpa suara).
- Satu warna aksen konsisten (di project ini: biru `#155eef` dari style app).
- Teks minimal 6 kata per layar.
- Tidak ada transisi aneh-aneh; cukup cut keras atau zoom pelan.
- Safe area: sisakan 250 px atas dan 350 px bawah untuk UI TikTok/Reels.

---

## 10. Ide seri (biar tidak cuma satu video)

| Part | Judul | Isi | Aset |
|---|---|---|---|
| 1 | "KRS pakai session" | Keranjang, batas SKS, simpan | 5 screenshot KRS |
| 2 | "RBAC per menu, bukan hardcode" | Nav beda per role + 403 | `nav-*.png`, `forbidden-dosen.png` |
| 3 | "Wizard 4 langkah" | Validasi, upload, transaksi | 6 screenshot registrasi |
| 4 | "Upload gambar yang benar" | Validasi MIME + resize WebP | `upload-*.png` |
| 5 | "Test itu bukti, bukan formalitas" | Jalankan `php artisan test`, tunjukkan 18 passed | Rekaman terminal |

Seri 5 part jauh lebih efektif daripada satu video 3 menit, dan tiap part bisa jadi bahan
portofolio terpisah.

---

## 11. Checklist sebelum upload

- [ ] Hook terlihat dalam 3 detik pertama (tanpa intro/logo).
- [ ] Subtitle terbakar di video (bukan hanya auto-caption platform).
- [ ] Tidak ada data sensitif di layar: email asli, password, token, path panjang `C:\Users\...`.
- [ ] Resolusi 1080×1920 (atau 1920×1080), rasio tidak gepeng.
- [ ] Audio −14 LUFS, tidak clipping.
- [ ] Cover/thumbnail dipilih manual (bukan frame acak).
- [ ] Caption + hashtag + CTA ada.
- [ ] Nama file rapi: `siakad-krs-session-v1-9x16.mp4`.

---

## 12. Status pengerjaan & langkah lanjutan

Sudah selesai (21 November 2026):

1. **ffmpeg 9.1 terpasang** via winget, terverifikasi `ffmpeg -version`.
2. **`promo-krs-session-9x16.mp4`** — 1080×1920, 25 fps, 32,2 detik, 1,0 MB.
3. **`promo-krs-session-16x9.mp4`** — 1920×1080, 30 fps, 36 detik, 858 KB.
4. **`cluevideo.md`** ini — lengkap dengan skrip render yang benar-benar dipakai.

Yang masih bisa dikerjakan berikutnya:

1. **Tambah musik** ke kedua MP4 (`-af loudnorm=I=-14:TP=-1.5:LRA=11`, lihat 7.4).
2. **Rekam demo hidup** via `agent-browser record` untuk mengganti scene statis dengan gerakan kursor.
3. **Render seri 5 part** (KRS / RBAC / wizard / upload / test) memakai pola 7.0.
4. **Versi 4:5 (1080×1350)** untuk feed Instagram — cukup ubah `s=` dan area aman di skrip.
5. **Subtitle terbakar** dari transkrip voice over (`drawtext` atau file `.srt` + `subtitles` filter).

Skrip render yang dipakai ada di scratchpad sesi ini (`render-krs-video2.js` untuk 9:16,
`render-krs-video-wide.js` untuk 16:9). Bilang saja "render ulang video KRS dengan musik" atau
"buat versi Instagram 4:5", dan saya jalankan.
