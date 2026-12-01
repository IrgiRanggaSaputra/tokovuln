# UI_UX_SPEC.md - Standar Desain Realistis TokoNusantara

Agar aplikasi terasa seperti *marketplace* sungguhan (bukan tampilan latihan CTF kaku), terapkan standar visual berikut di seluruh halaman:

## 1. Identitas Visual & Palet Warna
* **Brand Name:** **TokoNusantara**
* **Warna Utama:** Emerald Green (`#00AA5B` / Tailwind `emerald-600`) untuk tombol aksi utama, ikon aktif, dan harga promo.
* **Warna Pendukung:** Latar belakang halaman abu-abu sangat muda (`#F3F4F6` / `gray-100`), kartu putih bersih (`#FFFFFF`) dengan *border* halus (`border-gray-200`) dan *shadow* tipis (`shadow-sm`).
* **Tipografi:** Font modern sans-serif (`Inter` atau `Plus Jakarta Sans` via Google Fonts).

## 2. Komponen Navigasi Realistis
* **Top Bar (Utility Header):** Tautan kecil di bagian paling atas: *"Download Aplikasi"*, *"Tentang TokoNusantara"*, *"Mitra Penjual"*, *"Pusat Bantuan"*.
* **Main Navbar (Sticky):**
  * Logo **TokoNusantara** dengan ikon tas belanja.
  * Dropdown Kategori + Kolom Pencarian lebar dengan tombol cari.
  * Ikon Keranjang Belanja (dengan *badge* angka jumlah item) dan Ikon Notifikasi.
  * Pemisah vertikal tipis, diikuti tombol **Masuk / Daftar** (jika belum login) atau **Menu Profil + Pintasan "Toko Saya"** (jika sudah login).
* **Layout Khusus Seller & Admin:**
  * Gunakan tata letak **Sidebar Kiri Tetap** (gelap atau putih bersih dengan aksen hijau) berisi menu navigasi terstruktur (*Dashboard*, *Produk*, *Pesanan*, *Keuangan*, *Moderasi*, *Pengaturan*) serta *Header* atas yang menampilkan nama toko/admin yang sedang aktif.

## 3. Data Seeding Realistis (Wajib Ada di `init.sql`)
* **Akun Demo Siap Pakai (Tampilkan petunjuk login hanya di halaman `/login.php` sebagai "Akun Demo Pengujian"):**
  * Customer: `budi.santoso@email.com` / `Password123!`
  * Seller: `toko.elektronik@email.com` / `Seller123!` (Nama Toko: *Nusantara Gadget Official*)
  * Admin: `admin@tokonusantara.local` / `AdminSuper2026!`
* **Produk Realistis (Minimal 12 Produk):** Gunakan gambar produk nyata dari URL *placeholder* gambar produk yang stabil (seperti `https://images.unsplash.com/...` atau gambar lokal bawaan di `/public/assets/images/products/`), harga realistis dalam Rupiah (misal `Rp 1.499.000`, `Rp 85.000`), deskripsi produk lengkap dengan spesifikasi teknis, dan minimal 2-3 ulasan awal per produk agar halaman terlihat hidup.