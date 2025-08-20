<?php
session_start();
require '../includes/config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['level'] !== 'admin') {
    header("Location: ../login.php?error=session_expired");
    exit;
}

$id = $_GET['id'];

// Jangan hapus diri sendiri
if ($_SESSION['user_id'] == $id) {
    header("Location: kelola_user.php?error=tidak_bisa_hapus_diri_sendiri");
    exit;
}

$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: kelola_user.php?success=user_dihapus");
} else {
    echo "Gagal menghapus user.";
}
