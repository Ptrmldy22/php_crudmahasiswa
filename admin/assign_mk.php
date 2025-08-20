<?php
require '../includes/config.php';
require '../includes/auth.php';

authorize('admin');

// Handle penugasan MK
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_mk'])) {
    $dosen_id = (int)$_POST['dosen_id'];
    $mk_id = (int)$_POST['mk_id'];
    
    try {
        $stmt = $conn->prepare("UPDATE mata_kuliah SET dosen_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $dosen_id, $mk_id);
        $stmt->execute();
        
        $_SESSION['success'] = "Mata kuliah berhasil ditugaskan ke dosen";
    } catch (mysqli_sql_exception $e) {
        $_SESSION['error'] = "Gagal menugaskan: " . $e->getMessage();
    }
}

// Ambil semua dosen
$dosens = $conn->query("SELECT id, nama FROM users WHERE level = 'dosen'")->fetch_all(MYSQLI_ASSOC);

// Ambil MK yang belum ada dosen atau MK yang bisa diubah
$mata_kuliah = $conn->query("SELECT id, kode_mk, nama_mk FROM mata_kuliah")->fetch_all(MYSQLI_ASSOC);

require 'header.php';
?>

<div class="container py-4">
    <h2 class="mb-4">Penugasan Mata Kuliah</h2>
    
    <div class="card shadow">
        <div class="card-body">
            <form method="POST">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Pilih Dosen</label>
                        <select name="dosen_id" class="form-select" required>
                            <option value="">-- Pilih Dosen --</option>
                            <?php foreach ($dosens as $dosen): ?>
                            <option value="<?= $dosen['id'] ?>">
                                <?= $dosen['nama'] ?> (ID: <?= $dosen['id'] ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pilih Mata Kuliah</label>
                        <select name="mk_id" class="form-select" required>
                            <option value="">-- Pilih MK --</option>
                            <?php foreach ($mata_kuliah as $mk): ?>
                            <option value="<?= $mk['id'] ?>">
                                <?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" name="assign_mk" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i> Tetapkan
                </button>
            </form>
        </div>
    </div>

    <div class="card shadow mt-4">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0">Daftar Penugasan Saat Ini</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Kode MK</th>
                            <th>Mata Kuliah</th>
                            <th>Dosen Pengajar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $query = "SELECT mk.id, mk.kode_mk, mk.nama_mk, u.nama AS nama_dosen 
                                 FROM mata_kuliah mk
                                 LEFT JOIN users u ON mk.dosen_id = u.id
                                 ORDER BY mk.kode_mk";
                        $assignments = $conn->query($query);
                        while ($row = $assignments->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?= $row['kode_mk'] ?></td>
                            <td><?= $row['nama_mk'] ?></td>
                            <td><?= $row['nama_dosen'] ?? '<span class="text-danger">Belum ada dosen</span>' ?></td>
                            <td>
                                <?php if ($row['nama_dosen']): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="mk_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="dosen_id" value="0">
                                    <button type="submit" name="assign_mk" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Batalkan penugasan ini?')">
                                        <i class="fas fa-times"></i> Batalkan
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>