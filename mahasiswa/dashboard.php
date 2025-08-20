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

if ($_SESSION['level'] !== 'mahasiswa') {
    header("Location: ../unauthorized.php");
    exit;
}

// Ambil data mahasiswa
$mhs_id = $_SESSION['user_id'];
$query = "SELECT nama, nrp FROM users WHERE id = ?";
$stmt = $conn->prepare($query);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $mhs_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Data mahasiswa tidak ditemukan");
}

$mahasiswa = $result->fetch_assoc();
$stmt->close();

require 'header.php';
?>

<div class="container">
    <h2>Halo, <?= htmlspecialchars($mahasiswa['nama']) ?> (NRP: <?= htmlspecialchars($mahasiswa['nrp']) ?>)</h2>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Nilai Anda</h5>
                    <?php
                    $query = "SELECT mk.nama_mk, n.nilai_angka
                              FROM nilai n
                              JOIN mata_kuliah mk ON n.mata_kuliah_id = mk.id
                              WHERE n.mahasiswa_id = ?";
                    $stmt = $conn->prepare($query);
                    
                    if ($stmt) {
                        $stmt->bind_param("i", $mhs_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            echo '<table class="table">
                                    <thead>
                                        <tr>
                                            <th>Mata Kuliah</th>
                                            <th>Nilai</th>
                                            <th>Huruf</th>
                                        </tr>
                                    </thead>
                                    <tbody>';
                            
                            while ($nilai = $result->fetch_assoc()) {
                                echo "<tr>
                                        <td>".htmlspecialchars($nilai['nama_mk'])."</td>
                                        <td>".htmlspecialchars($nilai['nilai_angka'])."</td>
                                        <td>".htmlspecialchars($nilai['nilai_huruf'])."</td>
                                      </tr>";
                            }
                            
                            echo '</tbody></table>';
                        } else {
                            echo '<p>Belum ada nilai yang tercatat</p>';
                        }
                        $stmt->close();
                    } else {
                        echo '<p class="text-danger">Error: Gagal memuat data nilai</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Materi Terbaru</h5>
                    <?php
                    // Query untuk materi terbaru
                    $query = "SELECT m.judul, m.tanggal_upload, d.nama AS nama_dosen 
                               FROM materi m
                               JOIN users d ON m.dosen_id = d.id
                               ORDER BY m.tanggal_upload DESC LIMIT 5";
                    $result = $conn->query($query);
                    
                    if ($result && $result->num_rows > 0) {
                        echo '<ul class="list-group">';
                        while ($materi = $result->fetch_assoc()) {
                            echo '<li class="list-group-item">
                                    <strong>'.htmlspecialchars($materi['judul']).'</strong><br>
                                    <small>Oleh: '.htmlspecialchars($materi['nama_dosen']).'</small><br>
                                    <small>'.date('d M Y', strtotime($materi['tanggal_upload'])).'</small>
                                  </li>';
                        }
                        echo '</ul>';
                    } else {
                        echo '<p>Belum ada materi tersedia</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
require_once '../includes/footer.php';
?>