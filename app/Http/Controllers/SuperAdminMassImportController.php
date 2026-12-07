<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminMassImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class SuperAdminMassImportController extends Controller
{
    public function __construct(
        private readonly SuperAdminMassImportService $importService
    ) {}

    public function extract(Request $request, string $target): JsonResponse
    {
        abort_unless(in_array($target, ['petugas', 'mahasiswa'], true), 404);

        $request->validate([
            'file' => ['nullable', 'file', 'max:15360'],
            'pdf_text' => ['nullable', 'string'],
            'ocr_images_json' => ['nullable', 'string'],
        ], [
            'file.max' => 'Ukuran berkas maksimal 15 MB.',
        ]);

        $ocrImages = [];
        $rawImagesJson = (string) $request->input('ocr_images_json', '');
        if ($rawImagesJson !== '') {
            $decoded = json_decode($rawImagesJson, true);
            if (is_array($decoded)) {
                $ocrImages = $decoded;
            }
        }

        try {
            $result = $this->importService->extractForPreview(
                $target,
                $request->file('file'),
                $request->input('pdf_text'),
                $ocrImages
            );

            return response()->json($result);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function commit(Request $request, string $target): JsonResponse
    {
        abort_unless(in_array($target, ['petugas', 'mahasiswa'], true), 404);

        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:300'],
            'password_mode' => ['required', 'in:identifier,custom'],
            'custom_password' => ['nullable', 'string', 'min:6', 'max:100'],
        ], [
            'rows.required' => 'Pilih minimal 1 baris valid untuk diimpor.',
            'rows.min' => 'Pilih minimal 1 baris valid untuk diimpor.',
            'custom_password.min' => 'Kata sandi seragam minimal 6 karakter.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $summary = $this->importService->commitImport(
                $target,
                $validated['rows'],
                (string) $validated['password_mode'],
                $validated['custom_password'] ?? null,
                $actor
            );

            $label = $target === 'petugas' ? 'petugas' : 'mahasiswa';
            $message = "Berhasil mengimpor {$summary['inserted']} akun {$label}.";
            if ($summary['skipped'] > 0) {
                $message .= " ({$summary['skipped']} baris dilewati karena duplikat/tidak valid.)";
            }

            return response()->json([
                'message' => $message,
                'summary' => $summary,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function downloadTemplate(string $target): Response
    {
        abort_unless(in_array($target, ['petugas', 'mahasiswa'], true), 404);

        $template = $this->importService->generateExcelTemplate($target);

        return response($template['content'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $template['filename'] . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }
}
