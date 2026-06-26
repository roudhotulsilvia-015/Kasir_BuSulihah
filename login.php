<?php
session_start();
include 'koneksi.php';

// Jika sudah login, langsung dialihkan ke halaman utama kasir
if (isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    // Menggunakan enkripsi MD5 agar pencocokan string password dengan database akurat
    $password = md5($_POST['password']); 

    // Mencari user dengan username dan password MD5 yang cocok
    $query = mysqli_query($koneksi, "SELECT * FROM user WHERE username = '$username' AND password = '$password'");
    
    // Cek apakah data ditemukan
    if (mysqli_num_rows($query) === 1) {
        $row = mysqli_fetch_assoc($query);
        
        // Menyimpan data login ke dalam Session
        $_SESSION['login'] = true;
        $_SESSION['id_user'] = $row['id_user'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['nama_pengguna'] = $row['nama_pengguna'];
        
        header("Location: index.php");
        exit;
    }
    // Jika tidak cocok, set variabel error untuk memunculkan pesan peringatan
    $error = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Toko Ibu Sulihah</title>
    <!-- Bootstrap 5 & Google Fonts Poppins -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1a1e2b, #2c3e50);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }
        .login-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            background: #ffffff;
            overflow: hidden;
            max-width: 400px;
            width: 100%;
        }
    </style>
</head>
<body>

<div class="login-card p-4 mx-3">
    <!-- Header Card Logo & Nama Toko -->
    <div class="text-center mb-4">
        <div class="display-4 text-primary"><i class="bi bi-shop"></i></div>
        <h4 class="fw-bold mt-2 mb-1">Toko Ibu Sulihah</h4>
        <p class="text-muted small">Silakan masuk ke sistem kasir digital</p>
    </div>

    <!-- Alert Peringatan Jika Login Gagal -->
    <?php if (isset($error)): ?>
        <div class="alert alert-danger p-2 small text-center animate__animated animate__shakeX" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i> Username atau password salah!
        </div>
    <?php endif; ?>

    <!-- Form Input Login -->
    <form action="" method="POST">
        <div class="mb-3">
            <label class="form-label small fw-bold text-secondary">Username</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autocomplete="off">
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label small fw-bold text-secondary">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>
        </div>
        <button type="submit" name="login" class="btn btn-primary w-100 fw-bold py-2 rounded-pill shadow-sm">
            Masuk Sekarang <i class="bi bi-box-arrow-in-right"></i>
        </button>
    </form>
</div>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>