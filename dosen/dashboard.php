<?php
// Pastikan session sudah dimulai dan user sudah login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../includes/config.php';

// Validasi role dan login
if (!isset($_SESSION['logged_in'])) {
    header("Location: ../login.php?error=session_expired");
    exit;
}

if ($_SESSION['level'] !== 'dosen') {
    header("Location: ../unauthorized.php");
    exit;
}

// Ambil data dosen
$dosen_id = $_SESSION['user_id'];
$query = "SELECT nama, nip FROM users WHERE id = ?";
$stmt = $conn->prepare($query);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $dosen_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Data dosen tidak ditemukan");
}

$dosen = $result->fetch_assoc();
$stmt->close();

require 'header.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen - E-Learning</title>
    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/dosen.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Selamat datang, <?= htmlspecialchars($dosen['nama']) ?> (NIP: <?= htmlspecialchars($dosen['nip']) ?>)</h2>

    <div class="row mt-4">
        <!-- Mata Kuliah -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Mata Kuliah Anda</h5>
                    <?php
                    $query = "SELECT id, nama_mk FROM mata_kuliah WHERE dosen_id = ?";
                    $stmt = $conn->prepare($query);
                    
                    if ($stmt) {
                        $stmt->bind_param("i", $dosen_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            echo '<table class="table table-bordered table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Mata Kuliah</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>';
                            
                            while ($mk = $result->fetch_assoc()) {
                                echo "<tr>
                                        <td>".htmlspecialchars($mk['nama_mk'])."</td>
                                        <td>
                                            <a href='matkul.php?id=".$mk['id']."' class='btn btn-sm btn-primary'>Detail</a>
                                        </td>
                                      </tr>";
                            }
                            
                            echo '</tbody></table>';
                        } else {
                            echo '<p>Anda belum memiliki mata kuliah</p>';
                        }
                        $stmt->close();
                    } else {
                        echo '<p class="text-danger">Error: Gagal memuat data mata kuliah</p>';
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Tugas Terbaru -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Tugas Terbaru</h5>
                    <?php
                    $query = "SELECT t.judul, t.deadline, mk.nama_mk 
                              FROM tugas t
                              JOIN mata_kuliah mk ON t.mata_kuliah_id = mk.id
                              WHERE mk.dosen_id = ?
                              ORDER BY t.deadline ASC LIMIT 5";
                    $stmt = $conn->prepare($query);
                    
                    if ($stmt) {
                        $stmt->bind_param("i", $dosen_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            echo '<ul class="list-group">';
                            while ($tugas = $result->fetch_assoc()) {
                                $deadline = date('d M Y H:i', strtotime($tugas['deadline']));
                                $now = time();
                                $due = strtotime($tugas['deadline']);
                                $class = ($due < $now) ? 'list-group-item-danger' : '';
                                
                                echo '<li class="list-group-item '.$class.'">
                                        <strong>'.htmlspecialchars($tugas['judul']).'</strong><br>
                                        <small>Mata Kuliah: '.htmlspecialchars($tugas['nama_mk']).'</small><br>
                                        <small>Deadline: '.$deadline.'</small>
                                      </li>';
                            }
                            echo '</ul>';
                        } else {
                            echo '<p>Belum ada tugas yang dibuat</p>';
                        }
                        $stmt->close();
                    } else {
                        echo '<p class="text-danger">Error: Gagal memuat data tugas</p>';
                    }
                    ?>
                    <div class="mt-3">
                        <a href="buat_tugas.php" class="btn btn-success">Buat Tugas Baru</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require '../includes/footer.php';
?>
</body>
</html>
