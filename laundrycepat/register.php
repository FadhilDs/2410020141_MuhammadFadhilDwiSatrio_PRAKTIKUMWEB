<?php
// register.php
$page_title = "Daftar Akun Baru";
require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('customer/dashboard.php');
    }
}

$error = '';
$success = '';

if (isset($_POST['register'])) {
    $nama = sanitize($_POST['nama']);
    $email = sanitize($_POST['email']);
    $password = sanitize($_POST['password']);
    $confirm_password = sanitize($_POST['confirm_password']);
    $no_hp = sanitize($_POST['no_hp']);
    $alamat = sanitize($_POST['alamat']);
    
    if (empty($nama) || empty($email) || empty($password) || empty($no_hp) || empty($alamat)) {
        $error = 'Semua field wajib diisi!';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi kata sandi tidak cocok!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } else {
        if (!isset($pdo)) {
            $error = 'Koneksi database terganggu. Pastikan Laragon Anda sudah aktif.';
        } else {
            try {
                // Check if email already registered
                $stmt = $pdo->prepare("SELECT id_user FROM tabel_users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'Alamat email ini sudah terdaftar!';
                } else {
                    $pdo->beginTransaction();
                    
                    // 1. Insert into tabel_users
                    $hashed_pass = password_hash($password, PASSWORD_BCRYPT);
                    $stmt_user = $pdo->prepare("INSERT INTO tabel_users (nama, email, password, role) VALUES (?, ?, ?, 'customer')");
                    $stmt_user->execute([$nama, $email, $hashed_pass]);
                    $id_user = $pdo->lastInsertId();
                    
                    // 2. Insert into tabel_pelanggan
                    $stmt_pel = $pdo->prepare("INSERT INTO tabel_pelanggan (id_user, nama, no_hp, alamat) VALUES (?, ?, ?, ?)");
                    $stmt_pel->execute([$id_user, $nama, $no_hp, $alamat]);
                    
                    $pdo->commit();
                    $success = 'Pendaftaran berhasil! Silakan masuk dengan akun Anda.';
                    
                    // Clear inputs after success
                    $_POST = array();
                }
            } catch (\PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Gagal menyimpan data: ' . $e->getMessage();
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
    <div class="max-w-lg w-full space-y-8 bg-white dark:bg-slate-800 p-8 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-700/60 relative">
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
            <div class="flex justify-center text-blue-600 dark:text-blue-400 text-5xl mb-3">
                <i class="fa-solid fa-soap animate-bounce"></i>
            </div>
            <h2 class="text-center text-3xl font-extrabold text-slate-900 dark:text-white">
                Daftar Akun Baru
            </h2>
            <p class="mt-1 text-center text-sm text-slate-500 dark:text-slate-400">
                Lengkapi formulir di bawah untuk mendaftar sebagai pelanggan.
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/40 p-4 text-sm text-rose-700 dark:text-rose-450 flex gap-3">
                <i class="fa-solid fa-triangle-exclamation text-lg mt-0.5 flex-shrink-0 text-rose-500"></i>
                <div>
                    <h4 class="font-semibold">Pendaftaran Gagal</h4>
                    <p class="text-xs mt-0.5"><?php echo $error; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/40 p-4 text-sm text-emerald-755 dark:text-emerald-400 flex gap-3">
                <i class="fa-solid fa-circle-check text-lg mt-0.5 flex-shrink-0 text-emerald-500"></i>
                <div>
                    <h4 class="font-semibold">Sukses!</h4>
                    <p class="text-xs mt-0.5"><?php echo $success; ?></p>
                    <a href="login.php" class="inline-block mt-3 bg-emerald-600 text-white font-semibold py-1.5 px-4 rounded-lg text-xs hover:bg-emerald-700 transition">Ke Halaman Login</a>
                </div>
            </div>
        <?php endif; ?>

        <form class="space-y-5" method="POST" action="register.php">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="nama" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Nama Lengkap</label>
                    <input id="nama" name="nama" type="text" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-450 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all text-sm" placeholder="Nama Lengkap" value="<?php echo isset($_POST['nama']) ? sanitize($_POST['nama']) : ''; ?>">
                </div>
                
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Alamat Email</label>
                    <input id="email" name="email" type="email" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-450 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all text-sm" placeholder="nama@email.com" value="<?php echo isset($_POST['email']) ? sanitize($_POST['email']) : ''; ?>">
                </div>

                <div>
                    <label for="no_hp" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Nomor HP / WhatsApp</label>
                    <input id="no_hp" name="no_hp" type="text" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-450 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all text-sm" placeholder="Contoh: 08123456789" value="<?php echo isset($_POST['no_hp']) ? sanitize($_POST['no_hp']) : ''; ?>">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Kata Sandi</label>
                    <input id="password" name="password" type="password" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-450 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all text-sm" placeholder="••••••••">
                </div>

                <div class="sm:col-span-2">
                    <label for="confirm_password" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Konfirmasi Kata Sandi</label>
                    <input id="confirm_password" name="confirm_password" type="password" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-450 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all text-sm" placeholder="••••••••">
                </div>

                <div class="sm:col-span-2">
                    <label for="alamat" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Alamat Lengkap</label>
                    <textarea id="alamat" name="alamat" required rows="3" class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-450 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white transition-all text-sm" placeholder="Tuliskan alamat lengkap pengantaran dan pickup..."><?php echo isset($_POST['alamat']) ? sanitize($_POST['alamat']) : ''; ?></textarea>
                </div>
            </div>

            <div>
                <button type="submit" name="register" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-semibold rounded-xl text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition shadow-lg shadow-blue-200 dark:shadow-none">
                    Daftar Akun
                </button>
            </div>
            
            <div class="text-center pt-1">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Sudah memiliki akun? <a href="login.php" class="font-semibold text-blue-600 dark:text-blue-400 hover:underline">Masuk di sini</a>
                </p>
            </div>
        </form>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
