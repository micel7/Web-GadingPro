# GadingPro Surabaya

Aplikasi discovery properti dan lead generation. Laravel 12, PHP 8.2, Blade, Tailwind CSS 4, Alpine.js, AOS, Vite, dan MySQL/MariaDB.

## Preview lokal yang sudah disiapkan

http://127.0.0.1:8000

## Akun demo

Tiga akun utama memakai password sementara: 123123 dan lainnya GadingPro123!

|Role|Email|
|-|-|
|Admin|admingp@gmail.com|
|Agent|lennyshu@gmail.com|
|Customer|customer1@gmail.com|

## Fitur

* Autentikasi email/password, register customer, password broker reset, login rate limit, logout aman.
* Middleware role dan PropertyPolicy membatasi seluruh edit/update/delete listing.
* Homepage, pencarian seluruh filter, sorting, query pagination, detail gallery/lightbox, direktori/profil agent, tentang dan kontak.
* Favorit customer dengan unique constraint dan endpoint tambah idempotent.
* Dashboard agent/admin, CRUD listing, status, kode listing unik, fasilitas, upload multi-foto, pemilihan/penghapusan cover, preview upload.
* Admin dapat mengubah seluruh listing dan featured flag, menambah/mengedit/menghapus agent tanpa listing, melihat customer.
* Profil akun dan upload foto agent.
* Tampilan mobile, drawer filter, sidebar collapse, Alpine transitions, AOS reveal, counter, prefers-reduced-motion.

Untuk hosting, arahkan document root ke public/, APP\_ENV=production, APP\_DEBUG=false, HTTPS, SMTP, database kredensial produksi dan akun non-demo. storage/mysql bukan bagian deployment.

