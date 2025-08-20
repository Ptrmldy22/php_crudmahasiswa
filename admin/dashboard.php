<?php
// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../includes/config.php';


 // Mengecek apakah kolom ada dalam tabel
 
function columnExists($conn, $tableName, $columnName) {
    $result = $conn->query("SHOW COLUMNS FROM $tableName LIKE '$columnName'");
    return $result && $result->num_rows > 0;
}
// Validasi login dan role admin
if (!isset($_SESSION['logged_in'])) {
    header("Location: ../login.php?error=session_expired");
    exit;
}

if ($_SESSION['level'] !== 'admin') {
    header("Location: ../unauthorized.php");
    exit;
}

// Fungsi untuk mengecek keberadaan tabel
function tableExists($conn, $tableName) {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result && $result->num_rows > 0;
}

// Data statistik
$stats = [
    'admin' => 0,
    'dosen' => 0,
    'mahasiswa' => 0,
    'total_matkul' => 0,
    'total_tugas' => 0,
    'total_pengumpulan' => 0,
    'active_users' => 0
];

try {
    // Hitung jumlah user per level
    $levels = ['admin', 'dosen', 'mahasiswa'];
    foreach ($levels as $level) {
        $query = "SELECT COUNT(*) as total FROM users WHERE level = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $level);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats[$level] = $result->fetch_assoc()['total'];
        $stmt->close();
    }

    // Hitung total mata kuliah
    if (tableExists($conn, 'mata_kuliah')) {
        $result = $conn->query("SELECT COUNT(*) as total FROM mata_kuliah");
        $stats['total_matkul'] = $result->fetch_assoc()['total'];
    }

    // Hitung total tugas
    if (tableExists($conn, 'tugas')) {
        $result = $conn->query("SELECT COUNT(*) as total FROM tugas");
        $stats['total_tugas'] = $result->fetch_assoc()['total'];
    }

    // Hitung total pengumpulan tugas
    if (tableExists($conn, 'pengumpulan_tugas')) {
        $result = $conn->query("SELECT COUNT(*) as total FROM pengumpulan_tugas");
        $stats['total_pengumpulan'] = $result->fetch_assoc()['total'];
    }

    // Hitung user aktif (7 hari terakhir)
    if (columnExists($conn, 'users', 'last_login')) {
        $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE last_login > DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $stats['active_users'] = $result->fetch_assoc()['total'];
    }

    // Ambil user terbaru
    $query = "SELECT nama, email, level, created_at FROM users ORDER BY created_at DESC LIMIT 5";
    $recent_users = $conn->query($query);

    // Ambil aktivitas sistem jika tabel logs ada
    $system_logs = null;
    if (tableExists($conn, 'system_logs')) {
        $system_logs = $conn->query("SELECT * FROM system_logs ORDER BY timestamp DESC LIMIT 5");
    }

} catch (Exception $e) {
    $error = "Terjadi kesalahan saat mengambil data: " . $e->getMessage();
}

require 'header.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>

    <!-- Favicon -->
    <link rel="icon" href="../assets/img/favicon.ico" type="image/x-icon">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/admin.css"> <!-- ✅ Tambahan yang diminta -->

</head>
<body>
<div class="container mt-4">
    <h2>Dashboard Admin</h2>
    <p class="text-muted">Selamat datang, <?= htmlspecialchars($_SESSION['nama']) ?></p>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <!-- Statistik Cards -->
    <div class="row mb-4">
        <!-- Card Admin -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Admin</h5>
                            <h2><?= $stats['admin'] ?></h2>
                        </div>
                        <i class="fas fa-user-shield fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card Dosen -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Dosen</h5>
                            <h2><?= $stats['dosen'] ?></h2>
                        </div>
                        <i class="fas fa-chalkboard-teacher fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Card Mahasiswa -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Mahasiswa</h5>
                            <h2><?= $stats['mahasiswa'] ?></h2>
                        </div>
                        <i class="fas fa-user-graduate fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Card Mata Kuliah -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Mata Kuliah</h5>
                            <h2><?= $stats['total_matkul'] ?></h2>
                        </div>
                        <i class="fas fa-book fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Baris Kedua Statistik -->
    <div class="row mb-4">
        <!-- Card Tugas -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-secondary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Tugas</h5>
                            <h2><?= $stats['total_tugas'] ?></h2>
                        </div>
                        <i class="fas fa-tasks fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Card Pengumpulan -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Pengumpulan</h5>
                            <h2><?= $stats['total_pengumpulan'] ?></h2>
                        </div>
                        <i class="fas fa-file-upload fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Card User Aktif -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-danger">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">User Aktif</h5>
                            <h2><?= $stats['active_users'] ?></h2>
                        </div>
                        <i class="fas fa-user-check fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Card Persentase -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Pengumpulan/Tugas</h5>
                            <h2>
                                <?= $stats['total_tugas'] > 0 ? 
                                    round(($stats['total_pengumpulan']/$stats['total_tugas'])*100, 2) : 0 ?>%
                            </h2>
                        </div>
                        <i class="fas fa-percentage fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- User Terbaru dan Aktivitas -->
    <div class="row">
        <!-- User Terbaru -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">User Terbaru</h5>
                </div>
                <div class="card-body">
                    <?php if ($recent_users && $recent_users->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>Role</th>
                                        <th>Bergabung</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($user = $recent_users->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div><?= htmlspecialchars($user['nama']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($user['email']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $user['level'] == 'admin' ? 'primary' : 
                                                    ($user['level'] == 'dosen' ? 'success' : 'info')
                                                ?>">
                                                    <?= ucfirst($user['level']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('d M Y', strtotime($user['created_at'])) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted">Belum ada user terdaftar</p>
                    <?php endif; ?>
                    <div class="text-center mt-3">
                        <a href="kelola_user.php" class="btn btn-primary">Kelola User</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Aktivitas Sistem -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">Aktivitas Sistem</h5>
                </div>
                <div class="card-body">
                    <?php if ($system_logs && $system_logs->num_rows > 0): ?>
                        <div class="list-group">
                            <?php while ($log = $system_logs->fetch_assoc()): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between">
                                        <h6 class="mb-1"><?= htmlspecialchars($log['action']) ?></h6>
                                        <small><?= date('H:i', strtotime($log['timestamp'])) ?></small>
                                    </div>
                                    <p class="mb-1"><?= htmlspecialchars($log['description']) ?></p>
                                    <small class="text-muted"><?= date('d M Y', strtotime($log['timestamp'])) ?></small>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted">
                            <?= tableExists($conn, 'system_logs') ? 'Belum ada aktivitas' : 'Tabel log tidak tersedia' ?>
                        </p>
                    <?php endif; ?>
                    <div class="text-center mt-3">
                        <a href="system_logs.php" class="btn btn-secondary">Lihat Semua Log</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require '../includes/footer.php';
?>