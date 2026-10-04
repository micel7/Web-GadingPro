# GadingPro Surabaya

Aplikasi discovery properti dan lead generation. Laravel 12, PHP 8.2, Blade, Tailwind CSS 4, Alpine.js, AOS, Vite, dan MySQL/MariaDB.

## Preview lokal yang sudah disiapkan

http://127.0.0.1:8000

Database proyek: gadingpro_surabaya, port 3307. Instance MariaDB terpisah memakai binary XAMPP dan data di storage/mysql. Database XAMPP lama tidak diubah; server utamanya gagal startup. Jangan menyalin data instance ini saat proses MariaDB sedang berjalan.

Untuk menjalankan kembali setelah komputer restart, buka PowerShell di folder proyek lalu jalankan:

    .\start-local.ps1

Script menjalankan database dan web server di background, terikat 127.0.0.1. Output log server berada di storage/logs/local-*.log. Tutup proses server jika sudah tidak diperlukan; PIDs ditulis di storage/logs/local-processes.json ketika script memulai proses baru. Instance lokal ini khusus development.

## Akun demo

Semua memakai password: GadingPro123!

| Role | Email |
| --- | --- |
| Admin | admin@gadingpro.test |
| Agent | agent1@gadingpro.test hingga agent5@gadingpro.test |
| Customer | customer@gadingpro.test |

Seeder menghasilkan 1 admin, 5 agent, 10 customer, 24 listing, 72 gambar galeri, dan 9 fasilitas. Listing campuran dijual/disewa/terjual/tersewa berlokasi di 8 kawasan Surabaya.

## Instalasi dengan MySQL XAMPP biasa / hosting

1. Composer install dan npm install.
2. Salin .env.example ke .env, isi DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD sesuai server Anda. Buat database kosong gadingpro_surabaya terlebih dahulu.
3. php artisan key:generate
4. php artisan migrate --seed
5. php artisan storage:link
6. npm run build
7. php artisan serve

PHP upload settings: upload_max_filesize=5M, post_max_size=64M, max_file_uploads=12. start-local.ps1 sudah memasang setting ini untuk server lokal.

Untuk mereset database DEMO yang memang boleh dihapus: php artisan migrate:fresh --seed. Perintah ini menghapus seluruh tabel pada koneksi yang dipilih, jadi jangan gunakan pada data produksi.

Vite dev: npm run dev. Aset build sudah disertakan sehingga preview dapat dibuka tanpa menjalankan Vite. Build dalam sandbox Codex dilakukan melalui helper yang melewati probe network-drive Windows dan menonaktifkan minifikasi; proses Vite/Rollup/Tailwind tetap dijalankan. npm run build normal dapat digunakan dari terminal lokal.

## Fitur

- Autentikasi email/password, register customer, password broker reset, login rate limit, logout aman.
- Middleware role dan PropertyPolicy membatasi seluruh edit/update/delete listing.
- Homepage, pencarian seluruh filter, sorting, query pagination, detail gallery/lightbox, direktori/profil agent, tentang dan kontak.
- Favorit customer dengan unique constraint dan endpoint tambah idempotent.
- Dashboard agent/admin, CRUD listing, status, kode listing unik, fasilitas, upload multi-foto, pemilihan/penghapusan cover, preview upload.
- Admin dapat mengubah seluruh listing dan featured flag, menambah/mengedit/menghapus agent tanpa listing, melihat customer.
- Profil akun dan upload foto agent.
- Tampilan mobile, drawer filter, sidebar collapse, Alpine transitions, AOS reveal, counter, prefers-reduced-motion.

## Email dan kontak

MAIL_MAILER=log untuk development. Tautan forgot password tercatat di storage/logs/laravel.log; belum mengirim email sungguhan. Isi konfigurasi SMTP sebelum digunakan publik. Akun .test dan nomor kontak kosong adalah data demo. Agent dapat mengisi nomor terverifikasi lewat Profil untuk mengaktifkan tombol WhatsApp/telepon.

Foto hero dibuat dengan imagegen sebagai visual demo AI, bukan properti aktual. Gambar listing adalah ilustrasi SVG lokal. Ganti dengan foto, profil agent, logo resmi, alamat kantor, kontak, dan listing yang terverifikasi sebelum publikasi. Prompt hero dan lokasi aset dicatat di docs/IMAGE-ASSETS.md.

## Verifikasi

    php artisan test
    php vendor/bin/pint --test

18 tests / 111 assertions: role redirect, registration escalation prevention, ownership authorization, listing CRUD dan storage, filter/pagination, private status, favorites, agent management, reset password, dan validasi. Test suite memakai SQLite in-memory agar tidak menghapus database MySQL lokal. MySQL asli telah dimigrasikan dan di-seed; preview browser memakai instance itu.

Arsitektur dan schema: docs/ARCHITECTURE.md.

Untuk hosting, arahkan document root ke public/, APP_ENV=production, APP_DEBUG=false, HTTPS, SMTP, database kredensial produksi dan akun non-demo. storage/mysql bukan bagian deployment.
