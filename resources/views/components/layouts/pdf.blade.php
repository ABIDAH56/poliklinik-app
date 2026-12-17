@props(['title', 'dicetak', 'jumlah'])
{{-- Layout dokumen PDF (DOMPDF). CSS ditulis inline: DOMPDF tidak membaca Tailwind/Vite. --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 32px 32px 44px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1e293b; }
        .kop { border-bottom: 2px solid #2d4499; padding-bottom: 8px; margin-bottom: 14px; }
        .kop h1 { font-size: 17px; margin: 0; color: #2d4499; }
        .kop .sub { font-size: 9.5px; color: #64748b; margin-top: 4px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.data th { background: #2d4499; color: #ffffff; text-align: left; padding: 7px 6px; font-size: 9.5px; }
        table.data td { padding: 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; word-wrap: break-word; }
        table.data tbody tr:nth-child(even) td { background: #f1f5f9; }
        table.data .tengah { text-align: center; }
        table.data .kanan { text-align: right; }
        .kosong { text-align: center; color: #94a3b8; padding: 24px; }
        .footer { position: fixed; bottom: -28px; left: 0; right: 0; font-size: 8px; color: #94a3b8; }
        .footer .halaman:after { content: "Halaman " counter(page); }
    </style>
</head>

<body>
    <div class="footer">
        Poliklinik &middot; {{ $title }} &middot; <span class="halaman"></span>
    </div>

    <div class="kop">
        <h1>{{ $title }}</h1>
        <div class="sub">Poliklinik &middot; Dicetak {{ $dicetak }} &middot; Jumlah data: {{ $jumlah }}</div>
    </div>

    {{ $slot }}
</body>

</html>
