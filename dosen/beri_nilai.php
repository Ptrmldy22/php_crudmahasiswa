<?php 
require '../includes/config.php';

// 1. Cek Session dan Role
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['level'] != 'dosen') {
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

// 2. Proses Input Nilai
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nilai = (int)$_POST['nilai'];
    $mhs_id = (int)$_POST['mhs_id'];
    
    // Validasi nilai
    if ($nilai < 0 || $nilai > 100) {
        $error = "Nilai harus antara 0-100";
    } else {
        $stmt = $conn->prepare("UPDATE users SET nilai = ? WHERE id = ? AND level = 'mahasiswa'");
        $stmt->bind_param("ii", $nilai, $mhs_id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            $success = "Nilai berhasil disimpan!";
        } else {
            $error = "Gagal menyimpan nilai";
        }
        $stmt->close();
    }
}

// 3. Ambil Data Mahasiswa yang diajar dosen ini
$query = "SELECT u.id, u.nama, u.nilai 
          FROM users u
          JOIN pengambilan_mk pm ON u.id = pm.mahasiswa_id
          JOIN mata_kuliah mk ON pm.mata_kuliah_id = mk.id
          WHERE u.level = 'mahasiswa' AND mk.dosen_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$mahasiswa = $stmt->get_result();

require 'header.php';
?>

<div class="container mt-4">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h3 class="mb-0">Input Nilai Mahasiswa</h3>
        </div>
        <div class="card-body">
            <?php if(isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-primary">
                        <tr>
                            <th>Nama Mahasiswa</th>
                            <th>Nilai</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($mhs = $mahasiswa->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($mhs['nama']) ?></td>
                            <td>
                                <form method="POST" class="d-flex align-items-center">
                                    <input type="hidden" name="mhs_id" value="<?= $mhs['id'] ?>">
                                    <input type="number" name="nilai" value="<?= $mhs['nilai'] ?? 0 ?>" 
                                           min="0" max="100" required
                                           class="form-control form-control-sm" style="width: 80px;">
                            </td>
                            <td>
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="fas fa-save"></i> Simpan
                                </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
require '../includes/footer.php';
?>