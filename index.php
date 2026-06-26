<?php 
session_start();
include 'koneksi.php'; 

// Proteksi Halaman: Jika belum login, tendang ke login.php
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// 1. Logika Tambah Produk ke Keranjang Belanja
if (isset($_POST['tambah_keranjang'])) {
    $id_produk = $_POST['id_produk'];
    $jumlah = $_POST['jumlah'];

    // Ambil data produk untuk dicek stok dan harganya
    $q = mysqli_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id_produk'");
    $p = mysqli_fetch_array($q);

    if ($p && $jumlah <= $p['stok']) {
        // Jika produk tersebut sudah ada di keranjang, tinggal tambahkan jumlahnya
        if (isset($_SESSION['keranjang'][$id_produk])) {
            $_SESSION['keranjang'][$id_produk]['jumlah'] += $jumlah;
        } else {
            // Jika belum ada, masukkan data baru ke dalam session keranjang
            $_SESSION['keranjang'][$id_produk] = [
                'nama' => $p['nama_produk'],
                'harga' => $p['harga'],
                'jumlah' => $jumlah
            ];
        }
    }
    header("Location: index.php");
    exit;
}

// 2. Logika Kosongkan/Reset Keranjang Belanja
if (isset($_GET['kosongkan'])) {
    unset($_SESSION['keranjang']);
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kasir POS - Toko Ibu Sulihah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f0f2f5; }
        .main-header { background-color: #1a1e2b; color: white; padding: 20px 25px; border-radius: 12px; margin-bottom: 25px; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .result-panel { background-color: #e3f2fd; border-radius: 10px; padding: 20px; border-left: 5px solid #2196f3; }
        .result-panel-hutang { background-color: #fff3cd; border-radius: 10px; padding: 20px; border-left: 5px solid #ffc107; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-shop"></i> Toko Ibu Sulihah</a>
        <div class="navbar-nav me-auto">
            <a class="nav-link active" href="index.php"><i class="bi bi-cart-plus"></i> Transaksi Kasir</a>
            <a class="nav-link" href="produk.php"><i class="bi bi-box-seam"></i> Kelola Produk</a>
            <a class="nav-link" href="laporan.php"><i class="bi bi-graph-up-arrow"></i> Laporan Penjualan</a>
        </div>
        <div class="navbar-nav ms-auto align-items-center">
            <span class="navbar-text text-white me-3 small"><i class="bi bi-person-circle text-primary"></i> Kasir: <strong><?php echo $_SESSION['nama_pengguna']; ?></strong></span>
            <a class="btn btn-danger btn-sm rounded-pill px-3 fw-bold" href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem kasir?')"><i class="bi bi-box-arrow-right"></i> Keluar</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="main-header d-flex justify-content-between align-items-center shadow-sm">
        <div>
            <h1 class="fw-bold mb-1"><i class="bi bi-cart4"></i> POS Ibu Sulihah</h1>
            <p class="mb-0 opacity-75">Sistem Kasir Digital Multi-Barang & Optimasi Kembalian</p>
        </div>
        <div>
            <span class="badge bg-light text-dark px-3 py-2 fs-6"><i class="bi bi-calendar3"></i> <?php echo date('d M Y'); ?></span>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-bag-plus-fill"></i> Pilih Produk Dagangan</h5>
                <form action="index.php" method="POST" class="row g-2 align-items-end">
                    <div class="col-md-7">
                        <label class="form-label small fw-bold text-secondary">Nama Barang</label>
                        <select name="id_produk" class="form-select" required>
                            <option value="" disabled selected>-- Pilih Produk --</option>
                            <?php
                            $query = mysqli_query($koneksi, "SELECT * FROM produk WHERE stok > 0 ORDER BY nama_produk ASC");
                            while ($data = mysqli_fetch_array($query)) {
                                echo "<option value='".$data['id_produk']."'>".$data['nama_produk']." - Rp ".number_format($data['harga'])." (Stok: ".$data['stok'].")</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-secondary">Jumlah Beli</label>
                        <input type="number" name="jumlah" class="form-control" min="1" value="1" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="tambah_keranjang" class="btn btn-primary w-100 fw-bold">
                            <i class="bi bi-plus-lg"></i> Item
                        </button>
                    </div>
                </form>
            </div>

            <div class="card card-custom p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-success"><i class="bi bi-cart-check-fill"></i> Keranjang Belanja Kasir</h5>
                    <?php if(!empty($_SESSION['keranjang'])): ?>
                        <a href="index.php?kosongkan=1" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="return confirm('Apakah Anda yakin ingin mengosongkan isi keranjang belanja?')">
                            <i class="bi bi-trash"></i> Kosongkan
                        </a>
                    <?php endif; ?>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Barang</th>
                                <th width="20%">Harga Satuan</th>
                                <th width="15%">Jumlah</th>
                                <th width="25%">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_belanja = 0;
                            if (!empty($_SESSION['keranjang'])) {
                                foreach ($_SESSION['keranjang'] as $id => $item) {
                                    $subtotal = $item['harga'] * $item['jumlah'];
                                    $total_belanja += $subtotal;
                                    echo "<tr>
                                            <td><span class='fw-bold text-dark'>{$item['nama']}</span></td>
                                            <td>Rp ".number_format($item['harga'])."</td>
                                            <td><span class='badge bg-dark px-2.5'>{$item['jumlah']}</span></td>
                                            <td class='fw-bold text-secondary'>Rp ".number_format($subtotal)."</td>
                                          </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='text-center text-muted py-4'><i class='bi bi-cart-x fs-3 d-block mb-2'></i>Keranjang belanja masih kosong. Silakan pilih barang di atas.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_belanja > 0): ?>
                    <div class="bg-light p-3 rounded border mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold text-uppercase text-secondary">Total Belanjaan Akhir :</span>
                            <h3 class="fw-bold text-danger mb-0">Rp <?php echo number_format($total_belanja); ?></h3>
                        </div>
                        
                        <form action="proses.php" method="POST">
                            <input type="hidden" name="total_belanja" value="<?php echo $total_belanja; ?>">
                            
                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Nominal Uang Dibayar (Rp)</label>
                                    <input type="number" name="uang_bayar" class="form-control form-control-lg" min="0" required placeholder="Contoh: 100000">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small text-muted fw-bold">Nama Pelanggan (Khusus Transaksi Hutang)</label>
                                    <input type="text" name="nama_pelanggan" class="form-control form-control-lg" placeholder="Contoh: Bu Siti">
                                </div>
                            </div>
                            
                            <button type="submit" name="bayar_akhir" class="btn btn-success w-100 btn-lg fw-bold shadow-sm">
                                <i class="bi bi-cash-coin text-warning"></i> Selesai & Hitung Kembalian (Greedy)
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <?php if (isset($_GET['pesan'])): 
                $pesanRaw = urldecode($_GET['pesan']);
                $isHutang = (strpos($pesanRaw, 'Hutang') !== false);
                $isSukses = (strpos($pesanRaw, 'Berhasil') !== false);
                $cetak_id = isset($_GET['cetak_id']) ? $_GET['cetak_id'] : '';
            ?>
                <?php if($isHutang): ?>
                    <div class="result-panel-hutang shadow-sm">
                        <h4 class="text-warning-emphasis fw-bold mb-3"><i class="bi bi-bookmark-dash-fill"></i> Nota Catatan Hutang</h4>
                        <div class="p-3 bg-white rounded border border-warning-subtle text-dark mb-3">
                            <?php echo $pesanRaw; ?>
                        </div>
                        <?php if($cetak_id): ?>
                            <a href="cetak_struk.php?id_transaksi=<?php echo $cetak_id; ?>" target="_blank" class="btn btn-warning w-100 fw-bold rounded-pill text-white shadow-sm">
                                <i class="bi bi-printer"></i> Cetak Nota Hutang Pelanggan
                            </a>
                        <?php endif; ?>
                    </div>
                <?php elseif($isSukses): ?>
                    <div class="result-panel shadow-sm">
                        <h4 class="text-primary fw-bold mb-3"><i class="bi bi-receipt"></i> Struk Transaksi Selesai</h4>
                        <div class="p-3 bg-white rounded border text-dark mb-3">
                            <?php echo $pesanRaw; ?>
                        </div>
                        <?php if($cetak_id): ?>
                            <a href="cetak_struk.php?id_transaksi=<?php echo $cetak_id; ?>" target="_blank" class="btn btn-primary w-100 fw-bold rounded-pill shadow-sm">
                                <i class="bi bi-printer"></i> Cetak Struk Belanja (.PDF)
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger card-custom p-3 shadow-sm"><?php echo $pesanRaw; ?></div>
                <?php endif; ?>
            <?php else: ?>
                <div class="card card-custom text-center h-100 d-flex align-items-center justify-content-center p-5 text-muted bg-white">
                    <i class="bi bi-clock-history display-1 mb-4 text-body-tertiary" style="opacity: 0.3"></i>
                    <h5 class="fw-bold">Menunggu Pembayaran Kasir</h5>
                    <p class="small text-wrap px-3">Daftar struk belanjaan dan pecahan koin/lembar kembalian algoritma greedy akan muncul di sini otomatis sesudah tombol proses diklik.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>