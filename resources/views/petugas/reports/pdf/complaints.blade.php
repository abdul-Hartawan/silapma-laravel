@extends('petugas.reports.pdf.layout')

@section('body')
@php
    $kpis = $report['kpis'] ?? [];
    $rows = $report['rows'] ?? [];
    $workload = $report['charts']['petugas_workload'] ?? [];
    $validCount = max(0, (int) ($kpis['total'] ?? 0) - (int) ($kpis['tidak_valid'] ?? 0));
    $withEvidenceCount = (int) ($kpis['with_evidence'] ?? count(array_filter(
    $rows,
    static fn (array $r): bool => !empty($r['has_evidence'])
)));

    $statusBadge = fn (string $st): string => match ($st) {
        'selesai' => 'badge-green',
        'diproses' => 'badge-blue',
        'pending' => 'badge-amber',
        'tidak_valid' => 'badge-rose',
        default => 'badge-slate',
    };

    $priorityBadge = fn (string $pr): string => match ($pr) {
        'Tinggi' => 'badge-rose',
        'Sedang' => 'badge-amber',
        default => 'badge-green',
    };
@endphp

{{-- 1. STRIP KPI PENGADUAN --}}
<table class="kpi-table">
    <tr>
        <td class="kpi-cell kpi-cell-anchor">
            <p class="kpi-label">Persentase Selesai</p>
            <p class="kpi-number">{{ $kpis['completion_rate'] ?? 0 }}%</p>
            <p class="kpi-sub">{{ $kpis['selesai'] ?? 0 }} selesai dari {{ $validCount }} pengaduan valid</p>
        </td>
        <td class="kpi-cell">
            <p class="kpi-label">Total Pengaduan</p>
            <p class="kpi-number">{{ $kpis['total'] ?? 0 }} <span class="kpi-unit">pengaduan</span></p>
            <p class="kpi-sub">{{ $validCount }} valid &middot; {{ $kpis['tidak_valid'] ?? 0 }} tidak valid</p>
        </td>
        <td class="kpi-cell">
            <p class="kpi-label">Ada Bukti Lampiran</p>
            <p class="kpi-number">{{ $withEvidenceCount }} <span class="kpi-unit">pengaduan</span></p>
            <p class="kpi-sub">{{ $kpis['with_evidence_pct'] ?? 0 }}% melampirkan bukti pendukung</p>
        </td>
        <td class="kpi-cell">
            <p class="kpi-label">Belum Selesai</p>
            <p class="kpi-number" style="color: #b45309;">{{ $kpis['active_backlog'] ?? 0 }} <span class="kpi-unit">pengaduan</span></p>
            <p class="kpi-sub">{{ $kpis['pending'] ?? 0 }} menunggu &middot; {{ $kpis['diproses'] ?? 0 }} diproses</p>
        </td>
    </tr>
</table>

{{-- 2. RINGKASAN EKSEKUTIF AI (JIKA SUDAH DIBUAT / DISUNTING PETUGAS) --}}
@if (!empty($aiSummary))
    <div class="ai-box">
        <table class="ai-box-header">
            <tr>
                <td>
                    <span class="ai-badge">Ringkasan Eksekutif AI</span>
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
                    <p class="ai-sublabel">II. Pola Masalah Dominan</p>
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

{{-- 3. TABEL RINCIAN PENGADUAN ANONIM + BUKTI LAMPIRAN --}}
<div class="section-head">
    <p class="section-title">Daftar Rincian Pengaduan Bidang {{ $kategoriName }} ({{ count($rows) }} Pengaduan)</p>
    <p class="section-note">Diurutkan dari tanggal terbaru tanpa mencantumkan identitas pelapor.</p>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 4%;" class="text-center">No</th>
            <th style="width: 10%;">Kode &amp; Tgl</th>
            <th style="width: 25%;">Perihal &amp; Uraian Ringkas</th>
            <th style="width: 15%;" class="text-center">Bukti Lampiran</th>
            <th style="width: 10%;" class="text-center">Status</th>
            <th style="width: 9%;" class="text-center">Lama Penanganan</th>
            <th style="width: 11%;">Penanggap</th>
            <th style="width: 16%;">Ringkas Tanggapan</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $index => $row)
            <tr>
                <td class="text-center mono">{{ $index + 1 }}</td>
                <td>
                    <div class="mono" style="font-weight: bold; color: #0d2318;">{{ $row['kode_tiket'] }}</div>
                    <div class="muted">{{ $row['tanggal_label'] }}</div>
                </td>
                <td>
                    <div class="strong-title">{{ $row['judul'] }}</div>
                    <div>{{ $row['isi_ringkas'] }}</div>
                </td>
                <td class="text-center">
                    @if (!empty($row['evidence_thumb_uri']))
                        <img
                            src="{{ $row['evidence_thumb_uri'] }}"
                            alt="Lampiran {{ $row['kode_tiket'] }}"
                            style="max-width: 98px; max-height: 62px; border: 1px solid #d5e3da; border-radius: 3px; display: block; margin: 0 auto 3px auto;"
                        >
                        <div class="muted" style="font-size: 6.4pt;">
                            {{ $row['evidence_ext'] ?? 'IMG' }}
                            @if (!empty($row['evidence_size_label']))
                                &middot; {{ $row['evidence_size_label'] }}
                            @endif
                        </div>
                    @elseif (!empty($row['evidence_is_pdf']))
                        <div style="border: 1px solid #fecdd3; background-color: #fff1f2; border-radius: 4px; padding: 4px 5px; text-align: left;">
                            <span class="badge badge-rose">PDF</span>
                            <div style="margin-top: 2px; font-size: 6.8pt; font-weight: bold; color: #0d2318; word-break: break-all;">
                                {{ $row['evidence_name'] ?? 'Dokumen.pdf' }}
                            </div>
                            <div class="muted" style="font-size: 6.3pt; margin-top: 1px;">
                                {{ !empty($row['evidence_size_label']) ? $row['evidence_size_label'] . ' · ' : '' }}Tersimpan di portal
                            </div>
                        </div>
                    @elseif (!empty($row['has_evidence']))
                        <div style="border: 1px solid #d5e3da; background-color: #f8fbf9; border-radius: 4px; padding: 4px 5px; text-align: left;">
                            <span class="badge badge-slate">{{ $row['evidence_ext'] ?? 'FILE' }}</span>
                            <div style="margin-top: 2px; font-size: 6.8pt; font-weight: bold; color: #0d2318; word-break: break-all;">
                                {{ $row['evidence_name'] ?? 'Lampiran' }}
                            </div>
                        </div>
                    @else
                        <span class="muted">–</span>
                    @endif
                </td>
                <td class="text-center">
                    <span class="badge {{ $statusBadge((string) $row['status']) }}">{{ $row['status_label'] }}</span>
                </td>
                <td class="text-center" style="font-weight: bold;">{{ $row['durasi_label'] }}</td>
                <td>
                    <div style="font-weight: bold;">{{ $row['petugas_penanggap'] ?: '–' }}</div>
                    <div class="muted">{{ $row['tanggal_tanggapan_label'] }}</div>
                </td>
                <td>{{ $row['tanggapan_ringkas'] }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="empty-state">Tidak terdapat data pengaduan pada periode dan filter yang dipilih.</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{-- 4. RINGKASAN KONTRIBUSI TIM PETUGAS --}}
@if (!empty($workload))
    <div class="section-head">
        <p class="section-title">Rekapitulasi Kontribusi Penanganan Tim Petugas</p>
        <p class="section-note">Distribusi penyelesaian tanggapan resmi oleh petugas bidang {{ $kategoriName }} pada periode laporan.</p>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">No</th>
                <th style="width: 34%;">Nama Petugas</th>
                <th style="width: 24%;">Jabatan</th>
                <th style="width: 12%;" class="text-center">Total Ditangani</th>
                <th style="width: 12%;" class="text-center">Selesai</th>
                <th style="width: 12%;" class="text-center">Tidak Valid</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($workload as $idx => $member)
                <tr>
                    <td class="text-center mono">{{ $idx + 1 }}</td>
                    <td style="font-weight: bold; color: #0d2318;">{{ $member['nama'] }}</td>
                    <td>{{ $member['jabatan'] }}</td>
                    <td class="text-center mono" style="font-weight: bold;">{{ $member['total_ditangani'] }}</td>
                    <td class="text-center mono" style="font-weight: bold; color: #145931;">{{ $member['selesai'] }}</td>
                    <td class="text-center mono" style="color: #be123c;">{{ $member['tidak_valid'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
@endsection