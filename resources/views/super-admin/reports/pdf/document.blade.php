<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $meta['title'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 15mm 18mm 15mm;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 9.2pt;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        /* KOP SURAT RESMI FST UINSU */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 4px solid #000000;
            margin-bottom: 14px;
        }
        .kop-table td {
            vertical-align: middle;
            padding-bottom: 8px;
        }
        .kop-logo-cell {
            width: 25%;
            text-align: center;
            padding-right: 8px;
        }
        .kop-logo-cell img {
            width: 142px;
            height: auto;
        }
        .kop-text-cell {
            width: 83%;
            text-align: center;
            font-family: Arial, Helvetica, sans-serif;
            color: #000000;
            line-height: 1.22;
        }
        .kop-line-1 { font-size: 10.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.2px; }
        .kop-line-2 { font-size: 11pt; font-weight: 700; text-transform: uppercase; margin-top: 1px; }
        .kop-line-3 { font-size: 15pt; font-weight: 900; text-transform: uppercase; margin-top: 2px; margin-bottom: 3px; letter-spacing: 0.4px; }
        .kop-line-sub { font-size: 7.9pt; font-weight: 700; line-height: 1.32; }

        /* JUDUL LAPORAN */
        .doc-title-wrap {
            text-align: center;
            margin-bottom: 14px;
        }
        .doc-title {
            font-size: 12pt;
            font-weight: 700;
            text-transform: uppercase;
            color: #0f291a;
            margin: 0;
        }
        .doc-subtitle {
            font-size: 9pt;
            color: #475569;
            margin: 3px 0 0 0;
        }
        .doc-meta {
            font-size: 7.8pt;
            color: #64748b;
            font-style: italic;
            margin: 2px 0 0 0;
        }

        /* KPI 4 KOLOM */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px -6px;
        }
        .kpi-card {
            width: 25%;
            background: #f4faf6;
            border: 1px solid #cce3d5;
            border-radius: 5px;
            padding: 8px 6px;
            text-align: center;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
            color: #475569;
            letter-spacing: 0.4px;
        }
        .kpi-value {
            font-size: 14pt;
            font-weight: 700;
            color: #1a6b3c;
            margin: 3px 0 2px 0;
        }
        .kpi-sub {
            font-size: 7pt;
            color: #64748b;
        }

        /* HEADING SEKSI */
        .section-heading {
            font-size: 9.8pt;
            font-weight: 700;
            color: #1a6b3c;
            text-transform: uppercase;
            border-bottom: 1.5px solid #c3e6d1;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
            page-break-after: avoid;
        }

        /* RINGKASAN AI */
        .ai-box {
            background: #f8fbf9;
            border: 1px solid #d2e6da;
            border-left: 3.5px solid #1a6b3c;
            padding: 9px 11px;
            margin-bottom: 10px;
        }
        .ai-para {
            text-align: justify;
            font-size: 8.8pt;
            margin: 0 0 7px 0;
            color: #1e293b;
        }
        .ai-para:last-child { margin-bottom: 0; }
        .ai-subhead {
            font-size: 8.5pt;
            font-weight: 700;
            color: #1a6b3c;
            margin: 8px 0 4px 0;
        }
        .ai-subhead-gold { color: #8a651a; }
        .ai-list {
            margin: 0 0 6px 16px;
            padding: 0;
            font-size: 8.5pt;
        }
        .ai-list li {
            margin-bottom: 3px;
            text-align: justify;
        }

        /* TABEL DATA */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8pt;
        }
        .data-table th {
            background-color: #1a6b3c;
            color: #ffffff;
            font-weight: 700;
            text-align: center;
            padding: 6px 5px;
            border: 1px solid #155831;
            font-size: 7.6pt;
        }
        .data-table td {
            padding: 5px 5px;
            border: 1px solid #d9e5de;
            vertical-align: middle;
        }
        .data-table tr:nth-child(even) td {
            background-color: #f8fbf9;
        }
        .tc { text-align: center; }
        .tl { text-align: left; }
        .bold { font-weight: 700; }
        .muted { color: #64748b; font-size: 7.2pt; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 7pt;
            font-weight: 700;
        }
        .b-green { background: #e8f5ee; color: #1a6b3c; }
        .b-blue { background: #eff6ff; color: #1d4ed8; }
        .b-amber { background: #fef3c7; color: #92400e; }
        .b-rose { background: #ffe4e6; color: #be123c; }
        .b-gray { background: #f1f5f9; color: #475569; }

        /* BLOK TANDA TANGAN */
        .sig-wrap {
            width: 100%;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
        }
        .sig-box {
            width: 42%;
            font-family: "Times New Roman", DejaVu Serif, Georgia, serif;
            font-size: 10pt;
            color: #000000;
            line-height: 1.35;
        }
        .sig-space {
            height: 54px;
        }
        .sig-name {
            font-weight: 700;
            text-decoration: underline;
        }

        /* FOOTER TETAP */
        .pdf-footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            border-top: 1px solid #dce7e0;
            padding-top: 4px;
            font-size: 7.2pt;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="pdf-footer">
        SILAPMA {{ $institution['department'] }} &middot; Dokumen Laporan Konsolidasi Resmi (Anonim) &middot; Dicetak {{ $meta['printed_at'] }}
    </div>

    {{-- =================================================================
         1. KOP SURAT RESMI FST UINSU (LOGO KIRI + TEKS KANAN + GARIS TEBAL)
         ================================================================= --}}
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                @if (!empty($institution['logo_base64']))
                    <img src="{{ $institution['logo_base64'] }}" alt="Logo UINSU">
                @else
                    <div style="border: 1px dashed #94a3b8; padding: 14px 6px; font-size: 8pt; font-weight: 700; color: #64748b;">LOGO<br>UINSU</div>
                @endif
            </td>
            <td class="kop-text-cell">
                <div class="kop-line-1">KEMENTERIAN AGAMA REPUBLIK INDONESIA</div>
                <div class="kop-line-2">{{ mb_strtoupper($institution['university'], 'UTF-8') }}</div>
                <div class="kop-line-3">{{ mb_strtoupper($institution['faculty'], 'UTF-8') }}</div>
                @foreach ($institution['address_lines'] as $addrLine)
                    <div class="kop-line-sub">{{ $addrLine }}</div>
                @endforeach
                @if (!empty($institution['contact']))
                    <div class="kop-line-sub">{{ $institution['contact'] }}</div>
                @endif
                @if (!empty($institution['web_email']))
                    <div class="kop-line-sub">{{ $institution['web_email'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    {{-- =================================================================
         2. JUDUL LAPORAN & PERIODE
         ================================================================= --}}
    <div class="doc-title-wrap">
        <p class="doc-title">{{ $meta['title'] }}</p>
        <p class="doc-subtitle">{{ $institution['department'] }} &middot; Periode: <strong>{{ $meta['period_label'] }}</strong></p>
        <p class="doc-meta">
            Dicetak pada {{ $meta['printed_at'] }}
            @if ($meta['filter_note'] !== '')
                &middot; Filter: {{ $meta['filter_note'] }}
            @endif
        </p>
    </div>

    {{-- =================================================================
         3. KARTU KPI UTAMA
         ================================================================= --}}
    @php
        $k = $payload['kpis'] ?? [];
        if ($type === 'complaints') {
            $kpiCards = [
                ['Total Pengaduan', $k['total'] ?? 0, ($k['valid'] ?? 0) . ' valid · ' . ($k['tidak_valid'] ?? 0) . ' tdk valid'],
                ['Persentase Selesai', ($k['completion_rate'] ?? 0) . '%', ($k['selesai'] ?? 0) . ' aduan tuntas'],
                ['Belum Selesai', $k['belum_selesai'] ?? 0, ($k['pending'] ?? 0) . ' tunggu · ' . ($k['diproses'] ?? 0) . ' proses'],
                ['Rata-rata Tuntas', $k['avg_days_label'] ?? '–', ($k['with_evidence_pct'] ?? 0) . '% berlampiran'],
            ];
        } elseif ($type === 'petugas') {
            $kpiCards = [
                ['Petugas Aktif', $k['petugas_aktif'] ?? 0, ($k['petugas_produktif'] ?? 0) . ' aktif menanggapi'],
                ['Tanggapan Resmi', $k['total_tanggapan'] ?? 0, 'Total periode ini'],
                ['Kasus Selesai', $k['total_selesai'] ?? 0, 'Pengaduan tuntas'],
                ['Rata-rata Respon', $k['avg_response_label'] ?? '–', 'Masuk s.d. tanggapan'],
            ];
        } else {
            $kpiCards = [
                ['Interaksi Chatbot AI', $k['ai_total_turns'] ?? 0, ($k['ai_tuntas_count'] ?? 0) . ' tuntas · ' . ($k['ai_escalated_count'] ?? 0) . ' eskalasi'],
                ['Tuntas di Chatbot', ($k['ai_tuntas_rate'] ?? 0) . '%', 'Selesai tanpa melapor'],
                ['Rujukan AI & FAQ', ($k['kb_aktif'] ?? 0) + ($k['faq_aktif'] ?? 0), ($k['kb_aktif'] ?? 0) . ' KB · ' . ($k['faq_aktif'] ?? 0) . ' FAQ'],
                ['Aktivitas Audit', $k['audit_total'] ?? 0, 'Terekam periode ini'],
            ];
        }
    @endphp

    <table class="kpi-table">
        <tr>
            @foreach ($kpiCards as [$lbl, $val, $sub])
                <td class="kpi-card">
                    <div class="kpi-label">{{ $lbl }}</div>
                    <div class="kpi-value">{{ $val }}</div>
                    <div class="kpi-sub">{{ $sub }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    {{-- =================================================================
         4. RINGKASAN EKSEKUTIF AI (OPSIONAL)
         ================================================================= --}}
    @if (!empty($aiSummary) && !empty($aiSummary['paragraphs']))
        <div class="section-heading">I. Ringkasan Eksekutif &amp; Analisis AI</div>
        <div class="ai-box">
            @foreach ($aiSummary['paragraphs'] as $para)
                <p class="ai-para">{{ $para }}</p>
            @endforeach

            @if (!empty($aiSummary['report_highlights']))
                <div class="ai-subhead">Rangkuman Isi Laporan:</div>
                <ul class="ai-list">
                    @foreach ($aiSummary['report_highlights'] as $hl)
                        <li>{{ $hl }}</li>
                    @endforeach
                </ul>
            @endif

            @if (!empty($aiSummary['recommendations']))
                <div class="ai-subhead ai-subhead-gold">Solusi &amp; Saran untuk Pihak Prodi:</div>
                <ol class="ai-list">
                    @foreach ($aiSummary['recommendations'] as $rec)
                        <li>{{ $rec }}</li>
                    @endforeach
                </ol>
            @endif
        </div>
    @endif

    @php $sec1 = !empty($aiSummary) ? 'II' : 'I'; @endphp

    {{-- =================================================================
         5. TABEL DATA PER JENIS LAPORAN
         ================================================================= --}}
    @if ($type === 'complaints')
        <div class="section-heading">{{ $sec1 }}. Rekapitulasi Kinerja per Bidang Layanan</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 27%;">Bidang Layanan</th>
                    <th style="width: 8%;">Masuk</th>
                    <th style="width: 8%;">Selesai</th>
                    <th style="width: 9%;">Diproses</th>
                    <th style="width: 9%;">Tunggu</th>
                    <th style="width: 9%;">Tdk Valid</th>
                    <th style="width: 12%;">% Selesai</th>
                    <th style="width: 13%;">Rata-rata</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payload['category_rows'] ?? [] as $i => $row)
                    <tr>
                        <td class="tc">{{ $i + 1 }}</td>
                        <td class="tl bold">{{ $row['bidang'] }}</td>
                        <td class="tc bold">{{ $row['total'] }}</td>
                        <td class="tc bold" style="color: #1a6b3c;">{{ $row['selesai'] }}</td>
                        <td class="tc">{{ $row['diproses'] }}</td>
                        <td class="tc">{{ $row['pending'] }}</td>
                        <td class="tc">{{ $row['tidak_valid'] }}</td>
                        <td class="tc bold">{{ $row['completion_rate'] }}%</td>
                        <td class="tc">{{ $row['avg_days_label'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="tc muted">Tidak ada data bidang pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        @php $sec2 = !empty($aiSummary) ? 'III' : 'II'; @endphp
        <div class="section-heading">{{ $sec2 }}. Daftar Ringkas Pengaduan (Anonim)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 13%;">Tanggal</th>
                    <th style="width: 18%;">Bidang</th>
                    <th style="width: 39%;">Perihal Pengaduan (Anonim)</th>
                    <th style="width: 13%;">Status</th>
                    <th style="width: 12%;">Durasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payload['recent_items'] ?? [] as $i => $it)
                    @php
                        $stClass = match ($it['status']) {
                            'selesai' => 'b-green',
                            'diproses' => 'b-blue',
                            'pending' => 'b-amber',
                            default => 'b-rose',
                        };
                    @endphp
                    <tr>
                        <td class="tc">{{ $i + 1 }}</td>
                        <td class="tc">{{ $it['tanggal_label'] }}</td>
                        <td class="tl">{{ $it['bidang'] }}</td>
                        <td class="tl">{{ $it['judul'] }}</td>
                        <td class="tc"><span class="badge {{ $stClass }}">{{ $it['status_label'] }}</span></td>
                        <td class="tc">{{ $it['durasi_label'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="tc muted">Tidak ada pengaduan pada periode dan filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>

    @elseif ($type === 'petugas')
        <div class="section-heading">{{ $sec1 }}. Evaluasi Kinerja Individu Petugas</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 28%;">Nama Petugas &amp; NIP</th>
                    <th style="width: 17%;">Bidang</th>
                    <th style="width: 9%;">Tanggapan</th>
                    <th style="width: 8%;">Selesai</th>
                    <th style="width: 8%;">Tdk Valid</th>
                    <th style="width: 10%;">Rata Respon</th>
                    <th style="width: 15%;">Kategori</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payload['rows'] ?? [] as $i => $r)
                    @php
                        $rClass = match ($r['rating_key']) {
                            'excellent' => 'b-green',
                            'good' => 'b-blue',
                            'attention' => 'b-amber',
                            default => 'b-gray',
                        };
                    @endphp
                    <tr>
                        <td class="tc">{{ $i + 1 }}</td>
                        <td class="tl">
                            <span class="bold">{{ $r['nama_petugas'] }}</span><br>
                            <span class="muted">NIP. {{ $r['nip'] ?: '-' }} &middot; {{ $r['jabatan'] }}</span>
                        </td>
                        <td class="tc">{{ $r['bidang'] }}</td>
                        <td class="tc bold">{{ $r['total_tanggapan'] }}</td>
                        <td class="tc bold" style="color: #1a6b3c;">{{ $r['kasus_selesai'] }}</td>
                        <td class="tc">{{ $r['kasus_tidak_valid'] }}</td>
                        <td class="tc">{{ $r['avg_days_label'] }}</td>
                        <td class="tc"><span class="badge {{ $rClass }}">{{ $r['rating_label'] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="tc muted">Belum ada data petugas pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>

    @else
        <div class="section-heading">{{ $sec1 }}. Kesiapan Basis Pengetahuan AI &amp; FAQ per Cakupan</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 31%;">Cakupan / Bidang Layanan</th>
                    <th style="width: 12%;">Pedoman AI</th>
                    <th style="width: 11%;">Terkunci</th>
                    <th style="width: 11%;">FAQ Aktif</th>
                    <th style="width: 11%;">Total</th>
                    <th style="width: 19%;">Status Kesiapan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payload['readiness_rows'] ?? [] as $i => $r)
                    @php
                        $rdClass = match ($r['status']) {
                            'siap' => 'b-green',
                            'parsial' => 'b-amber',
                            default => 'b-rose',
                        };
                    @endphp
                    <tr>
                        <td class="tc">{{ $i + 1 }}</td>
                        <td class="tl bold">{{ $r['scope'] }}</td>
                        <td class="tc bold" style="color: #1a6b3c;">{{ $r['kb_aktif'] }}</td>
                        <td class="tc">{{ $r['kb_terkunci'] }}</td>
                        <td class="tc">{{ $r['faq_aktif'] }}</td>
                        <td class="tc bold">{{ $r['total_rujukan'] }}</td>
                        <td class="tc"><span class="badge {{ $rdClass }}">{{ $r['status_label'] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @php $sec2 = !empty($aiSummary) ? 'III' : 'II'; @endphp
        <div class="section-heading">{{ $sec2 }}. Riwayat Chat Konsultasi AI Terbaru (Anonim)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 16%;">Waktu &amp; Sesi</th>
                    <th style="width: 16%;">Bidang</th>
                    <th style="width: 47%;">Pertanyaan Mahasiswa (Anonim)</th>
                    <th style="width: 16%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse (array_slice($payload['chat_history'] ?? [], 0, 30) as $i => $ch)
                    <tr>
                        <td class="tc">{{ $i + 1 }}</td>
                        <td class="tc">
                            {{ $ch['tanggal_label'] }}<br>
                            <span class="muted">{{ $ch['waktu_label'] }} · {{ $ch['session_code'] }}</span>
                        </td>
                        <td class="tc">{{ $ch['bidang'] }}</td>
                        <td class="tl">{{ $ch['pertanyaan_ringkas'] }}</td>
                        <td class="tc">
                            <span class="badge {{ $ch['is_escalated'] ? 'b-amber' : 'b-green' }}">{{ $ch['status_label'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="tc muted">Belum ada riwayat chat konsultasi AI pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        @php $sec3 = !empty($aiSummary) ? 'IV' : 'III'; @endphp
        <div class="section-heading">{{ $sec3 }}. Jenis Aktivitas Audit Terbanyak</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 44%;">Jenis Aktivitas</th>
                    <th style="width: 24%;">Modul</th>
                    <th style="width: 13%;">Frekuensi</th>
                    <th style="width: 13%;">Proporsi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payload['top_audit_actions'] ?? [] as $i => $act)
                    <tr>
                        <td class="tc">{{ $i + 1 }}</td>
                        <td class="tl bold">{{ $act['label'] }}</td>
                        <td class="tc">{{ $act['module'] }}</td>
                        <td class="tc bold" style="color: #1a6b3c;">{{ $act['count'] }}x</td>
                        <td class="tc">{{ $act['share_pct'] }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="tc muted">Belum ada catatan aktivitas audit pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- =================================================================
         6. BLOK TANDA TANGAN PEJABAT (PENGESAHAN)
         ================================================================= --}}
    <div class="sig-wrap">
        <table class="sig-table">
            <tr>
                <td style="width: 58%;"></td>
                <td class="sig-box">
                    <div>Medan, {{ $institution['today_indo'] }}</div>
                    <div class="bold">{{ $institution['signer_title'] }}</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $institution['signer_name'] }}</div>
                    <div>NIP. {{ $institution['signer_nip'] }}</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>