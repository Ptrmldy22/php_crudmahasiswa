<?php
require '../includes/config.php';
require '../includes/auth.php';

authorize('dosen');

$dosen_id = $_SESSION['user_id'];

// Cek apakah dosen memiliki MK
$stmt = $conn->prepare("SELECT COUNT(*) FROM mata_kuliah WHERE dosen_id = ?");
$stmt->bind_param("i", $dosen_id);
$stmt->execute();
$has_mk = $stmt->get_result()->fetch_row()[0] > 0;

require 'header.php';
?>

<div class="container py-4">
    <?php if (!$has_mk): ?>
    <div class="alert alert-warning">
        <h4><i class="fas fa-exclamation-triangle me-2"></i> Anda belum memiliki mata kuliah yang diajar</h4>
        <p class="mb-0">Silakan hubungi admin untuk mendapatkan penugasan mata kuliah</p>
        <a href="mailto:admin@elearning.com" class="btn btn-sm btn-warning mt-2">
            <i class="fas fa-envelope me-1"></i> Email Admin
        </a>
    </div>
    <?php else: ?>
    <!-- Form buat tugas (versi normal) -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i> Buat Tugas Baru</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="proses_tugas.php">
                <!-- Isi form buat tugas -->
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require '../includes/footer.php'; ?>