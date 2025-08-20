<?php
session_start();
require '../includes/config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['level'] !== 'admin') {
    header("Location: ../login.php?error=session_expired");
    exit;
}

$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $level = $_POST['level'];

    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET nama=?, email=?, password=?, level=? WHERE id=?");
        $stmt->bind_param("ssssi", $nama, $email, $password, $level, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET nama=?, email=?, level=? WHERE id=?");
        $stmt->bind_param("sssi", $nama, $email, $level, $id);
    }

    if ($stmt->execute()) {
        header("Location: kelola_user.php?success=user_diedit");
    } else {
        echo "Gagal mengupdate user.";
    }
}

require 'header.php';
?>

<div class="container mt-4">
    <h2>Edit User</h2>
    <form method="POST">
        <div class="mb-3">
            <label>Nama</label>
            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required>
        </div>
        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
        <div class="mb-3">
            <label>Password (kosongkan jika tidak diubah)</label>
            <input type="password" name="password" class="form-control">
        </div>
        <div class="mb-3">
            <label>Level</label>
            <select name="level" class="form-control" required>
                <option value="admin" <?= $user['level'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="user" <?= $user['level'] === 'user' ? 'selected' : '' ?>>User</option>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
        <a href="kelola_user.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>

<?php require '../includes/footer.php';; ?>
