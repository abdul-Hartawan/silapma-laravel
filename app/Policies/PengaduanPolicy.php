<?php

namespace App\Policies;

use App\Models\Mahasiswa;
use App\Models\Pengaduan;
use App\Models\Petugas;

class PengaduanPolicy
{
    public function view(Mahasiswa|Petugas $user, Pengaduan $pengaduan): bool
    {
        return $user instanceof Mahasiswa
            ? $pengaduan->id_mhs === $user->id_mhs
            : $pengaduan->id_kategori === $user->id_kategori;
    }

    public function update(Mahasiswa $user, Pengaduan $pengaduan): bool
    {
        return $pengaduan->id_mhs === $user->id_mhs && $pengaduan->status_pengaduan === 'pending';
    }

    public function delete(Mahasiswa $user, Pengaduan $pengaduan): bool
    {
        return $this->update($user, $pengaduan);
    }
}
