<?php

$active_page = 'products';
$page_title = 'Kelola Produk';

require_once __DIR__ . '/../layouts/header_admin.php';

$isEditing = !empty($editProduct);
$formAction = $isEditing
    ? 'index.php?action=update_product&id=' . (int) $editProduct['id']
    : 'index.php?action=store_product';

?>

<div class="admin-page-header">
    <h1>Kelola Produk</h1>
    <p>Tambah, ubah, dan hapus produk yang tersedia di BeliLapak.</p>
</div>

<?php if (isset($_GET['status'])): ?>
    <?php
    $statusMessages = [
        'success' => 'Produk baru berhasil ditambahkan.',
        'updated' => 'Data produk berhasil diperbarui.',
        'deleted' => 'Produk berhasil dihapus.'
    ];
    $msg = $statusMessages[$_GET['status']] ?? '';
    ?>
    <?php if ($msg !== ''): ?>
        <div class="admin-alert-success">
            <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="admin-alert-success" style="background:#ffebee; color:#c62828;">
        <?= $_GET['error'] === 'not_found' ? 'Produk tidak ditemukan.' : 'Data produk tidak valid. Pastikan semua kolom wajib terisi.'; ?>
    </div>
<?php endif; ?>

<!-- TAMBAH / EDIT PRODUK -->
<div class="admin-card">

    <h3><?= $isEditing ? 'Ubah Produk #' . (int) $editProduct['id'] : 'Tambah Produk Baru'; ?></h3>

    <form
        action="<?= $formAction; ?>"
        method="POST"
        enctype="multipart/form-data"
        class="admin-product-form"
    >
        <?php if ($isEditing): ?>
            <input type="hidden" name="id" value="<?= (int) $editProduct['id']; ?>">
        <?php endif; ?>

        <div class="admin-form-grid">

            <div class="admin-form-group admin-form-full">
                <label>Nama Produk</label>

                <input
                    type="text"
                    name="nama_produk"
                    placeholder="Masukkan nama produk"
                    value="<?= htmlspecialchars($editProduct['nama_produk'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    required
                >
            </div>


            <div class="admin-form-group admin-form-full">
                <label>Deskripsi Produk</label>

                <textarea
                    name="deskripsi"
                    rows="4"
                    placeholder="Masukkan deskripsi produk"
                    required
                ><?= htmlspecialchars($editProduct['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>


            <div class="admin-form-group">
                <label>Harga (Rp)</label>

                <input
                    type="number"
                    name="harga"
                    placeholder="Contoh: 150000"
                    min="0"
                    value="<?= $isEditing ? (int) $editProduct['harga'] : ''; ?>"
                    required
                >
            </div>


            <div class="admin-form-group">
                <label>Stok</label>

                <input
                    type="number"
                    name="stok"
                    placeholder="Masukkan stok"
                    min="0"
                    value="<?= $isEditing ? (int) $editProduct['stok'] : ''; ?>"
                    required
                >
            </div>


            <div class="admin-form-group">
                <label>Berat (Gram)</label>

                <input
                    type="number"
                    name="berat_gram"
                    placeholder="Contoh: 500"
                    min="0"
                    value="<?= $isEditing ? (int) $editProduct['berat_gram'] : ''; ?>"
                    required
                >
            </div>


            <div class="admin-form-group">
                <label>Gambar Produk <?= $isEditing ? '(Opsional, kosongkan jika tidak diubah)' : ''; ?></label>

                <input
                    type="file"
                    name="gambar"
                    accept="image/*"
                >
                <?php if ($isEditing && !empty($editProduct['gambar'])): ?>
                    <small style="margin-top:6px; color:#666;">
                        Gambar saat ini: <?= htmlspecialchars($editProduct['gambar'], ENT_QUOTES, 'UTF-8'); ?>
                    </small>
                <?php endif; ?>
            </div>

        </div>


        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <button
                type="submit"
                class="admin-btn-primary"
            >
                <?= $isEditing ? 'Simpan Perubahan' : 'Simpan Produk'; ?>
            </button>
            <?php if ($isEditing): ?>
                <a
                    href="index.php?action=manage_products"
                    class="admin-btn-danger"
                    style="margin-top:20px; padding:12px 18px; background:#f3f4f6; color:#333; font-size:14px;"
                >
                    Batal Edit
                </a>
            <?php endif; ?>
        </div>

    </form>

</div>


<!-- DAFTAR PRODUK -->
<div class="admin-card">

    <h3>Daftar Produk</h3>

    <div class="admin-table-wrapper">

        <table class="admin-table">

            <thead>
                <tr>
                    <th>No</th>
                    <th>Gambar</th>
                    <th>Nama Produk</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Berat</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!empty($products)): ?>

                <?php
                $no = 1;
                foreach ($products as $row):
                ?>

                    <tr>

                        <td>
                            <?= $no++; ?>
                        </td>


                        <td>

                            <?php if (!empty($row['gambar'])): ?>

                                <img
                                    src="/BeliLapak/src/static/uploads/uploads/<?= htmlspecialchars($row['gambar']); ?>"
                                    alt="<?= htmlspecialchars($row['nama_produk']); ?>"
                                    class="admin-product-image"
                                >

                            <?php else: ?>

                                <span class="admin-no-image">
                                    Tanpa Gambar
                                </span>

                            <?php endif; ?>

                        </td>


                        <td>
                            <?= htmlspecialchars($row['nama_produk']); ?>
                        </td>


                        <td>
                            Rp<?= number_format(
                                $row['harga'],
                                0,
                                ',',
                                '.'
                            ); ?>
                        </td>


                        <td>
                            <?= htmlspecialchars($row['stok']); ?>
                        </td>

                        <td>
                            <?= (int) ($row['berat_gram'] ?? 0); ?> g
                        </td>


                        <td>
                            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                <a
                                    href="index.php?action=edit_product&id=<?= (int) $row['id']; ?>"
                                    class="admin-btn-danger"
                                    style="background:#e3f2fd; color:#1565c0;"
                                >
                                    Ubah
                                </a>
                                <a
                                    href="index.php?action=delete_product&id=<?= (int) $row['id']; ?>"
                                    class="admin-btn-danger"
                                    onclick="return confirm('Yakin ingin menghapus produk ini?');"
                                >
                                    Hapus
                                </a>
                            </div>
                        </td>

                    </tr>

                <?php endforeach; ?>


            <?php else: ?>

                <tr>
                    <td
                        colspan="7"
                        class="admin-empty"
                    >
                        Belum ada produk yang ditambahkan.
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
