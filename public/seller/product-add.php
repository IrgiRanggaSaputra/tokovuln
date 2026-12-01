<?php
$sellerNav = 'product-add';
$sellerTitle = 'Tambah Produk Baru';
require_once __DIR__ . '/../../src/views/seller_layout.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$successMsg = null;
$uploadedUrl = null;
$errorMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 1);
    $price = (float) ($_POST['price'] ?? 0);
    $stock = (int) ($_POST['stock'] ?? 10);
    $weight = (int) ($_POST['weight_gram'] ?? 500);
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || $price <= 0) {
        $errorMsg = 'Nama produk dan harga wajib diisi dengan benar.';
    } elseif (empty($_FILES['image']['name'])) {
        $errorMsg = 'Silakan pilih file gambar produk untuk diunggah.';
    } else {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $clientMime = $_FILES['image']['type'] ?? '';

        // VULN-ID: 5 - Unrestricted File Upload (MIME Spoofing: hanya memeriksa $_FILES['image']['type'] dari request klien tanpa validasi ekstensi atau magic bytes)
        if (!in_array($clientMime, $allowedMimes, true)) {
            $errorMsg = "Format file ditolak ({$clientMime}). Hanya menerima MIME image/jpeg atau image/png.";
        } else {
            $uploadDir = __DIR__ . '/../uploads/products/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            // Mempertahankan nama & ekstensi asli file yang diunggah
            $cleanOriginal = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['image']['name']));
            $targetFilename = 'prod_' . time() . '_' . $cleanOriginal;
            $targetPath = $uploadDir . $targetFilename;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $uploadedUrl = '/uploads/products/' . $targetFilename;
                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name)) . '-' . random_int(100, 999);

                $ins = $pdo->prepare("
                    INSERT INTO products (store_id, category_id, name, slug, price, stock, image_url, gallery_json, variants_json, specs_json, description, weight_gram)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    $activeStore['id'],
                    $categoryId,
                    $name,
                    $slug,
                    $price,
                    $stock,
                    $uploadedUrl,
                    json_encode([$uploadedUrl]),
                    json_encode(['Standar']),
                    json_encode(['Kondisi' => 'Baru', 'Garansi' => 'Toko Resmi']),
                    $description,
                    $weight,
                ]);
                $successMsg = 'Produk baru berhasil diterbitkan ke katalog!';
            } else {
                $errorMsg = 'Gagal memindahkan file ke direktori penyimpanan server.';
            }
        }
    }
}
?>

<div class="max-w-3xl bg-white rounded-2xl border border-gray-200 shadow-sm p-6 md:p-8 space-y-6">
    <div class="border-b border-gray-100 pb-4">
        <h2 class="text-base font-extrabold text-gray-900">Formulir Tambah Produk &amp; Unggah Foto Lokal</h2>
        <p class="text-xs text-gray-500 mt-0.5">Unggah foto asli produk Anda untuk meningkatkan kepercayaan pembeli.</p>
    </div>

    <?php if ($successMsg): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-xs space-y-1.5">
            <p class="font-extrabold"><?= e($successMsg) ?></p>
            <?php if ($uploadedUrl): ?>
                <p>Lokasi File Gambar: <a href="<?= e($uploadedUrl) ?>" target="_blank" class="font-mono underline font-bold"><?= e($uploadedUrl) ?></a></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl text-xs font-semibold">
            <?= e($errorMsg) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/seller/product-add.php" enctype="multipart/form-data" class="space-y-4 text-xs">
        <div>
            <label class="block font-bold text-gray-700 mb-1">Nama Produk Lengkap</label>
            <input type="text" name="name" required placeholder="Contoh: Earbuds TWS Bluetooth 5.3 Noise Cancelling"
                   class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block font-bold text-gray-700 mb-1">Kategori</label>
                <select name="category_id" class="w-full px-3.5 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl">
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-gray-700 mb-1">Harga Jual (Rp)</label>
                <input type="number" name="price" required min="100" placeholder="299000"
                       class="w-full px-3.5 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl">
            </div>
            <div>
                <label class="block font-bold text-gray-700 mb-1">Stok Tersedia</label>
                <input type="number" name="stock" required min="1" value="20"
                       class="w-full px-3.5 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl">
            </div>
        </div>

        <div>
            <label class="block font-bold text-gray-700 mb-1">Foto Utama Produk (JPEG / PNG)</label>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required
                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-dashed border-gray-300 rounded-xl text-xs file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-emerald-600 file:text-white file:font-bold">
            <p class="text-[11px] text-gray-400 mt-1">Maksimal ukuran file 10 MB. File disimpan langsung ke folder publik katalog toko.</p>
        </div>

        <div>
            <label class="block font-bold text-gray-700 mb-1">Deskripsi &amp; Kelengkapan Paket</label>
            <textarea name="description" rows="4" required placeholder="Tuliskan keunggulan produk, spesifikasi, dan ketentuan garansi..."
                      class="w-full px-4 py-2.5 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600"></textarea>
        </div>

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm transition shadow-sm">
                Simpan &amp; Terbitkan Produk
            </button>
            <a href="/seller/products.php" class="px-4 py-3 rounded-xl text-gray-500 font-bold hover:bg-gray-100">Batal</a>
        </div>
    </form>
</div>

<?php render_seller_footer(); ?>
