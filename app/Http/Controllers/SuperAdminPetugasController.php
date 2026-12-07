<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminMasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class SuperAdminPetugasController extends Controller
{
    public function __construct(
        private readonly SuperAdminMasterDataService $masterData
    ) {}

    public function index(Request $request): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();
        $scope = $request->query('scope') === 'trashed' ? 'trashed' : 'active_all';

        return view('super-admin.petugas.index', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $this->masterData->buildPetugasPayload($scope),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $scope = $request->query('scope') === 'trashed' ? 'trashed' : 'active_all';

        return response()->json($this->masterData->buildPetugasPayload($scope));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'min:5', 'max:30'],
            'nama_petugas' => ['required', 'string', 'min:3', 'max:120'],
            'jabatan' => ['required', 'string', 'min:2', 'max:100'],
            'id_kategori' => ['required', 'integer', 'exists:kategori_pengaduan,id_kategori'],
            'email' => ['required', 'email', 'max:150'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nip.required' => 'NIP petugas wajib diisi.',
            'nama_petugas.required' => 'Nama lengkap petugas wajib diisi.',
            'jabatan.required' => 'Jabatan petugas wajib diisi.',
            'id_kategori.required' => 'Pilih bidang layanan untuk petugas.',
            'email.required' => 'Email petugas wajib diisi.',
            'email.email' => 'Format email petugas tidak valid.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->masterData->createPetugas($validated, $actor);

            return response()->json([
                'message' => 'Akun petugas "' . trim($validated['nama_petugas']) . '" berhasil dibuat.',
                'payload' => $this->masterData->buildPetugasPayload('active_all'),
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'min:5', 'max:30'],
            'nama_petugas' => ['required', 'string', 'min:3', 'max:120'],
            'jabatan' => ['required', 'string', 'min:2', 'max:100'],
            'id_kategori' => ['required', 'integer', 'exists:kategori_pengaduan,id_kategori'],
            'email' => ['required', 'email', 'max:150'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nip.required' => 'NIP petugas wajib diisi.',
            'nama_petugas.required' => 'Nama lengkap petugas wajib diisi.',
            'jabatan.required' => 'Jabatan petugas wajib diisi.',
            'id_kategori.required' => 'Pilih bidang layanan untuk petugas.',
            'email.required' => 'Email petugas wajib diisi.',
            'email.email' => 'Format email petugas tidak valid.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $result = $this->masterData->updatePetugas($id, $validated, $actor);
            $msg = $result['mutated']
                ? 'Profil diperbarui & petugas berhasil dimutasi dari Bidang ' . $result['old_bidang'] . ' ke Bidang ' . $result['new_bidang'] . '.'
                : 'Data akun petugas "' . trim($validated['nama_petugas']) . '" berhasil diperbarui.';

            return response()->json([
                'message' => $msg,
                'payload' => $this->masterData->buildPetugasPayload('active_all'),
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
            $nextState = $this->masterData->togglePetugasStatus($id, $actor);

            return response()->json([
                'message' => $nextState
                    ? 'Akun petugas berhasil diaktifkan kembali.'
                    : 'Akun petugas dinonaktifkan dan akses portalnya dibekukan.',
                'payload' => $this->masterData->buildPetugasPayload('active_all'),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $nama = $this->masterData->resetPetugasPassword($id, (string) $validated['password'], $actor);

            return response()->json([
                'message' => "Kata sandi untuk petugas \"{$nama}\" berhasil direset.",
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
            $nama = $this->masterData->softDeletePetugas($id, $actor);

            return response()->json([
                'message' => "Akun petugas \"{$nama}\" dipindahkan ke Arsip Terhapus.",
                'payload' => $this->masterData->buildPetugasPayload('active_all'),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function restore(int $id): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $nama = $this->masterData->restorePetugas($id, $actor);

            return response()->json([
                'message' => "Akun petugas \"{$nama}\" berhasil dipulihkan dan diaktifkan kembali.",
                'payload' => $this->masterData->buildPetugasPayload('trashed'),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
