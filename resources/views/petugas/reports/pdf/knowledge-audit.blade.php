@extends('petugas.reports.pdf.layout')

@section('body')
@php
    $kpis = $report['kpis'] ?? [];
    $rows = $report['rows'] ?? [];
    $sourceDocs = $report['source_documents'] ?? [];

    $healthBadge = fn (string $st): string => match ($st) {
        'optimal' => 'badge-green',
        'perlu_dokumen' => 'badge-blue',
        'belum_dirujuk' => 'badge-amber',
        default => 'badge-slate',
    };
@endphp

{{-- 1. STRIP KPI AUDIT BASIS PENGETAHUAN --}}
<table class="kpi-table">
    <tr>
        <td class="kpi-cell kpi-cell-anchor">
            <p class="kpi-label">Pedoman Terpakai AI</p>
            <p class="kpi-number">{{ $kpis['utilization_pct'] ?? 0 }}%</p>
            <p class="kpi-sub">{{ $kpis['total_citations_period'] ?? 0 }} kali dikutip periode ini &middot; {{ $kpis['total_citations_all'] ?? 0 }} total</p>
        </td>
        <td class="kpi-cell">
            <p class="kpi-label">Total Pedoman</p>
            <p class="kpi-number">{{ $kpis['total_items'] ?? 0 }} <span class="kpi-unit">pedoman</span></p>
            <p class="kpi-sub">{{ $kpis['active_items'] ?? 0 }} aktif &middot; {{ $kpis['inactive_items'] ?? 0 }} nonaktif &middot; {{ $kpis['locked_items'] ?? 0 }} terkunci</p>
        </td>
        <td class="kpi-cell">
            <p class="kpi-label">Ada Dokumen PDF</p>
            <p class="kpi-number">{{ $kpis['document_coverage_pct'] ?? 0 }}%</p>
            <p class="kpi-sub">{{ $kpis['with_document_items'] ?? 0 }} pedoman dari {{ $kpis['unique_source_documents'] ?? 0 }} berkas</p>
        </td>
        <td class="kpi-cell">
            <p class="kpi-label">Belum Terpakai AI</p>
            <p class="kpi-number" style="color: #b45309;">{{ $kpis['unused_active_items'] ?? 0 }} <span class="kpi-unit">pedoman</span></p>
            <p class="kpi-sub">Pedoman aktif yang belum pernah dikutip AI</p>
        </td>
    </tr>
</table>

{{-- 2. TABEL AUDIT SELURUH BUTIR BASIS PENGETAHUAN --}}
<div class="section-head">
    <p class="section-title">Daftar Audit Butir Basis Pengetahuan Bidang {{ $kategoriName }} ({{ count($rows) }} Butir)</p>
    <p class="section-note">Memuat status audit, pengelola, frekuensi rujukan Asisten AI, serta tautan dokumen sumber PDF.</p>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 4%;" class="text-center">No</th>
            <th style="width: 9%;">Kode</th>
            <th style="width: 28%;">Judul Butir &amp; Sumber Pedoman</th>
            <th style="width: 14%;">Pengelola</th>
            <th style="width: 13%;">Status Audit</th>
            <th style="width: 11%;" class="text-center">Dirujuk AI</th>
            <th style="width: 21%;">Dokumen Sumber</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $index => $row)
            <tr>
                <td class="text-center mono">{{ $index + 1 }}</td>
                <td><span class="code-chip">{{ $row['kode_butir'] }}</span></td>
                <td>
                    <div class="strong-title">{{ $row['judul'] }}</div>
                    <div class="muted">{{ $row['sumber_pedoman'] }}</div>
                </td>
                <td>
                    <div>{{ $row['pengelola_label'] }}</div>
                    <div class="muted">Update: {{ $row['updated_at_label'] }}</div>
                </td>
                <td>
                    <span class="badge {{ $healthBadge((string) $row['health_status']) }}">{{ $row['health_label'] }}</span>
                </td>
                <td class="text-center">
                    <div class="mono" style="font-weight: bold; color: #0d2318;">{{ $row['citation_count_total'] }}x</div>
                    <div class="muted">Periode: {{ $row['citation_count_period'] }}x</div>
                </td>
                <td>
                    @if (!empty($row['has_document']))
                        <div style="font-weight: bold; color: #145931;">{{ $row['source_file_name'] }}</div>
                        <div class="muted mono">{{ $row['source_file_size_label'] }}</div>
                    @else
                        <span class="muted">Input manual (tanpa berkas)</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="empty-state">Belum ada butir Basis Pengetahuan yang terdaftar pada bidang ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{-- 3. ARSIP DOKUMEN SUMBER PDF --}}
@if (!empty($sourceDocs))
    <div class="section-head">
        <p class="section-title">Rekapitulasi Arsip Dokumen Sumber ({{ count($sourceDocs) }} Berkas)</p>
        <p class="section-note">Daftar berkas resmi yang telah diekstrak menjadi butir Basis Pengetahuan AI.</p>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 39%;">Nama Berkas Sumber</th>
                <th style="width: 11%;" class="text-center">Ukuran</th>
                <th style="width: 11%;" class="text-center">Jumlah Butir</th>
                <th style="width: 22%;">Kode Butir Terkait</th>
                <th style="width: 12%;" class="text-right">Tgl Unggah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sourceDocs as $idx => $doc)
                <tr>
                    <td class="text-center mono">{{ $idx + 1 }}</td>
                    <td style="font-weight: bold; color: #0d2318;">{{ $doc['file_name'] }}</td>
                    <td class="text-center mono">{{ $doc['size_label'] }}</td>
                    <td class="text-center mono" style="font-weight: bold; color: #145931;">{{ $doc['items_count'] }} butir</td>
                    <td>
                        @foreach (($doc['codes'] ?? []) as $code)
                            <span class="code-chip">{{ $code }}</span>
                        @endforeach
                    </td>
                    <td class="text-right">{{ $doc['uploaded_at_label'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
@endsection