@php($editing = isset($complaint) && $complaint)
<form x-data="{ selectedFile: '' }" method="POST" action="{{ $editing ? route('mahasiswa.pengaduan.update', $complaint) : route('mahasiswa.pengaduan.store') }}" enctype="multipart/form-data" class="card space-y-5 p-6">
    @csrf
    @if($editing) @method('PUT') @endif

    <div>
        <label class="mb-1.5 block text-sm font-semibold text-gray-700">Judul Pengaduan <span class="text-red-500">*</span></label>
        <input name="judul_pengaduan" value="{{ old('judul_pengaduan', $complaint?->judul_pengaduan) }}" required maxlength="150" placeholder="Contoh: Nilai semester belum muncul di portal akademik" class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm">
    </div>

    <div>
        <label class="mb-1.5 block text-sm font-semibold text-gray-700">Kategori <span class="text-red-500">*</span></label>
        <select name="id_kategori" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm">
            <option value="">— Pilih Kategori —</option>
            @foreach($categories as $category)
                <option value="{{ $category->id_kategori }}" @selected(old('id_kategori', $complaint?->id_kategori) == $category->id_kategori)>{{ $category->nama_kategori }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="mb-1.5 block text-sm font-semibold text-gray-700">Isi Pengaduan <span class="text-red-500">*</span></label>
        <textarea name="isi_pengaduan" rows="7" required minlength="10" placeholder="Jelaskan pengaduan secara spesifik dan jelas..." class="w-full resize-none rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm">{{ old('isi_pengaduan', $complaint?->isi_pengaduan) }}</textarea>
    </div>

    <div>
        <label class="mb-1.5 block text-sm font-semibold text-gray-700">File Bukti <span class="font-normal text-gray-400">(opsional)</span></label>
        <label class="block cursor-pointer rounded-xl border-2 border-dashed border-gray-200 bg-gray-50 p-5 text-center transition hover:border-green-300">
            <input type="file" name="file_bukti" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="selectedFile = $event.target.files[0]?.name || ''">
            <svg class="mx-auto mb-2 h-8 w-8" :class="selectedFile ? 'text-green-500' : 'text-gray-300'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
            <p x-show="!selectedFile" class="text-sm text-gray-500">Klik untuk memilih file bukti</p>
            <p x-show="selectedFile" x-text="selectedFile" class="text-sm font-semibold text-green-700"></p>
            <p class="mt-1 text-xs text-gray-400">JPG, PNG, atau PDF · maksimal 5 MB · 1 file</p>
        </label>
        @if($editing && $complaint->file_bukti)
            <p class="mt-2 text-xs text-gray-500">File saat ini: <span class="font-semibold text-gray-700">{{ basename($complaint->file_bukti) }}</span>. Upload baru akan menggantikannya.</p>
        @endif
    </div>

    <div class="flex gap-3">
        <a href="{{ route('mahasiswa.dashboard') }}" class="btn-outline flex-1 rounded-lg px-4 py-2.5 text-center text-sm font-semibold">Batal</a>
        <button class="btn-primary flex-1 rounded-lg px-4 py-2.5 text-sm font-semibold">{{ $editing ? 'Simpan Perubahan' : 'Kirim Pengaduan' }}</button>
    </div>
</form>
