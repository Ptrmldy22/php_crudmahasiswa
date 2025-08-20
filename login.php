<?php
// Aktifkan error reporting untuk development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Mulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'includes/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'], $_POST['password'])) {
    // Bersihkan input
    $email = $conn->real_escape_string(trim($_POST['email']));
    $password = $_POST['password'];
    

    try {
        // Query database dengan prepared statement (termasuk NRP)
        $stmt = $conn->prepare("SELECT id, email, password, level, nama, nrp FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("s", $email);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verifikasi password
            if (password_verify($password, $user['password'])) {
                // Regenerate session ID untuk keamanan
                session_regenerate_id(true);
                
                // Set session variables (termasuk NRP)
                $_SESSION = [
                    'user_id' => $user['id'],
                    'email' => $user['email'],
                    'level' => $user['level'],
                    'nama' => $user['nama'],
                    'nrp' => $user['nrp'], // Kolom NRP ditambahkan
                    'logged_in' => true,
                    'last_activity' => time()
                ];
                
                // Tentukan redirect berdasarkan level
                $redirect = match($user['level']) {
                    'admin' => 'admin/dashboard.php',
                    'dosen' => 'dosen/dashboard.php',
                    'mahasiswa' => 'mahasiswa/dashboard.php',
                    default => 'login.php?error=invalid_level'
                };
                
                // Pastikan tidak ada output sebelum header
                if (ob_get_contents()) ob_end_clean();
                
                // Redirect
                header("Location: $redirect");
                exit;
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Email atau level tidak ditemukan!";
        }
        
        $stmt->close();
    } catch (Exception $e) {
        $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
        error_log("Login Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <!-- Load CSS Eksternal -->
    <link rel="stylesheet" href="assets/css/login-style.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
<div class="welcome-section">
    <img src="assets/img/elemen (3).png" class="welcome-image" alt="Welcome Image">
     <h1>WELCOME TO E-LEARNING</h1>
        <p>Please login to access your courses and learning materials</p>
</div>

    <div class="login-section">
        <h2 style="text-align: left; margin-top: 25px; color: #7f6ee9;">LOGIN</h2>

        
        <?php if(!empty($error)): ?>
            <div class="error-msg">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email</label>
                <div class="input-with-icon">
                    <i class="fas fa-user"></i>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-with-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
            </div>
            
            <button type="submit" class="login-btn">
                LOGIN
            </button>
        </form>
        
        <div class="register-link">
            Don't have an account? <a href="register.php">Sign Up</a>
        </div>
    </div>
</div>
    </div>
</body>
</html>