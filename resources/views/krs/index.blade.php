<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Rencana Studi</title>
    <style>
    @include('partials.style') .info {
        margin: 12px 0;
        padding: 10px;
        background-color: #eef4ff;
        border: 1px solid #c7d7fe;
    }

    .error {
        padding: 10px;
        background-color: #ffecec;
        color: #a40000;
    }

    .badge {
        display: inline-block;
        padding: 3px 8px;
        font-size: 12px;
        border: 1px solid #999;
        background-color: #f0f0f0;
    }

    .badge-ok {
        background-color: #e8f7e8;
        border-color: #176b17;
        color: #176b17;
    }

    .badge-full {
        background-color: #ffecec;
        border-color: #a40000;
        color: #a40000;
    }

    .summary {
        margin: 10px 0 16px;
    }

    .muted {
        color: #666;
        font-size: 13px;
    }

    .section-title {
        margin-top: 34px;
    }

    .actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 14px;
    }

    .actions form {
        margin: 0;
    }

    button:disabled {
        color: #999;
        cursor: not-allowed;
    }
    </style>
</head>

<body>
    <h1>Kartu Rencana Studi (KRS)</h1>

    @if (session('success'))
    <p class="success">{{ session('success') }}</p>
    @endif

    @if (session('error'))
    <p class="error">{{ session('error') }}</p>
    @endif

    @include('partials.nav')

    <p class="info">
        Tahun akademik <strong>{{ $tahunAkademik }}</strong> &middot;
        Semester <strong>{{ $semester }}</strong> &middot;
        Batas maksimal <strong>{{ $maxSks }} SKS</strong>
    </p>

    {{-- Soal 1 & Soal 4: Tombol Ubah Batas SKS dan Salin KRS Semester Lalu --}}
    <div class="actions" style="margin-bottom: 18px;">
        <form action="{{ route('krs.setMaxSks') }}" method="POST">
            @csrf
            <input type="hidden" name="max_sks" value="{{ $maxSks === 20 ? 24 : 20 }}">
            <button type="submit">
                {{ $maxSks === 20 ? 'Naikkan Batas SKS ke 24' : 'Turunkan Batas SKS ke 20' }}
            </button>
        </form>

        <form action="{{ route('krs.duplicate') }}" method="POST">
            @csrf
            <button type="submit">Salin KRS Semester Lalu</button>
        </form>
    </div>

    <h2>Keranjang KRS (Draft Database)</h2>

    <p class="summary">
        Total SKS:
        <span class="badge {{ $totalSks > $maxSks ? 'badge-full' : 'badge-ok' }}">
            {{ $totalSks }} / {{ $maxSks }}
        </span>
        <span class="muted">
            &mdash; {{ count($items) }} mata kuliah di keranjang,
            {{ $sksTersimpan }} SKS sudah tersimpan
        </span>
    </p>

    @if (count($items))
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Mata Kuliah</th>
                <th>Dosen</th>
                <th>SKS</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item['kode'] }}</td>
                <td>{{ $item['nama_mata_kuliah'] }}</td>
                <td>{{ $item['nama_dosen'] ?? '-' }}</td>
                <td>{{ $item['sks'] }}</td>
                <td>
                    <form action="{{ route('krs.remove', $item['id']) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="actions">
        <form action="{{ route('krs.store') }}" method="POST">
            @csrf
            <button type="submit">Simpan KRS</button>
        </form>

        <form action="{{ route('krs.clear') }}" method="POST"
            onsubmit="return confirm('Kosongkan seluruh keranjang KRS?')">
            @csrf
            @method('DELETE')
            <button type="submit">Kosongkan</button>
        </form>
    </div>
    @else
    <p class="muted">Keranjang masih kosong. Tambahkan mata kuliah dari daftar di bawah.</p>
    @endif

    <h2 class="section-title">Daftar Mata Kuliah</h2>

    {{-- Soal 2: Form Pencarian Mata Kuliah --}}
    <form action="{{ route('krs.index') }}" method="GET" style="margin-bottom: 14px; display: flex; gap: 8px;">
        <input type="text" name="q" value="{{ $filter ?? '' }}" placeholder="Cari kode atau nama mata kuliah..."
            style="padding: 6px 10px; width: 280px;">
        <button type="submit">Cari</button>
        @if (!empty($filter))
        <a href="{{ route('krs.index', ['q' => '']) }}"
            style="padding: 6px 10px; border: 1px solid #999; background: #f0f0f0; color: #000; text-decoration: none;">Reset</a>
        @endif
    </form>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Mata Kuliah</th>
                <th>SKS</th>
                <th>Semester</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($mataKuliah as $mk)
            @php
            $diKeranjang = isset($items[$mk->id]);
            $sudahTersimpan = $tersimpan->contains('mata_kuliah_id', $mk->id);
            $penuh = $sksTersimpan + $totalSks + $mk->sks > $maxSks;
            @endphp

            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $mk->kode }}</td>
                <td>{{ $mk->nama_mata_kuliah }}</td>
                <td>{{ $mk->sks }}</td>
                <td>{{ $mk->semester }}</td>
                <td>
                    @if ($sudahTersimpan)
                    <span class="badge badge-ok">Sudah tersimpan</span>
                    @elseif ($diKeranjang)
                    <span class="badge">Di keranjang</span>
                    @else
                    <form action="{{ route('krs.add', $mk->id) }}" method="POST">
                        @csrf
                        <button type="submit" @disabled($penuh)>Tambah</button>
                    </form>

                    @if ($penuh)
                    <span class="muted">SKS tidak cukup</span>
                    @endif
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6">Belum ada data mata kuliah.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="section-title">KRS Tersimpan</h2>

    @if ($tersimpan->isEmpty())
    <p class="muted">Belum ada KRS yang disimpan untuk periode ini.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Mata Kuliah</th>
                <th>SKS</th>
                <th>Semester</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($tersimpan as $krs)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $krs->mataKuliah->kode }}</td>
                <td>{{ $krs->mataKuliah->nama_mata_kuliah }}</td>
                <td>{{ $krs->mataKuliah->sks }}</td>
                <td>{{ $krs->semester }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <p class="summary">
        Total SKS tersimpan:
        <span class="badge badge-ok">
            {{ $tersimpan->sum(fn ($krs) => $krs->mataKuliah->sks) }} SKS
        </span>
    </p>
    @endif
</body>

</html>