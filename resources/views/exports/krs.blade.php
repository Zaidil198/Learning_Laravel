<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>KRS - {{ $user->name }}</title>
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
        text-align: center;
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
        width: 130px;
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

    .ttd {
        width: 100%;
        margin-top: 32px;
        border-collapse: collapse;
    }

    .ttd td {
        width: 50%;
        text-align: center;
        vertical-align: top;
    }
    </style>
</head>

<body>
    <h2>KARTU RENCANA STUDI (KRS)</h2>

    <table class="identity">
        <tr>
            <td class="label">Nama</td>
            <td>: {{ $user->name }}</td>
        </tr>
        <tr>
            <td class="label">Email</td>
            <td>: {{ $user->email }}</td>
        </tr>
        <tr>
            <td class="label">Tahun Akademik</td>
            <td>: {{ $tahunAkademik }}</td>
        </tr>
        <tr>
            <td class="label">Semester</td>
            <td>: {{ $semester }}</td>
        </tr>
    </table>

    <table class="data">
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
            @foreach ($items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->mataKuliah->kode }}</td>
                <td>{{ $item->mataKuliah->nama_mata_kuliah }}</td>
                <td>{{ $item->mataKuliah->sks }}</td>
                <td>{{ $item->mataKuliah->semester }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <p class="total">Total SKS: {{ $totalSks }} SKS</p>

    <table class="ttd">
        <tr>
            <td>Mengetahui,<br>Dosen Wali Akademik<br><br><br><br>( _______________________ )</td>
            <td>Karawang, {{ now()->timezone('Asia/Jakarta')->format('d/m/Y') }}<br>Mahasiswa<br><br><br><br>(
                {{ $user->name }} )</td>
        </tr>
    </table>
</body>

</html>