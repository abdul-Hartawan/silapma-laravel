
@extends('layouts.app', ['title' => 'Detail Pengaduan — SILAPMA'])

@section('content')
    <div class="min-h-screen bg-[#f4f7f5] px-4 py-8 sm:px-6 lg:px-8">
        <main class="mx-auto max-w-3xl">

            {{-- Tombol Kembali --}}
            <a
                href="{{ route('mahasiswa.dashboard', ['page' => 'riwayat']) }}"
                class="text-sm font-semibold text-green-700 hover:underline"
            >
                ← Kembali ke riwayat
            </a>

            {{-- Detail Pengaduan --}}
            <article class="card mt-5 p-6 sm:p-8">

                {{-- Header Pengaduan --}}
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-green-700">
                            {{ $complaint->kategori->nama_kategori }}
                        </p>

                        <h1 class="brand mt-2 text-2xl font-bold text-gray-800">
                            {{ $complaint->judul_pengaduan }}
                        </h1>
                    </div>

                    <x-status-badge :status="$complaint->status_pengaduan" />
                </div>

                {{-- Tanggal Pengaduan --}}
                <p class="mt-2 text-xs text-gray-400">
                    Dikirim {{ $complaint->tanggal_pengaduan->format('d M Y') }}
                </p>

                {{-- Isi Pengaduan --}}
                <div class="mt-7 whitespace-pre-line text-sm leading-7 text-gray-700">
                    {{ $complaint->isi_pengaduan }}
                </div>

                {{-- File Bukti --}}
                @if(filled($complaint->file_bukti))
                    <div class="mt-6 flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm">
                        <span class="truncate text-gray-500">
                             {{ basename($complaint->file_bukti) }}
                        </span>

                        <a
                            href="{{ route('mahasiswa.pengaduan.evidence', $complaint) }}"
                            download
                            class="btn-outline shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold"
                        >
                            Download Bukti
                        </a>
                    </div>
                @endif

                {{-- Tanggapan Petugas --}}
                @if($complaint->tanggapan->isNotEmpty())
                    <div class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4">
                        <p class="text-sm font-bold text-green-800">
                            Tanggapan Petugas
                        </p>

                        @foreach($complaint->tanggapan as $reply)
                            <p class="mt-2 whitespace-pre-line text-sm text-green-900">
                                {{ $reply->tanggapan }}
                            </p>

                            <p class="mt-2 text-xs text-green-700">
                                {{ $reply->tanggal_tanggapan->format('d M Y') }}
                            </p>
                        @endforeach
                    </div>

                {{-- Alasan Pengaduan Tidak Valid --}}
                @elseif($complaint->status_pengaduan === 'tidak_valid')
                    <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <strong>Alasan Penolakan:</strong>
                        Pengaduan tidak memenuhi syarat dan ketentuan operasional.
                    </div>
                @endif

            </article>
        </main>
    </div>
@endsection
