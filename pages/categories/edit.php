
<?php

require_once "../../config/koneksi.php";
require_once "../../includes/auth_check.php";
require_once "../../includes/activity_logger.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: index.php");
    exit;
}

// Mengambil data kategori berdasarkan ID
$query = "SELECT * FROM categories WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$kategori = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Jika kategori tidak ditemukan
if (!$kategori) {
    header("Location: index.php");
    exit;
}

$error = "";

// Memproses form UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $category_name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Validasi nama kategori
    if ($category_name === '') {
        $error = "Nama kategori wajib diisi!";
    } else {

        // Memeriksa kategori yang duplikat
        $check = mysqli_prepare(
            $koneksi,
            "SELECT id FROM categories
             WHERE category_name = ? AND id != ?"
        );

        mysqli_stmt_bind_param(
            $check,
            "si",
            $category_name,
            $id
        );

        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {

            $error = "Nama kategori sudah digunakan!";

        } else {

            // Menjalankan UPDATE
            $update = mysqli_prepare(
                $koneksi,
                "UPDATE categories
                 SET category_name = ?, description = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "ssi",
                $category_name,
                $description,
                $id
            );

            if (mysqli_stmt_execute($update)) {

                // Mengambil ID admin yang sedang login
                $user_id = getCurrentUserId($koneksi);

                // Mencatat aktivitas UPDATE kategori
                if ($user_id) {

                    $activity = "Memperbarui kategori: " .
                                $kategori['category_name'] .
                                " menjadi " . $category_name;

                    if (!logActivity($koneksi, $user_id, $activity)) {
                        error_log("Gagal mencatat aktivitas UPDATE kategori.");
                    }
                }

                header("Location: index.php?status=updated");
                exit;

            } else {
                $error = "Gagal memperbarui kategori!";
            }

            mysqli_stmt_close($update);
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

    <title>Edit Kategori - Stockify</title>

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
                <h1>Edit Kategori</h1>

                <p>
                    Perbarui informasi kategori inventaris.
                </p>
            </div>

            <div class="form-card">

                <div class="form-header">
                    <h3>Informasi Kategori</h3>

                    <p>
                        Ubah informasi kategori sesuai kebutuhan.
                    </p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert-error">
                        <?= htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST"
                      action="edit.php?id=<?= $id; ?>">

                    <div class="form-group">

                        <label for="category_name">
                            Nama Kategori
                        </label>

                        <input
                            type="text"
                            id="category_name"
                            name="category_name"
                            value="<?= htmlspecialchars(
                                $_POST['category_name'] ?? $kategori['category_name']
                            ); ?>"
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
                        ><?= htmlspecialchars(
                            $_POST['description'] ?? $kategori['description'] ?? ''
                        ); ?></textarea>

                    </div>

                    <div class="form-actions">

                        <a href="index.php" class="cancel-btn">
                            Batal
                        </a>

                        <button type="submit" class="submit-btn">
                            Update Kategori
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

</body>
</html>
