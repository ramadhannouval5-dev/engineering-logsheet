# Engineering Logsheet

Aplikasi Laravel 12 untuk work order engineering, monitoring parameter peralatan, dan preventive maintenance gedung. Tampilan memakai Blade, CSS, dan JavaScript dengan aset lokal (tanpa build Node.js). Antarmuka dan tanggal menggunakan Bahasa Indonesia dan zona waktu Jakarta.

## Daftar isi

- [Fitur](#fitur)
- [Menjalankan secara lokal](#menjalankan-secara-lokal)
- [Pengujian dan format kode](#pengujian-dan-format-kode)
- [Struktur proyek](#struktur-proyek)
- [Deploy ke Vercel](#deploy-ke-vercel)
- [Keputusan desain](#keputusan-desain)

## Fitur

| Modul | Alur utama |
| --- | --- |
| Dashboard | Empat indikator yang membuka daftar terfilter, tren enam bulan, pekerjaan terlambat, dan work order terbaru |
| Work order | Pencarian dan filter, buat/edit tugas, alur penugasan hingga persetujuan, riwayat status, jadwal manual, dan laporan CSV |
| Data master | Divisi, area, peralatan, parameter, opsi parameter, dan akun |
| Monitoring | Area, peralatan, riwayat parameter, grafik tren, dan input pembacaan |
| Preventive maintenance | Master tower, area, dan peralatan, template checklist, jadwal berulang satu tahun, dan pencatatan hasil |

**Peran pengguna**

- **Admin** mengelola data master dan akun, membuat work order/jadwal, serta meninjau pengajuan.
- **Operator** melihat work order dan jadwal PM yang ditugaskan kepadanya, mencatat pembacaan, dan mengisi checklist PM.

## Menjalankan secara lokal

Kebutuhan: PHP 8.2+, Composer 2, dan ekstensi PHP standar Laravel (PDO SQLite, DOM, mbstring).

```sh
composer install
php -r "copy('.env.example', '.env');"
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`. Akun demo:

| Nama pengguna | Peran | Kata sandi |
| --- | --- | --- |
| `admin` | Admin | `DemoLogsheet2026!` |
| `operator` | Operator | `DemoLogsheet2026!` |

Seeder hanya berjalan pada lingkungan `local` atau `testing`. Setelah instalasi awal, cukup jalankan `php artisan serve`.

## Pengujian dan format kode

```sh
composer test         # menjalankan seluruh tes
composer lint         # merapikan format kode (Laravel Pint)
composer lint:check   # memeriksa format tanpa mengubah file
```

## Struktur proyek

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/AuthenticatedSessionController.php   Masuk & keluar
│   │   ├── Concerns/                                  Helper bersama (trait)
│   │   │   ├── AuthorizesRoles.php                    Cek peran Admin/Operator
│   │   │   ├── QueriesCatalog.php                     Query & aturan validasi data master
│   │   │   └── QueriesWorkOrders.php                  Query, filter, dan riwayat work order
│   │   ├── DashboardController.php
│   │   ├── WorkOrderController.php
│   │   ├── ReportController.php                       Laporan & ekspor CSV
│   │   ├── CatalogController.php                      Data master
│   │   ├── UserController.php
│   │   ├── PlanController.php                         Jadwal work order & PM
│   │   ├── PreventiveMaintenanceController.php        Detail & checklist PM
│   │   └── MonitoringController.php
│   └── Middleware/EnsureActiveAccount.php
└── Support/Logsheet.php                               Konstanta domain (status, prioritas, jenis master)
api/index.php                                          Entry point serverless untuk Vercel
database/migrations, database/seeders                  Skema dan data contoh
public/assets/                                         CSS, JavaScript, ikon, font, dan lisensinya
resources/views/                                       Halaman dan komponen Blade
routes/web.php                                         Rute, dikelompokkan per modul
tests/Feature/                                         Tes alur aplikasi
vercel.json                                            Konfigurasi runtime & routing Vercel
```

## Deploy ke Vercel

Aplikasi berjalan di Vercel memakai runtime komunitas [`vercel-php`](https://github.com/vercel-community/php). Konfigurasinya ada di `vercel.json`, `api/index.php`, dan `.vercelignore`.

1. Push repositori ke GitHub.
2. Di [vercel.com/new](https://vercel.com/new), impor repositori. **Application Preset:** `Other`, **Root Directory:** `./`.
3. Tambahkan environment variable `APP_KEY` (nilai `base64:...` dari `.env`).
4. Klik **Deploy**. Setiap `git push` ke `main` akan men-deploy ulang secara otomatis.

> **Database.** Tanpa variabel `DB_*`, aplikasi memakai salinan `database/database.sqlite` di `/tmp` sebagai demo. Data akan kembali seperti semula ketika instance serverless dimulai ulang. Untuk data permanen, gunakan PostgreSQL/MySQL terkelola (misalnya Neon atau Supabase), jalankan `php artisan migrate --force` ke database tersebut, lalu isi `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di Vercel.

## Keputusan desain

- Dashboard menonjolkan total pekerjaan, pekerjaan dalam proses, persetujuan tertunda, dan pekerjaan terlambat. Status lain bisa dicari lewat filter.
- Menu dikelompokkan ke Operasional, Pemeliharaan, dan Pengaturan. Monitoring memakai alur area → peralatan → riwayat.
- Work order menampilkan tindakan sesuai status dan peran pengguna, dengan satu tahap persetujuan oleh Admin. Persetujuan per divisi, logsheet per work order, integrasi sensor, dan ekspor PDF berada di luar cakupan versi ini.
- Template PM dapat dibuat manual atau disalin dari contoh rujukan. Jadwal menyimpan salinan checklist saat dibuat, sehingga isi jadwal tidak berubah ketika template diedit.
- Laporan mengekspor CSV dengan filter yang sama dengan layar, dan nilai sel diamankan dari formula injection.

## Kontributor
- Maghrobby
