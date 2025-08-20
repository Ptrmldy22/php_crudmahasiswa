<?php
session_start();
require '../includes/config.php';

// Cek login dan role mahasiswa
if (!isset($_SESSION['logged_in']) || $_SESSION['level'] !== 'mahasiswa') {
    header("Location: ../login.php");
    exit;
}

$mahasiswa_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Ambil daftar tugas
$query = "SELECT t.id, t.judul, mk.nama_mk, t.deadline 
          FROM tugas t
          JOIN mata_kuliah mk ON t.mata_kuliah_id = mk.id
          JOIN pengambilan_mk pm ON mk.id = pm.mata_kuliah_id
          WHERE pm.mahasiswa_id = ? AND t.deadline > NOW()";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $mahasiswa_id);
$stmt->execute();
$tugas = $stmt->get_result();

// Proses pengumpulan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tugas_id = (int)$_POST['tugas_id'];
    
    // Validasi file
    if ($_FILES['berkas']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['berkas']['name'], PATHINFO_EXTENSION);
        $filename = 'tugas_'.$mahasiswa_id.'_'.time().'.'.$ext;
        $target = '../uploads/'.$filename;
        
        if (move_uploaded_file($_FILES['berkas']['tmp_name'], $target)) {
            // Simpan ke database
            $query = "INSERT INTO pengumpulan_tugas 
                     (tugas_id, mahasiswa_id, berkas, status) 
                      VALUES (?, ?, ?, 'dikumpulkan')";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("iis", $tugas_id, $mahasiswa_id, $filename);
            
            if ($stmt->execute()) {
                $success = "Tugas berhasil dikumpulkan!";
            } else {
                $error = "Gagal menyimpan data: ".$conn->error;
            }
        } else {
            $error = "Gagal mengupload file";
        }
    } else {
        $error = "Silakan pilih file yang valid";
    }
}

require '../includes/header.php';
?>

<div class="container">
    <h2>Pengumpulan Tugas</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Tugas yang Harus Dikumpulkan</h5>
            
            <?php if ($tugas->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mata Kuliah</th>
                            <th>Judul Tugas</th>
                            <th>Deadline</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($t = $tugas->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['nama_mk']) ?></td>
                            <td><?= htmlspecialchars($t['judul']) ?></td>
                            <td><?= date('d M Y H:i', strtotime($t['deadline'])) ?></td>
                            <td>
                                <button class="btn btn-primary btn-sm" 
                                        onclick="showForm(<?= $t['id'] ?>)">
                                    Kumpulkan
                                </button>
                                
                                <form id="form-<?= $t['id'] ?>" method="POST" 
                                      enctype="multipart/form-data" class="mt-2" style="display:none;">
                                    <input type="hidden" name="tugas_id" value="<?= $t['id'] ?>">
                                    <div class="mb-2">
                                        <input type="file" name="berkas" class="form-control" required>
                                    </div>
                                    <button type="submit" class="btn btn-success btn-sm">
                                        Submit
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Tidak ada tugas yang perlu dikumpulkan saat ini</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showForm(tugasId) {
    document.getElementById('form-'+tugasId).style.display = 'block';
}
</script>

<?php require '../includes/footer.php'; ?>