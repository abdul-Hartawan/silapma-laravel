@extends('layouts.app', ['title' => 'Edit Pengaduan — SILAPMA'])
@section('content')
<div class="min-h-screen bg-[#f4f7f5] px-4 py-8 sm:px-6 lg:px-8"><main class="mx-auto max-w-2xl"><a href="{{ route('mahasiswa.dashboard', ['page' => 'riwayat']) }}" class="text-sm font-semibold text-green-700 hover:underline">← Kembali ke riwayat</a><h1 class="brand mb-5 mt-5 text-2xl font-bold text-gray-800">Edit Pengaduan</h1>@include('mahasiswa.partials.form', ['complaint' => $complaint])</main></div>
@endsection
