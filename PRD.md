# Product Requirements Document (PRD): TokoNusantara (Vulnerable Marketplace Lab)

## 1. Ringkasan Proyek
**TokoNusantara** adalah simulasi platform *multi-vendor e-commerce* (menyerupai Tokopedia/Shopee) berbasis PHP Native/PDO dan MySQL yang dirancang dengan antarmuka modern dan alur transaksi realistis. Di balik tampilan produksinya, aplikasi ini menyematkan **15 kerentanan keamanan tingkat Medium** mengacu pada **OWASP Top 10:2025** untuk kebutuhan praktik *penetration testing*.

## 2. Tech Stack & Arsitektur
* **Backend:** PHP 8.2+ (Struktur modular bersih dengan PDO MySQL).
* **Database:** MySQL 8.0 (Dilengkapi *seeding* data realistis: foto produk, ulasan pelanggan, riwayat transaksi, voucher, dan saldo toko).
* **Frontend:** HTML5, Tailwind CSS, Alpine.js (untuk interaktivitas UI seperti *modal*, *tabs*, *dropdown*, dan kalkulasi keranjang *real-time*), serta Lucide Icons / FontAwesome.
* **Payment Gateway:** **NusaPay Mock Gateway** (`/mock-pg/`) dengan tampilan kasir digital realistis (pilihan Virtual Account BCA/Mandiri/BNI, QRIS dinamis, hitung mundur waktu bayar, dan tombol simulasi konfirmasi pembayaran yang memicu *webhook*).
* **Deployment:** Docker & Docker Compose (`web`, `db`, `internal-service`, dan `admin-bot`).

## 3. Spesifikasi 3 Peran Pengguna (Multi-Role Ecosystem)

### A. Pembeli / Customer (`role: customer`)
* **Beranda & Eksplorasi:** Banner promo *carousel*, kategori ikon (Elektronik, Fashion, Gadget, Rumah Tangga), bagian *Flash Sale* dengan hitung mundur, dan *grid* kartu produk lengkap dengan rating bintang, jumlah terjual, serta lencana kota asal toko (misal: *Jakarta Selatan*, *Bandung*, *Surabaya*).
* **Halaman Detail Produk:** Galeri foto produk, pilihan varian (warna/ukuran), informasi profil penjual & rating toko, tab deskripsi & spesifikasi, serta bagian ulasan pembeli dengan filter bintang.
* **Keranjang & Checkout:** Pengelompokan barang per toko, pemilihan kurir pengiriman (JNE, J&T, SiCepat beserta ongkos kirim), input kode voucher promo, dan ringkasan pembayaran.
* **Pusat Akun Pembeli:** Manajemen profil & alamat pengiriman, daftar transaksi dengan pelacakan status (*Menunggu Pembayaran*, *Diproses Penjual*, *Dikirim*, *Selesai*), serta halaman cetak/lihat *Invoice* resmi.

### B. Penjual / Seller (`role: seller`)
* **Seller Center Dashboard:** Statistik ringkas (Total Pendapatan, Pesanan Baru, Produk Dilihat, Saldo Aktif siap tarik) dengan kartu metrik profesional.
* **Manajemen Produk:** Tambah produk baru, unggah foto produk lokal, fitur **"Import Katalog dari URL Eksternal"**, atur stok dan harga.
* **Manajemen Pesanan Masuk:** Melihat daftar pesanan dari pembeli, memproses pesanan, dan menginput nomor resi pengiriman.
* **Keuangan & Pencairan Dana (Withdraw):** Riwayat mutasi saldo toko dan formulir pengajuan penarikan dana ke rekening bank penjual.

### C. Admin Toko / Platform (`role: admin`)
* **Admin Control Panel:** Ringkasan aktivitas platform (Total GMV/Transaksi, Pengguna Terdaftar, Toko Aktif, Laporan Moderasi).
* **Moderasi Konten & Ulasan:** Halaman khusus untuk meninjau ulasan produk yang dilaporkan atau terbaru (menjadi target alami untuk *Stored XSS* saat dikunjungi Admin Bot).
* **Manajemen Pengguna & Verifikasi Toko:** Melihat daftar pengguna, mengubah status toko (*Official Store / Power Merchant*), serta mengelola daftar kode voucher promo global.
* **Log & Konfigurasi Sistem:** Halaman pengaturan biaya layanan platform dan status integrasi *Payment Gateway*.

---

## 4. Pemetaan 15 Kerentanan (OWASP Top 10:2025 - Level Medium)

1. **[A01 - Broken Access Control] IDOR pada Invoice & Detail Pesanan:** Halaman `/customer/invoice.php?order_id=INV-2026-XXXX` tidak memvalidasi apakah `user_id` pada sesi cocok dengan pemilik pesanan.
2. **[A01 - Broken Access Control] Privilege Escalation via Profile Update:** Endpoint `/api/customer/update-profile.php` menerima parameter JSON/POST tambahan (`role` atau `is_seller`) tanpa *allowlist* field.
3. **[A01 - Broken Access Control] SSRF pada Fitur Import Gambar Produk:** Fitur di `/seller/product-import.php` mengambil gambar dari URL yang dimasukkan penjual menggunakan `curl` tanpa memblokir IP lokal/internal Docker (`127.0.0.1`, `172.x.x.x`, `internal-service`).
4. **[A02 - Security Misconfiguration] Exposed Backup & Config File:** File cadangan konfigurasi atau *dump* lingkungan (misal `/.env.bak` atau `/config.php.save`) dapat diakses publik karena aturan web server tidak memblokir ekstensi cadangan.
5. **[A02 - Security Misconfiguration] Unrestricted File Upload (MIME Spoofing):** Fitur unggah foto produk di `/seller/product-add.php` hanya mengecek `$_FILES['image']['type']` (`image/jpeg`/`image/png`) tanpa memeriksa ekstensi akhir atau *magic bytes* file.
6. **[A03 - Software Supply Chain] Outdated Frontend Library:** Halaman publik memuat pustaka JavaScript versi lama (seperti jQuery/Handlebars versi lawas) yang memiliki celah DOM XSS pada pemrosesan parameter URL.
7. **[A04 - Cryptographic Failures] Predictable Password Reset Token:** Fitur lupa kata sandi menghasilkan token berbasis `md5($user_id . time())` sehingga dapat ditebak dalam rentang waktu tertentu.
8. **[A04 - Cryptographic Failures] Unsigned/Weak Session Cookie (`remember_me`):** Cookie "Ingat Saya" menyimpan payload JSON berisi `user_id` dan `role` yang hanya di-*encode* dengan Base64 tanpa HMAC signature.
9. **[A05 - Injection] Error-Based / Blind SQL Injection pada Katalog:** Parameter pengurutan (`?sort=price_asc`) atau filter lokasi toko pada halaman pencarian digabungkan langsung ke kueri SQL `ORDER BY` / `WHERE`.
10. **[A05 - Injection] Stored XSS pada Ulasan Produk:** Kolom ulasan pembeli hanya menghapus string `<script>` secara *case-sensitive* menggunakan `str_replace`, sehingga payload seperti `<img src=x onerror=...>` tereksekusi saat pembeli lain atau Admin membuka halaman moderasi.
11. **[A06 - Insecure Design] Race Condition pada Klaim Voucher:** Endpoint `/api/cart/apply-voucher.php` mengecek kuota voucher sebelum mengurangi jumlah kuota tanpa *row-level locking* (`FOR UPDATE`).
12. **[A06 - Insecure Design] Negative Quantity Manipulation:** Saat memperbarui kuantitas item di keranjang (`/api/cart/update.php`), server tidak memvalidasi `qty > 0`, memungkinkan pengurangan total tagihan belanja.
13. **[A07 - Authentication Failures] OTP Brute-Force via Header Spoofing:** Verifikasi OTP 4 digit (saat login penjual atau pencairan saldo) membatasi percobaan berdasarkan header `X-Forwarded-For` yang bisa diubah bebas oleh klien.
14. **[A08 - Data Integrity Failures] Unverified Payment Gateway Webhook:** Endpoint `/api/payment/webhook.php` menerima payload JSON status pembayaran (`{"invoice_id": "...", "status": "PAID"}`) tanpa memverifikasi header `X-NusaPay-Signature`.
15. **[A09 & A10 - Logging & Exceptions] Verbose Error Disclosure & Fail-Open Checkout:** Kesalahan tipe data pada proses konfirmasi pembayaran memunculkan *stack trace* database secara rinci dan gagal membatalkan transaksi secara atomik.