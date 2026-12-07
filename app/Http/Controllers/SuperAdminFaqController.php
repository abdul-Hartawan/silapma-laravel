<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminFaqService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class SuperAdminFaqController extends Controller
{
    public function __construct(
        private readonly SuperAdminFaqService $faqService
    ) {}

    public function index(): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();

        return view('super-admin.faq.index', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $this->faqService->buildPayload(),
        ]);
    }

    public function data(): JsonResponse
    {
        return response()->json($this->faqService->buildPayload());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_kategori' => ['nullable', 'integer', 'exists:kategori_pengaduan,id_kategori'],
            'pertanyaan' => ['required', 'string', 'min:5', 'max:255'],
            'jawaban' => ['required', 'string', 'min:10', 'max:10000'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'pertanyaan.required' => 'Pertanyaan FAQ wajib diisi.',
            'pertanyaan.min' => 'Pertanyaan minimal 5 karakter.',
            'jawaban.required' => 'Jawaban FAQ wajib diisi.',
            'jawaban.min' => 'Jawaban minimal 10 karakter agar informatif bagi mahasiswa.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->faqService->createFaq($validated, $actor);

            return response()->json([
                'message' => 'FAQ baru berhasil ditambahkan dan disinkronkan.',
                'payload' => $this->faqService->buildPayload(),
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'id_kategori' => ['nullable', 'integer', 'exists:kategori_pengaduan,id_kategori'],
            'pertanyaan' => ['required', 'string', 'min:5', 'max:255'],
            'jawaban' => ['required', 'string', 'min:10', 'max:10000'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'pertanyaan.required' => 'Pertanyaan FAQ wajib diisi.',
            'jawaban.required' => 'Jawaban FAQ wajib diisi.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->faqService->updateFaq($id, $validated, $actor);

            return response()->json([
                'message' => 'Data FAQ berhasil diperbarui.',
                'payload' => $this->faqService->buildPayload(),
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
            $next = $this->faqService->toggleActive($id, $actor);

            return response()->json([
                'message' => $next
                    ? 'FAQ diaktifkan kembali untuk halaman mahasiswa & rujukan AI.'
                    : 'FAQ dinonaktifkan sementara.',
                'payload' => $this->faqService->buildPayload(),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function reorder(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->faqService->moveOrder($id, (string) $validated['direction'], $actor);

            return response()->json([
                'message' => 'Urutan tampil FAQ berhasil diperbarui.',
                'payload' => $this->faqService->buildPayload(),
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
            $this->faqService->deleteFaq($id, $actor);

            return response()->json([
                'message' => 'Item FAQ berhasil dihapus.',
                'payload' => $this->faqService->buildPayload(),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
