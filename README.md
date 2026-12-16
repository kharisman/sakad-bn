# SIAKAD STIKES Abdurahman Palembang

Sistem Informasi Akademik berbasis Laravel 12 (PHP 8.3+), MySQL, Tailwind + Alpine.js + Vite, Spatie Permission.

## Modul
- Akademik: mahasiswa, dosen, mata kuliah, kelas (termasuk Generate Kelas Otomatis), KRS otomatis, KHS, transkrip, nilai, presensi
- PMB, keuangan, skripsi/KP, CBT, AI advisor
- LMS per kelas dan LMS terbuka (`/elearning`)

## Struktur di hosting
Root situs berperan sebagai folder `public`; aplikasi Laravel ada di subfolder `siakad/`
(`index.php` di root me-require `siakad/vendor/autoload.php` dan `siakad/bootstrap/app.php`).
Aset hasil `npm run build` disalin juga ke `build/` di root situs.

## Instalasi lokal
```bash
composer install
npm ci && npm run build
cp .env.example .env && php artisan key:generate   # isi koneksi DB
php artisan migrate
php artisan serve --port=8000
```

## Deploy
Hosting tanpa SSH: deploy lewat FTPS memakai `tools/siakad_remote.py` (di luar repo ini):
lokal → commit → beta → uji → backup → produksi.

File rahasia (`.env`, `.env.*`), `vendor/`, `node_modules/`, upload, dan storage runtime tidak masuk repo.
