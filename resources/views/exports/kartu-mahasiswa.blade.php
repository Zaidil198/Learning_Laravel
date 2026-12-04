<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kartu Mahasiswa - {{ $mahasiswa->nim }}</title>
    <style>
    @page {
        size: 90mm 60mm;
        margin: 0;
    }

    body {
        margin: 0;
        padding: 0;
        font-family: DejaVu Sans, sans-serif;
        font-size: 9px;
        color: #1f2937;
    }

    .card {
        position: absolute;
        top: 0;
        left: 0;
        width: 90mm;
        height: 60mm;
    }

    .frame {
        position: absolute;
        top: 0;
        left: 0;
        width: 89.4mm;
        height: 59.4mm;
        border: 0.3mm solid #12326e;
    }

    .topbar {
        position: absolute;
        top: 0;
        left: 0;
        width: 90mm;
        height: 10mm;
        background-color: #12326e;
        color: #fff;
        padding: 2mm 4mm;
        box-sizing: border-box;
    }

    .topbar strong {
        display: block;
        font-size: 8.5px;
    }

    .topbar span {
        font-size: 7px;
        letter-spacing: 0.5px;
    }

    .content {
        position: absolute;
        top: 13mm;
        left: 5mm;
        width: 80mm;
        border-collapse: collapse;
    }

    .photo {
        width: 20mm;
        vertical-align: top;
    }

    .photo img {
        width: 18mm;
        height: 24mm;
        object-fit: cover;
        border: 0.2mm solid #999;
    }

    .empty {
        width: 18mm;
        height: 24mm;
        border: 0.2mm solid #999;
        text-align: center;
        line-height: 24mm;
        font-size: 7px;
        color: #777;
        background: #f3f4f6;
    }

    .identity {
        vertical-align: top;
        padding-left: 2mm;
    }

    .identity p {
        margin: 0 0 2.5px;
    }

    .name {
        font-size: 10px;
        font-weight: bold;
        color: #12326e;
    }

    .nim {
        font-weight: bold;
    }
    </style>
</head>

<body>
    <div class="card">
        <div class="frame"></div>

        <div class="topbar">
            <strong>SISTEM INFORMASI AKADEMIK</strong>
            <span>KARTU MAHASISWA</span>
        </div>

        <table class="content">
            <tr>
                <td class="photo">
                    @if ($fotoDataUri)
                    <img src="{{ $fotoDataUri }}" alt="Foto {{ $mahasiswa->nama }}">
                    @else
                    <div class="empty">FOTO</div>
                    @endif
                </td>
                <td class="identity">
                    <p class="name">{{ $mahasiswa->nama }}</p>
                    <p class="nim">{{ $mahasiswa->nim }}</p>
                    <p>{{ $mahasiswa->jurusan }} &middot; {{ $mahasiswa->kelas->nama_kelas ?? '-' }}</p>
                    <p>Angkatan {{ $mahasiswa->angkatan }}</p>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>