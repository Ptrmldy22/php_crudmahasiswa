<?php
require 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Redirect berdasarkan role
switch ($_SESSION['level']) {
    case 'admin':
        header("Location: admin/");
        break;
    case 'dosen':
        header("Location: dosen/");
        break;
    case 'mahasiswa':
        header("Location: mahasiswa/");
        break;
}
?>