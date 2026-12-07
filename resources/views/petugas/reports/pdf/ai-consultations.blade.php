@extends('petugas.reports.pdf.layout')

@section('body')
@php
    $kpis = $report['kpis'] ?? [];
    $rows = $report['rows'] ?? [];
    $topCitations = $report['charts']['top_citations'] ?? [];
    $gaps = $report['knowledge_gaps'] ?? [];

    $resBadge = fn (string $st): string => match ($st) {
        'tuntas_ai' => 'badge-green',
        'eskalasi_pengaduan' => 'badge-amber',
        default => 'badge-slate',
    };

    $priorityBadge = fn (string $pr): string => match ($pr) {
        'Tinggi' => 'badge-rose',
        'Sedang' => 'badge-amber',
        default => 'badge-green',
    };
@endphp

{{-- 1. STRIP KPI KONSULTASI AI --}}
<table class="kpi-table">
    <tr>
        <td class="kpi-cell kpi-cell-anchor">
            <p class="kpi-label">Tuntas di Chatbot</p>
            <p class="kpi-number">{{ $kpis['deflection_rate'] ?? 0 }}%</p>
            <p class="kpi-sub">{{ $kpis['deflection_count'] ?? 0 }} dari {{ $kpis['total_turns'] ?? 0 }} pertanyaan selesai tanpa melapor</p>
        </td>
        <td class="kpi-cell">
            <p class="kpi-label">Total Pertanyaan</p>
            <p class="kpi-number">{{ $kpis['total_turns'] ?? 0 }} <span class="kpi-unit">tanya</span></p>
            <p class="kpi-sub">{{ $kpis['total_sessions'] ?? 0 }} sesi &middot; rata-rata {{ $kpis['avg_turns_per_session'] ?? 0 }}/sesi</p>
        </td>
        <td class="kpi-cell">
            <p class="kpi-label">Sesuai Pedoman</p>
            <p class="kpi-number">{{ $kpis['citation_coverage_rate'] ?? 0 }}%</p>
            <p class="kpi-sub">{{ $kpis['cited_turns_count'] ?? 0 }} jawaban mengutip pedoman atau FAQ</p>
        </td>
        <td class="kpi-cell">
            <p class="kpi-label">Belum Ada Pedoman</p>
            <p class="kpi-number" style="color: #b45309;">{{ $kpis['knowledge_gap_count'] ?? 0 }} <span class="kpi-unit">tanya</span></p>
            <p class="kpi-sub">{{ $kpis['escalated_count'] ?? 0 }} diarahkan melapor ({{ $kpis['escalation_rate'] ?? 0 }}%)</p>
        </td>
    </tr>
</table>

{{-- 2. RINGKASAN EKSEKUTIF AI CHATBOT (JIKA SUDAH DIBUAT / DISUNTING) --}}
@if (!empty($aiSummary))
    <div class="ai-box">
        <table class="ai-box-header">
            <tr>
                <td>
                    <span class="ai-badge">Ringkasan Eksekutif AI &middot; Chatbot</span>
                    @if (!empty($aiSummary['is_edited']))
                        <span class="ai-edited-badge">Disunting Petugas</span>
                    @endif
                </td>
                <td class="ai-meta-right">
                    Disusun {{ $aiSummary['generated_at_label'] ?? '' }}
                    @if (!empty($aiSummary['is_edited']))
                        &middot; Suntingan oleh {{ $aiSummary['edited_by'] ?? 'Petugas' }}
                    @endif
                </td>
            </tr>
        </table>

        <p class="ai-sublabel">I. Ringkasan Umum</p>
        <div class="ai-summary-lead">{{ $aiSummary['ringkasan_umum'] ?? '' }}</div>

        <table class="ai-columns">
            <tr>
                <td>
                    <p class="ai-sublabel">II. Pola Pertanyaan &amp; Kebutuhan Dominan</p>
                    @foreach (($aiSummary['pola_dominan'] ?? []) as $idx => $pola)
                        <div class="ai-item">
                            <p class="ai-item-title">0{{ $idx + 1 }}. {{ $pola['judul'] ?? '' }}</p>
                            <p class="ai-item-body">{{ $pola['uraian'] ?? '' }}</p>
                        </div>
                    @endforeach
                </td>
                <td>
                    <p class="ai-sublabel">III. Rekomendasi Tindak Lanjut &amp; Solusi Petugas</p>
                    @foreach (($aiSummary['rekomendasi_tindak_lanjut'] ?? []) as $rec)
                        <div class="ai-item">
                            <p class="ai-item-title">
                                {{ $rec['aksi'] ?? '' }}
                                <span class="badge {{ $priorityBadge((string) ($rec['prioritas'] ?? 'Sedang')) }}" style="margin-left: 4px;">
                                    {{ $rec['prioritas'] ?? 'Sedang' }}
                                </span>
                            </p>
                            <p class="ai-item-body">{{ $rec['solusi'] ?? '' }}</p>
                        </div>
                    @endforeach
                </td>
            </tr>
        </table>
    </div>
@endif

{{-- 3. TABEL LOG KONSULTASI CHATBOT TERSENSOR --}}
<div class="section-head">
    <p class="section-title">Log Konsultasi Chatbot AI Tersensor ({{ count($rows) }} Percakapan)</p>
    <p class="section-note">Seluruh identitas mahasiswa (Nama, NIM, Email, No. HP) dalam transkrip otomatis disensor.</p>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 4%;" class="text-center">No</th>
            <th style="width: 13%;">Sesi &amp; Waktu</th>
            <th style="width: 26%;">Pertanyaan Mahasiswa (Anonim)</th>
            <th style="width: 29%;">Ringkasan Jawaban AI</th>
            <th style="width: 13%;">Rujukan</th>
            <th style="width: 15%;">Status Resolusi</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $index => $row)
            <tr>
                <td class="text-center mono">{{ $index + 1 }}</td>
                <td>
                    <div class="mono" style="font-weight: bold; color: #0d2318;">{{ $row['kode_sesi'] }}</div>
                    <div class="muted">{{ $row['waktu_label'] }}</div>
                    <div class="muted">{{ $row['match_source_label'] }}</div>
                </td>
                <td style="font-weight: bold; color: #0d2318;">{{ $row['pertanyaan_ringkas'] }}</td>
                <td>{{ $row['jawaban_ringkas'] }}</td>
                <td>
                    @if (!empty($row['citations']))
                        @foreach ($row['citations'] as $code)
                            <span class="code-chip">{{ $code }}</span>
                        @endforeach
                    @else
                        <span class="muted">Tanpa rujukan</span>
                    @endif
                </td>
                <td>
                    <span class="badge {{ $resBadge((string) $row['status_resolusi']) }}">{{ $row['status_label'] }}</span>
                    @if (!empty($row['suggest_complaint']) && !empty($row['suggested_title']))
                        <div class="muted" style="margin-top: 3px; color: #92400e;">Saran: {{ $row['suggested_title'] }}</div>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="empty-state">Tidak terdapat riwayat konsultasi AI untuk bidang ini pada periode yang dipilih.</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{-- 4. PERINGKAT RUJUKAN TERATAS & DAFTAR CELAH PENGETAHUAN --}}
@if (!empty($topCitations))
    <div class="section-head">
        <p class="section-title">Peringkat Butir Pedoman &amp; FAQ Paling Sering Dirujuk</p>
        <p class="section-note">Topik pedoman yang paling banyak dicari mahasiswa melalui Asisten AI.</p>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">Rank</th>
                <th style="width: 15%;">Kode</th>
                <th style="width: 63%;">Judul Butir / FAQ</th>
                <th style="width: 15%;" class="text-center">Frekuensi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($topCitations as $idx => $cite)
                <tr>
                    <td class="text-center mono" style="font-weight: bold; color: #1a6b3c;">0{{ $idx + 1 }}</td>
                    <td><span class="code-chip">{{ $cite['code'] }}</span></td>
                    <td style="font-weight: bold;">{{ $cite['label'] }}</td>
                    <td class="text-center mono" style="font-weight: bold;">{{ $cite['count'] }}x</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if (!empty($gaps))
    <div class="section-head">
        <p class="section-title">Daftar Pertanyaan Celah Pengetahuan ({{ count($gaps) }} Temuan)</p>
        <p class="section-note">Pertanyaan mahasiswa yang belum ditopang rujukan pedoman resmi dan disarankan untuk ditambahkan ke Basis Pengetahuan.</p>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">No</th>
                <th style="width: 16%;">Kode Sesi &amp; Waktu</th>
                <th style="width: 48%;">Pertanyaan Mahasiswa (Anonim)</th>
                <th style="width: 30%;">Keterangan Celah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($gaps as $idx => $gap)
                <tr>
                    <td class="text-center mono">{{ $idx + 1 }}</td>
                    <td>
                        <div class="mono" style="font-weight: bold;">{{ $gap['kode_sesi'] }}</div>
                        <div class="muted">{{ $gap['waktu_label'] }}</div>
                    </td>
                    <td style="font-weight: bold;">{{ $gap['pertanyaan'] }}</td>
                    <td>{{ $gap['alasan'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
@endsection