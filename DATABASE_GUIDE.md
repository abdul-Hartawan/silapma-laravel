# Panduan Database SILAPMA Laravel

## Tabel utama

Schema SILAPMA mempertahankan enam tabel legacy: `kategori_pengaduan`, `mahasiswa`, `petugas`, `pengaduan`, `tanggapan`, dan `faq`. Selain itu Laravel memakai `users`, `cache`, dan `jobs` dari skeleton, sedangkan autentikasi OTP/reset menggunakan `auth_tokens`.

`mahasiswa` menyimpan identitas, status akademik, email, password, dan kompatibilitas data OTP lama. `petugas` terhubung ke satu `kategori_pengaduan`; guard `petugas` menggunakan model dan provider terpisah dari guard mahasiswa. `pengaduan` memiliki relasi ke mahasiswa dan kategori serta status `pending`, `diproses`, `selesai`, atau `tidak_valid`. `tanggapan` menyimpan histori respons petugas. `faq` terhubung ke kategori dan petugas pembuat.

## Migration

Migration utama berada di `database/migrations/2026_11_09_000001_create_silapma_tables.php`. Migration `2026_11_09_000002_create_audit_logs_table.php` menambahkan `audit_logs` untuk perubahan operasional. Audit log sengaja tidak memakai foreign key polymorphic karena actor dan target dapat berasal dari model legacy yang berbeda; integritas akses tetap dijaga oleh controller dan guard.

Urutan migration sudah dibuat agar parent table tersedia sebelum child table. Foreign key memakai cascade update, sedangkan penghapusan data historis dibatasi pada level aplikasi untuk mencegah hilangnya histori tanggapan dan FAQ.

## Seeder

`SilapmaSeeder` idempotent dan mengisi data berdasarkan fixture SQL yang telah dipetakan ulang. Seeder dapat dijalankan berulang tanpa menggandakan record utama. Untuk production, lakukan review dan sanitasi data seed karena dump sumber memuat data identitas dan kredensial legacy.

```bash
php artisan migrate:fresh --seed
# hanya untuk development/testing; jangan jalankan migrate:fresh pada production
```

## Backup dan perubahan schema

Sebelum migration production, lakukan backup database dan uji migration pada salinan. Untuk rollback tahap audit log:

```bash
php artisan migrate:rollback --step=1
```

Jangan mengubah nama kolom legacy tanpa memperbarui model, validation rule, seeder, relasi, dan test. Perubahan enum status harus disertai pemeriksaan seluruh workflow controller dan badge UI.

## MySQL/MariaDB

Gunakan `utf8mb4` dan collation konsisten pada database deployment. Pastikan user database memiliki privilege SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, dan REFERENCES selama migration. Setelah deployment, jalankan `php artisan migrate:status`, smoke test login kedua guard, create pengaduan, upload bukti privat, perubahan status petugas, dan akses download berbasis ownership.
