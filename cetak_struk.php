<?php
session_start();
include 'koneksi.php';

// Proteksi Halaman
if (!isset($_SESSION['login'])) {
    echo "Silakan login terlebih dahulu.";
    exit;
}

// Ambil ID Transaksi dari URL
if (!isset($_GET['id_transaksi'])) {
    echo "ID Transaksi tidak ditemukan.";
    exit;
}

$id_transaksi = mysqli_real_escape_string($koneksi, $_GET['id_transaksi']);

// Ambil data transaksi utama
$query_tx = mysqli_query($koneksi, "SELECT * FROM transaksi WHERE id_transaksi = '$id_transaksi'");
$tx = mysqli_fetch_assoc($query_tx);

if (!$tx) {
    echo "Data transaksi tidak ditemukan di database.";
    exit;
}

// Cek apakah transaksi ini berstatus hutang
$query_hutang = mysqli_query($koneksi, "SELECT * FROM hutang WHERE id_transaksi = '$id_transaksi'");
$hutang = mysqli_fetch_assoc($query_hutang);
$is_hutang = (mysqli_num_rows($query_hutang) > 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk_<?php echo $tx['id_transaksi']; ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace; /* Font khas struk kasir */
            font-size: 12px;
            color: #000;
            width: 250px; /* Lebar standar kertas thermal mini */
            margin: 0 auto;
            padding: 10px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .clear { clear: both; }
        .line { border-top: 1px dashed #000; margin: 5px 0; }
        .table-item { width: 100%; border-collapse: collapse; }
        .table-item td { padding: 3px 0; vertical-align: top; }
        .header-toko { margin-bottom: 10px; }
        .footer-struk { margin-top: 15px; font-size: 11px; }
        /* Sembunyikan tombol cetak saat kertas diprint */
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<!-- window.print() membuat halaman otomatis memunculkan printer dialog saat dibuka -->
<body onload="window.print();">

    <div class="no-print" style="margin-bottom: 15px; text-align: center;">
        <button onclick="window.print();" style="padding: 6px 12px; font-weight: bold; background-color: #0d6efd; color: white; border: none; border-radius: 4px; cursor: pointer;">Print Struk</button>
        <button onclick="window.close();" style="padding: 6px 12px; background-color: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer;">Tutup</button>
        <div class="line"></div>
    </div>

    <!-- Header Struk -->
    <div class="text-center header-toko">
        <strong style="font-size: 14px;">TOKO IBU SULIHAH</strong><br>
        <span>Kelola Belanja Jadi Berkah</span><br>
        <small>Tgl: <?php echo date('d/m/Y H:i', strtotime($tx['tanggal_transaksi'])); ?></small><br>
        <small>No: #TX-<?php echo $tx['id_transaksi']; ?></small>
    </div>

    <div class="line"></div>

    <!-- Info Pelanggan jika Hutang -->
    <?php if ($is_hutang): ?>
        <div style="font-size: 11px; margin-bottom: 5px;">
            <strong>NOTA HUTANG (BELUM LUNAS)</strong><br>
            Pelanggan: <?php echo htmlspecialchars($hutang['nama_pelanggan']); ?>
        </div>
        <div class="line"></div>
    <?php endif; ?>

    <!-- Daftar Item Barang -->
    <table class="table-item">
        <?php
        $q_detail = mysqli_query($koneksi, "SELECT dt.*, p.nama_produk FROM detail_transaksi dt JOIN produk p ON dt.id_produk = p.id_produk WHERE dt.id_transaksi = '$id_transaksi'");
        while ($item = mysqli_fetch_assoc($q_detail)) {
            $subtotal = $item['harga_satuan'] * $item['jumlah'];
            echo "<tr>";
            echo "<td colspan='2'>".htmlspecialchars($item['nama_produk'])."</td>";
            echo "</tr>";
            echo "<tr>";
            echo "<td>".$item['jumlah']." x Rp ".number_format($item['harga_satuan'])."</td>";
            echo "<td class='text-right'>Rp ".number_format($subtotal)."</td>";
            echo "</tr>";
        }
        ?>
    </table>

    <div class="line"></div>

    <!-- Kalkulasi Total Pembayaran -->
    <table class="table-item">
        <tr>
            <td><strong>TOTAL:</strong></td>
            <td class="text-right"><strong>Rp <?php echo number_format($tx['total_harga']); ?></strong></td>
        </tr>
        <tr>
            <td>Bayar:</td>
            <td class="text-right">Rp <?php echo number_format($tx['uang_bayar']); ?></td>
        </tr>
        
        <?php if ($is_hutang): ?>
            <tr>
                <td><strong style="color: red;">Sisa Hutang:</strong></td>
                <td class="text-right" style="color: red;"><strong>Rp <?php echo number_format($hutang['sisa_hutang']); ?></strong></td>
            </tr>
        <?php else: ?>
            <tr>
                <td>Kembalian:</td>
                <td class="text-right">Rp <?php echo number_format($tx['kembalian']); ?></td>
            </tr>
        <?php endif; ?>
    </table>

    <div class="line"></div>

    <!-- Keterangan Footer Struk -->
    <div class="text-center footer-struk">
        <strong>Terima Kasih Atas Kunjungan Anda</strong><br>
        <span>Barang yang sudah dibeli<br>tidak dapat ditukar/dikembalikan.</span>
    </div>

</body>
</html>