<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Jadwal Kuliah - {{ $mahasiswa->nim }}</title>
    <style>
    @page {
        margin: 16mm 14mm;
    }

    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 11px;
        color: #222;
    }

    h2 {
        margin: 0 0 12px;
        font-size: 15px;
        border-bottom: 2px solid #222;
        padding-bottom: 6px;
    }

    table.identity {
        margin-bottom: 14px;
        border-collapse: collapse;
    }

    table.identity td {
        padding: 3px 8px 3px 0;
    }

    td.label {
        font-weight: bold;
        width: 110px;
    }

    table.data {
        width: 100%;
        border-collapse: collapse;
        margin-top: 8px;
    }

    table.data th,
    table.data td {
        border: 1px solid #888;
        padding: 5px 6px;
        text-align: left;
    }

    table.data th {
        background: #f0f0f0;
    }

    .total {
        margin-top: 10px;
        font-weight: bold;
    }

    .empty {
        padding: 10px;
        border: 1px dashed #999;
        color: #555;
    }
    </style>
</head>

<body>
    <h2>JADWAL KULIAH MAHASISWA</h2>

    <table class="identity">
        <tr>
            <td class="label">Nama</td>
            <td>: {{ $mahasiswa->nama }}</td>
        </tr>
        <tr>
            <td class="label">NIM</td>
            <td>: {{ $mahasiswa->nim }}</td>
        </tr>
        <tr>
            <td class="label">Jurusan</td>
            <td>: {{ $mahasiswa->jurusan }}</td>
        </tr>
        <tr>
            <td class="label">Kelas</td>
            <td>: {{ $mahasiswa->kelas->nama_kelas ?? '-' }}</td>
        </tr>
    </table>

    <h3>Jadwal Kuliah</h3>

    @if (! $mahasiswa->kelas)
    <div class="empty">Mahasiswa ini belum memiliki kelas.</div>
    @elseif ($jadwal->isEmpty())
    <div class="empty">Belum ada jadwal untuk kelas ini.</div>
    @else
    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>Hari</th>
                <th>Jam</th>
                <th>Mata Kuliah</th>
                <th>SKS</th>
                <th>Dosen</th>
                <th>Ruangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($jadwal as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->hari }}</td>
                <td>{{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }}</td>
                <td>{{ $item->mataKuliah->nama_mata_kuliah }}</td>
                <td>{{ $item->mataKuliah->sks }}</td>
                <td>{{ $item->dosen->nama }}</td>
                <td>{{ $item->ruangan->nama }} ({{ $item->ruangan->kode_ruangan }})</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <p class="total">Total SKS: {{ $jadwal->sum(fn ($item) => $item->mataKuliah->sks ?? 0) }} SKS</p>
    @endif
</body>

</html>