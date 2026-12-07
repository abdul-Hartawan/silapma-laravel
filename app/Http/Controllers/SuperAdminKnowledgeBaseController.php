<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminKnowledgeBaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SuperAdminKnowledgeBaseController extends Controller
{
    public function __construct(
        private readonly SuperAdminKnowledgeBaseService $kbService
    ) {}

    public function index(): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();

        return view('super-admin.knowledge.index', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $this->kbService->buildPayload(),
        ]);
    }

    public function data(): JsonResponse
    {
        return response()->json($this->kbService->buildPayload());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_butir' => ['nullable', 'string', 'max:40'],
            'id_kategori' => ['nullable', 'integer', 'exists:kategori_pengaduan,id_kategori'],
            'judul' => ['required', 'string', 'min:3', 'max:180'],
            'konten' => ['required', 'string', 'min:10', 'max:20000'],
            'sumber_pedoman' => ['nullable', 'string', 'max:180'],
            'is_active' => ['sometimes', 'boolean'],
            'is_locked' => ['sometimes', 'boolean'],
            'source_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,docx', 'max:15360'],
        ], [
            'judul.required' => 'Judul pedoman wajib diisi.',
            'konten.required' => 'Isi pedoman wajib diisi (minimal 10 karakter).',
            'source_file.mimes' => 'Dokumen sumber harus berformat PDF, Word (.docx), atau Gambar (JPG/PNG/WEBP).',
            'source_file.max' => 'Ukuran dokumen sumber maksimal 15 MB.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->kbService->createItem($validated, $request->file('source_file'), $actor);

            return response()->json([
                'message' => 'Pedoman AI "' . trim($validated['judul']) . '" berhasil ditambahkan.',
                'payload' => $this->kbService->buildPayload(),
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'kode_butir' => ['nullable', 'string', 'max:40'],
            'id_kategori' => ['nullable', 'integer', 'exists:kategori_pengaduan,id_kategori'],
            'judul' => ['required', 'string', 'min:3', 'max:180'],
            'konten' => ['required', 'string', 'min:10', 'max:20000'],
            'sumber_pedoman' => ['nullable', 'string', 'max:180'],
            'is_active' => ['sometimes', 'boolean'],
            'is_locked' => ['sometimes', 'boolean'],
            'remove_source' => ['sometimes', 'boolean'],
            'source_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,docx', 'max:15360'],
        ], [
            'judul.required' => 'Judul pedoman wajib diisi.',
            'konten.required' => 'Isi pedoman wajib diisi (minimal 10 karakter).',
            'source_file.mimes' => 'Dokumen sumber harus berformat PDF, Word (.docx), atau Gambar (JPG/PNG/WEBP).',
            'source_file.max' => 'Ukuran dokumen sumber maksimal 15 MB.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->kbService->updateItem($id, $validated, $request->file('source_file'), $actor);

            return response()->json([
                'message' => 'Pedoman AI "' . trim($validated['judul']) . '" berhasil diperbarui.',
                'payload' => $this->kbService->buildPayload(),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function toggle(int $id): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $next = $this->kbService->toggleActive($id, $actor);

            return response()->json([
                'message' => $next
                    ? 'Pedoman AI diaktifkan kembali sebagai rujukan Asisten AI.'
                    : 'Pedoman AI dinonaktifkan sementara dari rujukan Asisten AI.',
                'payload' => $this->kbService->buildPayload(),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function toggleLock(int $id): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $locked = $this->kbService->toggleLock($id, $actor);

            return response()->json([
                'message' => $locked
                    ? 'Aturan baku dikunci. Petugas bidang tidak dapat mengubah atau menghapus pedoman ini.'
                    : 'Kunci pedoman dibuka. Petugas bidang kini dapat menyunting butir ini.',
                'payload' => $this->kbService->buildPayload(),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $title = $this->kbService->deleteItem($id, $actor);

            return response()->json([
                'message' => "Pedoman AI \"{$title}\" berhasil dihapus.",
                'payload' => $this->kbService->buildPayload(),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function previewSource(int $id): BinaryFileResponse
    {
        $meta = $this->kbService->resolveSourceFileForResponse($id);

        return response()->file($meta['absolute_path'], [
            'Content-Type' => $meta['mime'],
            'Content-Disposition' => 'inline; filename="' . addslashes($meta['filename']) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadSource(int $id): BinaryFileResponse
    {
        $meta = $this->kbService->resolveSourceFileForResponse($id);

        return response()->download($meta['absolute_path'], $meta['filename'], [
            'Content-Type' => $meta['mime'],
        ]);
    }

    public function extractImport(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['nullable', 'file', 'max:15360'],
            'pdf_text' => ['nullable', 'string'],
            'ocr_images_json' => ['nullable', 'string'],
            'default_kategori_id' => ['nullable', 'integer', 'exists:kategori_pengaduan,id_kategori'],
        ], [
            'file.max' => 'Ukuran berkas maksimal 15 MB.',
        ]);

        $ocrImages = [];
        $rawJson = (string) $request->input('ocr_images_json', '');
        if ($rawJson !== '') {
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                $ocrImages = $decoded;
            }
        }

        $defaultCat = $request->filled('default_kategori_id')
            ? (int) $request->input('default_kategori_id')
            : null;

        try {
            $result = $this->kbService->extractDocumentForPreview(
                $request->file('file'),
                $request->input('pdf_text'),
                $ocrImages,
                $defaultCat
            );

            return response()->json($result);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function commitImport(Request $request): JsonResponse
    {
        $request->validate([
            'items_json' => ['required', 'string'],
            'attach_source' => ['nullable', 'boolean'],
            'source_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,docx,txt', 'max:15360'],
        ]);

        $items = json_decode((string) $request->input('items_json'), true);
        if (!is_array($items) || $items === []) {
            return response()->json(['message' => 'Pilih minimal 1 butir pengetahuan valid untuk disimpan.'], 422);
        }

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $summary = $this->kbService->commitImportedItems(
                $items,
                $request->file('source_file'),
                $request->boolean('attach_source', true),
                $actor
            );

            $msg = "Berhasil menyimpan {$summary['inserted']} butir pedoman AI baru.";
            if ($summary['skipped'] > 0) {
                $msg .= " ({$summary['skipped']} butir dilewati karena judul/konten terlalu singkat.)";
            }

            return response()->json([
                'message' => $msg,
                'summary' => $summary,
                'payload' => $this->kbService->buildPayload(),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
