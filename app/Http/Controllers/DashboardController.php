<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\KategoriPengaduan;
use App\Models\Pengaduan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function mahasiswa(): View
    {
        $user = auth('mahasiswa')->user();
        return view('mahasiswa.dashboard', [
            'user' => $user,
            'categories' => KategoriPengaduan::orderBy('id_kategori')->get(),
            'pengaduan' => $user->pengaduan()->with(['kategori', 'tanggapan'])->latest('id_pengaduan')->get(),
            'faqs' => Faq::with('kategori')->latest('id_faq')->get(),
        ]);
    }

    public function petugas(): View
    {
        $user = auth('petugas')->user();
        return view('petugas.dashboard', [
            'user' => $user,
            'category' => $user->kategori,
            'pengaduan' => Pengaduan::with(['mahasiswa', 'kategori', 'tanggapan'])
                ->where('id_kategori', $user->id_kategori)->latest('id_pengaduan')->get(),
        ]);
    }
}
