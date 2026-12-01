# SKILL.md - Instruksi Pengembangan TokoNusantara

1. **Rujukan Utama:** Selalu baca `PRD.md` dan `UI_UX_SPEC.md` sebelum menulis kode.
2. **Realisme Antarmuka:** Jangan buat halaman polos. Setiap halaman (`index.php`, `product.php`, `cart.php`, `checkout.php`, `/seller/*`, `/admin/*`, `/mock-pg/*`) harus memiliki tata letak lengkap, navigasi konsisten, *footer* profesional, status *badge* berwarna, dan format mata uang Rupiah (`number_format($harga, 0, ',', '.')`).
3. **Alur Payment Gateway End-to-End:**
   * Saat pembeli menekan **"Bayar Sekarang"** di `checkout.php`, sistem membuat record di tabel `orders` dengan status `UNPAID` dan mengarahkan browser ke `/mock-pg/pay.php?invoice=INV-...`.
   * Halaman `/mock-pg/pay.php` menampilkan tampilan kasir pembayaran **NusaPay** (logo, nomor Virtual Account acak, total tagihan, rincian metode bayar) beserta tombol **"Simulasi Bayar Berhasil"**.
   * Saat tombol tersebut ditekan, `/mock-pg/process.php` mengirimkan HTTP POST JSON ke `/api/payment/webhook.php` milik aplikasi utama untuk mengubah status pesanan menjadi `PAID` dan mengarahkan pembeli kembali ke halaman invoice.
4. **Integritas Kerentanan:** Pastikan ke-15 kerentanan pada `PRD.md` benar-benar berfungsi dan dapat diuji. Berikan komentar internal server-side `// VULN-ID: [1-15]` pada baris kode PHP yang rentan (jangan tampilkan komentar ini di HTML output).