<?php
require 'config/koneksi.php';

$filter = isset($_GET['jenis']) ? $_GET['jenis'] : '';
if ($filter == 'Barang Hilang' || $filter == 'Barang Ditemukan') {
    $stmt = $conn->prepare("SELECT b.*, a.nama_admin, a.no_wa FROM barang b JOIN admin a ON b.id_admin = a.id_admin WHERE b.jenis_laporan = ? ORDER BY b.id_barang DESC");
    $stmt->bind_param("s", $filter);
} else {
    $stmt = $conn->prepare("SELECT b.*, a.nama_admin, a.no_wa FROM barang b JOIN admin a ON b.id_admin = a.id_admin ORDER BY b.id_barang DESC");
}
$stmt->execute();
$result = $stmt->get_result();

$stat = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN jenis_laporan='Barang Hilang' THEN 1 ELSE 0 END) as hilang,
    SUM(CASE WHEN jenis_laporan='Barang Ditemukan' THEN 1 ELSE 0 END) as ditemukan
    FROM barang")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost & Found - Universitas IPWIJA</title>
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <script src="assets/sweetalert2.all.min.js"></script>
    <style>
        :root { --ipwija-blue: #0d2b5b; --ipwija-blue-hover: #164085; }
        body { background-color: #f4f6f9; font-family: system-ui, -apple-system, sans-serif; }
        .navbar-ipwija { background: linear-gradient(135deg, #0d2b5b 0%, #1a4789 100%); }
        .btn-ipwija { background-color: var(--ipwija-blue); color: #fff; border: none; }
        .btn-ipwija:hover { background-color: var(--ipwija-blue-hover); color: #fff; }
        .btn-filter { border-radius: 50px; padding: 8px 20px; font-weight: 600; font-size: 0.875rem; border: 1.5px solid #cbd5e1; color: #475569; background: #fff; transition: all 0.2s; }
        .btn-filter:hover { border-color: var(--ipwija-blue); color: var(--ipwija-blue); }
        .btn-filter.active { background-color: var(--ipwija-blue); border-color: var(--ipwija-blue); color: #fff; }
        .stat-pill { font-size: 0.8rem; font-weight: 600; padding: 5px 12px; border-radius: 20px; }
        .item-card { border-radius: 12px; border: 1px solid #e2e8f0; }
        .item-thumb { width: 110px; height: 110px; object-fit: cover; border-radius: 10px; cursor: zoom-in; border: 1px solid #dee2e6; transition: transform 0.15s; }
        .item-thumb:hover { transform: scale(1.04); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-ipwija shadow-sm py-3">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Lost & Found Universitas IPWIJA</a>
        <div class="ms-auto">
            <a href="admin/login.php" class="btn btn-light btn-sm fw-semibold text-primary px-3">Login Admin</a>
        </div>
    </div>
</nav>

<div class="container py-4" style="max-width: 920px;">
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0" style="color: var(--ipwija-blue);">Daftar Laporan Barang</h5>
                    <small class="text-muted">Pilih kategori menu untuk melihat laporan barang</small>
                </div>
                <div class="d-flex gap-2">
                    <span class="stat-pill bg-primary bg-opacity-10 text-primary">Total: <?= $stat['total'] ?? 0 ?></span>
                    <span class="stat-pill bg-warning bg-opacity-25 text-dark">Hilang: <?= $stat['hilang'] ?? 0 ?></span>
                    <span class="stat-pill bg-success bg-opacity-10 text-success">Ditemukan: <?= $stat['ditemukan'] ?? 0 ?></span>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                <a href="index.php" class="btn btn-filter <?= $filter == '' ? 'active' : '' ?>">Semua Laporan</a>
                <a href="index.php?jenis=Barang Hilang" class="btn btn-filter <?= $filter == 'Barang Hilang' ? 'active' : '' ?>">Barang Hilang</a>
                <a href="index.php?jenis=Barang Ditemukan" class="btn btn-filter <?= $filter == 'Barang Ditemukan' ? 'active' : '' ?>">Barang Ditemukan</a>
            </div>
        </div>
    </div>

    <div class="d-flex flex-column gap-3">
        <?php if ($result->num_rows == 0): ?>
            <div class="text-center py-5 text-muted bg-white rounded-3 border">Belum ada data laporan barang.</div>
        <?php endif; ?>

        <?php while ($row = $result->fetch_assoc()): ?>
        <div class="card item-card bg-white p-3">
            <div class="d-flex flex-column flex-sm-row gap-3 align-items-start">
                <?php if (!empty($row['foto']) && $row['foto'] != 'default.jpg' && file_exists("uploads/" . $row['foto'])): ?>
                    <img src="uploads/<?= htmlspecialchars($row['foto']) ?>" class="item-thumb" alt="Foto Barang" onclick="lihatFoto('uploads/<?= htmlspecialchars($row['foto']) ?>', '<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES) ?>')" title="Klik untuk perbesar">
                <?php endif; ?>
                
                <div class="flex-grow-1 w-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge rounded-pill <?= $row['jenis_laporan'] == 'Barang Hilang' ? 'bg-warning text-dark' : 'bg-success text-white' ?>">
                                <?= htmlspecialchars($row['jenis_laporan'] ?: 'Barang Hilang') ?>
                            </span>
                            <span class="badge rounded-pill bg-light text-secondary border">
                                <?= htmlspecialchars($row['kategori'] ?: 'Lainnya') ?>
                            </span>
                            <span class="badge rounded-pill <?= $row['status_barang'] == 'Sudah Dikembalikan' ? 'bg-secondary text-white' : 'bg-primary text-white' ?>">
                                <?= htmlspecialchars($row['status_barang'] ?: 'Belum Dikembalikan') ?>
                            </span>
                        </div>
                        <small class="text-muted"><?= date('d M Y', strtotime($row['tanggal'])) ?></small>
                    </div>

                    <h6 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($row['nama_barang']) ?></h6>
                    <p class="text-muted small mb-2"><?= htmlspecialchars($row['deskripsi']) ?></p>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                        <small class="text-secondary fw-medium">Lokasi: <?= htmlspecialchars($row['lokasi']) ?></small>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="bagikanBarang('<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES) ?>', <?= $row['id_barang'] ?>)">
                                Bagikan
                            </button>
                            <?php 
                                $nomor_wa = "6283190789267";
                                $pesan_wa = urlencode("Halo Admin, saya ingin menanyakan info terkait " . $row['jenis_laporan'] . ": " . $row['nama_barang']); 
                                $link_wa  = "https://" . "wa.me/" . $nomor_wa . "?text=" . $pesan_wa;
                            ?>
                            <a href="<?= $link_wa ?>" target="_blank" class="btn btn-ipwija btn-sm rounded-pill px-3">
                                Hubungi Admin
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- MODAL PERBESAR FOTO MAHASISWA -->
<div class="modal fade" id="modalFotoMhs" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background-color: #0d2b5b;">
                <h6 class="modal-title" id="judulFotoMhs">Detail Foto Barang</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-3 bg-dark">
                <img id="imgPreviewMhs" src="" class="img-fluid rounded" style="max-height: 70vh;">
            </div>
        </div>
    </div>
</div>

<script src="assets/bootstrap.bundle.min.js"></script>
<script>
function lihatFoto(src, judul) {
    document.getElementById('imgPreviewMhs').src = src;
    document.getElementById('judulFotoMhs').innerText = judul;
    new bootstrap.Modal(document.getElementById('modalFotoMhs')).show();
}

function bagikanBarang(namaBarang, id) {
    const url = window.location.origin + window.location.pathname + "?id=" + id;
    if (navigator.clipboard) navigator.clipboard.writeText(namaBarang + " - " + url);
    Swal.fire({
        icon: 'success',
        title: 'Tautan Disalin!',
        text: 'Info "' + namaBarang + '" siap dibagikan.',
        timer: 2000,
        showConfirmButton: false
    });
}
</script>
</body>
</html>