<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminSystemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SuperAdminSettingController extends Controller
{
    public function __construct(
        private readonly SuperAdminSystemService $systemService
    ) {}

    public function index(): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();

        return view('super-admin.settings.index', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $this->systemService->getSettingsPayload(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'institution_university' => ['required', 'string', 'min:3', 'max:180'],
            'institution_faculty' => ['required', 'string', 'min:3', 'max:180'],
            'institution_department' => ['required', 'string', 'min:3', 'max:180'],
            'institution_address' => ['required', 'string', 'min:5', 'max:350'],
            'report_signer_title' => ['required', 'string', 'min:3', 'max:160'],
            'report_signer_name' => ['required', 'string', 'min:3', 'max:160'],
            'report_signer_nip' => ['required', 'string', 'min:5', 'max:40'],
            'ai_assistant_enabled' => ['required', 'boolean'],
            'institution_contact' => ['nullable', 'string', 'max:180'],
            'institution_web_email' => ['nullable', 'string', 'max:180'],
        ], [
            'institution_university.required' => 'Nama universitas pada kop laporan wajib diisi.',
            'institution_faculty.required' => 'Nama fakultas pada kop laporan wajib diisi.',
            'institution_department.required' => 'Nama program studi pada kop laporan wajib diisi.',
            'institution_address.required' => 'Alamat kop laporan wajib diisi.',
            'report_signer_title.required' => 'Jabatan pejabat penandatangan wajib diisi.',
            'report_signer_name.required' => 'Nama pejabat penandatangan wajib diisi.',
            'report_signer_nip.required' => 'NIP pejabat penandatangan wajib diisi.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();
        $changed = $this->systemService->updateSettings($validated, $actor);

        $message = $changed !== []
            ? 'Pengaturan sistem berhasil disimpan (' . count($changed) . ' perubahan tercatat pada Log Aktivitas).'
            : 'Tidak ada perubahan nilai, seluruh pengaturan tetap tersimpan.';

        return response()->json([
            'message' => $message,
            'payload' => $this->systemService->getSettingsPayload(),
        ]);
    }

    public function reset(): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();
        $this->systemService->resetDefaultSettings($actor);

        return response()->json([
            'message' => 'Pengaturan sistem berhasil dikembalikan ke standar bawaan UINSU.',
            'payload' => $this->systemService->getSettingsPayload(),
        ]);
    }
}
