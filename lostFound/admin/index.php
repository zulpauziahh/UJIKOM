<?php
session_start();
require '../config/koneksi.php';

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

$id_admin = $_SESSION['id_admin'];

// 1. TAMBAH BARANG
if (isset($_POST['tambah'])) {
    $nama_barang   = trim($_POST['nama_barang']);
    $kategori      = trim($_POST['kategori']);
    $jenis_laporan = trim($_POST['jenis_laporan']);
    $deskripsi     = trim($_POST['deskripsi']);
    $tanggal       = trim($_POST['tanggal']);
    $lokasi        = trim($_POST['lokasi']);
    $status_barang = trim($_POST['status_barang']);

    // Cek jika kosong setelah di-trim (hanya spasi) atau foto belum dipilih
    if ($nama_barang === '' || $kategori === '' || $deskripsi === '' || $tanggal === '' || $lokasi === '' || empty($_FILES['foto']['name'])) {
        header("Location: index.php?msg=input_kosong");
        exit;
    }

    $foto = time() . "_" . basename($_FILES['foto']['name']);
    move_uploaded_file($_FILES['foto']['tmp_name'], "../uploads/" . $foto);

    $stmt = $conn->prepare("INSERT INTO barang (id_admin, nama_barang, kategori, jenis_laporan, deskripsi, tanggal, lokasi, foto, status_barang) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssssss", $id_admin, $nama_barang, $kategori, $jenis_laporan, $deskripsi, $tanggal, $lokasi, $foto, $status_barang);
    if ($stmt->execute()) { header("Location: index.php?msg=tambah_sukses"); exit; }
}

// 2. EDIT BARANG
if (isset($_POST['edit'])) {
    $id_barang     = $_POST['id_barang'];
    $nama_barang   = trim($_POST['nama_barang']);
    $kategori      = trim($_POST['kategori']);
    $jenis_laporan = $_POST['jenis_laporan'];
    $deskripsi     = trim($_POST['deskripsi']);
    $tanggal       = $_POST['tanggal'];
    $lokasi        = trim($_POST['lokasi']);
    $status_barang = $_POST['status_barang'];

    if (!empty($_FILES['foto']['name'])) {
        $foto = time() . "_" . basename($_FILES['foto']['name']);
        move_uploaded_file($_FILES['foto']['tmp_name'], "../uploads/" . $foto);
        $stmt = $conn->prepare("UPDATE barang SET nama_barang=?, kategori=?, jenis_laporan=?, deskripsi=?, tanggal=?, lokasi=?, foto=?, status_barang=? WHERE id_barang=?");
        $stmt->bind_param("ssssssssi", $nama_barang, $kategori, $jenis_laporan, $deskripsi, $tanggal, $lokasi, $foto, $status_barang, $id_barang);
    } else {
        $stmt = $conn->prepare("UPDATE barang SET nama_barang=?, kategori=?, jenis_laporan=?, deskripsi=?, tanggal=?, lokasi=?, status_barang=? WHERE id_barang=?");
        $stmt->bind_param("sssssssi", $nama_barang, $kategori, $jenis_laporan, $deskripsi, $tanggal, $lokasi, $status_barang, $id_barang);
    }
    if ($stmt->execute()) { header("Location: index.php?msg=edit_sukses"); exit; }
}

// 3. HAPUS BARANG
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    $stmt = $conn->prepare("DELETE FROM barang WHERE id_barang = ?");
    $stmt->bind_param("i", $id_hapus);
    if ($stmt->execute()) { header("Location: index.php?msg=hapus_sukses"); exit; }
}

// 4. AMBIL DATA & STATISTIK
$data_barang = $conn->query("SELECT * FROM barang ORDER BY id_barang DESC");
$stat = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN jenis_laporan='Barang Hilang' THEN 1 ELSE 0 END) as hilang,
    SUM(CASE WHEN jenis_laporan='Barang Ditemukan' THEN 1 ELSE 0 END) as ditemukan,
    SUM(CASE WHEN status_barang='Sudah Dikembalikan' THEN 1 ELSE 0 END) as selesai
    FROM barang")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Lost & Found IPWIJA</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <script src="../assets/sweetalert2.all.min.js"></script>
    <style>
        body { background-color: #f4f6f9; }
        .navbar-ipwija { background: linear-gradient(135deg, #0d2b5b 0%, #1a4789 100%); }
        .btn-ipwija { background-color: #0d2b5b; color: #fff; border: none; }
        .btn-ipwija:hover { background-color: #164085; color: #fff; }
        .stat-card { border-radius: 12px; border: 0; border-left: 4px solid #0d2b5b; }
        .foto-klik { cursor: zoom-in; transition: transform 0.15s; border: 1px solid #dee2e6; }
        .foto-klik:hover { transform: scale(1.08); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-ipwija shadow-sm py-3">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Dashboard Admin - IPWIJA</a>
        <div class="ms-auto d-flex align-items-center gap-2">
            <span class="text-white small me-2 d-none d-sm-inline">Halo, <?= htmlspecialchars($_SESSION['nama_admin']) ?></span>
            <a href="../index.php" class="btn btn-light btn-sm text-primary fw-semibold">Lihat Web</a>
            <a href="login.php?aksi=logout" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card stat-card shadow-sm p-3">
                <small class="text-muted fw-semibold">Total Laporan</small>
                <h4 class="fw-bold mb-0 text-primary"><?= $stat['total'] ?? 0 ?></h4>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card shadow-sm p-3" style="border-left-color: #f59e0b;">
                <small class="text-muted fw-semibold">Barang Hilang</small>
                <h4 class="fw-bold mb-0 text-warning"><?= $stat['hilang'] ?? 0 ?></h4>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card shadow-sm p-3" style="border-left-color: #10b981;">
                <small class="text-muted fw-semibold">Barang Ditemukan</small>
                <h4 class="fw-bold mb-0 text-success"><?= $stat['ditemukan'] ?? 0 ?></h4>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card shadow-sm p-3" style="border-left-color: #64748b;">
                <small class="text-muted fw-semibold">Status Selesai</small>
                <h4 class="fw-bold mb-0 text-secondary"><?= $stat['selesai'] ?? 0 ?></h4>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius: 14px;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: #0d2b5b;">Kelola Data Barang</h5>
                <button class="btn btn-ipwija btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah Barang</button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Foto</th>
                            <th>Nama Barang</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th>Lokasi & Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($row = $data_barang->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <?php if (!empty($row['foto']) && $row['foto'] != 'default.jpg' && file_exists("../uploads/" . $row['foto'])): ?>
                                    <img src="../uploads/<?= htmlspecialchars($row['foto']) ?>" width="55" height="55" class="rounded foto-klik" style="object-fit:cover;" onclick="lihatFoto('../uploads/<?= htmlspecialchars($row['foto']) ?>', '<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES) ?>')" title="Klik untuk perbesar">
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">No Foto</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($row['nama_barang']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($row['deskripsi']) ?></small>
                            </td>
                            <td><span class="badge rounded-pill <?= $row['jenis_laporan'] == 'Barang Hilang' ? 'bg-warning text-dark' : 'bg-success bg-opacity-25 text-success' ?>"><?= $row['jenis_laporan'] ?></span></td>
                            <td><?= htmlspecialchars($row['kategori']) ?></td>
                            <td><?= htmlspecialchars($row['lokasi']) ?><br><small class="text-muted"><?= date('d M Y', strtotime($row['tanggal'])) ?></small></td>
                            <td><span class="badge rounded-pill <?= $row['status_barang'] == 'Selesai' ? 'bg-secondary' : 'bg-primary bg-opacity-10 text-primary' ?>"><?= $row['status_barang'] ?></span></td>
                            <td>
                                <button type="button" class="btn btn-warning btn-sm"
                                    onclick='bukaEdit(<?= json_encode($row) ?>)'>Edit</button>
                                <button type="button" class="btn btn-danger btn-sm" onclick="konfirmasiHapus(<?= $row['id_barang'] ?>)">Hapus</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- MODAL EDIT (DI LUAR TABEL AGAR 100% BERFUNGSI) -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header text-white" style="background-color: #0d2b5b;">
                <h5 class="modal-title">Edit Data Barang</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_barang" id="edit_id">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Barang</label>
                    <input type="text" name="nama_barang" id="edit_nama" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="kategori" id="edit_kategori" class="form-select" required>
                        <option value="Elektronik">Elektronik</option>
                        <option value="Dokumen & Kartu">Dokumen & Kartu</option>
                        <option value="Aksesoris">Aksesoris</option>
                        <option value="Pakaian & Tas">Pakaian & Tas</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Jenis Laporan</label>
                    <select name="jenis_laporan" id="edit_jenis" class="form-select" required>
                        <option value="Barang Hilang">Barang Hilang</option>
                        <option value="Barang Ditemukan">Barang Ditemukan</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Lokasi</label>
                    <input type="text" name="lokasi" id="edit_lokasi" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tanggal</label>
                    <input type="date" name="tanggal" id="edit_tanggal" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="2" required></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Status Barang</label>
                    <select name="status_barang" id="edit_status" class="form-select" required>
                        <option value="Belum Dikembalikan">Belum Dikembalikan</option>
                        <option value="Sudah Dikembalikan">Sudah Dikembalikan</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Ganti Foto (Opsional)</label>
                    <input type="file" name="foto" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="edit" class="btn btn-ipwija">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header text-white" style="background-color: #0d2b5b;">
                <h5 class="modal-title">Tambah Laporan Barang</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Barang</label>
                    <input type="text" name="nama_barang" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="kategori" id="edit_kategori" class="form-select" required>
                        <option value="Elektronik">Elektronik</option>
                        <option value="Dokumen & Kartu">Dokumen & Kartu</option>
                        <option value="Aksesoris">Aksesoris</option>
                        <option value="Pakaian & Tas">Pakaian & Tas</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Jenis Laporan</label>
                    <select name="jenis_laporan" class="form-select" required>
                        <option value="Barang Hilang">Barang Hilang</option>
                        <option value="Barang Ditemukan">Barang Ditemukan</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Lokasi</label>
                    <input type="text" name="lokasi" class="form-control" placeholder="Contoh: Gedung A Lt. 2" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="2" required></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Status Barang</label>
                    <select name="status_barang" class="form-select" required>
                        <option value="Belum DIkembalikan">Belum Dikembalikan</option>
                        <option value="Sudah Dikembalikan">Sudah Dikembalikan</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Foto Barang</label>
                    <input type="file" name="foto" class="form-control" accept="image/*" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="tambah" class="btn btn-ipwija">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PERBESAR FOTO -->
<div class="modal fade" id="modalFoto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background-color: #0d2b5b;">
                <h6 class="modal-title" id="judulFoto">Detail Foto Barang</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-3 bg-dark">
                <img id="imgPreview" src="" class="img-fluid rounded" style="max-height: 70vh;">
            </div>
        </div>
    </div>
</div>

<script src="../assets/bootstrap.bundle.min.js"></script>
<script>
function bukaEdit(data) {
    document.getElementById('edit_id').value = data.id_barang;
    document.getElementById('edit_nama').value = data.nama_barang;
    document.getElementById('edit_kategori').value = data.kategori;
    document.getElementById('edit_jenis').value = data.jenis_laporan;
    document.getElementById('edit_lokasi').value = data.lokasi;
    document.getElementById('edit_tanggal').value = data.tanggal;
    document.getElementById('edit_deskripsi').value = data.deskripsi;
    document.getElementById('edit_status').value = data.status_barang;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}

function lihatFoto(src, judul) {
    document.getElementById('imgPreview').src = src;
    document.getElementById('judulFoto').innerText = judul;
    new bootstrap.Modal(document.getElementById('modalFoto')).show();
}

function konfirmasiHapus(id) {
    Swal.fire({
        title: 'Yakin ingin menghapus?',
        text: "Data barang yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) { window.location.href = "index.php?hapus=" + id; }
    });
}

function validasiForm(form) {
    const inputs = form.querySelectorAll('input[type="text"], textarea');
    for (let input of inputs) {
        if (input.value.trim() === "") {
            Swal.fire('Peringatan!', 'Kolom "' + input.previousElementSibling.innerText + '" tidak boleh kosong atau hanya spasi!', 'warning');
            input.focus();
            return false;
        }
    }
    return true;
}
</script>

<?php if (isset($_GET['msg'])): ?>
<script>
    <?php if ($_GET['msg'] == 'tambah_sukses'): ?>
        Swal.fire('Berhasil!', 'Data barang berhasil ditambahkan.', 'success');
    <?php elseif ($_GET['msg'] == 'edit_sukses'): ?>
        Swal.fire('Berhasil!', 'Data barang berhasil diperbarui.', 'success');
    <?php elseif ($_GET['msg'] == 'hapus_sukses'): ?>
        Swal.fire('Terhapus!', 'Data barang berhasil dihapus.', 'success');
    <?php endif; ?>
</script>
<?php endif; ?>

</body>
</html>