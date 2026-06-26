<?php
/**
 * Fungsi Algoritma Greedy untuk Menghitung Pecahan Uang Kembalian Optimal
 * Toko Ibu Sulihah
 * * @param int $kembalian Total nominal kembalian yang harus diberikan
 * @return array Array asosiatif berisi nominal pecahan dan jumlah lembar/koin
 */
function hitungKembalianGreedy($kembalian) {
    // Koin dan lembar uang yang tersedia di Indonesia (Urutan dari terbesar ke terkecil)
    $pecahan = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500, 200, 100];
    
    $sisa_kembalian = $kembalian;
    $hasil_greedy = [];

    // Proses Greedy: Ambil pecahan terbesar yang muat secara berulang-ulang (pilihan lokal optimal)
    foreach ($pecahan as $p) {
        if ($sisa_kembalian >= $p) {
            // Tentukan berapa banyak lembar/koin pecahan tersebut yang bisa diambil
            $lembar = floor($sisa_kembalian / $p);
            $hasil_greedy[$p] = $lembar;
            
            // Kurangi sisa kembalian dengan total uang yang sudah diambil (sisa hasil bagi)
            $sisa_kembalian = $sisa_kembalian % $p;
        }
    }

    return $hasil_greedy;
}
?>