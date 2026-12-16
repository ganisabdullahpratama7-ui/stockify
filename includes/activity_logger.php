<?php
function logActivity($koneksi, $user_id, $activity)
{
    $query = "INSERT INTO activity_logs (user_id, activity)
              VALUES (?, ?)";

    $stmt = mysqli_prepare($koneksi, $query);

    if (!$stmt) {
        error_log("Gagal menyiapkan log aktivitas: " . mysqli_error($koneksi));
        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        "is",
        $user_id,
        $activity
    );

    $success = mysqli_stmt_execute($stmt);

    if (!$success) {
        error_log("Gagal menyimpan log aktivitas: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);
    return $success;
}


function getCurrentUserId($koneksi)
{
    if (empty($_SESSION['username'])) {
        return false;
    }

    $username = $_SESSION['username'];

    $query = mysqli_prepare(
        $koneksi,
        "SELECT id FROM users WHERE username = ?"
    );

    if (!$query) {
        return false;
    }

    mysqli_stmt_bind_param($query, "s", $username);
    mysqli_stmt_execute($query);

    $result = mysqli_stmt_get_result($query);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($query);

    return $user ? (int) $user['id'] : false;
}

?>