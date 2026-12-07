@extends('layouts.app', ['title' => 'Registrasi Petugas — SILAPMA'])
@section('content')
<div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-green-50 to-emerald-100 p-4 py-10">
    <div class="card w-full max-w-3xl p-7 sm:p-8">
        <div class="mb-6 text-center"><div class="hero-gradient mx-auto mb-2 flex h-14 w-14 items-center justify-center rounded-xl shadow"><svg class="h-7 w-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg></div><h1 class="brand text-xl font-bold text-gray-800">Registrasi Petugas</h1><p class="mt-1 text-xs text-gray-400">Portal petugas SILAPMA</p></div>
        <form method="POST" action="{{ route('petugas.register.store') }}" class="grid gap-4 sm:grid-cols-2">@csrf
            @include('components.form-alert')
            <div><label class="mb-1 block text-xs font-semibold text-gray-600">NIP</label><input name="nip" value="{{ old('nip') }}" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"></div>
            <div><label class="mb-1 block text-xs font-semibold text-gray-600">Nama Petugas</label><input name="nama_petugas" value="{{ old('nama_petugas') }}" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"></div>
            <div><label class="mb-1 block text-xs font-semibold text-gray-600">Jabatan</label><input name="jabatan" value="{{ old('jabatan') }}" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"></div>
            <div><label class="mb-1 block text-xs font-semibold text-gray-600">Nomor HP</label><input name="no_hp" value="{{ old('no_hp') }}" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"></div>
            <div><label class="mb-1 block text-xs font-semibold text-gray-600">Email</label><input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"></div>
            <div><label class="mb-1 block text-xs font-semibold text-gray-600">Kategori</label><select name="id_kategori" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id_kategori }}" @selected(old('id_kategori') == $category->id_kategori)>{{ $category->nama_kategori }}</option>@endforeach</select></div>
            <div><label class="mb-1 block text-xs font-semibold text-gray-600">Password</label><input type="password" name="password" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"></div>
            <div><label class="mb-1 block text-xs font-semibold text-gray-600">Konfirmasi Password</label><input type="password" name="password_confirmation" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm"></div>
            <div class="sm:col-span-2"><button class="btn-primary w-full rounded-lg py-2.5 text-sm font-semibold">Daftar Petugas</button></div>
        </form>
        <p class="mt-5 text-center text-sm text-gray-500">Sudah punya akun? <a class="font-semibold text-green-700 hover:underline" href="{{ route('petugas.login') }}">Login</a></p>
    </div>
</div>
@endsection
