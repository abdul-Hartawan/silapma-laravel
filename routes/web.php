<?php

use App\Http\Controllers\MahasiswaAiController;
use App\Http\Controllers\MahasiswaAuthController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PetugasAuthController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PetugasReportController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SuperAdminAuthController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\SuperAdminComplaintController;
use App\Http\Controllers\SuperAdminCategoryController;
use App\Http\Controllers\SuperAdminPetugasController;
use App\Http\Controllers\SuperAdminMahasiswaController;
use App\Http\Controllers\SuperAdminMassImportController;
use App\Http\Controllers\SuperAdminKnowledgeBaseController;
use App\Http\Controllers\SuperAdminFaqController;
use App\Http\Controllers\SuperAdminAuditLogController;
use App\Http\Controllers\SuperAdminSettingController;
use App\Http\Controllers\SuperAdminReportController;

Route::get('/', function () {
    if (auth('mahasiswa')->check()) {
        return redirect()->route('mahasiswa.dashboard');
    }
    if (auth('petugas')->check()) {
        return redirect()->route('petugas.dashboard');
    }
    return redirect()->route('mahasiswa.login');
})->name('home');

Route::prefix('mahasiswa')->name('mahasiswa.')->group(function (): void {
    Route::middleware('guest:mahasiswa')->group(function (): void {
        Route::get('/login', [MahasiswaAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [MahasiswaAuthController::class, 'login'])->name('login.store');
        Route::get('/register', [MahasiswaAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [MahasiswaAuthController::class, 'register'])->name('register.store');
        Route::get('/verify', [MahasiswaAuthController::class, 'showVerify'])->name('verify.show');
        Route::post('/verify', [MahasiswaAuthController::class, 'verify'])->name('verify');
        Route::post('/verifikasi-otp/kirim-ulang', [MahasiswaAuthController::class, 'resendOtp'])
            ->middleware('throttle:3,5')
            ->name('verify.resend');
        Route::get('/forgot-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
        Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp'])->name('password.email');

        Route::get('/reset-password', [PasswordResetController::class, 'showVerify'])
            ->name('password.reset.verify.show');

        Route::post('/reset-password/verify-otp', [PasswordResetController::class, 'verifyOtp'])
            ->name('password.otp.verify');

        Route::get('/reset-password/new', [PasswordResetController::class, 'showNewPassword'])
            ->name('password.reset.new.show');

        Route::post('/reset-password/new', [PasswordResetController::class, 'resetPassword'])
            ->name('password.update');
    });

    Route::post('/logout', [MahasiswaAuthController::class, 'logout'])
        ->middleware('guard:mahasiswa')
        ->name('logout');

    Route::middleware('guard:mahasiswa')->group(function (): void {
        Route::get('/dashboard', [MahasiswaController::class, 'dashboard'])->name('dashboard');
        Route::post('/pengaduan', [MahasiswaController::class, 'store'])->name('pengaduan.store');
        Route::get('/pengaduan/{pengaduan}', [MahasiswaController::class, 'show'])->name('pengaduan.show');
        Route::get('/pengaduan/{pengaduan}/edit', [MahasiswaController::class, 'edit'])->name('pengaduan.edit');
        Route::put('/pengaduan/{pengaduan}', [MahasiswaController::class, 'update'])->name('pengaduan.update');
        Route::delete('/pengaduan/{pengaduan}', [MahasiswaController::class, 'destroy'])->name('pengaduan.destroy');
        Route::get('/pengaduan/{pengaduan}/evidence', [MahasiswaController::class, 'downloadEvidence'])->name('pengaduan.evidence');
        Route::get('/pengaduan/{pengaduan}/evidence/preview', [MahasiswaController::class, 'previewEvidence'])
            ->name('pengaduan.evidence.preview');

        // Rute Asisten AI Layanan Akademik Mahasiswa
        Route::get('/asisten-ai/sessions', [MahasiswaAiController::class, 'sessions'])
            ->name('ai.sessions');
        Route::get('/asisten-ai/sessions/{sessionKey}', [MahasiswaAiController::class, 'showSession'])
            ->name('ai.session.show');
        Route::post('/asisten-ai/chat', [MahasiswaAiController::class, 'chat'])
            ->middleware('throttle:20,1')
            ->name('ai.chat');
        Route::delete('/asisten-ai/sessions/{sessionKey}', [MahasiswaAiController::class, 'destroySession'])
            ->name('ai.session.destroy');

        Route::patch('/profil', [MahasiswaController::class, 'updateProfile'])->name('profile.update');
        Route::patch('/password', [MahasiswaController::class, 'changePassword'])->name('password.change');
    });
});

Route::prefix('petugas')->name('petugas.')->group(function (): void {
    Route::middleware('guest:petugas')->group(function (): void {
        Route::get('/login', [PetugasAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [PetugasAuthController::class, 'login'])->name('login.store');
        Route::get('/register', [PetugasAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [PetugasAuthController::class, 'register'])->name('register.store');
    });

    Route::post('/logout', [PetugasAuthController::class, 'logout'])
        ->middleware('guard:petugas')
        ->name('logout');

    Route::middleware('guard:petugas')->group(function (): void {
        Route::get('/dashboard', [PetugasController::class, 'dashboard'])->name('dashboard');
        Route::get('/dashboard/analytics', [PetugasController::class, 'analytics'])->name('dashboard.analytics');
        Route::get('/pengaduan/{pengaduan}', [PetugasController::class, 'show'])->name('pengaduan.show');
        Route::get('/pengaduan/{pengaduan}/evidence', [PetugasController::class, 'downloadEvidence'])->name('pengaduan.evidence');
        Route::get('/pengaduan/{pengaduan}/evidence/preview', [PetugasController::class, 'previewEvidence'])->name('pengaduan.evidence.preview');
        Route::patch('/pengaduan/{pengaduan}/process', [PetugasController::class, 'markProcessed'])->name('pengaduan.process');
        Route::post('/pengaduan/{pengaduan}/resolve', [PetugasController::class, 'resolve'])->name('pengaduan.resolve');
        Route::post('/pengaduan/{pengaduan}/invalidate', [PetugasController::class, 'invalidate'])->name('pengaduan.invalidate');
        Route::post('/faq', [PetugasController::class, 'storeFaq'])->name('faq.store');
        Route::put('/faq/{faq}', [PetugasController::class, 'updateFaq'])->name('faq.update');
        Route::delete('/faq/{faq}', [PetugasController::class, 'destroyFaq'])->name('faq.destroy');

        // Rute Basis Pengetahuan AI Petugas (CRUD + Import Dokumen PDF/Gambar)
        Route::post('/knowledge/extract', [PetugasController::class, 'extractKnowledge'])
            ->middleware('throttle:10,1')
            ->name('knowledge.extract');
        Route::post('/knowledge/bulk', [PetugasController::class, 'storeBulkKnowledge'])
            ->name('knowledge.bulk.store');
        Route::post('/knowledge', [PetugasController::class, 'storeKnowledge'])
            ->name('knowledge.store');
        Route::put('/knowledge/{knowledge}', [PetugasController::class, 'updateKnowledge'])
            ->name('knowledge.update');
        Route::patch('/knowledge/{knowledge}/toggle', [PetugasController::class, 'toggleKnowledge'])
            ->name('knowledge.toggle');
        Route::delete('/knowledge/{knowledge}', [PetugasController::class, 'destroyKnowledge'])
            ->name('knowledge.destroy');
        Route::get('/knowledge/{knowledge}/document/preview', [PetugasController::class, 'previewKnowledgeDocument'])
            ->name('knowledge.document.preview');
        Route::get('/knowledge/{knowledge}/document', [PetugasController::class, 'downloadKnowledgeDocument'])
            ->name('knowledge.document.download');

        // Rute Laporan, Ringkasan Eksekutif AI, & Ekspor (PDF, Excel, Word)
        Route::get('/reports/data', [PetugasReportController::class, 'data'])
            ->name('reports.data');
        Route::post('/reports/ai-summary', [PetugasReportController::class, 'generateAiSummary'])
            ->middleware('throttle:15,1')
            ->name('reports.ai.generate');
        Route::put('/reports/ai-summary', [PetugasReportController::class, 'updateAiSummary'])
            ->name('reports.ai.update');
        Route::get('/reports/export/pdf', [PetugasReportController::class, 'exportPdf'])
            ->name('reports.export.pdf');
        Route::get('/reports/export/excel', [PetugasReportController::class, 'exportExcel'])
            ->name('reports.export.excel');
        Route::get('/reports/export/word', [PetugasReportController::class, 'exportWord'])
            ->name('reports.export.word');

        Route::post('/staff', [PetugasController::class, 'storeStaff'])->name('staff.store');
        Route::put('/staff/{petugas}', [PetugasController::class, 'updateStaff'])->name('staff.update');
        Route::delete('/staff/{petugas}', [PetugasController::class, 'destroyStaff'])->name('staff.destroy');
        Route::patch('/profil', [PetugasController::class, 'updateProfile'])->name('profile.update');
        Route::patch('/password', [PetugasController::class, 'changePassword'])->name('password.change');
    });
});

/*
|--------------------------------------------------------------------------
| Portal Super Admin (Pihak Prodi & Pihak Rektorat)
|--------------------------------------------------------------------------
*/
Route::prefix('super-admin')->name('super_admin.')->group(function () {
    Route::get('/login', [SuperAdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [SuperAdminAuthController::class, 'login'])->name('login.store');

    Route::middleware('guard:super_admin')->group(function () {
        Route::post('/logout', [SuperAdminAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/data', [SuperAdminDashboardController::class, 'data'])->name('dashboard.data');

        // Tahap 3: Pantauan Pengaduan Lintas Bidang (Anonim, Read-Only, & Alih Bidang)
        Route::get('/pengaduan', [SuperAdminComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/pengaduan/data', [SuperAdminComplaintController::class, 'data'])->name('complaints.data');
        Route::patch('/pengaduan/{id}/reroute', [SuperAdminComplaintController::class, 'reroute'])
            ->whereNumber('id')
            ->name('complaints.reroute');
        Route::get('/pengaduan/{id}/evidence/preview', [SuperAdminComplaintController::class, 'previewEvidence'])
            ->whereNumber('id')
            ->name('complaints.evidence.preview');
        Route::get('/pengaduan/{id}/evidence/download', [SuperAdminComplaintController::class, 'downloadEvidence'])
            ->whereNumber('id')
            ->name('complaints.evidence.download');

        // Tahap 4: Master Data 1 — Kelola Bidang Pengaduan & Akun Petugas
        Route::get('/bidang', [SuperAdminCategoryController::class, 'index'])->name('categories.index');
        Route::get('/bidang/data', [SuperAdminCategoryController::class, 'data'])->name('categories.data');
        Route::post('/bidang', [SuperAdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/bidang/{id}', [SuperAdminCategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
        Route::patch('/bidang/{id}/toggle', [SuperAdminCategoryController::class, 'toggle'])->whereNumber('id')->name('categories.toggle');
        Route::delete('/bidang/{id}', [SuperAdminCategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');
        Route::patch('/bidang/{id}/restore', [SuperAdminCategoryController::class, 'restore'])->whereNumber('id')->name('categories.restore');

        Route::get('/petugas', [SuperAdminPetugasController::class, 'index'])->name('petugas.index');
        Route::get('/petugas/data', [SuperAdminPetugasController::class, 'data'])->name('petugas.data');
        Route::post('/petugas', [SuperAdminPetugasController::class, 'store'])->name('petugas.store');
        Route::put('/petugas/{id}', [SuperAdminPetugasController::class, 'update'])->whereNumber('id')->name('petugas.update');
        Route::patch('/petugas/{id}/toggle', [SuperAdminPetugasController::class, 'toggle'])->whereNumber('id')->name('petugas.toggle');
        Route::patch('/petugas/{id}/reset-password', [SuperAdminPetugasController::class, 'resetPassword'])->whereNumber('id')->name('petugas.reset_password');
        Route::delete('/petugas/{id}', [SuperAdminPetugasController::class, 'destroy'])->whereNumber('id')->name('petugas.destroy');
        Route::patch('/petugas/{id}/restore', [SuperAdminPetugasController::class, 'restore'])->whereNumber('id')->name('petugas.restore');

        // Tahap 5: Master Data 2 — Kelola Akun Mahasiswa
        Route::get('/mahasiswa', [SuperAdminMahasiswaController::class, 'index'])->name('mahasiswa.index');
        Route::get('/mahasiswa/data', [SuperAdminMahasiswaController::class, 'data'])->name('mahasiswa.data');
        Route::post('/mahasiswa', [SuperAdminMahasiswaController::class, 'store'])->name('mahasiswa.store');
        Route::put('/mahasiswa/{id}', [SuperAdminMahasiswaController::class, 'update'])->whereNumber('id')->name('mahasiswa.update');
        Route::patch('/mahasiswa/{id}/toggle', [SuperAdminMahasiswaController::class, 'toggle'])->whereNumber('id')->name('mahasiswa.toggle');
        Route::patch('/mahasiswa/{id}/reset-password', [SuperAdminMahasiswaController::class, 'resetPassword'])->whereNumber('id')->name('mahasiswa.reset_password');
        Route::delete('/mahasiswa/{id}', [SuperAdminMahasiswaController::class, 'destroy'])->whereNumber('id')->name('mahasiswa.destroy');
        Route::patch('/mahasiswa/{id}/restore', [SuperAdminMahasiswaController::class, 'restore'])->whereNumber('id')->name('mahasiswa.restore');

        // Tahap 6: Import Akun Massal (Excel, Word, PDF Digital/Scan + OCR)
        Route::post('/import/{target}/extract', [SuperAdminMassImportController::class, 'extract'])
            ->whereIn('target', ['petugas', 'mahasiswa'])
            ->name('import.extract');
        Route::post('/import/{target}/commit', [SuperAdminMassImportController::class, 'commit'])
            ->whereIn('target', ['petugas', 'mahasiswa'])
            ->name('import.commit');
        Route::get('/import/{target}/template', [SuperAdminMassImportController::class, 'downloadTemplate'])
            ->whereIn('target', ['petugas', 'mahasiswa'])
            ->name('import.template');


        // Tahap 7: Basis Pengetahuan AI Global & Lintas Bidang
        Route::get('/pengetahuan', [SuperAdminKnowledgeBaseController::class, 'index'])->name('knowledge.index');
        Route::get('/pengetahuan/data', [SuperAdminKnowledgeBaseController::class, 'data'])->name('knowledge.data');
        Route::post('/pengetahuan', [SuperAdminKnowledgeBaseController::class, 'store'])->name('knowledge.store');
        Route::put('/pengetahuan/{id}', [SuperAdminKnowledgeBaseController::class, 'update'])->whereNumber('id')->name('knowledge.update');
        Route::patch('/pengetahuan/{id}/toggle', [SuperAdminKnowledgeBaseController::class, 'toggle'])->whereNumber('id')->name('knowledge.toggle');
        Route::patch('/pengetahuan/{id}/toggle-lock', [SuperAdminKnowledgeBaseController::class, 'toggleLock'])->whereNumber('id')->name('knowledge.toggle_lock');
        Route::delete('/pengetahuan/{id}', [SuperAdminKnowledgeBaseController::class, 'destroy'])->whereNumber('id')->name('knowledge.destroy');
        Route::get('/pengetahuan/{id}/source/preview', [SuperAdminKnowledgeBaseController::class, 'previewSource'])->whereNumber('id')->name('knowledge.source.preview');
        Route::get('/pengetahuan/{id}/source/download', [SuperAdminKnowledgeBaseController::class, 'downloadSource'])->whereNumber('id')->name('knowledge.source.download');
        Route::post('/pengetahuan/import/extract', [SuperAdminKnowledgeBaseController::class, 'extractImport'])->name('knowledge.import.extract');
        Route::post('/pengetahuan/import/commit', [SuperAdminKnowledgeBaseController::class, 'commitImport'])->name('knowledge.import.commit');

        // Tahap 8: Manajemen FAQ Umum (Global & Per Bidang)
        Route::get('/faq', [SuperAdminFaqController::class, 'index'])->name('faq.index');
        Route::get('/faq/data', [SuperAdminFaqController::class, 'data'])->name('faq.data');
        Route::post('/faq', [SuperAdminFaqController::class, 'store'])->name('faq.store');
        Route::put('/faq/{id}', [SuperAdminFaqController::class, 'update'])->whereNumber('id')->name('faq.update');
        Route::patch('/faq/{id}/toggle', [SuperAdminFaqController::class, 'toggle'])->whereNumber('id')->name('faq.toggle');
        Route::patch('/faq/{id}/reorder', [SuperAdminFaqController::class, 'reorder'])->whereNumber('id')->name('faq.reorder');
        Route::delete('/faq/{id}', [SuperAdminFaqController::class, 'destroy'])->whereNumber('id')->name('faq.destroy');

        // Tahap 9: Pengaturan Sistem & Log Aktivitas
        Route::get('/pengaturan', [SuperAdminSettingController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan', [SuperAdminSettingController::class, 'update'])->name('settings.update');
        Route::post('/pengaturan/reset', [SuperAdminSettingController::class, 'reset'])->name('settings.reset');

        Route::get('/log-aktivitas', [SuperAdminAuditLogController::class, 'index'])->name('audit.index');
        Route::get('/log-aktivitas/data', [SuperAdminAuditLogController::class, 'data'])->name('audit.data');

        // Tahap 10: Pusat Laporan Konsolidasi Web & Ringkasan Eksekutif AI
        Route::get('/laporan/pengaduan', [SuperAdminReportController::class, 'complaints'])->name('reports.complaints');
        Route::get('/laporan/pengaduan/data', [SuperAdminReportController::class, 'complaintsData'])->name('reports.complaints.data');

        Route::get('/laporan/petugas', [SuperAdminReportController::class, 'petugas'])->name('reports.petugas');
        Route::get('/laporan/petugas/data', [SuperAdminReportController::class, 'petugasData'])->name('reports.petugas.data');

        Route::get('/laporan/ai-audit', [SuperAdminReportController::class, 'aiAudit'])->name('reports.ai');
        Route::get('/laporan/ai-audit/data', [SuperAdminReportController::class, 'aiAuditData'])->name('reports.ai.data');

        Route::post('/laporan/{type}/ringkasan-ai', [SuperAdminReportController::class, 'generateSummary'])
            ->whereIn('type', ['complaints', 'petugas', 'ai'])
            ->name('reports.summary');

        // Tahap 11: Ekspor Laporan Resmi (PDF, Word .docx, Excel .xlsx)
        Route::get('/laporan/{type}/export/{format}', [SuperAdminReportController::class, 'export'])
            ->whereIn('type', ['complaints', 'petugas', 'ai'])
            ->whereIn('format', ['pdf', 'docx', 'xlsx'])
            ->name('reports.export');
    });
});
