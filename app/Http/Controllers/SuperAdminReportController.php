<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminReportExportService;
use App\Services\SuperAdminReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SuperAdminReportController extends Controller
{
    public function __construct(
        private readonly SuperAdminReportService $reportService,
        private readonly SuperAdminReportExportService $exportService
    ) {}

    public function complaints(Request $request): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();

        $payload = $this->reportService->buildComplaintsReportPayload([
            'preset' => $request->query('preset', 'all'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'kategori_id' => $request->query('kategori_id') ? (int) $request->query('kategori_id') : null,
            'status' => $request->query('status'),
        ]);

        return view('super-admin.reports.complaints', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $payload,
        ]);
    }

    public function complaintsData(Request $request): JsonResponse
    {
        return response()->json(
            $this->reportService->buildComplaintsReportPayload([
                'preset' => $request->query('preset', 'all'),
                'start_date' => $request->query('start_date'),
                'end_date' => $request->query('end_date'),
                'kategori_id' => $request->query('kategori_id') ? (int) $request->query('kategori_id') : null,
                'status' => $request->query('status'),
            ])
        );
    }

    public function petugas(Request $request): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();

        $payload = $this->reportService->buildPetugasReportPayload([
            'preset' => $request->query('preset', 'all'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'kategori_id' => $request->query('kategori_id') ? (int) $request->query('kategori_id') : null,
        ]);

        return view('super-admin.reports.petugas', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $payload,
        ]);
    }

    public function petugasData(Request $request): JsonResponse
    {
        return response()->json(
            $this->reportService->buildPetugasReportPayload([
                'preset' => $request->query('preset', 'all'),
                'start_date' => $request->query('start_date'),
                'end_date' => $request->query('end_date'),
                'kategori_id' => $request->query('kategori_id') ? (int) $request->query('kategori_id') : null,
            ])
        );
    }

    public function aiAudit(Request $request): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();

        $payload = $this->reportService->buildAiAuditReportPayload([
            'preset' => $request->query('preset', 'all'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
        ]);

        return view('super-admin.reports.ai', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $payload,
        ]);
    }

    public function aiAuditData(Request $request): JsonResponse
    {
        return response()->json(
            $this->reportService->buildAiAuditReportPayload([
                'preset' => $request->query('preset', 'all'),
                'start_date' => $request->query('start_date'),
                'end_date' => $request->query('end_date'),
            ])
        );
    }

    public function generateSummary(Request $request, string $type): JsonResponse
    {
        abort_unless(in_array($type, ['complaints', 'petugas', 'ai'], true), 404);

        $filters = [
            'preset' => $request->input('preset', 'all'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'kategori_id' => $request->filled('kategori_id') ? (int) $request->input('kategori_id') : null,
            'status' => $request->input('status'),
        ];

        $payload = match ($type) {
            'complaints' => $this->reportService->buildComplaintsReportPayload($filters),
            'petugas' => $this->reportService->buildPetugasReportPayload($filters),
            default => $this->reportService->buildAiAuditReportPayload($filters),
        };

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        $summary = $this->reportService->generateExecutiveSummary(
            $type,
            $payload,
            $actor,
            $request->boolean('force_refresh')
        );

        return response()->json($summary);
    }

    public function export(Request $request, string $type, string $format): Response|BinaryFileResponse|JsonResponse
    {
        abort_unless(in_array($type, ['complaints', 'petugas', 'ai'], true), 404);
        abort_unless(in_array($format, ['pdf', 'docx', 'xlsx'], true), 404);

        $filters = [
            'preset' => $request->query('preset', 'all'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'kategori_id' => $request->filled('kategori_id') ? (int) $request->query('kategori_id') : null,
            'status' => $request->query('status'),
        ];

        $includeAi = $request->boolean('include_ai', true);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            return $this->exportService->export($type, $format, $filters, $includeAi, $actor);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
