<?php
// login.php
$page_title = "Masuk Akun";
require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('customer/dashboard.php');
    
    }
}

$error = '';

if (isset($_POST['login'])) {
    $email = sanitize($_POST['email']);
    $password = sanitize($_POST['password']);
    
    if (empty($email) || empty($password)) {
        $error = 'Email dan password tidak boleh kosong!';
    } else {
        if (!isset($pdo)) {
            $error = 'Koneksi database terganggu. Pastikan Laragon Anda sudah aktif.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM tabel_users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    // Start Session and save details
                    $_SESSION['user_id'] = $user['id_user'];
                    $_SESSION['nama'] = $user['nama'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    
                    if ($user['role'] === 'admin') {
                        redirect('admin/dashboard.php');
                    } else {
                        // Retrieve id_pelanggan
                        $stmt_pel = $pdo->prepare("SELECT id_pelanggan FROM tabel_pelanggan WHERE id_user = ?");
                        $stmt_pel->execute([$user['id_user']]);
                        $pelanggan = $stmt_pel->fetch();
                        
                        $_SESSION['customer_id'] = $pelanggan ? $pelanggan['id_pelanggan'] : null;
                        redirect('customer/dashboard.php');
                    }
                } else {
                    $error = 'Email atau password salah!';
                }
            } catch (\PDOException $e) {
                $error = 'Kesalahan database: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - LaundryCepat</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'sans-serif'] }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        if (localStorage.getItem('theme') === 'dark' || 
            (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-slate-100 min-h-screen flex flex-col justify-center items-center py-12 px-4 sm:px-6 lg:px-8 transition-colors duration-300">
    <div class="max-w-md w-full space-y-8 bg-white dark:bg-slate-800 p-8 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-700/60 relative">
        <!-- Floating Home and Theme buttons inside Auth page -->
        <div class="absolute top-4 right-4 flex gap-2">
            <button type="button" class="theme-toggle p-2 text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 rounded-lg transition">
                <i class="fa-solid fa-sun dark:hidden"></i>
                <i class="fa-solid fa-moon hidden dark:block"></i>
            </button>
            <a href="index.php" class="p-2 text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 rounded-lg transition">
                <i class="fa-solid fa-house"></i>
            </a>
        </div>

        <div>
            <div class="flex justify-center text-blue-600 dark:text-blue-400 text-5xl mb-4">
                <i class="fa-solid fa-soap animate-pulse"></i>
            </div>
            <h2 class="text-center text-3xl font-extrabold text-slate-900 dark:text-white">
                Masuk Akun
            </h2>
            <p class="mt-2 text-center text-sm text-slate-500 dark:text-slate-400">
                LaundryCepat - Smart Laundry Management System
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/40 p-4 text-sm text-rose-700 dark:text-rose-450 flex gap-3">
                <i class="fa-solid fa-triangle-exclamation text-lg mt-0.5 flex-shrink-0 text-rose-500"></i>
                <div>
                    <h4 class="font-semibold">Login Gagal</h4>
                    <p class="text-xs mt-0.5"><?php echo $error; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <form class="mt-8 space-y-6" method="POST" action="login.php">
            <div class="rounded-md space-y-4">
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Alamat Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 dark:text-slate-500">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <input id="email" name="email" type="email" required class="appearance-none rounded-xl relative block w-full pl-10 pr-4 py-3 border border-slate-200 dark:border-slate-700 placeholder-slate-400 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white dark:focus:bg-slate-900 transition-all text-sm" placeholder="nama@email.com" value="<?php echo isset($_POST['email']) ? sanitize($_POST['email']) : ''; ?>">
                    </div>
                </div>
                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 dark:text-slate-500">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input id="password" name="password" type="password" required class="appearance-none rounded-xl relative block w-full pl-10 pr-10 py-3 border border-slate-200 dark:border-slate-700 placeholder-slate-400 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white dark:focus:bg-slate-900 transition-all text-sm" placeholder="••••••••">
                        <button type="button" id="toggle-password" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 dark:text-slate-500 hover:text-slate-650 transition">
                            <i class="fa-solid fa-eye" id="eye-icon"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div>
                <button type="submit" name="login" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-semibold rounded-xl text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition shadow-lg shadow-blue-200 dark:shadow-none">
                    Masuk Akun
                </button>
            </div>
            
            <div class="text-center pt-2">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Belum punya akun? <a href="register.php" class="font-semibold text-blue-600 dark:text-blue-400 hover:underline">Daftar Sekarang</a>
                </p>
            </div>
        </form>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const togglePassword = document.getElementById('toggle-password');
            const password = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            
            if (togglePassword && password && eyeIcon) {
                togglePassword.addEventListener('click', () => {
                    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                    password.setAttribute('type', type);
                    if (type === 'text') {
                        eyeIcon.classList.remove('fa-eye');
                        eyeIcon.classList.add('fa-eye-slash');
                    } else {
                        eyeIcon.classList.remove('fa-eye-slash');
                        eyeIcon.classList.add('fa-eye');
                    }
                });
            }
        });
    </script>
</body>
</html>
