<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminMahasiswaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class SuperAdminMahasiswaController extends Controller
{
    public function __construct(
        private readonly SuperAdminMahasiswaService $mahasiswaService
    ) {}

    public function index(Request $request): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();
        $scope = $request->query('scope') === 'trashed' ? 'trashed' : 'active_all';

        return view('super-admin.mahasiswa.index', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $this->mahasiswaService->buildPayload($scope),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $scope = $request->query('scope') === 'trashed' ? 'trashed' : 'active_all';

        return response()->json($this->mahasiswaService->buildPayload($scope));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'min:5', 'max:25'],
            'nama_mhs' => ['required', 'string', 'min:3', 'max:120'],
            'jenis_kelamin' => ['required', 'string', 'max:20'],
            'angkatan' => ['required', 'digits:4'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'kelas' => ['nullable', 'string', 'max:30'],
            'status_mhs' => ['required', 'in:aktif,cuti,lulus,do'],
            'email' => ['required', 'email', 'max:150'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string', 'max:300'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nim.required' => 'NIM mahasiswa wajib diisi.',
            'nama_mhs.required' => 'Nama lengkap mahasiswa wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin mahasiswa.',
            'angkatan.required' => 'Tahun angkatan wajib diisi.',
            'angkatan.digits' => 'Tahun angkatan harus berupa 4 digit tahun (misal 2024).',
            'semester.required' => 'Semester wajib diisi.',
            'status_mhs.required' => 'Status akademik wajib dipilih.',
            'email.required' => 'Email mahasiswa wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->mahasiswaService->createMahasiswa($validated, $actor);

            return response()->json([
                'message' => 'Akun mahasiswa "' . trim($validated['nama_mhs']) . '" berhasil ditambahkan.',
                'payload' => $this->mahasiswaService->buildPayload('active_all'),
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'min:5', 'max:25'],
            'nama_mhs' => ['required', 'string', 'min:3', 'max:120'],
            'jenis_kelamin' => ['required', 'string', 'max:20'],
            'angkatan' => ['required', 'digits:4'],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
            'kelas' => ['nullable', 'string', 'max:30'],
            'status_mhs' => ['required', 'in:aktif,cuti,lulus,do'],
            'email' => ['required', 'email', 'max:150'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string', 'max:300'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nim.required' => 'NIM mahasiswa wajib diisi.',
            'nama_mhs.required' => 'Nama lengkap mahasiswa wajib diisi.',
            'angkatan.digits' => 'Tahun angkatan harus 4 digit tahun.',
            'email.required' => 'Email mahasiswa wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->mahasiswaService->updateMahasiswa($id, $validated, $actor);

            return response()->json([
                'message' => 'Data mahasiswa "' . trim($validated['nama_mhs']) . '" berhasil diperbarui.',
                'payload' => $this->mahasiswaService->buildPayload('active_all'),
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
            $nextState = $this->mahasiswaService->toggleAccess($id, $actor);

            return response()->json([
                'message' => $nextState
                    ? 'Akses portal mahasiswa berhasil diaktifkan kembali.'
                    : 'Akses portal mahasiswa dibekukan (akun tidak dapat masuk atau mengirim pengaduan).',
                'payload' => $this->mahasiswaService->buildPayload('active_all'),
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
            $nama = $this->mahasiswaService->resetPassword($id, (string) $validated['password'], $actor);

            return response()->json([
                'message' => "Kata sandi mahasiswa \"{$nama}\" berhasil direset.",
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
            $nama = $this->mahasiswaService->softDelete($id, $actor);

            return response()->json([
                'message' => "Akun mahasiswa \"{$nama}\" dipindahkan ke Arsip Terhapus.",
                'payload' => $this->mahasiswaService->buildPayload('active_all'),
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
            $nama = $this->mahasiswaService->restore($id, $actor);

            return response()->json([
                'message' => "Akun mahasiswa \"{$nama}\" berhasil dipulihkan dan diaktifkan kembali.",
                'payload' => $this->mahasiswaService->buildPayload('trashed'),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
