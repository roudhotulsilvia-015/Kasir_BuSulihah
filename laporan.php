<?php 
session_start();
include 'koneksi.php'; 

// Proteksi Halaman: Jika belum login, tendang ke login.php
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// 1. Hitung total omzet global dari tabel transaksi
$query_omzet = mysqli_query($koneksi, "SELECT SUM(total_harga) as total_omzet FROM transaksi");
$res_omzet = mysqli_fetch_array($query_omzet);
$total_omzet = $res_omzet['total_omzet'] ?? 0;

// 2. Hitung total produk terjual dari tabel detail_transaksi
$query_terjual = mysqli_query($koneksi, "SELECT SUM(jumlah) as total_terjual FROM detail_transaksi");
$res_terjual = mysqli_fetch_array($query_terjual);
$total_terjual = $res_terjual['total_terjual'] ?? 0;

// 3. Hitung total piutang yang belum lunas
$query_total_hutang = mysqli_query($koneksi, "SELECT SUM(sisa_hutang) as total_hutang FROM hutang WHERE status_lunas = 'Belum Lunas'");
$res_hutang = mysqli_fetch_array($query_total_hutang);
$total_piutang = $res_hutang['total_hutang'] ?? 0;

// 4. AMBIL DATA UNTUK GRAFIK (Penjualan per Hari / Tanggal)
$tanggal_grafik = [];
$omzet_grafik = [];
$query_grafik = mysqli_query($koneksi, "SELECT DATE(tanggal_transaksi) as tgl, SUM(total_harga) as total FROM transaksi GROUP BY DATE(tanggal_transaksi) ORDER BY tgl ASC LIMIT 7");

while($row_g = mysqli_fetch_array($query_grafik)) {
    // Format tanggal menjadi d/m/Y untuk label grafik
    $tanggal_grafik[] = date('d M', strtotime($row_g['tgl']));
    $omzet_grafik[] = $row_g['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Toko Ibu Sulihah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Pustaka Chart.js untuk Grafik -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f0f2f5; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .stat-card { padding: 25px 20px; border-radius: 12px; color: white; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 4px 10px rgba(0,0,0,0.08); }
        .bg-omzet { background: linear-gradient(45deg, #0d6efd, #0a58ca); }
        .bg-terjual { background: linear-gradient(45deg, #fd7e14, #e65c00); }
        .bg-hutang { background: linear-gradient(45deg, #dc3545, #b02a37); }
        .table th { font-weight: 600; background-color: #f8f9fa; color: #495057; }
        .badge-barang { background-color: #e9ecef; color: #495057; padding: 4px 8px; border-radius: 6px; font-size: 0.85rem; display: inline-block; margin: 2px; border: 1px solid #dee2e6; }
    </style>
</head>
<body>

<!-- Navbar Navigasi -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-shop"></i> Toko Ibu Sulihah</a>
        <div class="navbar-nav me-auto">
            <a class="nav-link" href="index.php"><i class="bi bi-cart-plus"></i> Transaksi Kasir</a>
            <a class="nav-link" href="produk.php"><i class="bi bi-box-seam"></i> Kelola Produk</a>
            <a class="nav-link active" href="laporan.php"><i class="bi bi-graph-up-arrow"></i> Laporan Penjualan</a>
        </div>
        <div class="navbar-nav ms-auto align-items-center">
            <span class="navbar-text text-white me-3 small"><i class="bi bi-person-circle text-primary"></i> Kasir: <strong><?php echo $_SESSION['nama_pengguna']; ?></strong></span>
            <a class="btn btn-danger btn-sm rounded-pill px-3 fw-bold" href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem kasir?')"><i class="bi bi-box-arrow-right"></i> Keluar</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    
    <div class="mb-4">
        <h2 class="fw-bold mb-0">Laporan Penjualan & Keuangan</h2>
        <p class="text-muted">Aktivitas pembukuan otomatis Toko Ibu Sulihah</p>
    </div>

    <?php if(isset($_GET['pesan'])): ?>
        <div class="alert alert-success alert-dismissible fade show card-custom p-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars(urldecode($_GET['pesan'])); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Row Ringkasan Statistik -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card bg-omzet">
                <div>
                    <h6 class="text-uppercase opacity-75 small fw-bold">Total Omzet</h6>
                    <h2 class="mb-0 fw-bold">Rp <?php echo number_format($total_omzet); ?></h2>
                </div>
                <i class="bi bi-wallet2 display-4 opacity-50"></i>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-terjual">
                <div>
                    <h6 class="text-uppercase opacity-75 small fw-bold">Produk Terjual</h6>
                    <h2 class="mb-0 fw-bold"><?php echo number_format($total_terjual); ?> Item</h2>
                </div>
                <i class="bi bi-cart-check display-4 opacity-50"></i>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-hutang">
                <div>
                    <h6 class="text-uppercase opacity-75 small fw-bold">Total Piutang (Belum Lunas)</h6>
                    <h2 class="mb-0 fw-bold">Rp <?php echo number_format($total_piutang); ?></h2>
                </div>
                <i class="bi bi-journal-x display-4 opacity-50"></i>
            </div>
        </div>
    </div>

    <!-- SEKSI GRAFIK NAIK TURUN PENJUALAN -->
    <div class="card card-custom shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-bar-chart-line-fill text-primary"></i> Grafik Tren Omzet Penjualan</h5>
            <div style="position: relative; height:300px; width:100%">
                <canvas id="grafikPenjualan"></canvas>
            </div>
        </div>
    </div>

    <!-- TABEL 1: CATATAN HUTANG AKTIF -->
    <div class="card card-custom border-start border-danger border-4 shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-bold text-danger mb-3"><i class="bi bi-bookmark-x-fill"></i> Daftar Hutang Belum Lunas</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="15%">Tanggal Hutang</th>
                            <th width="20%">Nama Pelanggan</th>
                            <th width="15%">Total Belanja</th>
                            <th width="15%">Uang Muka (DP)</th>
                            <th width="15%">Sisa Hutang</th>
                            <th width="15%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no_h = 1;
                        $q_hutang = mysqli_query($koneksi, "SELECT h.*, t.total_harga, t.uang_bayar FROM hutang h JOIN transaksi t ON h.id_transaksi = t.id_transaksi WHERE h.status_lunas = 'Belum Lunas' ORDER BY h.tanggal_hutang DESC");
                        
                        if(mysqli_num_rows($q_hutang) == 0){
                            echo "<tr><td colspan='7' class='text-center text-muted py-4'><i class='bi bi-emoji-smile text-success fs-4 d-block mb-2'></i>Tidak ada data hutang aktif. Semua pelanggan lunas!</td></tr>";
                        }
                        
                        while($row_h = mysqli_fetch_array($q_hutang)){
                            echo "<tr>";
                            echo "<td>".$no_h++."</td>";
                            echo "<td>".date('d/m/Y H:i', strtotime($row_h['tanggal_hutang']))."</td>";
                            echo "<td><span class='fw-bold text-dark'>".htmlspecialchars($row_h['nama_pelanggan'])."</span></td>";
                            echo "<td>Rp ".number_format($row_h['total_harga'])."</td>";
                            echo "<td>Rp ".number_format($row_h['uang_bayar'])."</td>";
                            echo "<td><span class='text-danger fw-bold'>Rp ".number_format($row_h['sisa_hutang'])."</span></td>";
                            echo "<td class='text-center'><a href='proses.php?lunasi=".$row_h['id_hutang']."' class='btn btn-success btn-sm rounded-pill px-3' onclick='return confirm(\"Apakah Anda yakin pelanggan ".htmlspecialchars($row_h['nama_pelanggan'])." sudah melunasi hutang?\")'><i class='bi bi-check-lg'></i> Set Lunas</a></td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TABEL 2: LOG RIWAYAT TRANSAKSI -->
    <div class="card card-custom shadow-sm">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary"></i> Semua Riwayat Transaksi</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="15%">Tanggal / Waktu</th>
                            <th width="40%">Daftar Barang Belanjaan (Jumlah)</th>
                            <th width="15%">Total Harga</th>
                            <th width="12%">Uang Bayar</th>
                            <th width="13%">Kembalian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        $query_table = mysqli_query($koneksi, "SELECT * FROM transaksi ORDER BY tanggal_transaksi DESC");
                        
                        if(mysqli_num_rows($query_table) == 0){
                            echo "<tr><td colspan='6' class='text-center text-muted py-4'>Belum ada transaksi recorded dalam database.</td></tr>";
                        }

                        while ($row = mysqli_fetch_array($query_table)) {
                            $id_tx = $row['id_transaksi'];
                            $q_detail = mysqli_query($koneksi, "SELECT dt.jumlah, p.nama_produk FROM detail_transaksi dt JOIN produk p ON dt.id_produk = p.id_produk WHERE dt.id_transaksi = '$id_tx'");
                            
                            $html_barang = "";
                            while($d = mysqli_fetch_array($q_detail)){
                                $html_barang .= "<span class='badge-barang'><i class='bi bi-box-seam text-primary me-1'></i> " . htmlspecialchars($d['nama_produk']) . " <strong>(" . $d['jumlah'] . ")</strong></span>";
                            }

                            echo "<tr>";
                            echo "<td>".$no++."</td>";
                            echo "<td>".date('d/m/Y H:i', strtotime($row['tanggal_transaksi']))." WIB</td>";
                            echo "<td>".$html_barang."</td>";
                            echo "<td><span class='fw-bold'>Rp ".number_format($row['total_harga'])."</span></td>";
                            echo "<td>Rp ".number_format($row['uang_bayar'])."</td>";
                            echo "<td><span class='text-success fw-bold'>Rp ".number_format($row['kembalian'])."</span></td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- RENDER JAVASCRIPT UNTUK CHART.JS -->
<script>
    const ctx = document.getElementById('grafikPenjualan').getContext('2d');
    
    // Data dari query PHP dipindahkan ke JavaScript lewat json_encode
    const labelsTanggal = <?php echo json_encode($tanggal_grafik); ?>;
    const dataOmzet = <?php echo json_encode($omzet_grafik); ?>;

    new Chart(ctx, {
        type: 'line', // Jenis grafik garis (bagus untuk melihat naik turun)
        data: {
            labels: labelsTanggal,
            datasets: [{
                label: 'Omzet Penjualan (Rp)',
                data: dataOmzet,
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                borderWidth: 3,
                tension: 0.3, // Membuat lengkungan garis lebih halus
                fill: true,
                pointBackgroundColor: '#0d6efd',
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        // Memformat angka ribuan di grafik y-axis
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Omzet: Rp ' + context.raw.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });
</script>
</body>
</html>