<?php
$adminNav = 'moderation';
$adminTitle = 'Moderasi Konten & Ulasan Produk';
require_once __DIR__ . '/../../src/views/admin_layout.php';

$modMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $revId = (int) ($_POST['review_id'] ?? 0);
    $act = $_POST['action'] ?? '';

    if ($act === 'approve') {
        $pdo->prepare("UPDATE reviews SET status = 'approved', is_reported = 0 WHERE id = ?")->execute([$revId]);
        $modMsg = 'Ulasan disetujui dan tanda laporan dihapus.';
    } elseif ($act === 'hide') {
        $pdo->prepare("UPDATE reviews SET status = 'hidden' WHERE id = ?")->execute([$revId]);
        $modMsg = 'Ulasan berhasil disembunyikan dari halaman publik.';
    } elseif ($act === 'delete') {
        $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$revId]);
        $modMsg = 'Ulasan dihapus permanen.';
    }
}

$reviews = $pdo->query("
    SELECT r.*, p.name AS product_name, u.name AS user_name, u.email AS user_email
    FROM reviews r
    JOIN products p ON r.product_id = p.id
    JOIN users u ON r.user_id = u.id
    ORDER BY r.is_reported DESC, r.id DESC
    LIMIT 40
")->fetchAll();
?>

<div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex items-center justify-between text-xs text-emerald-900">
    <div class="flex items-center gap-2.5">
        <i data-lucide="bot" class="w-5 h-5 text-emerald-600 shrink-0"></i>
        <span><strong>Antrean Peninjauan Otomatis &amp; Manual:</strong> Tim Moderator Admin meninjau seluruh ulasan terbaru dan ulasan yang dilaporkan secara berkala di halaman ini.</span>
    </div>
    <span class="px-2.5 py-1 rounded-lg bg-white border border-emerald-200 font-bold text-emerald-700 shrink-0">
        Total Tampil: <?= count($reviews) ?>
    </span>
</div>

<?php if ($modMsg): ?>
    <div class="bg-slate-900 text-white px-4 py-3 rounded-xl text-xs font-bold">
        <?= e($modMsg) ?>
    </div>
<?php endif; ?>

<div class="space-y-3">
    <?php foreach ($reviews as $rv): ?>
        <div class="bg-white rounded-2xl border <?= $rv['is_reported'] ? 'border-rose-300 ring-1 ring-rose-100' : 'border-gray-200' ?> shadow-sm p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2">
                    <?php if ($rv['is_reported']): ?>
                        <span class="px-2 py-0.5 rounded bg-rose-600 text-white text-[10px] font-extrabold">DILAPORKAN</span>
                    <?php endif; ?>
                    <span class="font-extrabold text-gray-900"><?= e($rv['user_name']) ?></span>
                    <span class="text-gray-400">(<?= e($rv['user_email']) ?>)</span>
                    <span class="text-amber-400 font-bold">★ <?= (int) $rv['rating'] ?></span>
                </div>
                <span class="text-gray-400 text-[11px]"><?= date('d M Y H:i:s', strtotime($rv['created_at'])) ?></span>
            </div>

            <p class="text-xs text-emerald-700 font-semibold">
                Produk: <a href="/product.php?id=<?= (int) $rv['product_id'] ?>" target="_blank" class="hover:underline"><?= e($rv['product_name']) ?></a>
            </p>

            <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200 text-sm text-gray-800">
                <?php
                // VULN-ID: 10 - Stored XSS tereksekusi di browser Admin / Admin Bot saat halaman moderasi dirender
                echo $rv['comment'];
                ?>
            </div>

            <div class="flex items-center justify-between pt-1 text-xs">
                <span class="text-[11px] text-gray-400">Status saat ini: <strong><?= e($rv['status']) ?></strong></span>
                <form method="POST" action="/admin/moderation.php" class="flex items-center gap-2">
                    <input type="hidden" name="review_id" value="<?= (int) $rv['id'] ?>">
                    <button type="submit" name="action" value="approve"
                            class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">Setujui</button>
                    <button type="submit" name="action" value="hide"
                            class="px-3 py-1.5 rounded-lg bg-amber-100 text-amber-800 font-bold hover:bg-amber-200">Sembunyikan</button>
                    <button type="submit" name="action" value="delete"
                            class="px-3 py-1.5 rounded-lg bg-rose-100 text-rose-700 font-bold hover:bg-rose-200">Hapus</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php render_admin_footer(); ?>
