# Instalasi dan Deployment SILAPMA Laravel

## Requirement

Gunakan PHP 8.3 atau versi yang memenuhi `composer.json`, dengan ekstensi PDO MySQL, mbstring, XML, cURL, ZIP, dan Intl. Deployment membutuhkan MySQL/MariaDB, Composer, Node.js/npm, dan web server yang menunjuk ke folder `public`.

## Instalasi lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `.env`. Untuk email nyata, ganti `MAIL_MAILER=log` dan isi konfigurasi SMTP. Mailer `log` hanya cocok untuk development.

Buat database `silapma`, lalu jalankan migration dan seed development:

```bash
php artisan migrate --force
php artisan db:seed --force
npm install
npm run build
php artisan storage:link
```

Seeder memuat data legacy dari `database/seeders/sql/silapma_seed.sql`. Data itu dipertahankan untuk kompatibilitas migrasi dan audit, bukan sebagai production seed tanpa sanitasi. Password legacy akan di-upgrade ke hash Laravel setelah login berhasil; sebelum production, kredensial contoh dan data pribadi harus dirotasi atau dihapus.

## Production checklist

Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke URL publik, gunakan password database non-default, dan simpan `.env` di luar repository. Pastikan permission `storage` dan `bootstrap/cache` dapat ditulis oleh user web server.

Jalankan:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Queue database membutuhkan worker jika notifikasi/asynchronous job ditambahkan. Bukti pengaduan disimpan pada `storage/app/private`, sehingga jangan membuatnya dapat diakses publik tanpa endpoint authorization.

## Login dan data development

Endpoint mahasiswa berada di `/mahasiswa/login`; endpoint petugas berada di `/petugas/login`. Data login contoh hanya boleh digunakan pada lingkungan development dan harus diganti sebelum deployment publik.

## Troubleshooting

Jika dependency Symfony yang ada tidak sesuai versi PHP, hapus `vendor` dan `composer.lock` hanya setelah keputusan versi disepakati, lalu jalankan `composer update` pada PHP target. Jangan mengedit `vendor` secara manual. Jika upload gagal, periksa `upload_max_filesize`, `post_max_size`, permission `storage/app/private`, dan validasi file 5 MB aplikasi.
