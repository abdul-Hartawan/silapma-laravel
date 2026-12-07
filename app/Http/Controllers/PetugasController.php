<?php

namespace App\Http\Controllers;

use App\Models\AiKnowledgeBase;
use App\Models\AuditLog;
use App\Models\Faq;
use App\Models\Pengaduan;
use App\Models\Petugas;
use App\Models\Tanggapan;
use App\Services\GeminiAcademicService;
use App\Services\GeminiDocumentExtractorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PetugasController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $this->user();
        $search = trim($request->string('q')->toString());
        $dateFrom = $this->sanitizeDate($request->string('date_from')->toString());
        $dateTo = $this->sanitizeDate($request->string('date_to')->toString());

        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $sort = $request->string('sort', 'terbaru')->toString();
        if (!in_array($sort, ['terbaru', 'terlama'], true)) {
            $sort = 'terbaru';
        }

        $arsip = $request->string('arsip', 'selesai')->toString();
        if (!in_array($arsip, ['selesai', 'tidak_valid'], true)) {
            $arsip = 'selesai';
        }

        $requestedPage = $request->string('page', 'dashboard')->toString();
        $legacyStatus = $request->string('status')->toString();

        // Pemetaan kompatibilitas bila ada tautan lama ?page=pengaduan
        if ($requestedPage === 'pengaduan') {
            if ($legacyStatus === 'diproses') {
                $requestedPage = 'diproses';
            } elseif ($legacyStatus === 'selesai') {
                $requestedPage = 'selesai';
                $arsip = 'selesai';
            } elseif ($legacyStatus === 'tidak_valid') {
                $requestedPage = 'selesai';
                $arsip = 'tidak_valid';
            } else {
                $requestedPage = 'pending';
            }
        }

        $baseQuery = Pengaduan::query()
            ->where('id_kategori', $user->id_kategori)
            ->with(['kategori', 'tanggapan.petugas'])
            ->when($search !== '', fn($query) => $query->where(function ($query) use ($search): void {
                $query->where('judul_pengaduan', 'like', "%{$search}%")
                    ->orWhere('isi_pengaduan', 'like', "%{$search}%");
            }))
            ->when($dateFrom !== '', fn($query) => $query->whereDate('tanggal_pengaduan', '>=', $dateFrom))
            ->when($dateTo !== '', fn($query) => $query->whereDate('tanggal_pengaduan', '<=', $dateTo));

        if ($sort === 'terlama') {
            $baseQuery->orderBy('tanggal_pengaduan', 'asc')->orderBy('id_pengaduan', 'asc');
        } else {
            $baseQuery->orderBy('tanggal_pengaduan', 'desc')->orderBy('id_pengaduan', 'desc');
        }

        $complaints = $baseQuery->get();

        $pendingComplaints = $complaints->where('status_pengaduan', 'pending')->values();
        $diprosesComplaints = $complaints->where('status_pengaduan', 'diproses')->values();
        $selesaiComplaints = $complaints->where('status_pengaduan', 'selesai')->values();
        $tidakValidComplaints = $complaints->where('status_pengaduan', 'tidak_valid')->values();

        if ($request->string('page')->toString() === 'pengaduan' && $legacyStatus === '' && $pendingComplaints->isEmpty()) {
            if ($diprosesComplaints->isNotEmpty()) {
                $requestedPage = 'diproses';
            } elseif ($selesaiComplaints->isNotEmpty()) {
                $requestedPage = 'selesai';
                $arsip = 'selesai';
            } elseif ($tidakValidComplaints->isNotEmpty()) {
                $requestedPage = 'selesai';
                $arsip = 'tidak_valid';
            }
        }

        $initialAnalytics = $this->buildAnalyticsPayload($user->id_kategori, '6m');

        $knowledgeBases = AiKnowledgeBase::with(['kategori', 'petugas'])
            ->where(function ($query) use ($user): void {
                $query->where('id_kategori', $user->id_kategori)
                    ->orWhereNull('id_kategori');
            })
            ->orderByDesc('is_locked')
            ->orderByRaw('kode_butir IS NULL')
            ->orderBy('kode_butir')
            ->latest('id')
            ->get();

        return view('petugas.dashboard', [
            'user' => $user,
            'category' => $user->kategori,
            'requestedPage' => $requestedPage,
            'complaints' => $complaints,
            'pendingComplaints' => $pendingComplaints,
            'diprosesComplaints' => $diprosesComplaints,
            'selesaiComplaints' => $selesaiComplaints,
            'tidakValidComplaints' => $tidakValidComplaints,
            'faqs' => Faq::with(['kategori', 'petugas'])
                ->where('id_kategori', $user->id_kategori)
                ->latest('id_faq')
                ->get(),
            'knowledgeBases' => $knowledgeBases,
            'staff' => Petugas::with('kategori')
                ->where('id_kategori', $user->id_kategori)
                ->orderBy('nama_petugas')
                ->get(),
            'stats' => $initialAnalytics['stats'],
            'initialAnalytics' => $initialAnalytics,
            'filters' => [
                'q' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sort' => $sort,
                'arsip' => $arsip,
            ],
        ]);
    }

    public function analytics(Request $request): JsonResponse
    {
        $range = $request->string('range', '6m')->toString();
        if (!in_array($range, ['30d', '6m', '12m'], true)) {
            $range = '6m';
        }

        return response()->json(
            $this->buildAnalyticsPayload($this->user()->id_kategori, $range)
        );
    }

    public function show(Pengaduan $pengaduan): View
    {
        $this->ensureCategory($pengaduan);
        $pengaduan->load(['kategori', 'tanggapan.petugas']);

        $evidencePath = trim((string) $pengaduan->file_bukti);
        $evidenceExists = $evidencePath !== '' && Storage::disk('local')->exists($evidencePath);
        $evidenceSize = $evidenceExists ? Storage::disk('local')->size($evidencePath) : null;
        $evidenceExt = $evidencePath !== '' ? strtolower(pathinfo($evidencePath, PATHINFO_EXTENSION)) : '';

        return view('petugas.pengaduan-show', [
            'user' => $this->user(),
            'category' => $this->user()->kategori,
            'complaint' => $pengaduan,
            'tracking' => $this->buildComplaintTracking($pengaduan),
            'evidence' => [
                'has_record' => $evidencePath !== '',
                'exists' => $evidenceExists,
                'name' => $evidencePath !== '' ? basename($evidencePath) : null,
                'extension' => strtoupper($evidenceExt ?: 'FILE'),
                'is_image' => in_array($evidenceExt, ['jpg', 'jpeg', 'png', 'webp'], true),
                'is_pdf' => $evidenceExt === 'pdf',
                'size_label' => $evidenceSize !== null ? $this->formatFileSize($evidenceSize) : null,
                'preview_url' => $evidenceExists ? route('petugas.pengaduan.evidence.preview', $pengaduan) : null,
                'download_url' => $evidenceExists ? route('petugas.pengaduan.evidence', $pengaduan) : null,
            ],
        ]);
    }

    public function downloadEvidence(Pengaduan $pengaduan): StreamedResponse
    {
        $this->ensureCategory($pengaduan);

        abort_if(blank($pengaduan->file_bukti), 404);
        abort_unless(Storage::disk('local')->exists($pengaduan->file_bukti), 404);

        return Storage::disk('local')->download(
            $pengaduan->file_bukti,
            basename($pengaduan->file_bukti)
        );
    }

    public function previewEvidence(Pengaduan $pengaduan): BinaryFileResponse
    {
        $this->ensureCategory($pengaduan);

        abort_if(blank($pengaduan->file_bukti), 404);
        abort_unless(Storage::disk('local')->exists($pengaduan->file_bukti), 404);

        $absolutePath = Storage::disk('local')->path($pengaduan->file_bukti);
        $filename = basename($pengaduan->file_bukti);
        $mimeType = Storage::disk('local')->mimeType($pengaduan->file_bukti)
            ?: 'application/octet-stream';

        return response()->file($absolutePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function markProcessed(Pengaduan $pengaduan): RedirectResponse
    {
        $this->ensureCategory($pengaduan);

        DB::transaction(function () use ($pengaduan): void {
            $locked = Pengaduan::query()
                ->whereKey($pengaduan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($locked->status_pengaduan === 'pending', 422, 'Pengaduan ini tidak lagi berstatus pending.');

            $locked->update(['status_pengaduan' => 'diproses']);
            $this->audit('complaint.processed', $locked, ['from' => 'pending', 'to' => 'diproses']);
        });

        return redirect()
            ->route('petugas.pengaduan.show', $pengaduan)
            ->with('complaint_success', 'Status pengaduan diperbarui menjadi sedang diproses.');
    }

    public function resolve(Request $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->ensureCategory($pengaduan);

        $data = $request->validate(
            ['tanggapan' => ['required', 'string', 'min:5', 'max:5000']],
            [
                'tanggapan.required' => 'Tanggapan penyelesaian wajib diisi.',
                'tanggapan.min' => 'Tanggapan penyelesaian minimal :min karakter.',
                'tanggapan.max' => 'Tanggapan penyelesaian maksimal :max karakter.',
            ]
        );

        DB::transaction(function () use ($pengaduan, $data): void {
            $locked = Pengaduan::query()
                ->whereKey($pengaduan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                in_array($locked->status_pengaduan, ['pending', 'diproses'], true),
                422,
                'Pengaduan ini sudah final.'
            );

            $previousStatus = $locked->status_pengaduan;
            $locked->update(['status_pengaduan' => 'selesai']);
            Tanggapan::create([
                'id_pengaduan' => $locked->id_pengaduan,
                'id_petugas' => $this->user()->id_petugas,
                'tanggal_tanggapan' => now()->toDateString(),
                'tanggapan' => $data['tanggapan'],
            ]);
            $this->audit('complaint.resolved', $locked, ['from' => $previousStatus, 'to' => 'selesai']);
        });

        return redirect()
            ->route('petugas.pengaduan.show', $pengaduan)
            ->with('complaint_success', 'Pengaduan berhasil diselesaikan dan tanggapan resmi telah dikirim ke mahasiswa.');
    }

    public function invalidate(Request $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->ensureCategory($pengaduan);

        $data = $request->validate(
            ['alasan' => ['required', 'string', 'min:5', 'max:5000']],
            [
                'alasan.required' => 'Alasan penolakan wajib diisi.',
                'alasan.min' => 'Alasan penolakan minimal :min karakter.',
                'alasan.max' => 'Alasan penolakan maksimal :max karakter.',
            ]
        );

        DB::transaction(function () use ($pengaduan, $data): void {
            $locked = Pengaduan::query()
                ->whereKey($pengaduan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                in_array($locked->status_pengaduan, ['pending', 'diproses'], true),
                422,
                'Pengaduan ini sudah final.'
            );

            $previousStatus = $locked->status_pengaduan;
            $locked->update(['status_pengaduan' => 'tidak_valid']);
            Tanggapan::create([
                'id_pengaduan' => $locked->id_pengaduan,
                'id_petugas' => $this->user()->id_petugas,
                'tanggal_tanggapan' => now()->toDateString(),
                'tanggapan' => $data['alasan'],
            ]);
            $this->audit('complaint.invalidated', $locked, ['from' => $previousStatus, 'to' => 'tidak_valid']);
        });

        return redirect()
            ->route('petugas.pengaduan.show', $pengaduan)
            ->with('complaint_success', 'Pengaduan telah ditandai tidak valid beserta alasan resmi.');
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $user = $this->user();
        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'max:255'],
            'jawaban' => ['required', 'string'],
        ]);
        $faq = Faq::create([
            ...$data,
            'id_petugas' => $user->id_petugas,
            'id_kategori' => $user->id_kategori,
        ]);
        $this->audit('faq.created', $faq, ['id_kategori' => $user->id_kategori]);
        GeminiAcademicService::clearKnowledgeCache();

        return redirect()
            ->route('petugas.dashboard', ['page' => 'faq'])
            ->with('faq_success', 'FAQ baru berhasil ditambahkan.');
    }

    public function updateFaq(Request $request, Faq $faq): RedirectResponse
    {
        $this->ensureFaq($faq);
        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'max:255'],
            'jawaban' => ['required', 'string'],
        ]);
        $faq->update($data);
        $this->audit('faq.updated', $faq, ['fields' => array_keys($data)]);
        GeminiAcademicService::clearKnowledgeCache();

        return redirect()
            ->route('petugas.dashboard', ['page' => 'faq'])
            ->with('faq_success', 'Data FAQ berhasil diperbarui.');
    }

    public function destroyFaq(Faq $faq): RedirectResponse
    {
        $this->ensureFaq($faq);
        $faq->delete();
        $this->audit('faq.deleted', $faq, []);
        GeminiAcademicService::clearKnowledgeCache();

        return redirect()
            ->route('petugas.dashboard', ['page' => 'faq'])
            ->with('faq_success', 'Data FAQ berhasil dihapus.');
    }

    public function storeKnowledge(Request $request): RedirectResponse
    {
        $user = $this->user();
        $rawCode = strtoupper(trim((string) $request->input('kode_butir', '')));
        $request->merge(['kode_butir' => $rawCode !== '' ? $rawCode : null]);

        $data = $request->validate(
            $this->knowledgeRules(),
            $this->knowledgeMessages()
        );

        $knowledge = AiKnowledgeBase::create([
            'kode_butir' => $data['kode_butir'] ?? null,
            'id_kategori' => $user->id_kategori,
            'judul' => trim($data['judul']),
            'konten' => trim($data['konten']),
            'sumber_pedoman' => filled($data['sumber_pedoman'] ?? null)
                ? trim((string) $data['sumber_pedoman'])
                : null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'is_locked' => false,
            'created_by_type' => 'petugas',
            'created_by_id' => $user->id_petugas,
        ]);

        $this->audit('knowledge.created', $knowledge, [
            'id_kategori' => $user->id_kategori,
            'kode_butir' => $knowledge->kode_butir,
        ]);
        GeminiAcademicService::clearKnowledgeCache();

        return redirect()
            ->route('petugas.dashboard', ['page' => 'pengetahuan'])
            ->with('knowledge_success', 'Basis pengetahuan AI baru berhasil ditambahkan.');
    }

    public function updateKnowledge(Request $request, AiKnowledgeBase $knowledge): RedirectResponse
    {
        $this->ensureKnowledgeManageable($knowledge);

        $rawCode = strtoupper(trim((string) $request->input('kode_butir', '')));
        $request->merge(['kode_butir' => $rawCode !== '' ? $rawCode : null]);

        $data = $request->validate(
            $this->knowledgeRules($knowledge),
            $this->knowledgeMessages()
        );

        $knowledge->update([
            'kode_butir' => $data['kode_butir'] ?? null,
            'judul' => trim($data['judul']),
            'konten' => trim($data['konten']),
            'sumber_pedoman' => filled($data['sumber_pedoman'] ?? null)
                ? trim((string) $data['sumber_pedoman'])
                : null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $knowledge->is_active,
        ]);

        $this->audit('knowledge.updated', $knowledge, [
            'kode_butir' => $knowledge->kode_butir,
            'is_active' => $knowledge->is_active,
        ]);
        GeminiAcademicService::clearKnowledgeCache();

        return redirect()
            ->route('petugas.dashboard', ['page' => 'pengetahuan'])
            ->with('knowledge_success', 'Data basis pengetahuan AI berhasil diperbarui.');
    }

    public function toggleKnowledge(AiKnowledgeBase $knowledge): RedirectResponse
    {
        $this->ensureKnowledgeManageable($knowledge);

        $knowledge->update([
            'is_active' => !$knowledge->is_active,
        ]);

        $this->audit('knowledge.toggled', $knowledge, [
            'is_active' => $knowledge->is_active,
        ]);
        GeminiAcademicService::clearKnowledgeCache();

        $statusText = $knowledge->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('petugas.dashboard', ['page' => 'pengetahuan'])
            ->with('knowledge_success', "Basis pengetahuan AI berhasil {$statusText}.");
    }

    public function destroyKnowledge(AiKnowledgeBase $knowledge): RedirectResponse
    {
        $this->ensureKnowledgeManageable($knowledge);

        $sourceFilePath = trim((string) $knowledge->source_file_path);

        $knowledge->delete();
        $this->audit('knowledge.deleted', $knowledge, [
            'kode_butir' => $knowledge->kode_butir,
        ]);

        // Reference-counted safe delete: hapus berkas fisik hanya bila tidak dipakai butir lain
        if ($sourceFilePath !== '') {
            $stillReferenced = AiKnowledgeBase::query()
                ->where('source_file_path', $sourceFilePath)
                ->exists();

            if (!$stillReferenced && Storage::disk('local')->exists($sourceFilePath)) {
                Storage::disk('local')->delete($sourceFilePath);
            }
        }

        GeminiAcademicService::clearKnowledgeCache();

        return redirect()
            ->route('petugas.dashboard', ['page' => 'pengetahuan'])
            ->with('knowledge_success', 'Data basis pengetahuan AI berhasil dihapus.');
    }

    public function extractKnowledge(
        Request $request,
        GeminiDocumentExtractorService $extractor
    ): JsonResponse {
        $rawFile = $request->file('document');
        if ($rawFile instanceof UploadedFile && !$rawFile->isValid()) {
            $errCode = $rawFile->getError();
            $iniMax = (string) ini_get('upload_max_filesize');
            $friendlyMessage = match ($errCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "Ukuran file melebihi batas upload PHP server ({$iniMax}).",
                UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara upload PHP (upload_tmp_dir) tidak ditemukan di server.',
                UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis berkas sementara ke disk.',
                default => "Berkas gagal diunggah ke server (kode error PHP: {$errCode}).",
            };

            return response()->json(['message' => $friendlyMessage], 422);
        }

        $data = $request->validate(
            [
                'document' => ['bail', 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
                'source_hint' => ['nullable', 'string', 'max:120'],
                'focus_note' => ['nullable', 'string', 'max:300'],
                'ai_pages' => ['nullable', 'array', 'max:12'],
                'ai_pages.*' => ['file', 'mimes:webp,jpg,jpeg,png', 'max:1024'],
                'ocr_text' => ['nullable', 'string', 'max:60000'],
            ],
            [
                'document.required' => 'Silakan pilih file PDF atau gambar (JPG/PNG) terlebih dahulu.',
                'document.file' => 'Berkas yang diunggah tidak valid.',
                'document.mimes' => 'Format dokumen yang didukung hanya PDF, JPG, JPEG, atau PNG.',
                'document.max' => 'Ukuran dokumen maksimal 8 MB.',
                'source_hint.max' => 'Nama sumber pedoman maksimal :max karakter.',
                'focus_note.max' => 'Catatan fokus ekstraksi maksimal :max karakter.',
                'ai_pages.max' => 'Maksimal 12 halaman pratinjau dapat diproses pada mode cepat.',
                'ai_pages.*.mimes' => 'Format halaman pratinjau harus WebP, JPG, atau PNG.',
                'ai_pages.*.max' => 'Ukuran tiap halaman pratinjau maksimal 1 MB.',
            ]
        );

        $uploadedFile = $request->file('document');
        if (!$uploadedFile instanceof UploadedFile) {
            return response()->json([
                'message' => 'Berkas tidak ditemukan pada permintaan.',
            ], 422);
        }

        // Gunakan getPathname() langsung agar kebal terhadap bug getRealPath() = false di Windows/Laragon
        $sourcePath = $uploadedFile->getPathname();
        if ($sourcePath === '') {
            $realPath = $uploadedFile->getRealPath();
            $sourcePath = is_string($realPath) ? $realPath : '';
        }

        if ($sourcePath === '') {
            return response()->json([
                'message' => 'Path berkas sementara kosong. Silakan atur upload_tmp_dir di php.ini Laragon.',
            ], 422);
        }

        $binary = @file_get_contents($sourcePath);
        if ($binary === false) {
            return response()->json([
                'message' => 'Gagal membaca isi berkas dokumen yang diunggah.',
            ], 422);
        }
        if ($binary === '') {
            return response()->json([
                'message' => 'Isi berkas dokumen yang diunggah kosong.',
            ], 422);
        }

        $detectedMime = null;
        try {
            $detectedMime = $uploadedFile->getMimeType();
        } catch (Throwable) {
            $detectedMime = $uploadedFile->getClientMimeType();
        }

        $mimeType = $extractor->resolveAllowedMime(
            $detectedMime,
            $uploadedFile->getClientOriginalExtension()
        );
        if ($mimeType === null) {
            return response()->json([
                'message' => 'Format dokumen tidak didukung. Gunakan file PDF, JPG, atau PNG.',
            ], 422);
        }

        // Kumpulkan halaman WebP/JPEG ringkas dari PDF.js (khusus PDF scan) bila dikirim browser
        $preRenderedPages = [];
        $rawAiPages = $request->file('ai_pages', []);
        if ($mimeType === 'application/pdf' && is_array($rawAiPages) && $rawAiPages !== []) {
            $totalPageBytes = 0;
            $maxTotalPageBytes = 3670016; // 3,5 MB total agar unggahan ke Gemini tetap ringan

            foreach ($rawAiPages as $pageFile) {
                if (!$pageFile instanceof UploadedFile) {
                    continue;
                }
                if (!$pageFile->isValid()) {
                    continue;
                }

                $pagePath = $pageFile->getPathname();
                if ($pagePath === '') {
                    $realPagePath = $pageFile->getRealPath();
                    $pagePath = is_string($realPagePath) ? $realPagePath : '';
                }
                if ($pagePath === '') {
                    continue;
                }

                $pageBinary = @file_get_contents($pagePath);
                if (!is_string($pageBinary)) {
                    continue;
                }
                if ($pageBinary === '') {
                    continue;
                }

                $totalPageBytes += strlen($pageBinary);
                if ($totalPageBytes > $maxTotalPageBytes) {
                    $preRenderedPages = [];
                    break;
                }

                $rawPageMime = '';
                try {
                    $rawPageMime = strtolower(trim((string) $pageFile->getMimeType()));
                } catch (Throwable) {
                    $rawPageMime = strtolower(trim((string) $pageFile->getClientMimeType()));
                }

                $pageExt = strtolower(trim((string) $pageFile->getClientOriginalExtension()));
                $pageMime = 'image/jpeg';
                if ($rawPageMime === 'image/webp') {
                    $pageMime = 'image/webp';
                } elseif ($pageExt === 'webp') {
                    $pageMime = 'image/webp';
                } elseif ($rawPageMime === 'image/png') {
                    $pageMime = 'image/png';
                } elseif ($pageExt === 'png') {
                    $pageMime = 'image/png';
                }

                $preRenderedPages[] = [
                    'mime' => $pageMime,
                    'data' => base64_encode($pageBinary),
                ];
            }
        }

        $this->cleanupExpiredKnowledgeTempFiles();

        $user = $this->user();
        $categoryName = $user->kategori?->nama_kategori ?? 'Umum';
        $originalName = $this->sanitizeOriginalFileName($uploadedFile->getClientOriginalName(), $mimeType);
        $extension = $this->extensionFromMime($mimeType);
        $fileSize = strlen($binary);
        $draftToken = (string) Str::uuid();
        $tempPath = "knowledge-temp/{$draftToken}.{$extension}";

        $stored = Storage::disk('local')->put($tempPath, $binary);
        if (!$stored) {
            return response()->json([
                'message' => 'Gagal menyimpan berkas sementara di server.',
            ], 500);
        }

        $absoluteTempPath = Storage::disk('local')->path($tempPath);
        $result = $extractor->extractFromPath(
            $absoluteTempPath,
            $mimeType,
            $originalName,
            $categoryName,
            $data['source_hint'] ?? null,
            $data['focus_note'] ?? null,
            (int) $user->id_kategori,
            $preRenderedPages,
            $data['ocr_text'] ?? null
        );

        if (!$result['success']) {
            Storage::disk('local')->delete($tempPath);

            return response()->json([
                'message' => $result['error'] ?? 'AI gagal mengekstrak isi dokumen.',
                'needs_client_ocr' => (bool) ($result['needs_client_ocr'] ?? false),
            ], 422);
        }

        Cache::put(
            $this->knowledgeDraftCacheKey($draftToken),
            [
                'petugas_id' => (int) $user->id_petugas,
                'kategori_id' => (int) $user->id_kategori,
                'temp_path' => $tempPath,
                'original_name' => $originalName,
                'mime' => $mimeType,
                'size' => $fileSize,
                'ext' => $extension,
            ],
            now()->addHours(2)
        );

        return response()->json([
            'draft_token' => $draftToken,
            'file' => [
                'name' => $originalName,
                'ext' => strtoupper($extension),
                'mime' => $mimeType,
                'size' => $fileSize,
                'size_label' => $this->formatFileSize($fileSize),
                'is_pdf' => $mimeType === 'application/pdf',
                'is_image' => str_starts_with($mimeType, 'image/'),
            ],
            'model_used' => $result['model_used'],
            'extraction_mode' => $result['extraction_mode'] ?? null,
            'duration_sec' => $result['duration_sec'] ?? null,
            'document_summary' => $result['document_summary'],
            'detected_source' => $result['detected_source'],
            'items' => $result['items'],
        ]);
    }

    public function storeBulkKnowledge(Request $request): JsonResponse
    {
        $data = $request->validate(
            [
                'draft_token' => ['required', 'uuid'],
                'items' => ['required', 'array', 'min:1', 'max:15'],
                'items.*.kode_butir' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9._-]+$/'],
                'items.*.judul' => ['required', 'string', 'min:4', 'max:150'],
                'items.*.konten' => ['required', 'string', 'min:10', 'max:5000'],
                'items.*.sumber_pedoman' => ['nullable', 'string', 'max:120'],
                'items.*.is_active' => ['nullable', 'boolean'],
            ],
            [
                'draft_token.required' => 'Token sesi dokumen tidak ditemukan. Silakan unggah ulang dokumen.',
                'draft_token.uuid' => 'Token sesi dokumen tidak valid.',
                'items.required' => 'Pilih minimal 1 butir pengetahuan untuk disimpan.',
                'items.min' => 'Pilih minimal 1 butir pengetahuan untuk disimpan.',
                'items.max' => 'Maksimal 15 butir pengetahuan dapat disimpan sekaligus.',
                'items.*.kode_butir.max' => 'Kode butir maksimal :max karakter.',
                'items.*.kode_butir.regex' => 'Kode butir hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
                'items.*.judul.required' => 'Judul topik wajib diisi pada setiap butir terpilih.',
                'items.*.judul.min' => 'Judul topik minimal :min karakter.',
                'items.*.judul.max' => 'Judul topik maksimal :max karakter.',
                'items.*.konten.required' => 'Isi pedoman wajib diisi pada setiap butir terpilih.',
                'items.*.konten.min' => 'Isi pedoman minimal :min karakter.',
                'items.*.konten.max' => 'Isi pedoman maksimal :max karakter.',
                'items.*.sumber_pedoman.max' => 'Sumber pedoman maksimal :max karakter.',
            ]
        );

        $user = $this->user();
        $draftToken = (string) $data['draft_token'];
        $cacheKey = $this->knowledgeDraftCacheKey($draftToken);
        $draft = Cache::get($cacheKey);

        if (!is_array($draft)) {
            return response()->json([
                'message' => 'Sesi pratinjau dokumen sudah kedaluwarsa (lebih dari 2 jam). Silakan unggah ulang dokumen.',
            ], 422);
        }

        $ownerMismatch = (int) ($draft['petugas_id'] ?? 0) !== (int) $user->id_petugas;
        $categoryMismatch = (int) ($draft['kategori_id'] ?? 0) !== (int) $user->id_kategori;
        if ($ownerMismatch || $categoryMismatch) {
            return response()->json([
                'message' => 'Sesi dokumen ini tidak sesuai dengan akun petugas yang sedang login.',
            ], 403);
        }

        $tempPath = (string) ($draft['temp_path'] ?? '');
        $disk = Storage::disk('local');
        if ($tempPath === '' || !$disk->exists($tempPath)) {
            Cache::forget($cacheKey);

            return response()->json([
                'message' => 'Berkas sementara tidak lagi tersedia di server. Silakan unggah ulang dokumen.',
            ], 422);
        }

        $existingCodes = AiKnowledgeBase::query()
            ->whereNotNull('kode_butir')
            ->pluck('kode_butir')
            ->map(fn($code) => strtoupper(trim((string) $code)))
            ->filter()
            ->flip()
            ->all();

        $seenCodes = [];
        $codeErrors = [];
        $normalizedItems = [];

        foreach ($data['items'] as $index => $rawItem) {
            $rawCode = strtoupper(trim((string) ($rawItem['kode_butir'] ?? '')));
            $code = $rawCode !== '' ? $rawCode : null;

            if ($code !== null) {
                if (isset($existingCodes[$code])) {
                    $codeErrors["items.{$index}.kode_butir"] = ["Kode butir {$code} sudah terdaftar di basis pengetahuan."];
                } elseif (isset($seenCodes[$code])) {
                    $codeErrors["items.{$index}.kode_butir"] = ["Kode butir {$code} duplikat pada daftar impor ini."];
                } else {
                    $seenCodes[$code] = true;
                }
            }

            $normalizedItems[] = [
                'kode_butir' => $code,
                'judul' => trim((string) $rawItem['judul']),
                'konten' => trim((string) $rawItem['konten']),
                'sumber_pedoman' => filled($rawItem['sumber_pedoman'] ?? null)
                    ? trim((string) $rawItem['sumber_pedoman'])
                    : null,
                'is_active' => array_key_exists('is_active', $rawItem)
                    ? (bool) $rawItem['is_active']
                    : true,
            ];
        }

        if ($codeErrors !== []) {
            return response()->json([
                'message' => 'Terdapat kode butir yang duplikat atau sudah digunakan. Silakan ubah kode yang ditandai.',
                'errors' => $codeErrors,
            ], 422);
        }

        $extension = strtolower((string) ($draft['ext'] ?? 'pdf'));
        $permanentPath = sprintf(
            'knowledge-docs/%s/%s/%s.%s',
            now()->format('Y'),
            now()->format('m'),
            (string) Str::uuid(),
            $extension
        );

        $copied = $disk->copy($tempPath, $permanentPath);
        if (!$copied) {
            $contents = $disk->get($tempPath);
            $disk->put($permanentPath, $contents);
        }

        try {
            $createdRecords = DB::transaction(function () use ($normalizedItems, $user, $permanentPath, $draft): array {
                $records = [];

                foreach ($normalizedItems as $item) {
                    $records[] = AiKnowledgeBase::create([
                        'kode_butir' => $item['kode_butir'],
                        'id_kategori' => $user->id_kategori,
                        'judul' => $item['judul'],
                        'konten' => $item['konten'],
                        'sumber_pedoman' => $item['sumber_pedoman'],
                        'source_file_path' => $permanentPath,
                        'source_file_name' => (string) ($draft['original_name'] ?? basename($permanentPath)),
                        'source_file_mime' => (string) ($draft['mime'] ?? 'application/pdf'),
                        'source_file_size' => (int) ($draft['size'] ?? 0),
                        'is_active' => $item['is_active'],
                        'is_locked' => false,
                        'created_by_type' => 'petugas',
                        'created_by_id' => $user->id_petugas,
                    ]);
                }

                return $records;
            });
        } catch (Throwable $exception) {
            if ($disk->exists($permanentPath)) {
                $disk->delete($permanentPath);
            }

            throw $exception;
        }

        $disk->delete($tempPath);
        Cache::forget($cacheKey);
        GeminiAcademicService::clearKnowledgeCache();

        $firstRecord = $createdRecords[0];
        $savedCount = count($createdRecords);
        $this->audit('knowledge.bulk_imported', $firstRecord, [
            'id_kategori' => $user->id_kategori,
            'saved_count' => $savedCount,
            'source_file_name' => (string) ($draft['original_name'] ?? ''),
            'created_ids' => array_map(fn(AiKnowledgeBase $rec): int => (int) $rec->id, $createdRecords),
        ]);

        $successMessage = "{$savedCount} butir basis pengetahuan AI berhasil diimpor dari dokumen {$draft['original_name']}.";
        session()->flash('knowledge_success', $successMessage);

        return response()->json([
            'saved_count' => $savedCount,
            'message' => $successMessage,
            'redirect_url' => route('petugas.dashboard', ['page' => 'pengetahuan']),
        ], 201);
    }

    public function previewKnowledgeDocument(AiKnowledgeBase $knowledge): BinaryFileResponse
    {
        $this->ensureKnowledgeViewable($knowledge);
        abort_unless($knowledge->hasSourceDocument(), 404);

        $disk = Storage::disk('local');
        $filePath = (string) $knowledge->source_file_path;
        $absolutePath = $disk->path($filePath);
        $filename = filled($knowledge->source_file_name)
            ? basename((string) $knowledge->source_file_name)
            : basename($filePath);
        $mimeType = filled($knowledge->source_file_mime)
            ? (string) $knowledge->source_file_mime
            : ($disk->mimeType($filePath) ?: 'application/octet-stream');

        return response()->file($absolutePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadKnowledgeDocument(AiKnowledgeBase $knowledge): StreamedResponse
    {
        $this->ensureKnowledgeViewable($knowledge);
        abort_unless($knowledge->hasSourceDocument(), 404);

        $filePath = (string) $knowledge->source_file_path;
        $downloadName = filled($knowledge->source_file_name)
            ? basename((string) $knowledge->source_file_name)
            : basename($filePath);

        return Storage::disk('local')->download($filePath, $downloadName);
    }

    public function storeStaff(Request $request): RedirectResponse
    {
        $user = $this->user();
        $data = $request->validate($this->staffRules());
        $staff = Petugas::create([
            ...$data,
            'id_kategori' => $user->id_kategori,
            'password' => Hash::make($data['password']),
            'verifikasi_email' => now()->toDateString(),
        ]);
        $this->audit('staff.created', $staff, ['id_kategori' => $user->id_kategori]);

        return redirect()
            ->route('petugas.dashboard', ['page' => 'staff'])
            ->with('staff_success', 'Data petugas baru berhasil ditambahkan.');
    }

    public function updateStaff(Request $request, Petugas $petugas): RedirectResponse
    {
        $this->ensureStaff($petugas);
        $rules = $this->staffRules($petugas);
        $data = $request->validate($rules);
        $payload = collect($data)->except('password')->all();
        if (filled($data['password'] ?? null)) {
            $payload['password'] = Hash::make($data['password']);
        }
        $petugas->update($payload);
        $this->audit('staff.updated', $petugas, ['fields' => array_keys($payload)]);

        return redirect()
            ->route('petugas.dashboard', ['page' => 'staff'])
            ->with('staff_success', 'Data petugas berhasil diperbarui.');
    }

    public function destroyStaff(Petugas $petugas): RedirectResponse
    {
        $this->ensureStaff($petugas);
        abort_if((int) $petugas->id_petugas === (int) $this->user()->id_petugas, 422, 'Anda tidak dapat menghapus akun sendiri.');

        abort_if($petugas->tanggapan()->exists(), 422, 'Petugas yang memiliki riwayat tanggapan atau FAQ tidak dapat dihapus.');
        abort_if($petugas->faq()->exists(), 422, 'Petugas yang memiliki riwayat tanggapan atau FAQ tidak dapat dihapus.');

        $petugas->delete();
        $this->audit('staff.deleted', $petugas, []);

        return redirect()
            ->route('petugas.dashboard', ['page' => 'staff'])
            ->with('staff_success', 'Data petugas berhasil dihapus.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $this->user();
        $data = $request->validate(
            [
                'nama_petugas' => ['required', 'string', 'max:100'],
                'jabatan' => ['required', 'string', 'max:50'],
                'no_hp' => ['required', 'string', 'max:15'],
                'email' => [
                    'required',
                    'email',
                    'max:100',
                    Rule::unique('petugas', 'email')->ignore($user->id_petugas, 'id_petugas'),
                ],
            ],
            [
                'nama_petugas.required' => 'Nama lengkap wajib diisi.',
                'jabatan.required' => 'Jabatan wajib diisi.',
                'no_hp.required' => 'Nomor HP wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email tersebut sudah digunakan petugas lain.',
            ]
        );

        $user->update($data);
        $this->audit('profile.updated', $user, ['fields' => array_keys($data)]);

        return redirect()
            ->route('petugas.dashboard', ['page' => 'profil'])
            ->with('profil_success', 'Data profil petugas berhasil diperbarui.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $user = $this->user();
        $data = $request->validate(
            [
                'old_password' => ['required', 'string'],
                'new_password' => ['required', 'string', 'min:6', 'confirmed'],
            ],
            [
                'old_password.required' => 'Kata sandi lama wajib diisi.',
                'new_password.required' => 'Kata sandi baru wajib diisi.',
                'new_password.min' => 'Kata sandi baru minimal :min karakter.',
                'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]
        );

        if (!Hash::check($data['old_password'], $user->password)) {
            return redirect()
                ->route('petugas.dashboard', ['page' => 'profil'])
                ->withErrors(['old_password' => 'Kata sandi lama tidak sesuai.']);
        }

        $user->update(['password' => Hash::make($data['new_password'])]);
        $this->audit('password.changed', $user, []);

        return redirect()
            ->route('petugas.dashboard', ['page' => 'profil'])
            ->with('profil_success', 'Kata sandi akun berhasil diperbarui.');
    }

    private function buildComplaintTracking(Pengaduan $pengaduan): array
    {
        $auditLogs = AuditLog::query()
            ->where('auditable_type', Pengaduan::class)
            ->where('auditable_id', $pengaduan->id_pengaduan)
            ->whereIn('action', ['complaint.processed', 'complaint.resolved', 'complaint.invalidated'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $actorIds = $auditLogs
            ->where('actor_type', 'petugas')
            ->pluck('actor_id')
            ->filter()
            ->unique()
            ->values();

        $actorsById = $actorIds->isNotEmpty()
            ? Petugas::query()->whereIn('id_petugas', $actorIds)->get()->keyBy('id_petugas')
            : collect();

        $processedLog = $auditLogs->where('action', 'complaint.processed')->last();
        $resolvedLog = $auditLogs->where('action', 'complaint.resolved')->last();
        $invalidatedLog = $auditLogs->where('action', 'complaint.invalidated')->last();

        $status = $pengaduan->status_pengaduan;
        $officialReply = $pengaduan->tanggapan->sortByDesc('id_tanggapan')->first();

        $wasProcessed = $processedLog !== null;
        if ($status === 'diproses') {
            $wasProcessed = true;
        }

        $processedActor = $processedLog ? $actorsById->get((int) $processedLog->actor_id) : null;
        $processedAtLabel = $processedLog?->created_at
            ? $processedLog->created_at->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
            : null;

        $finalLog = match ($status) {
            'selesai' => $resolvedLog,
            'tidak_valid' => $invalidatedLog,
            default => null,
        };

        $finalActor = $officialReply?->petugas
            ?? ($finalLog ? $actorsById->get((int) $finalLog->actor_id) : null);

        $finalAtLabel = $finalLog?->created_at
            ? $finalLog->created_at->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
            : ($officialReply?->tanggal_tanggapan ? $officialReply->tanggal_tanggapan->format('d M Y') : null);

        $timeline = [];

        $timeline[] = [
            'key' => 'submitted',
            'title' => 'Pengaduan Diterima',
            'badge' => 'Pending',
            'tone' => 'amber',
            'time' => $pengaduan->tanggal_pengaduan?->format('d M Y') ?? '-',
            'actor_name' => 'Pelapor Anonim',
            'actor_role' => 'Mahasiswa Sistem Informasi UINSU',
            'note' => 'Laporan masuk ke antrean bidang ' . ($pengaduan->kategori?->nama_kategori ?? 'terkait') . '.',
            'recorded' => true,
        ];

        if ($wasProcessed) {
            $timeline[] = [
                'key' => 'processed',
                'title' => $status === 'diproses' ? 'Sedang Diproses' : 'Pernah Diproses Sebelumnya',
                'badge' => 'Diproses',
                'tone' => 'blue',
                'time' => $processedAtLabel ?? 'Waktu tidak tercatat (data lama)',
                'actor_name' => $processedActor?->nama_petugas ?? 'Tidak tercatat pada data lama',
                'actor_role' => $processedActor?->jabatan ?? 'Status diubah sebelum pencatatan log aktif',
                'note' => $status === 'diproses'
                    ? 'Pengaduan sedang dalam tahap pemeriksaan dan dikunci dari perubahan mahasiswa.'
                    : 'Pengaduan telah diverifikasi dan ditangani pada tahap proses sebelum keputusan akhir ditetapkan.',
                'recorded' => $processedLog !== null,
            ];
        }

        if ($status === 'selesai') {
            $timeline[] = [
                'key' => 'resolved',
                'title' => 'Pengaduan Diselesaikan',
                'badge' => 'Selesai',
                'tone' => 'green',
                'time' => $finalAtLabel ?? '-',
                'actor_name' => $finalActor?->nama_petugas ?? 'Petugas SILAPMA',
                'actor_role' => $finalActor?->jabatan ?? 'Petugas Bidang',
                'note' => $wasProcessed
                    ? 'Tanggapan resmi telah dikirimkan dan laporan dinyatakan tuntas.'
                    : 'Diselesaikan langsung dengan tanggapan resmi tanpa melalui tahap diproses.',
                'recorded' => true,
            ];
        } elseif ($status === 'tidak_valid') {
            $timeline[] = [
                'key' => 'invalidated',
                'title' => 'Dinyatakan Tidak Valid',
                'badge' => 'Tidak Valid',
                'tone' => 'rose',
                'time' => $finalAtLabel ?? '-',
                'actor_name' => $finalActor?->nama_petugas ?? 'Petugas SILAPMA',
                'actor_role' => $finalActor?->jabatan ?? 'Petugas Bidang',
                'note' => $wasProcessed
                    ? 'Setelah melalui tahap pemeriksaan (diproses), laporan dinyatakan tidak valid disertai alasan resmi.'
                    : 'Dinyatakan tidak valid pada verifikasi awal tanpa melalui tahap diproses.',
                'recorded' => true,
            ];
        }

        return [
            'was_processed' => $wasProcessed,
            'has_processed_log' => $processedLog !== null,
            'processed_actor_name' => $processedActor?->nama_petugas,
            'processed_actor_role' => $processedActor?->jabatan,
            'processed_at' => $processedAtLabel,
            'final_actor_name' => $finalActor?->nama_petugas,
            'final_actor_role' => $finalActor?->jabatan,
            'final_at' => $finalAtLabel,
            'timeline' => $timeline,
        ];
    }

    private function knowledgeDraftCacheKey(string $token): string
    {
        return 'silapma_knowledge_draft:' . $token;
    }

    private function cleanupExpiredKnowledgeTempFiles(): void
    {
        try {
            $disk = Storage::disk('local');
            if (!$disk->exists('knowledge-temp')) {
                return;
            }

            $cutoff = now()->subHours(2)->getTimestamp();
            foreach ($disk->files('knowledge-temp') as $filePath) {
                if ($disk->lastModified($filePath) < $cutoff) {
                    $disk->delete($filePath);
                }
            }
        } catch (Throwable) {
            // Abaikan bila pembersihan berkas sementara terkendala
        }
    }

    private function extensionFromMime(string $mimeType): string
    {
        return match ($mimeType) {
            'application/pdf' => 'pdf',
            'image/png' => 'png',
            default => 'jpg',
        };
    }

    private function sanitizeOriginalFileName(string $rawName, string $mimeType): string
    {
        $base = basename(str_replace('\\', '/', $rawName));
        $cleaned = preg_replace('/[^\p{L}\p{N}._\-\s()]/u', '', trim($base)) ?? '';
        $cleaned = preg_replace('/\s+/', ' ', $cleaned) ?? '';

        if ($cleaned === '') {
            return 'dokumen-pedoman.' . $this->extensionFromMime($mimeType);
        }

        return mb_substr($cleaned, 0, 180);
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    private function sanitizeDate(string $value): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
    }

    private function buildAnalyticsPayload(int $categoryId, string $range = '6m'): array
    {
        $rows = Pengaduan::query()
            ->where('id_kategori', $categoryId)
            ->select(['status_pengaduan', 'tanggal_pengaduan'])
            ->get();

        $counts = $rows->countBy('status_pengaduan');
        $pending = (int) $counts->get('pending', 0);
        $diproses = (int) $counts->get('diproses', 0);
        $selesai = (int) $counts->get('selesai', 0);
        $tidakValid = (int) $counts->get('tidak_valid', 0);
        $total = $pending + $diproses + $selesai + $tidakValid;
        $totalDitangani = $selesai + $tidakValid;
        $completionRate = $total > 0 ? (int) round(($totalDitangani / $total) * 100) : 0;

        $monthNames = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        $nowWib = now()->timezone('Asia/Jakarta');
        $labels = [];
        $incoming = [];
        $resolved = [];

        if ($range === '30d') {
            $grouped = $rows->groupBy(fn(Pengaduan $item) => $item->tanggal_pengaduan?->format('Y-m-d'));

            for ($i = 29; $i >= 0; $i--) {
                $day = $nowWib->copy()->subDays($i);
                $key = $day->format('Y-m-d');
                $bucket = $grouped->get($key, collect());

                $labels[] = $day->format('d') . ' ' . $monthNames[(int) $day->format('n')];
                $incoming[] = $bucket->count();
                $resolved[] = $bucket->where('status_pengaduan', 'selesai')->count();
            }
        } else {
            $months = $range === '12m' ? 12 : 6;
            $grouped = $rows->groupBy(fn(Pengaduan $item) => $item->tanggal_pengaduan?->format('Y-m'));

            for ($i = $months - 1; $i >= 0; $i--) {
                $month = $nowWib->copy()->startOfMonth()->subMonths($i);
                $key = $month->format('Y-m');
                $bucket = $grouped->get($key, collect());

                $labels[] = $monthNames[(int) $month->format('n')] . " '" . $month->format('y');
                $incoming[] = $bucket->count();
                $resolved[] = $bucket->where('status_pengaduan', 'selesai')->count();
            }
        }

        return [
            'range' => $range,
            'updated_at' => $nowWib->format('H:i:s') . ' WIB',
            'stats' => [
                'total' => $total,
                'total_ditangani' => $totalDitangani,
                'pending' => $pending,
                'diproses' => $diproses,
                'selesai' => $selesai,
                'tidak_valid' => $tidakValid,
                'completion_rate' => $completionRate,
            ],
            'trend' => [
                'labels' => $labels,
                'incoming' => $incoming,
                'resolved' => $resolved,
            ],
        ];
    }

    private function user(): Petugas
    {
        return auth('petugas')->user();
    }

    private function ensureCategory(Pengaduan $pengaduan): void
    {
        abort_unless((int) $pengaduan->id_kategori === (int) $this->user()->id_kategori, 403);
    }

    private function ensureFaq(Faq $faq): void
    {
        abort_unless(
            (int) $faq->id_kategori === (int) $this->user()->id_kategori
                && (int) $faq->id_petugas === (int) $this->user()->id_petugas,
            403
        );
    }

    private function ensureKnowledgeViewable(AiKnowledgeBase $knowledge): void
    {
        abort_unless(
            $knowledge->canBeViewedByPetugas($this->user()),
            403,
            'Dokumen pedoman ini berada di luar bidang layanan Anda.'
        );
    }

    private function ensureKnowledgeManageable(AiKnowledgeBase $knowledge): void
    {
        abort_unless(
            $knowledge->canBeManagedByPetugas($this->user()),
            403,
            'Pedoman ini dikunci khusus untuk Super Admin atau berada di luar bidang Anda.'
        );
    }

    private function ensureStaff(Petugas $petugas): void
    {
        abort_unless((int) $petugas->id_kategori === (int) $this->user()->id_kategori, 403);
    }

    private function audit(string $action, object $record, array $metadata): void
    {
        AuditLog::create([
            'actor_type' => 'petugas',
            'actor_id' => $this->user()->id_petugas,
            'action' => $action,
            'auditable_type' => $record::class,
            'auditable_id' => $record->getKey(),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }

    private function knowledgeRules(?AiKnowledgeBase $knowledge = null): array
    {
        return [
            'kode_butir' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('ai_knowledge_bases', 'kode_butir')->ignore($knowledge?->id),
            ],
            'judul' => ['required', 'string', 'min:4', 'max:150'],
            'konten' => ['required', 'string', 'min:10', 'max:5000'],
            'sumber_pedoman' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function knowledgeMessages(): array
    {
        return [
            'kode_butir.max' => 'Kode butir maksimal :max karakter.',
            'kode_butir.regex' => 'Kode butir hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'kode_butir.unique' => 'Kode butir tersebut sudah digunakan.',
            'judul.required' => 'Judul pengetahuan wajib diisi.',
            'judul.min' => 'Judul pengetahuan minimal :min karakter.',
            'judul.max' => 'Judul pengetahuan maksimal :max karakter.',
            'konten.required' => 'Isi pedoman / informasi wajib diisi.',
            'konten.min' => 'Isi pedoman / informasi minimal :min karakter.',
            'konten.max' => 'Isi pedoman / informasi maksimal :max karakter.',
            'sumber_pedoman.max' => 'Sumber pedoman maksimal :max karakter.',
        ];
    }

    private function staffRules(?Petugas $petugas = null): array
    {
        return [
            'nip' => ['required', 'string', 'max:18', Rule::unique('petugas', 'nip')->ignore($petugas?->id_petugas, 'id_petugas')],
            'nama_petugas' => ['required', 'string', 'max:100'],
            'jabatan' => ['required', 'string', 'max:50'],
            'no_hp' => ['required', 'string', 'max:15'],
            'email' => ['required', 'email', 'max:100', Rule::unique('petugas', 'email')->ignore($petugas?->id_petugas, 'id_petugas')],
            'password' => [$petugas ? 'nullable' : 'required', 'string', 'min:6'],
        ];
    }
}
