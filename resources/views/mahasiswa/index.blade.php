<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mahasiswa</title>
    <style>
    @include('partials.style')
    </style>
</head>

<body>
    <h1>Data Mahasiswa</h1>

    @if (session('success'))
    <p class="success">{{ session('success') }}</p>
    @endif

    @include('partials.nav')

    <form method="GET" action="{{ route('mahasiswa.index') }}" style="margin-bottom: 12px;">
        <select name="kelas_id" onchange="this.form.submit()">
            <option value="">-- Semua Kelas --</option>
            @foreach ($kelas as $k)
            <option value="{{ $k->id }}" @selected(request('kelas_id')==$k->id)>
                {{ $k->nama_kelas }}
            </option>
            @endforeach
        </select>
    </form>

    @role('admin')
    <p>
        <a href="{{ route('mahasiswa.create') }}" class="btn">Tambah Mahasiswa</a>
        <a href="{{ route('mahasiswa.export-pdf', ['kelas_id' => request('kelas_id')]) }}" class="btn">Export PDF</a>
        <a href="{{ route('mahasiswa.export-excel', ['kelas_id' => request('kelas_id')]) }}" class="btn">Export
            Excel</a>
    </p>
    @endrole

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Foto</th>
                <th>NIM</th>
                <th>Nama</th>
                <th>Jurusan</th>
                <th>Angkatan</th>
                <th>Email</th>
                <th>Kelas</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($mahasiswa as $mhs)
            <tr>
                <td>{{ $mahasiswa->firstItem() + $loop->index }}</td>
                <td>
                    @if ($mhs->foto)
                    <img src="{{ $mhs->foto_url }}" alt="Foto {{ $mhs->nama }}" class="foto-thumb">
                    @else
                    -
                    @endif
                </td>
                <td>{{ $mhs->nim }}</td>
                <td>{{ $mhs->nama }}</td>
                <td>{{ $mhs->jurusan }}</td>
                <td>{{ $mhs->angkatan }}</td>
                <td>{{ $mhs->email }}</td>
                <td>{{ $mhs->kelas->nama_kelas ?? '-' }}</td>
                <td>
                    <a href="{{ route('mahasiswa.show', $mhs->id) }}" class="btn">Detail</a>

                    @role('admin')
                    <a href="{{ route('mahasiswa.kartu', $mhs->id) }}" class="btn">Kartu</a>
                    <a href="{{ route('mahasiswa.jadwal', $mhs->id) }}" class="btn">Jadwal</a>
                    <a href="{{ route('mahasiswa.edit', $mhs->id) }}" class="btn">Ubah</a>

                    <form action="{{ route('mahasiswa.destroy', $mhs->id) }}" method="POST" style="display: inline"
                        onsubmit="return confirm('Yakin ingin menghapus data mahasiswa ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                    @endrole
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9">Belum ada data mahasiswa.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{ $mahasiswa->links('pagination.custom') }}
</body>

</html>