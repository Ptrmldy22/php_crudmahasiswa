<?php
session_start();
require '../includes/config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['level'] !== 'admin') {
    header("Location: ../login.php?error=session_expired");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $level = $_POST['level'];

    $stmt = $conn->prepare("INSERT INTO users (nama, email, password, level) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nama, $email, $password, $level);

    if ($stmt->execute()) {
        header("Location: kelola_user.php?success=user_ditambahkan");
    } else {
        echo "Gagal menambahkan user.";
    }
}
require 'header.php';
?>

<div class="container mt-4">
    <h2>Tambah User</h2>
    <form method="POST">
        <div class="mb-3">
            <label>Nama</label>
            <input type="text" name="nama" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Level</label>
            <select name="level" class="form-control" required>
                <option value="admin">Admin</option>
                <option value="user">User</option>
            </select>
        </div>
        <button class="btn btn-success" type="submit">Simpan</button>
        <a href="kelola_user.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>

<?php require '../includes/footer.php'; ?>
