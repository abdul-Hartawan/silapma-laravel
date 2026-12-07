<?php

namespace App\Http\Controllers;

use App\Models\Petugas;
use App\Services\PetugasReportAiSummaryService;
use App\Services\PetugasReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PetugasReportController extends Controller
{
    public function __construct(
        private readonly PetugasReportService $reportService,
        private readonly PetugasReportAiSummaryService $aiSummaryService
    ) {}

    /**
     * Mengambil seluruh data 3 laporan bidang petugas + ringkasan AI tersimpan (jika ada).
     */
    public function data(Request $request): JsonResponse
    {
        $user = $this->petugas();
        [$kategoriId, $kategoriName] = $this->resolveBidang($user);

        $period = $this->reportService->resolvePeriod(
            $request->query('preset'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        $statusFilter = $this->normalizeStatusFilter($request->query('status'));

        $payload = $this->reportService->buildAllReports(
            $kategoriId,
            $kategoriName,
            $period,
            $statusFilter
        );

        $complaintsSummary = $this->aiSummaryService->getCachedSummary(
            'complaints',
            $kategoriId,
            $period['cache_key'],
            $statusFilter
        );

        $chatbotSummary = $this->aiSummaryService->getCachedSummary(
            'ai_consultations',
            $kategoriId,
            $period['cache_key'],
            null
        );

        return response()->json([
            'meta' => $payload['meta'],
            'petugas' => [
                'nama' => (string) $user->nama_petugas,
                'jabatan' => (string) ($user->jabatan ?? 'Petugas Bidang'),
                'nip' => (string) ($user->nip ?? ''),
            ],
            'ai_configured' => $this->aiSummaryService->isConfigured(),
            'reports' => [
                'complaints' => $payload['complaints'],
                'ai_consultations' => $payload['ai_consultations'],
                'knowledge_audit' => $payload['knowledge_audit'],
            ],
            'summaries' => [
                'complaints' => $complaintsSummary,
                'ai_consultations' => $chatbotSummary,
            ],
        ]);
    }

    /**
     * Memicu pembuatan Ringkasan Eksekutif AI (on-demand) untuk Pengaduan atau Chatbot Bidang.
     */
    public function generateAiSummary(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'type' => ['required', 'in:complaints,ai_consultations'],
                'preset' => ['nullable', 'in:all,30d,this_month,6m,this_year,custom'],
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date'],
                'status' => ['nullable', 'in:pending,diproses,selesai,tidak_valid'],
                'force_refresh' => ['nullable', 'boolean'],
            ],
            [
                'type.required' => 'Jenis laporan ringkasan AI wajib ditentukan.',
                'type.in' => 'Jenis laporan hanya mendukung pengaduan atau konsultasi AI.',
            ]
        );

        $user = $this->petugas();
        [$kategoriId, $kategoriName] = $this->resolveBidang($user);

        $period = $this->reportService->resolvePeriod(
            $validated['preset'] ?? 'all',
            $validated['start_date'] ?? null,
            $validated['end_date'] ?? null
        );

        $type = (string) $validated['type'];
        $statusFilter = $type === 'complaints'
            ? $this->normalizeStatusFilter($validated['status'] ?? null)
            : null;
        $forceRefresh = (bool) ($validated['force_refresh'] ?? false);

        $reportData = $type === 'complaints'
            ? $this->reportService->buildComplaintsReport($kategoriId, $kategoriName, $period, $statusFilter)
            : $this->reportService->buildAiConsultationReport($kategoriId, $kategoriName, $period);

        $result = $this->aiSummaryService->generateSummary(
            $type,
            $kategoriId,
            $kategoriName,
            $period,
            $reportData,
            $statusFilter,
            $forceRefresh
        );

        if (!$result['success']) {
            return response()->json([
                'message' => $result['error'] ?? 'Gagal menghasilkan ringkasan AI.',
            ], 422);
        }

        return response()->json([
            'message' => $result['from_cache']
                ? 'Ringkasan AI dimuat dari cache periode aktif.'
                : 'Ringkasan Eksekutif AI berhasil disusun.',
            'from_cache' => $result['from_cache'],
            'summary' => $result['data'],
        ]);
    }

    /**
     * Menyimpan suntingan ringan petugas atas Ringkasan Eksekutif AI (human-in-the-loop)
     * agar teks hasil suntingan langsung ikut tercetak ke PDF, Excel, dan Word.
     */
    public function updateAiSummary(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'type' => ['required', 'in:complaints,ai_consultations'],
                'preset' => ['nullable', 'in:all,30d,this_month,6m,this_year,custom'],
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date'],
                'status' => ['nullable', 'in:pending,diproses,selesai,tidak_valid'],
                'ringkasan_umum' => ['required', 'string', 'min:20', 'max:2000'],
                'pola_dominan' => ['required', 'array', 'min:1', 'max:6'],
                'pola_dominan.*.judul' => ['required', 'string', 'min:3', 'max:140'],
                'pola_dominan.*.uraian' => ['required', 'string', 'min:8', 'max:500'],
                'rekomendasi_tindak_lanjut' => ['required', 'array', 'min:1', 'max:6'],
                'rekomendasi_tindak_lanjut.*.aksi' => ['required', 'string', 'min:3', 'max:140'],
                'rekomendasi_tindak_lanjut.*.solusi' => ['required', 'string', 'min:8', 'max:550'],
                'rekomendasi_tindak_lanjut.*.prioritas' => ['required', 'in:Tinggi,Sedang,Normal'],
            ],
            [
                'ringkasan_umum.required' => 'Ringkasan umum tidak boleh kosong.',
                'ringkasan_umum.min' => 'Ringkasan umum minimal :min karakter.',
                'pola_dominan.required' => 'Minimal harus ada 1 pola dominan.',
                'rekomendasi_tindak_lanjut.required' => 'Minimal harus ada 1 rekomendasi tindak lanjut.',
            ]
        );

        $user = $this->petugas();
        [$kategoriId, $kategoriName] = $this->resolveBidang($user);

        $period = $this->reportService->resolvePeriod(
            $validated['preset'] ?? 'all',
            $validated['start_date'] ?? null,
            $validated['end_date'] ?? null
        );

        $type = (string) $validated['type'];
        $statusFilter = $type === 'complaints'
            ? $this->normalizeStatusFilter($validated['status'] ?? null)
            : null;

        $saved = $this->aiSummaryService->saveEditedSummary(
            $type,
            $kategoriId,
            $kategoriName,
            $period['label'],
            $period['cache_key'],
            $statusFilter,
            [
                'ringkasan_umum' => $validated['ringkasan_umum'],
                'pola_dominan' => $validated['pola_dominan'],
                'rekomendasi_tindak_lanjut' => $validated['rekomendasi_tindak_lanjut'],
            ],
            (string) $user->nama_petugas
        );

        return response()->json([
            'message' => 'Suntingan ringkasan berhasil disimpan dan siap disertakan saat ekspor.',
            'summary' => $saved,
        ]);
    }

    /**
     * Ekspor laporan ke PDF modern beridentitas SILAPMA (Tahap 6).
     */
    public function exportPdf(Request $request): Response
    {
        $exporterClass = 'App\\Services\\Reports\\PetugasReportPdfExporter';
        if (!class_exists($exporterClass)) {
            return response()->json([
                'message' => 'Modul ekspor PDF belum terpasang (akan diaktifkan pada Tahap 6).',
            ], 501);
        }

        $context = $this->prepareExportContext($request);

        return app($exporterClass)->download($context);
    }

    /**
     * Ekspor laporan ke Excel .xlsx multi-sheet (Tahap 7).
     */
    public function exportExcel(Request $request): Response
    {
        $exporterClass = 'App\\Services\\Reports\\PetugasReportExcelExporter';
        if (!class_exists($exporterClass)) {
            return response()->json([
                'message' => 'Modul ekspor Excel belum terpasang (akan diaktifkan pada Tahap 7).',
            ], 501);
        }

        $context = $this->prepareExportContext($request);

        return app($exporterClass)->download($context);
    }

    /**
     * Ekspor laporan ke Word .docx rapi & siap edit (Tahap 7).
     */
    public function exportWord(Request $request): Response
    {
        $exporterClass = 'App\\Services\\Reports\\PetugasReportWordExporter';
        if (!class_exists($exporterClass)) {
            return response()->json([
                'message' => 'Modul ekspor Word belum terpasang (akan diaktifkan pada Tahap 7).',
            ], 501);
        }

        $context = $this->prepareExportContext($request);

        return app($exporterClass)->download($context);
    }

    /**
     * Menyiapkan paket data terpadu untuk exporter PDF, Excel, dan Word.
     *
     * @return array<string, mixed>
     */
    private function prepareExportContext(Request $request): array
    {
        $tab = (string) $request->query('tab', 'complaints');
        if (!in_array($tab, ['complaints', 'ai_consultations', 'knowledge_audit'], true)) {
            $tab = 'complaints';
        }

        $user = $this->petugas();
        [$kategoriId, $kategoriName] = $this->resolveBidang($user);

        $period = $this->reportService->resolvePeriod(
            $request->query('preset'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        $statusFilter = $tab === 'complaints'
            ? $this->normalizeStatusFilter($request->query('status'))
            : null;

        $reportData = match ($tab) {
            'ai_consultations' => $this->reportService->buildAiConsultationReport($kategoriId, $kategoriName, $period),
            'knowledge_audit' => $this->reportService->buildKnowledgeAuditReport($kategoriId, $kategoriName, $period),
            default => $this->reportService->buildComplaintsReport($kategoriId, $kategoriName, $period, $statusFilter),
        };

        $aiSummary = in_array($tab, ['complaints', 'ai_consultations'], true)
            ? $this->aiSummaryService->getCachedSummary($tab, $kategoriId, $period['cache_key'], $statusFilter)
            : null;

        return [
            'tab' => $tab,
            'kategori_id' => $kategoriId,
            'kategori_name' => $kategoriName,
            'period' => $period,
            'status_filter' => $statusFilter,
            'petugas' => [
                'nama' => (string) $user->nama_petugas,
                'jabatan' => (string) ($user->jabatan ?? 'Petugas Bidang'),
                'nip' => (string) ($user->nip ?? ''),
            ],
            'generated_at_label' => now()->locale('id')->translatedFormat('d M Y, H:i') . ' WIB',
            'anonymity_notice' => 'Dokumen ini bersifat anonim dan tidak memuat identitas mahasiswa pelapor.',
            'data' => $reportData,
            'ai_summary' => $aiSummary,
        ];
    }

    private function petugas(): Petugas
    {
        $user = Auth::guard('petugas')->user();
        abort_unless($user instanceof Petugas, 403, 'Akses khusus petugas terautentikasi.');
        $user->loadMissing('kategori');

        return $user;
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function resolveBidang(Petugas $user): array
    {
        $kategoriId = (int) $user->id_kategori;
        $kategoriName = (string) ($user->kategori?->nama_kategori ?? 'Umum');

        return [$kategoriId, $kategoriName];
    }

    private function normalizeStatusFilter(mixed $value): ?string
    {
        $clean = strtolower(trim((string) $value));
        $allowed = ['pending', 'diproses', 'selesai', 'tidak_valid'];

        return in_array($clean, $allowed, true) ? $clean : null;
    }
}
