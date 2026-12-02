<?php

$active_page = 'stock';
$page_title = 'Kelola Stok';

require_once __DIR__ . '/../layouts/header_admin.php';

$summary = $stockSummary ?? ['habis' => 0, 'segera_restock' => 0, 'menipis' => 0, 'tersedia' => 0, 'total_produk' => count($products ?? [])];
?>

<div class="admin-page-header">
    <h1>Kelola Stok</h1>
    <p>Pantau dan perbarui stok produk BeliLapak.</p>
</div>


<?php if (isset($_GET['status']) && $_GET['status'] === 'updated'): ?>

    <div class="admin-alert-success">
        Stok produk berhasil diperbarui.
    </div>

<?php endif; ?>

<div class="dashboard-grid" style="margin-bottom: 24px;">
    <div class="dashboard-card">
        <div class="dashboard-card-content">
            <span>Stok Habis</span>
            <h3><?= (int) $summary['habis']; ?> Produk</h3>
        </div>
    </div>
    <div class="dashboard-card">
        <div class="dashboard-card-content">
            <span>Segera Restock (&lt; 5)</span>
            <h3><?= (int) $summary['segera_restock']; ?> Produk</h3>
        </div>
    </div>
    <div class="dashboard-card">
        <div class="dashboard-card-content">
            <span>Stok Menipis (5&ndash;10)</span>
            <h3><?= (int) $summary['menipis']; ?> Produk</h3>
        </div>
    </div>
</div>


<div class="admin-card">

    <h3>Daftar Stok Produk</h3>

    <div class="admin-table-wrapper">

        <table class="admin-table">

            <thead>
                <tr>
                    <th>No</th>
                    <th>Gambar</th>
                    <th>Produk</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Terjual (3 Minggu)</th>
                    <th>Rata-rata / Minggu</th>
                    <th>Saran Restock</th>
                    <th>Ubah Stok</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!empty($products)): ?>

                <?php $no = 1; ?>

                <?php foreach ($products as $produk): ?>

                    <tr>

                        <td>
                            <?= $no++; ?>
                        </td>
                        <td>
                        <?php if (!empty($produk['gambar'])): ?>

                            <img
                                src="/BeliLapak/src/static/uploads/uploads/<?= htmlspecialchars($produk['gambar']); ?>"
                                alt="<?= htmlspecialchars($produk['nama_produk']); ?>"
                                class="admin-product-image"
                            >

                            <?php else: ?>

                                <span class="admin-no-image">
                                    Tanpa Gambar
                                </span>

                            <?php endif; ?>
                        </td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($produk['nama_produk']); ?>
                            </strong>
                        </td>

                        <td>
                            Rp<?= number_format(
                                $produk['harga'],
                                0,
                                ',',
                                '.'
                            ); ?>
                        </td>

                        <td>
                            <?= (int) $produk['stok']; ?>
                        </td>

                        <td>
                            <?= (int) ($produk['sales_3w'] ?? 0); ?> unit
                        </td>

                        <td>
                            <?= number_format((float) ($produk['sma3'] ?? 0), 2, ',', '.'); ?> unit
                        </td>

                        <td>
                            <?php if (!empty($produk['saran_restock'])): ?>
                                <strong style="color:#c62828;">+<?= (int) $produk['saran_restock']; ?> unit</strong>
                            <?php else: ?>
                                <span style="color:#666;">Cukup</span>
                            <?php endif; ?>
                        </td>

                        <td>

                            <form
                                action="index.php?action=update_stock"
                                method="POST"
                                class="stock-form"
                            >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $produk['id']; ?>"
                                >

                                <input
                                    type="number"
                                    name="stok"
                                    min="0"
                                    value="<?= (int) $produk['stok']; ?>"
                                    required
                                >

                                <button
                                    type="submit"
                                    class="admin-btn-primary stock-button"
                                >
                                    Simpan
                                </button>

                            </form>

                        </td>

                        <td>

                            <span class="stock-status <?= htmlspecialchars($produk['rule_class'] ?? 'stock-safe', ENT_QUOTES, 'UTF-8'); ?>">
                                <?= htmlspecialchars($produk['rule_status'] ?? 'Tersedia', ENT_QUOTES, 'UTF-8'); ?>
                            </span>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="10" class="admin-empty">
                        Belum ada produk.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


</div>
</main>
</div>

</body>
</html>
