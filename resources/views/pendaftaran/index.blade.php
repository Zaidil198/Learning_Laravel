<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pendaftaran</title>
    <style>
        @include('partials.style')

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-menunggu {
            background: #fff4d6;
            color: #8a6100;
        }

        .status-disetujui {
            background: #e8f7e8;
            color: #176b17;
        }

        .status-ditolak {
            background: #ffecec;
            color: #a40000;
        }

        .filter-bar {
            margin: 16px 0;
        }

        .filter-bar a {
            display: inline-block;
            padding: 6px 12px;
            margin-right: 6px;
            border: 1px solid #999;
            text-decoration: none;
            color: #000;
            background: #f0f0f0;
        }

        .filter-bar a.active {
            background: #155eef;
            border-color: #155eef;
            color: #fff;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <h1>Verifikasi Pendaftaran Mahasiswa Baru</h1>

    @if ('success')
        <p class="success">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <ul class="errors">
            <li>{{ session('error') }}</li>
        </ul>
    @endif

    @include('partials.nav')

    <div class="filter-bar">
        <a href="{{ route('pendaftaran.index') }}" class="{{ blank($status) ? 'active' : '' }}">
            Semua ({{ array_sum($jumlahPerStatus) }})
        </a>

        <a href="{{ route('pendaftaran.index', ['status' => 'menunggu']) }}"
            class="{{ $status === 'menunggu' ? 'active' : '' }}">
            Menunggu ({{ $jumlahPerStatus['menunggu'] }})
        </a>

        <a href="{{ route('pendaftaran.index', ['status' => 'disetujui']) }}"
            class="{{ $status === 'disetujui' ? 'active' : '' }}">
            Disetujui ({{ $jumlahPerStatus['disetujui'] }})
        </a>

        <a href="{{ route('pendaftaran.index', ['status' => 'ditolak']) }}"
            class="{{ $status === 'ditolak' ? 'active' : '' }}">
            Ditolak ({{ $jumlahPerStatus['ditolak'] }})
        </a>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>No Pendaftaran</th>
                <th>Nama</th>
                <th>Program Studi</th>
                <th>Kelas</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pendaftaran as $item)
                <tr>
                    <td>{{ $pendaftaran->firstItem() + $loop->index }}</td>
                    <td>{{ $item->nomor_pendaftaran }}</td>
                    <td>{{ $item->nama }}</td>
                    <td>{{ $item->program_studi }}</td>
                    <td>{{ $item->kelas->nama_kelas ?? '-' }}</td>
                    <td>
                        <span class="status-badge status-{{ $item->status}}">
                            {{ $item->statusLabel() }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('pendaftaran.show', $item) }}" class="btn">Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Tidak ada data pendaftaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>