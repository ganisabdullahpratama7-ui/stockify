
<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";

// Mengambil seluruh kategori
$query = "SELECT * FROM categories ORDER BY id DESC";
$result = mysqli_query($koneksi, $query);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kategori - Stockify</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1">
</head>

<body>
<div class="app-container">
    <?php include "../../includes/sidebar.php"; ?>
    <main class="main-content">
        <?php include "../../includes/navbar.php"; ?>
        <section class="content">
            <div class="page-heading">
                <h1>Data Kategori</h1>
                <p>Kelola kategori barang inventaris Stockify.</p>
            </div>

            <?php if (isset($_GET['status'])): ?>

                    <?php if ($_GET['status'] === 'success'): ?>

                        <div class="alert-success">
                            Kategori berhasil ditambahkan!
                        </div>
                    
                    <?php elseif ($_GET['status'] === 'updated'): ?>

                        <div class="alert-success">
                            Kategori berhasil diperbarui!
                        </div>

                    <?php elseif ($_GET['status'] === 'deleted'): ?>

                        <div class="alert-success">
                            Kategori berhasil dihapus!
                        </div>
                    
                    <?php elseif ($_GET['status'] === 'in-use'): ?>
                        
                        <div class="alert-error">
                            Kategori tidak dapat dihapus karena masih digunakan oleh barang
                        </div>

                    <?php elseif ($_GET['status'] === 'invalid'): ?>

                        <div class="alert-error">
                            ID kategori tidak valid!
                        </div>

                    <?php elseif ($_GET['status'] === 'notfound'): ?>

                        <div class="alert-error">
                            Kategori tidak ditemukan!
                        </div>

                    <?php elseif ($_GET['status'] === 'error'): ?>

                        <div class="alert-error">
                            Terjadi kesalahan saat menghapus kategori!
                        </div>
                    <?php endif; ?>

            <?php endif; ?>

            <div class="table-card">
                <div class="table-header">
                    <div>
                        <h3>Daftar Kategori</h3>
                        <p>Seluruh kategori barang yang tersedia.</p>
                    </div>
                    <a href="create.php" class="add-btn">
                        + Tambah Kategori
                    </a>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kategori</th>
                                <th>Deskripsi</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($kategori = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td>
                                        <?= htmlspecialchars($kategori['category_name']); ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($kategori['description'] ?? '-'); ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($kategori['created_at']); ?>
                                    </td>
                                    <td>
                                        <a href="edit.php?id=<?= $kategori['id']; ?>"
                                           class="edit-btn">
                                            Edit
                                        </a>
                                        <form action="delete.php" method="POST"
                                              style="display:inline;"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini? Data yang masih digunakan oleh barang tidak dapat dihapus.')">
                                            <input type="hidden" name="id"
                                                   value="<?= $kategori['id']; ?>">
                                            <button type="submit" class="delete-btn">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-data">
                                    Belum ada kategori barang.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>
