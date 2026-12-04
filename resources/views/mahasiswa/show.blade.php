<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Mahasiswa - {{ $mahasiswa->nama }}</title>
    <style>
    @include('partials.style')
    </style>
</head>

<body>
    <h1>Detail Mahasiswa</h1>

    @include('partials.nav')

    <table>
        <tr>
            <th>NIM</th>
            <td>{{ $mahasiswa->nim }}</td>
        </tr>
        <tr>
            <th>Nama</th>
            <td>{{ $mahasiswa->nama }}</td>
        </tr>
        <tr>
            <th>Jurusan</th>
            <td>{{ $mahasiswa->jurusan }}</td>
        </tr>
        <tr>
            <th>Angkatan</th>
            <td>{{ $mahasiswa->angkatan }}</td>
        </tr>
        <tr>
            <th>Email</th>
            <td>{{ $mahasiswa->email ?? '-' }}</td>
        </tr>
        <tr>
            <th>Kelas</th>
            <td>{{ $mahasiswa->kelas->nama_kelas ?? '-' }}</td>
        </tr>
    </table>

    <p style="margin-top: 16px;">
        <a href="{{ route('mahasiswa.index') }}" class="btn">Kembali</a>
        @role('admin')
        <a href="{{ route('mahasiswa.kartu', $mahasiswa) }}" class="btn">Cetak Kartu</a>
        @endrole
    </p>
</body>

</html>