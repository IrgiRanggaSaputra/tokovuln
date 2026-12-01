    </main>

    <!-- Professional Marketplace Footer -->
    <footer class="bg-white border-t border-gray-200 mt-14">
        <div class="max-w-7xl mx-auto px-4 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
            <div>
                <div class="flex items-center gap-2.5 mb-3">
                    <div class="w-8 h-8 rounded-lg bg-emerald-600 flex items-center justify-center text-white">
                        <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    </div>
                    <span class="text-lg font-extrabold text-emerald-600">TokoNusantara</span>
                </div>
                <p class="text-gray-500 text-xs leading-relaxed">
                    Platform marketplace karya anak bangsa yang menghubungkan jutaan pembeli dan UMKM unggulan dari seluruh penjuru Nusantara dengan sistem pembayaran terintegrasi NusaPay.
                </p>
                <div class="mt-4 flex items-center gap-2 text-xs text-gray-500">
                    <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                    <span>Transaksi Aman & Garansi Resmi</span>
                </div>
            </div>

            <div>
                <h4 class="font-bold text-gray-800 mb-3">TokoNusantara</h4>
                <ul class="space-y-2 text-xs text-gray-500">
                    <li><a href="/index.php" class="hover:text-emerald-600">Tentang Kami</a></li>
                    <li><a href="/index.php?category=1" class="hover:text-emerald-600">Official Store Gadget</a></li>
                    <li><a href="/index.php?category=3" class="hover:text-emerald-600">Bangga Buatan Lokal</a></li>
                    <li><a href="/cart.php" class="hover:text-emerald-600">Promo & Voucher Hari Ini</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-bold text-gray-800 mb-3">Layanan Pelanggan & Mitra</h4>
                <ul class="space-y-2 text-xs text-gray-500">
                    <li><a href="/profile.php?tab=orders" class="hover:text-emerald-600">Lacak Pesanan & Invoice</a></li>
                    <li><a href="/seller/index.php" class="hover:text-emerald-600">Pusat Edukasi Seller</a></li>
                    <li><a href="/forgot-password.php" class="hover:text-emerald-600">Bantuan Pemulihan Akun</a></li>
                    <li><a href="/register.php" class="hover:text-emerald-600">Daftar Sebagai Pembeli Baru</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-bold text-gray-800 mb-3">Metode Pembayaran & Kurir</h4>
                <div class="flex flex-wrap gap-2 text-[11px] font-semibold text-gray-600 mb-4">
                    <span class="px-2.5 py-1 bg-gray-100 rounded border border-gray-200">NusaPay QRIS</span>
                    <span class="px-2.5 py-1 bg-gray-100 rounded border border-gray-200">BCA VA</span>
                    <span class="px-2.5 py-1 bg-gray-100 rounded border border-gray-200">Mandiri VA</span>
                    <span class="px-2.5 py-1 bg-gray-100 rounded border border-gray-200">BNI VA</span>
                </div>
                <div class="flex flex-wrap gap-2 text-[11px] font-semibold text-gray-600">
                    <span class="px-2.5 py-1 bg-gray-50 rounded border border-gray-200">JNE Reguler</span>
                    <span class="px-2.5 py-1 bg-gray-50 rounded border border-gray-200">J&amp;T Express</span>
                    <span class="px-2.5 py-1 bg-gray-50 rounded border border-gray-200">SiCepat BEST</span>
                </div>
            </div>
        </div>
        <div class="border-t border-gray-100 py-4 text-center text-xs text-gray-400">
            &copy; 2026 PT TokoNusantara Digital Indonesia. Seluruh hak cipta dilindungi.
        </div>
    </footer>

    <script>
        lucide.createIcons();

        <?php
        // VULN-ID: 6 - DOM XSS melalui jQuery 2.1.4 .html() saat memproses parameter URL ?promo= atau hash #promo=
        ?>
        $(document).ready(function () {
            var params = new URLSearchParams(window.location.search);
            var promoMsg = params.get('promo');
            if (!promoMsg && window.location.hash.indexOf('#promo=') === 0) {
                promoMsg = decodeURIComponent(window.location.hash.substring(7));
            }
            if (promoMsg) {
                var tpl = Handlebars.compile("<span>{{{message}}}</span>");
                $('#promo-banner-dynamic').html(tpl({ message: promoMsg }));
                $('#promo-banner-wrapper').removeClass('hidden');
            }
        });
    </script>
</body>
</html>
