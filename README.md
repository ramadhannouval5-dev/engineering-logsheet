# Engineering Logsheet

Aplikasi Laravel 12 untuk work order engineering, monitoring parameter peralatan, dan preventive maintenance gedung. Tampilan memakai Blade, CSS dan JavaScript dengan aset lokal. Antarmuka dan tanggal menggunakan Bahasa Indonesia dan waktu Jakarta.

## Menjalankan demo

Gunakan PHP 8.2 atau lebih baru, Composer 2, dan ekstensi PHP standar Laravel termasuk PDO SQLite, DOM, dan mbstring. Ekstrak ZIP lalu jalankan perintah berikut sekali dari folder proyek.

```sh
composer install
php -r "copy('.env.example', '.env');"
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000` di komputer yang menjalankan perintah. Akun demo `admin` dan `operator` memakai kata sandi `DemoLogsheet2026!`. Seeder memasukkan contoh divisi, peralatan, pembacaan, work order, dan jadwal di lingkungan `local` atau `testing`.

Untuk mulai lagi setelah instalasi awal, gunakan `php artisan serve`. Jika sudah memiliki berkas `.env`, pertahankan berkas tersebut dan kunci aplikasinya. Untuk menjalankan pengujian gunakan `php artisan test`.

## Yang tersedia

| Modul | Alur utama |
| --- | --- |
| Dashboard | Empat indikator yang membuka daftar terfilter, tren enam bulan, pekerjaan terlambat, dan work order terbaru |
| Work order | Pencarian dan filter, buat/edit tugas, alur penugasan hingga persetujuan, riwayat status, jadwal manual, dan laporan CSV |
| Data Master | Divisi, area, peralatan, parameter, opsi parameter, dan akun |
| Monitoring | Area, peralatan, riwayat parameter, grafik tren, dan input pembacaan |
| Preventive Maintenance | Master tower, area, dan peralatan, template checklist, jadwal berulang satu tahun, dan pencatatan hasil |

Admin mengelola data dan meninjau pengajuan work order. Operator melihat work order dan jadwal PM yang ditugaskan kepadanya, mencatat pembacaan, dan mengisi checklist PM. Data yang sudah digunakan di modul lain dapat dinonaktifkan melalui formulir master.

## Keputusan desain

- Rekaman memperlihatkan banyak kartu status dengan bobot visual yang serupa. Dashboard menonjolkan total pekerjaan, pekerjaan dalam proses, persetujuan tertunda, dan pekerjaan terlambat. Status yang lain bisa dicari lewat filter.
- Menu dikelompokkan ke Operasional, Pemeliharaan, dan Pengaturan. Monitoring memakai alur area → peralatan → riwayat; ringkasan ketersediaan data tampil langsung di halaman area.
- Work order menampilkan tindakan yang sesuai status dan peran pengguna. Versi ini menggunakan satu tahap persetujuan oleh Admin dan dua peran dasar. Persetujuan terpisah per divisi, data logsheet per work order, integrasi sensor, dan ekspor PDF berada di luar implementasi demo.
- Template PM dapat dibuat manual atau disalin dari contoh rujukan lokal. Jadwal menyimpan salinan checklist saat dibuat agar isi jadwal yang sudah disusun tidak berubah ketika template diedit.
- Laporan mengekspor CSV dengan filter yang sama dengan layar. Data dan akun demo adalah contoh baru. Proyek ini dijalankan pada host PHP.

## Struktur sumber

- `routes/web.php` untuk rute dan akses.
- `app/Http/Controllers/LogsheetController.php` untuk alur aplikasi.
- `resources/views/` untuk halaman dan komponen Blade.
- `public/assets/` untuk CSS, JavaScript, ikon, font, dan lisensi aset.
- `database/migrations/` dan `database/seeders/` untuk skema dan data contoh.
