<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
    @page {
        margin: 16mm 12mm;
    }

    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 11px;
        color: #222;
    }

    .header {
        border-bottom: 2px solid #222;
        padding-bottom: 8px;
        margin-bottom: 14px;
    }

    .header h1 {
        margin: 0;
        font-size: 16px;
    }

    .header p {
        margin: 2px 0 0;
        font-size: 11px;
        color: #555;
    }

    h2 {
        margin: 0 0 4px;
        font-size: 14px;
    }

    .meta {
        margin-bottom: 12px;
        font-size: 10px;
        color: #555;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th,
    td {
        padding: 5px 6px;
        border: 1px solid #888;
        text-align: left;
    }

    th {
        background-color: #f0f0f0;
        font-weight: bold;
    }
    </style>
</head>

<body>
    @php($dicetak = now()->timezone('Asia/Jakarta'))

    <div class="header">
        <h1>SISTEM INFORMASI AKADEMIK</h1>
        <p>Laporan Data Akademik</p>
    </div>

    <h2>{{ $title }}</h2>

    <div class="meta">
        Dicetak: {{ $dicetak->format('d/m/Y H:i') }} WIB
        @isset($subtitle)
        &middot; {{ $subtitle }}
        @endisset
        @isset($printedBy)
        &middot; Oleh: {{ $printedBy }}
        @endisset
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($headings as $heading)
                <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
            <tr>
                @foreach ($row as $cell)
                <td>{{ $cell }}</td>
                @endforeach
            </tr>
            @empty
            <tr>
                <td colspan="{{ count($headings) }}">Belum ada data.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>