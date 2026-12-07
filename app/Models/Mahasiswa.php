<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class Mahasiswa extends Model implements Authenticatable
{
    use AuthenticatableTrait, Notifiable;

    protected $table = 'mahasiswa';
    protected $primaryKey = 'id_mhs';
    public $timestamps = false;
    protected $fillable = [
        'nim', 'nama_mhs', 'jenis_kelamin', 'angkatan', 'semester', 'kelas',
        'no_hp', 'alamat', 'status_mhs', 'email', 'password', 'verifikasi_email', 'kode_otp',
    ];
    protected $hidden = ['password', 'kode_otp'];
    protected function casts(): array
    {
        return ['angkatan' => 'integer', 'semester' => 'integer', 'verifikasi_email' => 'date'];
    }

    public function pengaduan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'id_mhs', 'id_mhs');
    }
}
