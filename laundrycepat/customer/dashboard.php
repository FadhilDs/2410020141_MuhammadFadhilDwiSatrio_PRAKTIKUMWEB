<?php
// customer/dashboard.php
$page_title = "Dashboard Pelanggan";
require_once __DIR__ . '/../config/database.php';

// Authentication Safeguard
if (!isLoggedIn() || !isCustomer()) {
    redirect('../login.php');
}

$id_user = $_SESSION['user_id'];
$customer_id = $_SESSION['customer_id'];

// Get Customer Profile Details
$stmt_pel = $pdo->prepare("SELECT * FROM tabel_pelanggan WHERE id_user = ?");
$stmt_pel->execute([$id_user]);
$profile = $stmt_pel->fetch();

// Ensure customer profile exists; if not, recreate placeholder
if (!$profile) {
    // Fallback if missing
    $stmt_insert = $pdo->prepare("INSERT INTO tabel_pelanggan (id_user, nama, no_hp, alamat) VALUES (?, ?, '', '')");
    $stmt_insert->execute([$id_user, $_SESSION['nama'], '', '']);
    $customer_id = $pdo->lastInsertId();
    $_SESSION['customer_id'] = $customer_id;
    
    $stmt_pel->execute([$id_user]);
    $profile = $stmt_pel->fetch();
}

// Fetch stats for customer
// 1. Total Orders
$stmt_orders = $pdo->prepare("SELECT COUNT(*) FROM tabel_pesanan WHERE id_pelanggan = ?");
$stmt_orders->execute([$customer_id]);
$total_orders = $stmt_orders->fetchColumn();

// 2. Active Orders (non-completed statuses)
$stmt_active = $pdo->prepare("SELECT COUNT(*) FROM tabel_pesanan WHERE id_pelanggan = ? AND status != 'selesai'");
$stmt_active->execute([$customer_id]);
$active_orders = $stmt_active->fetchColumn();

// 3. Completed Orders
$stmt_completed = $pdo->prepare("SELECT COUNT(*) FROM tabel_pesanan WHERE id_pelanggan = ? AND status = 'selesai'");
$stmt_completed->execute([$customer_id]);
$completed_orders = $stmt_completed->fetchColumn();

// Fetch 5 recent orders
$stmt_recent = $pdo->prepare("
    SELECT p.*, l.nama_layanan 
    FROM tabel_pesanan p 
    LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan 
    WHERE p.id_pelanggan = ? 
    ORDER BY p.id_pesanan DESC LIMIT 5
");
$stmt_recent->execute([$customer_id]);
$recent_orders = $stmt_recent->fetchAll();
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
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        if (localStorage.getItem('theme') === 'dark' || 
            (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-slate-100 min-h-screen flex flex-col transition-colors duration-300">

<?php include_once '../components/navbar.php'; ?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-grow w-full">
    <!-- Welcome Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Halo, <?php echo sanitize($profile['nama']); ?>!</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Selamat datang kembali di panel pelanggan LaundryCepat.</p>
        </div>
        <div>
            <a href="pesan.php" class="inline-flex items-center justify-center px-5 py-3 rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 transition shadow-md shadow-blue-200 dark:shadow-none">
                <i class="fa-solid fa-basket-shopping mr-2"></i> Pesan Laundry Online
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Profile & Quick Stats (Left) -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Profile Card -->
            <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm">
                <h2 class="text-lg font-bold mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-user-tie text-blue-500"></i> Profil Pelanggan
                </h2>
                <div class="space-y-4">
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">Nama Lengkap</p>
                        <p class="text-sm font-medium mt-0.5"><?php echo sanitize($profile['nama']); ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">Nomor Telepon</p>
                        <p class="text-sm font-medium mt-0.5"><?php echo empty($profile['no_hp']) ? '<span class="text-xs text-rose-500 italic">Belum diisi</span>' : sanitize($profile['no_hp']); ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">Alamat Penjemputan</p>
                        <p class="text-sm font-medium mt-0.5 leading-relaxed"><?php echo empty($profile['alamat']) ? '<span class="text-xs text-rose-500 italic">Belum diisi</span>' : sanitize($profile['alamat']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Stats Mini Grid -->
            <div class="grid grid-cols-3 gap-4">
                <div class="bg-white dark:bg-slate-800 p-4 rounded-xl border border-slate-100 dark:border-slate-700/80 text-center shadow-sm">
                    <span class="text-2xl font-bold text-blue-600 dark:text-blue-400 block"><?php echo $total_orders; ?></span>
                    <span class="text-[10px] text-slate-450 uppercase font-semibold">Total Order</span>
                </div>
                <div class="bg-white dark:bg-slate-800 p-4 rounded-xl border border-slate-100 dark:border-slate-700/80 text-center shadow-sm">
                    <span class="text-2xl font-bold text-amber-500 block"><?php echo $active_orders; ?></span>
                    <span class="text-[10px] text-slate-450 uppercase font-semibold">Proses</span>
                </div>
                <div class="bg-white dark:bg-slate-800 p-4 rounded-xl border border-slate-100 dark:border-slate-700/80 text-center shadow-sm">
                    <span class="text-2xl font-bold text-emerald-500 block"><?php echo $completed_orders; ?></span>
                    <span class="text-[10px] text-slate-450 uppercase font-semibold">Selesai</span>
                </div>
            </div>
        </div>

        <!-- Recent Activities & History (Right) -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Navigation Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <a href="pesan.php" class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm text-center flex flex-col items-center hover:shadow-md transition">
                    <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400 flex items-center justify-center text-lg mb-2"><i class="fa-solid fa-cart-plus"></i></span>
                    <span class="text-xs font-semibold text-slate-750 dark:text-slate-200">Pesan Laundry</span>
                </a>
                <a href="riwayat.php" class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm text-center flex flex-col items-center hover:shadow-md transition">
                    <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400 flex items-center justify-center text-lg mb-2"><i class="fa-solid fa-list-check"></i></span>
                    <span class="text-xs font-semibold text-slate-750 dark:text-slate-200">Riwayat Pesanan</span>
                </a>
                <a href="tracking.php" class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm text-center flex flex-col items-center hover:shadow-md transition">
                    <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400 flex items-center justify-center text-lg mb-2"><i class="fa-solid fa-route"></i></span>
                    <span class="text-xs font-semibold text-slate-750 dark:text-slate-200">Status Laundry</span>
                </a>
                <a href="pembayaran.php" class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm text-center flex flex-col items-center hover:shadow-md transition">
                    <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400 flex items-center justify-center text-lg mb-2"><i class="fa-solid fa-wallet"></i></span>
                    <span class="text-xs font-semibold text-slate-750 dark:text-slate-200">Pembayaran</span>
                </a>
            </div>

            <!-- Recent Orders Table Card -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 dark:border-slate-700/80 flex items-center justify-between">
                    <h2 class="text-lg font-bold flex items-center gap-2"><i class="fa-solid fa-clock-rotate-left text-blue-500"></i> Pesanan Terakhir</h2>
                    <a href="riwayat.php" class="text-xs text-blue-600 dark:text-blue-400 font-semibold hover:underline">Semua Riwayat &rarr;</a>
                </div>
                
                <?php if (empty($recent_orders)): ?>
                    <div class="p-8 text-center text-slate-550 dark:text-slate-400">
                        <i class="fa-solid fa-inbox text-4xl mb-3 text-slate-300"></i>
                        <p class="text-sm font-medium">Belum ada pemesanan laundry.</p>
                        <a href="pesan.php" class="inline-block mt-3 text-xs font-semibold text-blue-600 hover:underline">Buat Pesanan Pertama &rarr;</a>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-900/40 text-[10px] uppercase font-bold text-slate-450 border-b border-slate-100 dark:border-slate-700/80">
                                    <th class="px-6 py-4">No. Transaksi</th>
                                    <th class="px-6 py-4">Layanan</th>
                                    <th class="px-6 py-4">Berat</th>
                                    <th class="px-6 py-4">Total Harga</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-sm">
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/10 transition">
                                        <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white"><?php echo sanitize($order['no_transaksi']); ?></td>
                                        <td class="px-6 py-4"><?php echo sanitize($order['nama_layanan']); ?></td>
                                        <td class="px-6 py-4"><?php echo number_format($order['berat'], 1); ?> kg</td>
                                        <td class="px-6 py-4 font-medium text-slate-900 dark:text-white"><?php echo formatRupiah($order['total_harga']); ?></td>
                                        <td class="px-6 py-4">
                                            <?php 
                                            $badge_class = 'bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400';
                                            if ($order['status'] === 'dicuci') $badge_class = 'bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400';
                                            elseif ($order['status'] === 'diproses') $badge_class = 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/20 dark:text-indigo-400';
                                            elseif ($order['status'] === 'selesai') $badge_class = 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400';
                                            ?>
                                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold capitalize <?php echo $badge_class; ?>">
                                                <?php echo sanitize($order['status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center space-x-2">
                                            <a href="tracking.php?id=<?php echo $order['id_pesanan']; ?>" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 transition text-xs font-semibold" title="Lacak Pesanan">
                                                <i class="fa-solid fa-location-crosshairs mr-1"></i> Lacak
                                            </a>
                                        </td>
                                    </tr>
                                </tbody>
                                <?php endforeach; ?>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include_once '../components/footer.php'; ?>
</body>
</html>
