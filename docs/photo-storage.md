# Penyimpanan foto

Unggahan listing dan proyek maksimal 6 foto total (foto lama yang dipertahankan ikut dihitung). Setiap foto baru dikonversi menjadi WebP; file asli tidak disimpan. Foto lama tidak diubah otomatis.

Pengaturan berada di config/property_images.php: sisi terpanjang 1600 px, kualitas awal 78, hasil maksimal 250 KiB. Jika masih besar, kualitas dan resolusi diturunkan bertahap. Foto profil memakai 512 px dan 80 KiB. Masukan JPG, PNG, WebP maksimal 5 MB per foto listing; resolusi maksimal 24 megapiksel dan mengikuti kapasitas RAM PHP.

Hosting wajib menyediakan PHP GD dengan dukungan WebP; EXIF disarankan agar orientasi foto kamera terbaca. Aktifkan ekstensi yang sama untuk PHP web dan CLI. Setelah mengubah konfigurasi jalankan php artisan config:clear (atau buat ulang config cache saat deploy).

Contoh kapasitas: 300 listing x 6 foto x 250 KiB = sekitar 440 MiB per agent, belum termasuk proyek, profil, database, cadangan, dan foto lama. Ini estimasi batas atas penyimpanan, bukan RAM dan bukan penerapan kuota 300 listing.

Foto listing dan proyek primary baru diberi watermark logoGPtransparan.png di tengah sebelum kompresi. Ukuran dan opacity dapat diatur melalui watermark_width_ratio dan watermark_opacity di config/property_images.php. Foto profil tidak diberi watermark. Foto lama tetap seperti sebelumnya.
