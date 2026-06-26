<?php
session_start();
include 'koneksi.php';
include 'fungsi_greedy.php'; // <-- MEMANGGIL FILE ALGORITMA GREEDY YANG BARU

// Proteksi Halaman: Jika belum login, hentikan proses
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['bayar_akhir'])) {
    $total_belanja = $_POST['total_belanja'];
    $uang_bayar = $_POST['uang_bayar'];
    $nama_pelanggan = mysqli_real_escape_string($koneksi, $_POST['nama_pelanggan']);
    
    if (empty($_SESSION['keranjang'])) {
        header("Location: index.php?pesan=" . urlencode("Keranjang belanja kosong!"));
        exit;
    }

    // A. KONDISI 1: TRANSAKSI HUTANG (Uang Bayar Kurang dari Total Belanja)
    if ($uang_bayar < $total_belanja) {
        if (empty($nama_pelanggan)) {
            header("Location: index.php?pesan=" . urlencode("Untuk transaksi hutang, Nama Pelanggan wajib diisi!"));
            exit;
        }

        $sisa_hutang = $total_belanja - $uang_bayar;

        $query_tx = "INSERT INTO transaksi (total_harga, uang_bayar, kembalian, tanggal_transaksi) VALUES ('$total_belanja', '$uang_bayar', 0, NOW())";
        mysqli_query($koneksi, $query_tx);
        $id_transaksi = mysqli_insert_id($koneksi);

        foreach ($_SESSION['keranjang'] as $id_produk => $item) {
            $harga_satuan = $item['harga'];
            $jumlah = $item['jumlah'];
            $query_dt = "INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, harga_satuan) VALUES ('$id_transaksi', '$id_produk', '$jumlah', '$harga_satuan')";
            mysqli_query($koneksi, $query_dt);
            mysqli_query($koneksi, "UPDATE produk SET stok = stok - $jumlah WHERE id_produk = '$id_produk'");
        }

        $query_ht = "INSERT INTO hutang (id_transaksi, nama_pelanggan, sisa_hutang, status_lunas, tanggal_hutang) VALUES ('$id_transaksi', '$nama_pelanggan', '$sisa_hutang', 'Belum Lunas', NOW())";
        mysqli_query($koneksi, $query_ht);

        unset($_SESSION['keranjang']);

        $pesan = "<strong>Transaksi Hutang Tercatat!</strong><br>";
        $pesan .= "Pelanggan: " . htmlspecialchars($nama_pelanggan) . "<br>";
        $pesan .= "Total Belanja: Rp " . number_format($total_belanja) . "<br>";
        $pesan .= "Uang Muka (DP): Rp " . number_format($uang_bayar) . "<br>";
        $pesan .= "Sisa Hutang: <strong>Rp " . number_format($sisa_hutang) . "</strong>";

        header("Location: index.php?pesan=" . urlencode($pesan) . "&cetak_id=" . $id_transaksi);
        exit;

    } else {
        // B. KONDISI 2: TRANSAKSI LUNAS / KEMBALIAN (Uang Pas atau Lebih)
        $kembalian = $uang_bayar - $total_belanja;

        $query_tx = "INSERT INTO transaksi (total_harga, uang_bayar, kembalian, tanggal_transaksi) VALUES ('$total_belanja', '$uang_bayar', '$kembalian', NOW())";
        mysqli_query($koneksi, $query_tx);
        $id_transaksi = mysqli_insert_id($koneksi);

        foreach ($_SESSION['keranjang'] as $id_produk => $item) {
            $harga_satuan = $item['harga'];
            $jumlah = $item['jumlah'];
            $query_dt = "INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, harga_satuan) VALUES ('$id_transaksi', '$id_produk', '$jumlah', '$harga_satuan')";
            mysqli_query($koneksi, $query_dt);
            mysqli_query($koneksi, "UPDATE produk SET stok = stok - $jumlah WHERE id_produk = '$id_produk'");
        }

        // =========================================================================
        // EKSEKUSI FUNGSI GREEDY YANG SUDAH DIPISAH
        // =========================================================================
        $hasil_greedy = hitungKembalianGreedy($kembalian);
        // =========================================================================

        unset($_SESSION['keranjang']);

        $pesan = "<strong>Pembayaran Berhasil / Lunas!</strong><br>";
        $pesan .= "Total Belanja: Rp " . number_format($total_belanja) . "<br>";
        $pesan .= "Uang Dibayar: Rp " . number_format($uang_bayar) . "<br>";
        $pesan .= "Total Kembalian: <strong>Rp " . number_format($kembalian) . "</strong><br><br>";
        $pesan .= "<strong>Rincian Pecahan Uang (Greedy):</strong><br>";
        
        if ($kembalian == 0) {
            $pesan .= "<span class='text-muted small'>Uang pas, tidak ada kembalian.</span>";
        } else {
            foreach ($hasil_greedy as $nominal => $jumlah_lembar) {
                $jenis = ($nominal >= 1000) ? "Lembar / Koin" : "Koin";
                $pesan .= "• Rp " . number_format($nominal) . " : <strong>" . $jumlah_lembar . " " . $jenis . "</strong><br>";
            }
        }

        header("Location: index.php?pesan=" . urlencode($pesan) . "&cetak_id=" . $id_transaksi);
        exit;
    }
}

if (isset($_GET['lunasi'])) {
    $id_hutang = mysqli_real_escape_string($koneksi, $_GET['lunasi']);
    $query_lunas = "UPDATE hutang SET sisa_hutang = 0, status_lunas = 'Lunas' WHERE id_hutang = '$id_hutang'";
    if (mysqli_query($koneksi, $query_lunas)) {
        header("Location: laporan.php?pesan=" . urlencode("Hutang pelanggan berhasil dilunasi!"));
    } else {
        header("Location: laporan.php?pesan=" . urlencode("Gagal melunasi hutang!"));
    }
    exit;
}
?>