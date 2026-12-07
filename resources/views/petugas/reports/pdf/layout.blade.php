<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $docTitle }} — SILAPMA</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 14mm 14mm 16mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            line-height: 1.45;
            color: #1c2b22;
        }

        /* ================================================================
           HEADER LAPORAN MODERN BERIDENTITAS SILAPMA
           ================================================================ */
        .header-bar {
            width: 100%;
            border-collapse: collapse;
            border-top: 3.5px solid #0d2318;
            border-bottom: 1.5px solid #cfe0d5;
            background-color: #f8fbf9;
            margin-bottom: 12px;
        }

        .header-bar td {
            padding: 12px 14px;
            vertical-align: top;
        }

        .brand-eyebrow {
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: #1a6b3c;
            margin: 0 0 4px 0;
        }

        .doc-title {
            font-size: 15pt;
            font-weight: bold;
            color: #0d2318;
            margin: 0 0 3px 0;
            line-height: 1.2;
        }

        .doc-subtitle {
            font-size: 8pt;
            color: #526358;
            margin: 0;
        }

        .meta-box {
            text-align: right;
            font-size: 7.5pt;
            color: #46584d;
            line-height: 1.55;
        }

        .meta-label {
            color: #778a7e;
        }

        .meta-value {
            font-weight: bold;
            color: #0d2318;
        }

        .anon-pill {
            display: inline-block;
            margin-top: 5px;
            padding: 2px 8px;
            border-radius: 10px;
            background-color: #e6f4ec;
            border: 1px solid #b9dcc7;
            color: #145931;
            font-size: 7pt;
            font-weight: bold;
        }

        /* ================================================================
           STRIP KPI EKSEKUTIF
           ================================================================ */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px -8px;
            page-break-inside: avoid;
        }

        .kpi-cell {
            width: 25%;
            padding: 10px 12px;
            border: 1px solid #d5e3da;
            border-radius: 6px;
            background-color: #ffffff;
            vertical-align: top;
        }

        .kpi-cell-anchor {
            background-color: #0d2318;
            border-color: #0d2318;
            color: #ffffff;
        }

        .kpi-label {
            font-size: 6.8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.9px;
            color: #6b7c72;
            margin: 0 0 5px 0;
        }

        .kpi-cell-anchor .kpi-label {
            color: #a7dfc0;
        }

        .kpi-number {
            font-size: 16pt;
            font-weight: bold;
            color: #0d2318;
            margin: 0;
            line-height: 1.15;
        }

        .kpi-cell-anchor .kpi-number {
            color: #ffffff;
        }

        .kpi-unit {
            font-size: 8pt;
            font-weight: normal;
            color: #6b7c72;
        }

        .kpi-cell-anchor .kpi-unit {
            color: #c5e8d4;
        }

        .kpi-sub {
            font-size: 7.2pt;
            color: #5b6d62;
            margin: 4px 0 0 0;
        }

        .kpi-cell-anchor .kpi-sub {
            color: #cde8d8;
        }

        /* ================================================================
           JUDUL BAGIAN
           ================================================================ */
        .section-head {
            margin: 14px 0 7px 0;
            padding-bottom: 4px;
            border-bottom: 1.5px solid #1a6b3c;
            page-break-after: avoid;
        }

        .section-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0d2318;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin: 0;
        }

        .section-note {
            font-size: 7.3pt;
            color: #627368;
            margin: 2px 0 0 0;
        }

        /* ================================================================
           BLOK RINGKASAN EKSEKUTIF AI
           ================================================================ */
        .ai-box {
            border: 1px solid #c3dfd0;
            background-color: #f6fbf8;
            border-radius: 6px;
            padding: 11px 13px;
            margin-bottom: 14px;
        }

        .ai-box-header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            border-bottom: 1px solid #d7e9df;
        }

        .ai-box-header td {
            padding-bottom: 6px;
            vertical-align: middle;
        }

        .ai-badge {
            display: inline-block;
            background-color: #1a6b3c;
            color: #ffffff;
            font-size: 6.8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 2px 7px;
            border-radius: 4px;
        }

        .ai-edited-badge {
            display: inline-block;
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            font-size: 6.5pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 1px 6px;
            border-radius: 4px;
            margin-left: 4px;
        }

        .ai-meta-right {
            text-align: right;
            font-size: 7pt;
            color: #5b6d62;
        }

        .ai-summary-lead {
            border-left: 3px solid #1a6b3c;
            background-color: #ffffff;
            padding: 8px 10px;
            margin-bottom: 9px;
            font-size: 8.2pt;
            color: #1e2d24;
            line-height: 1.5;
            white-space: pre-line;
        }

        .ai-sublabel {
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #1a6b3c;
            margin: 0 0 4px 0;
        }

        .ai-columns {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 0;
            margin: 0 -10px;
        }

        .ai-columns td {
            width: 50%;
            vertical-align: top;
        }

        .ai-item {
            background-color: #ffffff;
            border: 1px solid #dce9e1;
            border-radius: 4px;
            padding: 6px 8px;
            margin-bottom: 5px;
            page-break-inside: avoid;
        }

        .ai-item-title {
            font-size: 8pt;
            font-weight: bold;
            color: #0d2318;
            margin: 0 0 2px 0;
        }

        .ai-item-body {
            font-size: 7.5pt;
            color: #425247;
            margin: 0;
            line-height: 1.4;
        }

        /* ================================================================
           TABEL DATA PROFESIONAL
           ================================================================ */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 12px;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .data-table th {
            background-color: #0d2318;
            color: #ffffff;
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: left;
            padding: 7px 7px;
            border: 1px solid #0d2318;
            vertical-align: middle;
        }

        .data-table td {
            padding: 6.5px 7px;
            border: 1px solid #d7e3dc;
            vertical-align: top;
            font-size: 7.7pt;
            color: #213027;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .data-table tbody tr:nth-child(even) td {
            background-color: #f9fcfa;
        }

        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 7.3pt; }
        .muted { color: #64746a; font-size: 7pt; }
        .strong-title { font-weight: bold; color: #0d2318; margin-bottom: 2px; }

        /* ================================================================
           BADGE STATUS & PRIORITAS
           ================================================================ */
        .badge {
            display: inline-block;
            padding: 1.5px 6px;
            border-radius: 8px;
            font-size: 6.8pt;
            font-weight: bold;
            border: 1px solid transparent;
        }

        .badge-green { background-color: #e6f5ec; color: #145931; border-color: #b9dcc7; }
        .badge-blue { background-color: #e0f2fe; color: #0369a1; border-color: #bae6fd; }
        .badge-amber { background-color: #fef3c7; color: #92400e; border-color: #fde68a; }
        .badge-rose { background-color: #ffe4e6; color: #be123c; border-color: #fecdd3; }
        .badge-slate { background-color: #f1f5f9; color: #475569; border-color: #cbd5e1; }

        .code-chip {
            display: inline-block;
            background-color: #edf6f0;
            color: #145931;
            border: 1px solid #c7e3d2;
            border-radius: 3px;
            padding: 1px 4px;
            margin: 0 2px 2px 0;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 6.8pt;
            font-weight: bold;
        }

        .empty-state {
            text-align: center;
            padding: 18px 10px;
            color: #6b7c72;
            font-style: italic;
        }

        .notice-footer {
            margin-top: 8px;
            padding: 7px 10px;
            border: 1px solid #dce8e1;
            background-color: #f8fbf9;
            border-radius: 4px;
            font-size: 7pt;
            color: #54665b;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>

    {{-- HEADER MODERN SILAPMA --}}
    <table class="header-bar">
        <tr>
            <td style="width: 62%;">
                <p class="brand-eyebrow">SILAPMA &middot; Sistem Informasi Layanan Pengaduan Mahasiswa</p>
                <h1 class="doc-title">{{ $docTitle }}</h1>
                <p class="doc-subtitle">{{ $docSubtitle }}</p>
            </td>
            <td style="width: 38%;" class="meta-box">
                <div><span class="meta-label">Bidang Layanan:</span> <span class="meta-value">{{ $kategoriName }}</span></div>
                <div><span class="meta-label">Periode:</span> <span class="meta-value">{{ $period['label'] ?? 'Semua Periode' }}</span></div>
                @if (!empty($statusFilter))
                    <div><span class="meta-label">Filter Status:</span> <span class="meta-value">{{ strtoupper(str_replace('_', ' ', $statusFilter)) }}</span></div>
                @endif
                <div><span class="meta-label">Dicetak Oleh:</span> <span class="meta-value">{{ $petugas['nama'] ?? 'Petugas' }}</span> ({{ $petugas['jabatan'] ?? 'Petugas' }})</div>
                <div><span class="meta-label">Waktu Cetak:</span> <span class="meta-value">{{ $generatedAtLabel }}</span></div>
                <span class="anon-pill">DOKUMEN ANONIM &middot; TANPA IDENTITAS MAHASISWA</span>
            </td>
        </tr>
    </table>

    {{-- KONTEN SPESIFIK LAPORAN --}}
    @yield('body')

    {{-- CATATAN ANONIMITAS DI AKHIR DOKUMEN --}}
    <div class="notice-footer">
        <strong>Catatan Tata Kelola &amp; Privasi:</strong> {{ $anonymityNotice }}
        Dokumen ini dihasilkan secara otomatis oleh portal petugas SILAPMA Program Studi Sistem Informasi UINSU pada {{ $generatedAtLabel }}.
    </div>

</body>
</html>