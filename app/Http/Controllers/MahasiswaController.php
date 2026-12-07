<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\KategoriPengaduan;
use App\Models\Pengaduan;
use App\Services\EvidenceStorageService;
use App\Services\GeminiAcademicService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MahasiswaController extends Controller
{
    public function dashboard(GeminiAcademicService $gemini): View
    {
        $user = auth('mahasiswa')->user();
        $categories = KategoriPengaduan::orderBy('id_kategori')->get();

        $complaints = $user->pengaduan()
            ->with(['kategori', 'tanggapan'])
            ->latest('id_pengaduan')
            ->get();

        $faqs = Faq::with('kategori')
            ->orderBy('id_faq')
            ->get();

        $counts = $complaints->countBy('status_pengaduan');
        $stats = [
            'pending' => (int) $counts->get('pending', 0),
            'diproses' => (int) $counts->get('diproses', 0),
            'selesai' => (int) $counts->get('selesai', 0),
            'tidak_valid' => (int) $counts->get('tidak_valid', 0),
        ];

        $activeCount = $stats['pending'] + $stats['diproses'];

        $initials = collect(preg_split('/\s+/', trim($user->nama_mhs)))
            ->filter()
            ->take(2)
            ->map(fn(string $part): string => strtoupper(substr($part, 0, 1)))
            ->implode('') ?: 'M';

        $pengaduanListAlpine = $complaints->map(function (Pengaduan $item): array {
            $rawPath = trim((string) $item->file_bukti);
            $hasRecord = $rawPath !== '';
            $fileName = $hasRecord ? basename($rawPath) : '';
            $fileExists = $hasRecord && Storage::disk('local')->exists($rawPath);
            $ext = $hasRecord ? strtolower(pathinfo($rawPath, PATHINFO_EXTENSION)) : '';
            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
            $isPdf = $ext === 'pdf';
            $fileSize = $fileExists
                ? $this->formatFileSize((int) Storage::disk('local')->size($rawPath))
                : null;
            $fileLabel = $isImage
                ? 'Lampiran Foto Bukti'
                : ($isPdf ? 'Dokumen Bukti (PDF)' : 'Berkas Lampiran Bukti');
            $reply = $item->tanggapan->sortByDesc('id_tanggapan')->first();

            return [
                'id' => (int) $item->id_pengaduan,
                'title' => $item->judul_pengaduan,
                'category' => $item->kategori?->nama_kategori ?? 'Tanpa Kategori',
                'categoryId' => (int) $item->id_kategori,
                'status' => $item->status_pengaduan,
                'date' => optional($item->tanggal_pengaduan)->format('d M Y') ?? '-',
                'body' => $item->isi_pengaduan,
                'file' => $fileName,
                'fileLabel' => $fileLabel,
                'fileSize' => $fileSize,
                'fileExists' => $fileExists,
                'fileExt' => strtoupper($ext ?: 'FILE'),
                'isImage' => $isImage,
                'isPdf' => $isPdf,
                'previewUrl' => $fileExists
                    ? route('mahasiswa.pengaduan.evidence.preview', $item->id_pengaduan)
                    : null,
                'downloadUrl' => $fileExists
                    ? route('mahasiswa.pengaduan.evidence', $item->id_pengaduan)
                    : null,
                'reply' => $reply?->tanggapan ?? '',
                'replyDate' => optional($reply?->tanggal_tanggapan)->format('d M Y'),
            ];
        })->values();

        $faqListAlpine = $faqs->map(fn(Faq $item): array => [
            'id' => (int) $item->id_faq,
            'category' => $item->kategori?->nama_kategori ?? 'Umum',
            'question' => $item->pertanyaan,
            'answer' => $item->jawaban,
            'open' => false,
        ])->values();

        $faqCategories = collect(['Semua'])
            ->merge($categories->pluck('nama_kategori'))
            ->merge($faqListAlpine->pluck('category'))
            ->filter()
            ->unique()
            ->values();

        $aiSessions = MahasiswaAiController::buildSessionList((int) $user->id_mhs);

        return view('mahasiswa.dashboard', [
            'user' => $user,
            'categories' => $categories,
            'complaints' => $complaints,
            'faqs' => $faqs,
            'pengaduanListAlpine' => $pengaduanListAlpine,
            'faqListAlpine' => $faqListAlpine,
            'faqCategories' => $faqCategories,
            'aiSessions' => $aiSessions,
            'aiEnabled' => $gemini->isConfigured(),
            'activeCount' => $activeCount,
            'initials' => $initials,
            'stats' => $stats,
        ]);
    }

    public function store(Request $request, EvidenceStorageService $files): RedirectResponse
    {
        $user = auth('mahasiswa')->user();

        abort_if(
            $user->pengaduan()->active()->count() >= 3,
            422,
            'Maksimal 3 pengaduan aktif dapat dimiliki sekaligus.'
        );

        $data = $request->validate($this->rules(), $this->messages());
        $data['id_mhs'] = $user->id_mhs;
        $data['status_pengaduan'] = 'pending';
        $data['tanggal_pengaduan'] = now()->toDateString();
        $data['file_bukti'] = '';

        $uploadedFile = $request->file('file_bukti');

        if (
            $uploadedFile instanceof UploadedFile
            && $uploadedFile->getError() !== UPLOAD_ERR_NO_FILE
        ) {
            if (!$uploadedFile->isValid()) {
                return back()
                    ->withErrors([
                        'file_bukti' => 'Berkas bukti gagal diunggah. Kode PHP: ' . $uploadedFile->getError(),
                    ])
                    ->withInput();
            }

            $data['file_bukti'] = $files->store($uploadedFile);
        }

        Pengaduan::create($data);

        return redirect()
            ->route('mahasiswa.dashboard', ['page' => 'riwayat'])
            ->with('success_message', 'Pengaduan baru berhasil dikirimkan.');
    }

    public function show(Pengaduan $pengaduan): View
    {
        $this->ensureOwner($pengaduan);
        return view('mahasiswa.pengaduan-show', [
            'complaint' => $pengaduan->load(['kategori', 'tanggapan.petugas']),
        ]);
    }

    public function edit(Pengaduan $pengaduan): View
    {
        $this->ensureOwner($pengaduan);
        abort_unless($pengaduan->status_pengaduan === 'pending', 422, 'Pengaduan yang sedang diproses atau selesai tidak dapat diubah.');
        return view('mahasiswa.pengaduan-edit', [
            'complaint' => $pengaduan,
            'categories' => KategoriPengaduan::orderBy('id_kategori')->get(),
        ]);
    }

    public function update(
        Request $request,
        Pengaduan $pengaduan,
        EvidenceStorageService $files
    ): RedirectResponse {
        $this->ensureOwner($pengaduan);

        abort_unless(
            $pengaduan->status_pengaduan === 'pending',
            422,
            'Pengaduan yang sedang diproses atau selesai tidak dapat diubah.'
        );

        $data = $request->validate($this->rules(), $this->messages());
        $uploadedFile = $request->file('file_bukti');

        if (
            $uploadedFile instanceof UploadedFile
            && $uploadedFile->getError() !== UPLOAD_ERR_NO_FILE
        ) {
            if (!$uploadedFile->isValid()) {
                return back()
                    ->withErrors([
                        'file_bukti' => 'Berkas bukti gagal diunggah. Kode PHP: ' . $uploadedFile->getError(),
                    ])
                    ->withInput();
            }

            $oldPath = $pengaduan->file_bukti;
            $data['file_bukti'] = $files->store($uploadedFile);
            $files->delete($oldPath);
        } else {
            unset($data['file_bukti']);
        }

        $pengaduan->update($data);

        return redirect()
            ->route('mahasiswa.dashboard', ['page' => 'riwayat'])
            ->with('success_message', 'Perubahan pengaduan berhasil disimpan.');
    }

    public function destroy(
        Pengaduan $pengaduan,
        EvidenceStorageService $files
    ): RedirectResponse {
        $this->ensureOwner($pengaduan);

        abort_unless(
            $pengaduan->status_pengaduan === 'pending',
            422,
            'Pengaduan tidak dapat dihapus karena status sudah berubah.'
        );

        $files->delete($pengaduan->file_bukti);
        $pengaduan->delete();

        return redirect()
            ->route('mahasiswa.dashboard', ['page' => 'riwayat'])
            ->with('success_message', 'Pengaduan berhasil dihapus.');
    }

    public function downloadEvidence(Pengaduan $pengaduan): StreamedResponse
    {
        $this->ensureOwner($pengaduan);

        $missing = blank($pengaduan->file_bukti)
            || !Storage::disk('local')->exists($pengaduan->file_bukti);
        abort_if($missing, 404);

        return Storage::disk('local')->download($pengaduan->file_bukti, basename($pengaduan->file_bukti));
    }

    public function previewEvidence(Pengaduan $pengaduan): BinaryFileResponse
    {
        $this->ensureOwner($pengaduan);

        $missing = blank($pengaduan->file_bukti)
            || !Storage::disk('local')->exists($pengaduan->file_bukti);
        abort_if($missing, 404);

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

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth('mahasiswa')->user();
        $data = $request->validate(
            [
                'no_hp' => ['required', 'string', 'max:15'],
                'kelas' => ['required', 'string', 'max:10'],
                'alamat' => ['required', 'string', 'max:100'],
            ],
            [
                'no_hp.required' => 'Nomor HP wajib diisi.',
                'no_hp.max' => 'Nomor HP maksimal :max karakter.',
                'kelas.required' => 'Kelas wajib diisi.',
                'kelas.max' => 'Kelas maksimal :max karakter.',
                'alamat.required' => 'Alamat domisili wajib diisi.',
                'alamat.max' => 'Alamat domisili maksimal :max karakter.',
            ]
        );

        $user->update($data);

        return redirect()
            ->route('mahasiswa.dashboard', ['page' => 'profil'])
            ->with('profil_success', 'Data profil mahasiswa berhasil diperbarui.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $user = auth('mahasiswa')->user();
        $data = $request->validate(
            [
                'old_password' => ['required', 'string'],
                'new_password' => ['required', 'string', 'min:6', 'confirmed'],
            ],
            [
                'old_password.required' => 'Kata sandi lama wajib diisi.',
                'new_password.required' => 'Kata sandi baru wajib diisi.',
                'new_password.min' => 'Kata sandi baru minimal terdiri dari :min karakter.',
                'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]
        );

        if (!Hash::check($data['old_password'], $user->password)) {
            return redirect()
                ->route('mahasiswa.dashboard', ['page' => 'profil'])
                ->withErrors(['old_password' => 'Kata sandi lama tidak sesuai.']);
        }

        $user->update(['password' => Hash::make($data['new_password'])]);

        return redirect()
            ->route('mahasiswa.dashboard', ['page' => 'profil'])
            ->with('profil_success', 'Kata sandi akun berhasil diperbarui.');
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

    private function ensureOwner(Pengaduan $pengaduan): void
    {
        abort_unless((int) $pengaduan->id_mhs === (int) auth('mahasiswa')->id(), 403);
    }

    private function rules(): array
    {
        return [
            'judul_pengaduan' => ['required', 'string', 'max:150'],
            'id_kategori' => ['required', 'integer', Rule::exists('kategori_pengaduan', 'id_kategori')],
            'isi_pengaduan' => ['required', 'string', 'min:10'],
            'file_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    private function messages(): array
    {
        return [
            'judul_pengaduan.required' => 'Judul pengaduan wajib diisi.',
            'judul_pengaduan.max' => 'Judul pengaduan maksimal :max karakter.',
            'id_kategori.required' => 'Kategori pengaduan wajib dipilih.',
            'id_kategori.exists' => 'Kategori pengaduan yang dipilih tidak valid.',
            'isi_pengaduan.required' => 'Isi pengaduan wajib diisi.',
            'isi_pengaduan.min' => 'Isi pengaduan minimal terdiri dari :min karakter.',
            'file_bukti.file' => 'Lampiran bukti harus berupa berkas yang valid.',
            'file_bukti.mimes' => 'Format berkas bukti harus JPG, JPEG, PNG, atau PDF.',
            'file_bukti.max' => 'Ukuran berkas bukti maksimal 5 MB.',
        ];
    }
}
