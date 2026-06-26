<?php 
session_start();
include 'koneksi.php'; 

// Proteksi Halaman: Jika belum login, tendang ke login.php
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// 1. Logika Tambah Produk Baru
if (isset($_POST['tambah_produk'])) {
    $nama_produk = mysqli_real_escape_string($koneksi, $_POST['nama_produk']);
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    $query = "INSERT INTO produk (nama_produk, harga, stok) VALUES ('$nama_produk', '$harga', '$stok')";
    if (mysqli_query($koneksi, $query)) {
        header("Location: produk.php?pesan=" . urlencode("Produk baru berhasil ditambahkan!"));
    } else {
        header("Location: produk.php?pesan_error=" . urlencode("Gagal menambah produk!"));
    }
    exit;
}

// 2. Logika Update / Edit Produk (Harga & Stok)
if (isset($_POST['update_produk'])) {
    $id_produk = $_POST['id_produk'];
    $nama_produk = mysqli_real_escape_string($koneksi, $_POST['nama_produk']);
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    $query = "UPDATE produk SET nama_produk = '$nama_produk', harga = '$harga', stok = '$stok' WHERE id_produk = '$id_produk'";
    if (mysqli_query($koneksi, $query)) {
        header("Location: produk.php?pesan=" . urlencode("Data produk berhasil diperbarui!"));
    } else {
        header("Location: produk.php?pesan_error=" . urlencode("Gagal memperbarui produk!"));
    }
    exit;
}

// 3. Logika Hapus Produk
if (isset($_GET['hapus'])) {
    $id_produk = $_GET['hapus'];
    $query = "DELETE FROM produk WHERE id_produk = '$id_produk'";
    if (mysqli_query($koneksi, $query)) {
        header("Location: produk.php?pesan=" . urlencode("Produk berhasil dihapus!"));
    } else {
        header("Location: produk.php?pesan_error=" . urlencode("Gagal menghapus produk! Barang mungkin sudah pernah ditransaksikan."));
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Toko Ibu Sulihah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f0f2f5; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .table th { font-weight: 600; background-color: #f8f9fa; color: #495057; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-shop"></i> Toko Ibu Sulihah</a>
        <div class="navbar-nav me-auto">
            <a class="nav-link" href="index.php"><i class="bi bi-cart-plus"></i> Transaksi Kasir</a>
            <a class="nav-link active" href="produk.php"><i class="bi bi-box-seam"></i> Kelola Produk</a>
            <a class="nav-link" href="laporan.php"><i class="bi bi-graph-up-arrow"></i> Laporan Penjualan</a>
        </div>
        <div class="navbar-nav ms-auto align-items-center">
            <span class="navbar-text text-white me-3 small"><i class="bi bi-person-circle text-primary"></i> Kasir: <strong><?php echo $_SESSION['nama_pengguna']; ?></strong></span>
            <a class="btn btn-danger btn-sm rounded-pill px-3 fw-bold" href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem kasir?')"><i class="bi bi-box-arrow-right"></i> Keluar</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Manajemen Stok & Harga Barang</h2>
            <p class="text-muted">Atur harga naik-turun dan tambah stok barang toko</p>
        </div>
        <button class="btn btn-primary rounded-pill px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-circle"></i> Tambah Produk Baru
        </button>
    </div>

    <?php if(isset($_GET['pesan'])): ?>
        <div class="alert alert-success alert-dismissible fade show card-custom p-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars(urldecode($_GET['pesan'])); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['pesan_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show card-custom p-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars(urldecode($_GET['pesan_error'])); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card card-custom shadow-sm">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="45%">Nama Produk</th>
                            <th width="20%">Harga (Rp)</th>
                            <th width="15%">Sisa Stok</th>
                            <th width="15%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $query_produk = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY nama_produk ASC");
                        
                        if(mysqli_num_rows($query_produk) == 0){
                            echo "<tr><td colspan='5' class='text-center text-muted py-4'>Belum ada data barang di database.</td></tr>";
                        }

                        while ($row = mysqli_fetch_array($query_produk)) {
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><span class="fw-bold text-dark"><?php echo htmlspecialchars($row['nama_produk']); ?></span></td>
                                <td><span class="text-success fw-bold">Rp <?php echo number_format($row['harga']); ?></span></td>
                                <td>
                                    <?php if($row['stok'] <= 5): ?>
                                        <span class="badge bg-danger">Hampir Habis: <?php echo $row['stok']; ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?php echo $row['stok']; ?> Item</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-warning btn-sm text-white rounded-pill px-3 me-1" data-bs-toggle="modal" data-bs-target="#modalEdit<?php echo $row['id_produk']; ?>">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    <a href="produk.php?hapus=<?php echo $row['id_produk']; ?>" class="btn btn-danger btn-sm rounded-pill px-3" onclick="return confirm('Yakin ingin menghapus produk <?php echo htmlspecialchars($row['nama_produk']); ?>?')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEdit<?php echo $row['id_produk']; ?>" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header bg-warning text-white">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square"></i> Edit Produk</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form action="produk.php" method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="id_produk" value="<?php echo $row['id_produk']; ?>">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Nama Produk</label>
                                                    <input type="text" name="nama_produk" class="form-control" value="<?php echo htmlspecialchars($row['nama_produk']); ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Harga Baru (Rp)</label>
                                                    <input type="number" name="harga" class="form-control" value="<?php echo $row['harga']; ?>" min="0" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Stok Sekarang</label>
                                                    <input type="number" name="stok" class="form-control" value="<?php echo $row['stok']; ?>" min="0" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" name="update_produk" class="btn btn-warning text-white fw-bold">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<div class="modal fade" id="modalTambah" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle"></i> Tambah Produk Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="produk.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Produk</label>
                        <input type="text" name="nama_produk" class="form-control" placeholder="Contoh: Sabun Mandi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Harga Jual (Rp)</label>
                        <input type="number" name="harga" class="form-control" placeholder="0" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jumlah Stok Awal</label>
                        <input type="number" name="stok" class="form-control" placeholder="0" min="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_produk" class="btn btn-primary fw-bold">Tambah Barang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>