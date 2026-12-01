<?php
session_start();
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
    if (mysqli_num_rows($query) === 1) {
        $user = mysqli_fetch_assoc($query);
        if (password_verify($password, $user['password']) || $password === $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];
            header("Location: index.php");
            exit();
        } else {
            $error = 'Password tidak cocok!';
        }
    } else {
        $error = 'Username tidak ditemukan!';
    }
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - POS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="card-neon overflow-hidden w-full max-w-4xl grid grid-cols-1 md:grid-cols-2">

        <!-- Visual Banner Kiri -->

        <div class="p-8 md:p-12 flex flex-col justify-between relative bg-cover bg-center" style="background-image: linear-gradient(rgba(14, 14, 31, 0.85), rgba(14, 14, 31, 0.95)), url('https://images.unsplash.com/photo-1555396273-367ea4eb4db5?q=80&w=800&auto=format&fit=crop');">
            <div class="z-10 text-center my-auto space-y-4">
                <div class="w-20 h-20 bg-purple-900/40 rounded-2xl mx-auto flex items-center justify-center border border-purple-500/30 shadow-[0_0_20px_rgba(124,58,237,0.3)]">
                    <i class="fa-solid fa-cart-shopping text-4xl text-purple-400"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-wide text-white">Sistem POS</h1>
                    <p class="text-purple-300 text-sm font-medium">Toko / Kantin Digital</p>
                </div>
                <p class="text-xs text-slate-400 max-w-xs mx-auto leading-relaxed pt-2">   
                    Kelola transaksi, stok, dan laporan dengan lebih mudah.
                </p>
            </div>
        </div>

        <!-- Form Right -->
         
        <div class="p-8 md:p-12 flex flex-col justify-center bg-[#131326]">
            <div class="text-center mb-8">
                <h2 class="text-2xl font-bold text-white">Login</h2>
                <p class="text-xs text-slate-400 mt-1">Masuk untuk melanjutkan</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="mb-4 p-3 bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs rounded-lg flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?= $error ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 text-sm"><i class="fa-regular fa-user"></i></span>
                    <input type="text" name="username" required placeholder="Masukkan username" class="w-full pl-10 pr-4 py-2.5 text-sm input-neon rounded-lg">
                </div>

                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 text-sm"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="passwordInput" name="password" required placeholder="Masukkan password" class="w-full pl-10 pr-10 py-2.5 text-sm input-neon rounded-lg">
                    <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-500 text-sm"><i class="fa-regular fa-eye" id="eyeIcon"></i></button>
                </div>

                <button type="submit" name="login" class="w-full py-2.5 btn-purple font-semibold text-sm rounded-lg">Login</button>
            </form>

            <div class="text-center mt-6">
                <p class="text-xs text-slate-500">Belum punya akun? <a href="#" class="text-purple-400 hover:underline font-medium">Hubungi Administrator</a></p>
            </div>
        </div>
    </div>

    <script>
    function togglePassword() {
        const input = document.getElementById('passwordInput');
        const icon = document.getElementById('eyeIcon');
        input.type = input.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('fa-eye-slash');
    }
    </script>
</body>
</html>