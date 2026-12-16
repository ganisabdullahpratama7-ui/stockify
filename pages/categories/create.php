
<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";
require_once "../../includes/activity_logger.php";

$error = "";

// Proses ketika form ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengambil data dari form
    $category_name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Memvalidasi inputan
    if ($category_name === '') {
        $error = "Nama kategori wajib diisi!";
    } else {

        // Memeriksa apakah kategori sudah ada
        $check = mysqli_prepare(
            $koneksi,
            "SELECT id FROM categories WHERE category_name = ?"
        );

        mysqli_stmt_bind_param(
            $check,
            "s",
            $category_name
        );

        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {

            $error = "Kategori tersebut sudah tersedia!";

        } else {

            // Menambahkan kategori
            $query = "INSERT INTO categories
                      (category_name, description)
                      VALUES (?, ?)";

            $stmt = mysqli_prepare($koneksi, $query);

            mysqli_stmt_bind_param(
                $stmt,
                "ss",
                $category_name,
                $description
            );

            if (mysqli_stmt_execute($stmt)) {

                // Mengambil ID admin yang sedang login
                $user_id = getCurrentUserId($koneksi);

                // Mencatat aktivitas CREATE kategori
                if ($user_id) {
                    $activity = "Menambahkan kategori: " . $category_name;

                    if (!logActivity($koneksi, $user_id, $activity)) {
                        error_log("Gagal mencatat aktivitas CREATE kategori.");
                    }
                }

                header("Location: index.php?status=success");
                exit;

            } else {
                $error = "Gagal menambahkan kategori!";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($check);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Tambah Kategori - Stockify</title>
    <link rel="stylesheet"
          href="../../assets/css/style.css?v=1">
</head>
<body>
<div class="app-container">
    <?php include "../../includes/sidebar.php"; ?>
    <main class="main-content">
        <?php include "../../includes/navbar.php"; ?>
        <section class="content">
            <div class="page-heading">
                <h1>Tambah Kategori</h1>
                <p>
                    Tambahkan kategori baru ke inventaris Stockify.
                </p>
            </div>

            <div class="form-card">
                <div class="form-header">
                    <h3>Informasi Kategori</h3>
                    <p>
                        Lengkapi informasi kategori di bawah ini.
                    </p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert-error">
                        <?= htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="category_name">
                            Nama Kategori
                        </label>
                        <input
                            type="text"
                            id="category_name"
                            name="category_name"
                            placeholder="Contoh: Elektronik"
                            value="<?= htmlspecialchars($_POST['category_name'] ?? ''); ?>"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="description">
                            Deskripsi Kategori
                        </label>
                        <textarea
                            id="description"
                            name="description"
                            rows="5"
                            placeholder="Masukkan deskripsi kategori..."
                        ><?= htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <a href="index.php" class="cancel-btn">
                            Batal
                        </a>
                        <button type="submit" class="submit-btn">
                            Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>
</body>
</html>
