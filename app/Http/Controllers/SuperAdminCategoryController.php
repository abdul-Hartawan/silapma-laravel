<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminMasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class SuperAdminCategoryController extends Controller
{
    public function __construct(
        private readonly SuperAdminMasterDataService $masterData
    ) {}

    public function index(Request $request): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();
        $scope = $request->query('scope') === 'trashed' ? 'trashed' : 'active_all';

        return view('super-admin.categories.index', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $this->masterData->buildCategoriesPayload($scope),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $scope = $request->query('scope') === 'trashed' ? 'trashed' : 'active_all';

        return response()->json($this->masterData->buildCategoriesPayload($scope));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'min:3', 'max:100'],
            'deskripsi_kategori' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nama_kategori.required' => 'Nama bidang pengaduan wajib diisi.',
            'nama_kategori.min' => 'Nama bidang minimal 3 karakter.',
            'nama_kategori.max' => 'Nama bidang maksimal 100 karakter.',
            'deskripsi_kategori.max' => 'Deskripsi bidang maksimal 500 karakter.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->masterData->createCategory($validated, $actor);

            return response()->json([
                'message' => 'Bidang pengaduan "' . trim($validated['nama_kategori']) . '" berhasil ditambahkan.',
                'payload' => $this->masterData->buildCategoriesPayload('active_all'),
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'min:3', 'max:100'],
            'deskripsi_kategori' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nama_kategori.required' => 'Nama bidang pengaduan wajib diisi.',
            'nama_kategori.min' => 'Nama bidang minimal 3 karakter.',
            'nama_kategori.max' => 'Nama bidang maksimal 100 karakter.',
            'deskripsi_kategori.max' => 'Deskripsi bidang maksimal 500 karakter.',
        ]);

        /** @var SuperAdmin $actor */
        $actor = Auth::guard('super_admin')->user();

        try {
            $this->masterData->updateCategory($id, $validated, $actor);

            return response()->json([
                'message' => 'Data bidang "' . trim($validated['nama_kategori']) . '" berhasil diperbarui.',
                'payload' => $this->masterData->buildCategoriesPayload('active_all'),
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
            $nextState = $this->masterData->toggleCategoryStatus($id, $actor);

            return response()->json([
                'message' => $nextState
                    ? 'Bidang pengaduan berhasil diaktifkan kembali.'
                    : 'Bidang pengaduan berhasil dinonaktifkan.',
                'payload' => $this->masterData->buildCategoriesPayload('active_all'),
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
            $nama = $this->masterData->softDeleteCategory($id, $actor);

            return response()->json([
                'message' => "Bidang \"{$nama}\" dipindahkan ke Arsip Terhapus.",
                'payload' => $this->masterData->buildCategoriesPayload('active_all'),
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
            $nama = $this->masterData->restoreCategory($id, $actor);

            return response()->json([
                'message' => "Bidang \"{$nama}\" berhasil dipulihkan dan diaktifkan kembali.",
                'payload' => $this->masterData->buildCategoriesPayload('trashed'),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
