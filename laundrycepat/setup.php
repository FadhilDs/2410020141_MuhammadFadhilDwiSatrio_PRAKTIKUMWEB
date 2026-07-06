<?php
// setup.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$message = '';
$status = 'pending'; // pending, success, error

if (isset($_POST['install'])) {
    try {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        // 1. Connect to MySQL without DB
        $pdo = new PDO("mysql:host=$host;charset=$charset", $user, $pass, $options);
        
        // 2. Create database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `laundrycepat` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        $pdo->exec("USE `laundrycepat`;");
        
        // 3. Create tabel_users
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tabel_users` (
            `id_user` INT AUTO_INCREMENT PRIMARY KEY,
            `nama` VARCHAR(100) NOT NULL,
            `email` VARCHAR(100) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer'
        ) ENGINE=InnoDB;");
        
        // 4. Create tabel_pelanggan
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tabel_pelanggan` (
            `id_pelanggan` INT AUTO_INCREMENT PRIMARY KEY,
            `id_user` INT NOT NULL,
            `nama` VARCHAR(100) NOT NULL,
            `no_hp` VARCHAR(20) NOT NULL,
            `alamat` TEXT NOT NULL,
            FOREIGN KEY (`id_user`) REFERENCES `tabel_users`(`id_user`) ON DELETE CASCADE
        ) ENGINE=InnoDB;");
        
        // 5. Create tabel_layanan
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tabel_layanan` (
            `id_layanan` INT AUTO_INCREMENT PRIMARY KEY,
            `nama_layanan` VARCHAR(100) NOT NULL,
            `harga` DECIMAL(10,2) NOT NULL,
            `estimasi` VARCHAR(50) NOT NULL
        ) ENGINE=InnoDB;");
        
        // 6. Create tabel_pesanan
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tabel_pesanan` (
            `id_pesanan` INT AUTO_INCREMENT PRIMARY KEY,
            `id_pelanggan` INT NOT NULL,
            `id_layanan` INT,
            `berat` DECIMAL(5,2) NOT NULL,
            `total_harga` DECIMAL(10,2) NOT NULL,
            `tanggal` DATE NOT NULL,
            `status` ENUM('diterima', 'dicuci', 'diproses', 'selesai') NOT NULL DEFAULT 'diterima',
            `no_transaksi` VARCHAR(50) NOT NULL UNIQUE,
            `antar_jemput` TINYINT(1) NOT NULL DEFAULT 0,
            `catatan` TEXT,
            `jadwal_pickup` DATE,
            FOREIGN KEY (`id_pelanggan`) REFERENCES `tabel_pelanggan`(`id_pelanggan`) ON DELETE CASCADE,
            FOREIGN KEY (`id_layanan`) REFERENCES `tabel_layanan`(`id_layanan`) ON DELETE SET NULL
        ) ENGINE=InnoDB;");
        
        // 7. Create tabel_pembayaran
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tabel_pembayaran` (
            `id_pembayaran` INT AUTO_INCREMENT PRIMARY KEY,
            `id_pesanan` INT NOT NULL,
            `metode` ENUM('cash', 'transfer', 'e-wallet') NOT NULL DEFAULT 'cash',
            `jumlah` DECIMAL(10,2) NOT NULL,
            `status` ENUM('belum bayar', 'sudah bayar') NOT NULL DEFAULT 'belum bayar',
            FOREIGN KEY (`id_pesanan`) REFERENCES `tabel_pesanan`(`id_pesanan`) ON DELETE CASCADE
        ) ENGINE=InnoDB;");
        
        // 8. Seed default services if empty
        $stmt = $pdo->query("SELECT COUNT(*) FROM `tabel_layanan`");
        if ($stmt->fetchColumn() == 0) {
            $insert_layanan = "INSERT INTO `tabel_layanan` (`nama_layanan`, `harga`, `estimasi`) VALUES
            ('Cuci Kering', 6000.00, '2 Hari'),
            ('Cuci Setrika', 8000.00, '2 Hari'),
            ('Express', 12000.00, '1 Hari (24 Jam)'),
            ('Laundry Sepatu', 25000.00, '3 Hari'),
            ('Laundry Karpet', 15000.00, '4 Hari')";
            $pdo->exec($insert_layanan);
        }
        
        // 9. Seed Admin Account if empty
        $stmt_admin = $pdo->prepare("SELECT COUNT(*) FROM `tabel_users` WHERE `role` = 'admin'");
        $stmt_admin->execute();
        if ($stmt_admin->fetchColumn() == 0) {
            $admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
            $stmt_insert_admin = $pdo->prepare("INSERT INTO `tabel_users` (`nama`, `email`, `password`, `role`) VALUES (?, ?, ?, ?)");
            $stmt_insert_admin->execute(['Administrator', 'admin@laundrycepat.com', $admin_pass, 'admin']);
        }

        // 10. Seed Customer Account if empty (for demo)
        $stmt_customer = $pdo->prepare("SELECT COUNT(*) FROM `tabel_users` WHERE `role` = 'customer'");
        $stmt_customer->execute();
        if ($stmt_customer->fetchColumn() == 0) {
            $cust_pass = password_hash('customer123', PASSWORD_BCRYPT);
            $stmt_insert_cust = $pdo->prepare("INSERT INTO `tabel_users` (`nama`, `email`, `password`, `role`) VALUES (?, ?, ?, ?)");
            $stmt_insert_cust->execute(['Budi Santoso', 'budi@gmail.com', $cust_pass, 'customer']);
            $id_user = $pdo->lastInsertId();

            $stmt_insert_pel = $pdo->prepare("INSERT INTO `tabel_pelanggan` (`id_user`, `nama`, `no_hp`, `alamat`) VALUES (?, ?, ?, ?)");
            $stmt_insert_pel->execute([$id_user, 'Budi Santoso', '081234567890', 'Jl. Merdeka No. 12, Jakarta']);
        }
        
        $status = 'success';
        $message = 'Database dan tabel LaundryCepat berhasil diinisialisasi!';
    } catch (\PDOException $e) {
        $status = 'error';
        $message = 'Gagal melakukan instalasi database: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - LaundryCepat</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-2xl shadow-xl border border-slate-100">
        <div>
            <div class="flex justify-center text-blue-600 text-5xl mb-4">
                <i class="fa-solid fa-soap animate-spin" style="animation-duration: 4s;"></i>
            </div>
            <h2 class="text-center text-3xl font-extrabold text-slate-800">
                Database Setup
            </h2>
            <p class="mt-2 text-center text-sm text-slate-500">
                LaundryCepat - Smart Laundry Management System
            </p>
        </div>

        <?php if ($status === 'success'): ?>
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4">
                <div class="flex">
                    <div class="flex-shrink-0 text-emerald-500 text-xl">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-semibold text-emerald-800">Inisialisasi Berhasil</h3>
                        <div class="mt-2 text-xs text-emerald-700 space-y-1">
                            <p><?php echo $message; ?></p>
                            <p class="font-medium mt-3">Akun Default Demo:</p>
                            <ul class="list-disc list-inside">
                                <li><strong>Admin:</strong> admin@laundrycepat.com (pass: admin123)</li>
                                <li><strong>Customer:</strong> budi@gmail.com (pass: customer123)</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex gap-4">
                    <a href="login.php" class="w-full text-center py-2.5 px-4 border border-transparent rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 transition shadow-md shadow-blue-200">
                        Ke Halaman Login <i class="fa-solid fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        <?php elseif ($status === 'error'): ?>
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4">
                <div class="flex">
                    <div class="flex-shrink-0 text-rose-500 text-xl">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-semibold text-rose-800">Instalasi Gagal</h3>
                        <div class="mt-2 text-xs text-rose-700">
                            <p><?php echo $message; ?></p>
                            <p class="mt-3 font-semibold text-slate-800">Cara Mengatasi:</p>
                            <ol class="list-decimal list-inside space-y-1 mt-1">
                                <li>Aktifkan Laragon / XAMPP Anda.</li>
                                <li>Klik tombol <strong>Start All</strong>.</li>
                                <li>Kembali ke halaman ini dan tekan install ulang.</li>
                            </ol>
                        </div>
                    </div>
                </div>
                <form method="POST" class="mt-6">
                    <button type="submit" name="install" class="w-full py-2.5 px-4 border border-transparent rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 transition shadow-md shadow-blue-200">
                        Coba Lagi <i class="fa-solid fa-rotate-right ml-1"></i>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-700 leading-relaxed">
                <p class="font-semibold mb-1">Panduan Setup Database:</p>
                Aplikasi memerlukan database bernama <strong>laundrycepat</strong>. Halaman ini akan membuat database, membuat 5 tabel relasional, dan memasukkan data default secara otomatis.
            </div>
            
            <form method="POST" class="mt-8 space-y-6">
                <div>
                    <button type="submit" name="install" class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-semibold rounded-xl text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition shadow-lg shadow-blue-150">
                        <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                            <i class="fa-solid fa-database group-hover:scale-110 transition"></i>
                        </span>
                        Setup & Inisialisasi Database
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
