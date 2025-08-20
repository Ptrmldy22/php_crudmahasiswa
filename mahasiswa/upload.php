<?php 
require '../includes/config.php';

// 1. Cek Role
if ($_SESSION['level'] != 'mahasiswa') {
    redirect('../login.php');
}

// 2. Proses Upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['tugas'])) {
    $filename = uniqid() . '-' . $_FILES['tugas']['name'];
    $target = '../uploads/' . $filename;

    // 3. Simpan File
    if (move_uploaded_file($_FILES['tugas']['tmp_name'], $target)) {
        $conn->query("INSERT INTO dokumen (user_id, nama_file) VALUES ({$_SESSION['user_id']}, '$filename')");
        $success = "File berhasil diupload!";
    } else {
        $error = "Gagal upload file!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard Mahasiswa</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <header>
        <h1>Halaman Mahasiswa</h1>
        <a href="../logout.php" class="logout">Logout</a>
    </header>
    
    <div class="container">
        <?php if(isset($success)): ?>
            <p class="success"><?= $success ?></p>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <h3>Upload Tugas</h3>
            <input type="file" name="tugas" required>
            <button type="submit">Kirim</button>
        </form>
    </div>
</body>
</html>