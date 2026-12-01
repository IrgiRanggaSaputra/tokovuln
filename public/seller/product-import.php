<?php
$sellerNav = 'product-import';
$sellerTitle = 'Import Katalog dari URL Eksternal';
require_once __DIR__ . '/../../src/views/seller_layout.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();
$fetchResult = null;
$importSuccess = null;
$importError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'preview';
    $remoteUrl = trim($_POST['image_url'] ?? '');

    if ($remoteUrl === '') {
        $importError = 'Masukkan URL gambar atau endpoint katalog eksternal terlebih dahulu.';
    } else {
        // VULN-ID: 3 - SSRF pada Fitur Import Gambar Produk (menggunakan curl tanpa memblokir 127.0.0.1, 172.x.x.x, atau hostname internal-service)
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $remoteUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 4,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'TokoNusantara-CatalogImporter/2.4',
        ]);
        $rawContent = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($rawContent === false) {
            $importError = "Gagal mengambil URL ({$remoteUrl}): {$curlErr}";
        } else {
            $isImage = stripos($contentType, 'image/') === 0;
            $savedLocalUrl = null;

            if ($mode === 'save_product') {
                $name = trim($_POST['name'] ?? 'Produk Import Eksternal');
                $catId = (int) ($_POST['category_id'] ?? 1);
                $price = max(1000, (float) ($_POST['price'] ?? 150000));
                $stock = max(1, (int) ($_POST['stock'] ?? 15));
                $desc = trim($_POST['description'] ?? 'Produk hasil sinkronisasi katalog eksternal.');

                $uploadDir = __DIR__ . '/../uploads/products/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $fname = 'import_' . time() . '_' . random_int(100, 999) . '.jpg';
                file_put_contents($uploadDir . $fname, $rawContent);
                $savedLocalUrl = '/uploads/products/' . $fname;

                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name)) . '-' . random_int(100, 999);
                $ins = $pdo->prepare("
                    INSERT INTO products (store_id, category_id, name, slug, price, stock, image_url, gallery_json, variants_json, specs_json, description)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, '[\"Standar\"]', '{\"Sumber\":\"Import Katalog\"}', ?)
                ");
                $ins->execute([
                    $activeStore['id'],
                    $catId,
                    $name,
                    $slug,
                    $price,
                    $stock,
                    $savedLocalUrl,
                    json_encode([$savedLocalUrl]),
                    $desc,
                ]);
                $importSuccess = "Produk '{$name}' berhasil diimpor dan disimpan di {$savedLocalUrl}";
            }

            $fetchResult = [
                'url'          => $remoteUrl,
                'http_code'    => $httpCode,
                'content_type' => $contentType ?: 'unknown',
                'byte_length'  => strlen($rawContent),
                'is_image'     => $isImage,
                'base64_data'  => $isImage ? ('data:' . $contentType . ';base64,' . base64_encode($rawContent)) : null,
                'raw_preview'  => substr($rawContent, 0, 4096),
            ];
        }
    }
}
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Left Form (7 cols) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 md:p-8 space-y-5">
        <div class="border-b border-gray-100 pb-4">
            <h2 class="text-base font-extrabold text-gray-900">Import Katalog &amp; Gambar dari URL Eksternal</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Tarik gambar produk atau feed katalog JSON langsung dari server pemasok / CDN eksternal milik toko Anda.
            </p>
        </div>

        <?php if ($importSuccess): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-xs font-bold">
                <?= e($importSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if ($importError): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl text-xs font-semibold">
                <?= e($importError) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="/seller/product-import.php" class="space-y-4 text-xs">
            <div>
                <label class="block font-bold text-gray-700 mb-1">URL Gambar / Endpoint Sumber Katalog</label>
                <input type="text" name="image_url" required
                       value="<?= e($_POST['image_url'] ?? 'https://images.unsplash.com/photo-1546435770-a3e426bf472b?auto=format&fit=crop&w=600&q=80') ?>"
                       placeholder="https://cdn.supplier.com/produk-1.jpg"
                       class="w-full px-4 py-2.5 text-sm font-mono bg-gray-50 border border-gray-300 rounded-xl focus:outline-none focus:bg-white focus:border-emerald-600">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Nama Produk</label>
                    <input type="text" name="name" value="<?= e($_POST['name'] ?? 'Headset Studio Wireless Pro') ?>"
                           class="w-full px-3.5 py-2 bg-gray-50 border border-gray-300 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Kategori</label>
                    <select name="category_id" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-300 rounded-xl text-xs">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Harga (Rp)</label>
                    <input type="number" name="price" value="<?= e($_POST['price'] ?? '899000') ?>"
                           class="w-full px-3.5 py-2 bg-gray-50 border border-gray-300 rounded-xl text-xs">
                </div>
            </div>

            <div>
                <label class="block font-bold text-gray-700 mb-1">Deskripsi Singkat</label>
                <textarea name="description" rows="2"
                          class="w-full px-3.5 py-2 bg-gray-50 border border-gray-300 rounded-xl text-xs"><?= e($_POST['description'] ?? 'Produk original bergaransi resmi 12 bulan.') ?></textarea>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" name="mode" value="preview"
                        class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition">
                    Uji Koneksi &amp; Preview URL
                </button>
                <button type="submit" name="mode" value="save_product"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shadow-sm">
                    Unduh Gambar &amp; Terbitkan Produk
                </button>
            </div>
        </form>
    </div>

    <!-- Right Inspector / Preview Panel (5 cols) -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
        <h3 class="text-sm font-extrabold text-gray-800">Hasil Pengambilan URL Server</h3>

        <?php if (!$fetchResult): ?>
            <div class="py-10 text-center text-xs text-gray-400 space-y-2">
                <i data-lucide="globe" class="w-10 h-10 mx-auto text-gray-300"></i>
                <p>Klik <strong>Uji Koneksi &amp; Preview URL</strong> untuk melihat pratinjau gambar atau respons metadata dari URL tujuan.</p>
            </div>
        <?php else: ?>
            <div class="space-y-3 text-xs">
                <div class="bg-gray-50 rounded-xl p-3 border border-gray-200 space-y-1 font-mono text-[11px]">
                    <p><strong>HTTP Status :</strong> <?= (int) $fetchResult['http_code'] ?></p>
                    <p><strong>Content-Type:</strong> <?= e($fetchResult['content_type']) ?></p>
                    <p><strong>Ukuran Data :</strong> <?= number_format((int) $fetchResult['byte_length']) ?> bytes</p>
                </div>

                <?php if ($fetchResult['is_image'] && $fetchResult['base64_data']): ?>
                    <div class="rounded-xl overflow-hidden border border-gray-200 bg-gray-100">
                        <img src="<?= e($fetchResult['base64_data']) ?>" alt="Preview" class="w-full max-h-72 object-contain">
                    </div>
                <?php else: ?>
                    <div>
                        <p class="font-bold text-gray-700 mb-1">Respons Mentah Server Tujuan (Non-Image / Feed):</p>
                        <pre class="bg-slate-900 text-emerald-300 p-4 rounded-xl text-[11px] font-mono overflow-x-auto max-h-80"><?= e($fetchResult['raw_preview']) ?></pre>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php render_seller_footer(); ?>
