<?php
require 'includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize inputs
    $email = $conn->real_escape_string($_POST['email']);
    $nama = $conn->real_escape_string($_POST['nama']);
    $level = $conn->real_escape_string($_POST['level']);
    $raw_password = $_POST['password'];
    $nomor_identitas = $conn->real_escape_string($_POST['nomor_identitas']);
    
    // Generate username from email
    $username = strtok($email, '@');
    
    // Validate inputs
    if (empty($email) || empty($nama) || empty($level) || empty($raw_password) || empty($nomor_identitas)) {
        $error = "Semua field harus diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } elseif (strlen($raw_password) < 8) {
        $error = "Password harus minimal 8 karakter!";
    } elseif ($level === 'dosen' && !preg_match('/^[0-9]{18}$/', $nomor_identitas)) {
        $error = "NIP harus terdiri dari 18 digit angka!";
    } elseif ($level === 'mahasiswa' && !preg_match('/^[0-9]{10}$/', $nomor_identitas)) {
        $error = "NRP harus terdiri dari 10 digit angka!";
    } else {
        // Create password hash
        $password_hash = password_hash($raw_password, PASSWORD_DEFAULT);
        
        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            // Insert new user
            if ($level === 'dosen') {
                $stmt = $conn->prepare("INSERT INTO users (email, username, password, nama, level, nip) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $email, $username, $password_hash, $nama, $level, $nomor_identitas);
            } else {
                $stmt = $conn->prepare("INSERT INTO users (email, username, password, nama, level, nrp) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $email, $username, $password_hash, $nama, $level, $nomor_identitas);
            }
            
            if ($stmt->execute()) {
                $success = "Registrasi berhasil! Silakan login.";
                // Clear form
                $_POST = array();
            } else {
                $error = "Registrasi gagal: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - eLearning</title>
    <!-- Load CSS -->
    <link rel="stylesheet" href="assets/css/regis.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="registration-container">
        <div class="registration-header">
            <h2>Buat Akun Baru</h2>
            <p>Bergabunglah dengan sistem eLearning kami</p>
        </div>
        
        <div class="registration-form">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" class="form-control" id="nama" name="nama" 
                           value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password (minimal 8 karakter)</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label id="label-nomor">NRP</label>
                    <input type="text" class="form-control" id="nomor_identitas" name="nomor_identitas" 
                           placeholder="Masukkan NRP" 
                           value="<?= isset($_POST['nomor_identitas']) ? htmlspecialchars($_POST['nomor_identitas']) : '' ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="level-selector">Tipe Pengguna</label>
                    <select class="form-control" id="level-selector" name="level" required>
                        <option value="">Pilih Tipe Pengguna</option>
                        <option value="mahasiswa" <?= (isset($_POST['level']) && $_POST['level'] == 'mahasiswa') ? 'selected' : '' ?>>Mahasiswa</option>
                        <option value="dosen" <?= (isset($_POST['level']) && $_POST['level'] == 'dosen') ? 'selected' : '' ?>>Dosen</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn">Daftar</button>
                </div>
            </form>
            
            <div class="login-link">
                Sudah punya akun? <a href="login.php">Login disini</a>
            </div>
        </div>
    </div>

    <script>
        // Script untuk mengubah label dan placeholder berdasarkan level user
        document.getElementById('level-selector').addEventListener('change', function() {
            const label = document.getElementById('label-nomor');
            const input = document.getElementById('nomor_identitas');
            
            if (this.value === 'dosen') {
                label.textContent = 'NIP';
                input.placeholder = 'Masukkan NIP (18 digit)';
            } else {
                label.textContent = 'NRP';
                input.placeholder = 'Masukkan NRP (10 digit)';
            }
        });
    </script>
</body>
</html>