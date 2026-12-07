<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminComplaintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuperAdminComplaintController extends Controller
{
    public function __construct(
        private readonly SuperAdminComplaintService $complaintService
    ) {}

    public function index(Request $request): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();

        $payload = $this->complaintService->buildMonitoringPayload([
            'preset' => $request->query('preset', 'all'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'kategori_id' => $request->query('kategori_id') ? (int) $request->query('kategori_id') : null,
            'status' => $request->query('status'),
        ]);

        return view('super-admin.complaints.index', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $payload,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $payload = $this->complaintService->buildMonitoringPayload([
            'preset' => $request->query('preset', 'all'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'kategori_id' => $request->query('kategori_id') ? (int) $request->query('kategori_id') : null,
            'status' => $request->query('status'),
        ]);

        return response()->json($payload);
    }

    public function reroute(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'id_kategori' => ['required', 'integer', 'exists:kategori_pengaduan,id_kategori'],
            'reroute_note' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'id_kategori.required' => 'Pilih bidang tujuan terlebih dahulu.',
            'id_kategori.exists' => 'Bidang tujuan tidak valid.',
            'reroute_note.required' => 'Alasan pemindahan bidang wajib diisi.',
            'reroute_note.min' => 'Alasan pemindahan minimal 5 karakter agar jelas bagi petugas bidang tujuan.',
            'reroute_note.max' => 'Alasan pemindahan maksimal 255 karakter.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $result = $this->complaintService->rerouteComplaint(
                $id,
                (int) $validated['id_kategori'],
                (string) $validated['reroute_note'],
                $actor
            );

            return response()->json([
                'message' => sprintf(
                    'Pengaduan %s berhasil dialihkan dari Bidang %s ke Bidang %s.',
                    $result['kode_pengaduan'],
                    $result['from_name'],
                    $result['to_name']
                ),
                'result' => $result,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function previewEvidence(int $id): BinaryFileResponse
    {
        $complaint = DB::table('pengaduan')
            ->where('id_pengaduan', $id)
            ->select(['file_bukti'])
            ->first();

        abort_if(!$complaint || blank($complaint->file_bukti), 404);
        abort_unless(Storage::disk('local')->exists($complaint->file_bukti), 404);

        $absolutePath = Storage::disk('local')->path($complaint->file_bukti);
        $filename = basename($complaint->file_bukti);
        $mimeType = Storage::disk('local')->mimeType($complaint->file_bukti)
            ?: 'application/octet-stream';

        return response()->file($absolutePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadEvidence(int $id): StreamedResponse
    {
        $complaint = DB::table('pengaduan')
            ->where('id_pengaduan', $id)
            ->select(['file_bukti'])
            ->first();

        abort_if(!$complaint || blank($complaint->file_bukti), 404);
        abort_unless(Storage::disk('local')->exists($complaint->file_bukti), 404);

        return Storage::disk('local')->download(
            $complaint->file_bukti,
            basename($complaint->file_bukti)
        );
    }
}
