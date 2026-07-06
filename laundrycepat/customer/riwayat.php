<?php
// customer/riwayat.php
$page_title = "Riwayat Pesanan";
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('../login.php');
}

$customer_id = $_SESSION['customer_id'];

// Pagination Configuration
$limit = 5; // items per page
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Search query
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Base query count
$count_query = "SELECT COUNT(*) FROM tabel_pesanan WHERE id_pelanggan = ?";
$params = [$customer_id];

if (!empty($search)) {
    $count_query .= " AND no_transaksi LIKE ?";
    $params[] = "%$search%";
}

$stmt_count = $pdo->prepare($count_query);
$stmt_count->execute($params);
$total_rows = $stmt_count->fetchColumn();
$total_pages = ceil($total_rows / $limit);
if ($total_pages < 1) $total_pages = 1;

// Fetch details query
$data_query = "
    SELECT p.*, l.nama_layanan, py.status AS status_pembayaran 
    FROM tabel_pesanan p 
    LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan 
    LEFT JOIN tabel_pembayaran py ON p.id_pesanan = py.id_pesanan 
    WHERE p.id_pelanggan = ?
";
$data_params = [$customer_id];

if (!empty($search)) {
    $data_query .= " AND p.no_transaksi LIKE ?";
    $data_params[] = "%$search%";
}

$data_query .= " ORDER BY p.id_pesanan DESC LIMIT $limit OFFSET $offset";

$stmt_data = $pdo->prepare($data_query);
$stmt_data->execute($data_params);
$orders = $stmt_data->fetchAll();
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
    <div class="mb-8">
        <a href="dashboard.php" class="text-xs font-semibold text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 flex items-center gap-1.5 transition">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight mt-2">Riwayat Pesanan Anda</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Lihat semua riwayat transaksi laundry online Anda di sini.</p>
    </div>

    <!-- Search Form and Quick Filter -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm flex flex-col sm:flex-row gap-4 justify-between items-center mb-6">
        <form method="GET" action="riwayat.php" class="relative w-full sm:max-w-xs">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-450 dark:text-slate-500">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <input type="text" name="search" placeholder="Cari No. Transaksi..." value="<?php echo sanitize($search); ?>" class="appearance-none rounded-xl relative block w-full pl-9 pr-4 py-2 border border-slate-200 dark:border-slate-700 placeholder-slate-400 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-xs">
        </form>
        <?php if (!empty($search)): ?>
            <a href="riwayat.php" class="text-xs text-rose-500 font-semibold hover:underline"><i class="fa-solid fa-times-circle"></i> Hapus Pencarian</a>
        <?php endif; ?>
    </div>

    <!-- Table Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm overflow-hidden">
        <?php if (empty($orders)): ?>
            <div class="p-12 text-center text-slate-550 dark:text-slate-400">
                <i class="fa-solid fa-box-open text-5xl mb-4 text-slate-350"></i>
                <p class="text-sm font-medium">Tidak ada transaksi ditemukan.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/40 text-[10px] uppercase font-bold text-slate-450 border-b border-slate-100 dark:border-slate-700/80">
                            <th class="px-6 py-4">No. Transaksi</th>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Layanan</th>
                            <th class="px-6 py-4">Berat</th>
                            <th class="px-6 py-4">Total Harga</th>
                            <th class="px-6 py-4">Status Laundry</th>
                            <th class="px-6 py-4">Pembayaran</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-sm">
                        <?php foreach ($orders as $order): ?>
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/10 transition">
                                <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white"><?php echo sanitize($order['no_transaksi']); ?></td>
                                <td class="px-6 py-4"><?php echo date('d M Y', strtotime($order['tanggal'])); ?></td>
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
                                <td class="px-6 py-4">
                                    <?php 
                                    $pay_badge = $order['status_pembayaran'] === 'sudah bayar' 
                                        ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400' 
                                        : 'bg-rose-50 text-rose-600 dark:bg-rose-900/20 dark:text-rose-455';
                                    ?>
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold capitalize <?php echo $pay_badge; ?>">
                                        <?php echo $order['status_pembayaran'] === 'sudah bayar' ? 'Lunas' : 'Belum Bayar'; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center space-x-3 whitespace-nowrap">
                                    <a href="tracking.php?id=<?php echo $order['id_pesanan']; ?>" class="text-blue-600 dark:text-blue-400 hover:underline text-xs font-semibold">
                                        <i class="fa-solid fa-location-crosshairs mr-0.5"></i> Lacak
                                    </a>
                                    <?php if ($order['status_pembayaran'] !== 'sudah bayar'): ?>
                                        <a href="pembayaran.php?id=<?php echo $order['id_pesanan']; ?>" class="text-amber-600 dark:text-amber-400 hover:underline text-xs font-semibold">
                                            <i class="fa-solid fa-wallet mr-0.5"></i> Bayar
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination Controls -->
            <?php if ($total_pages > 1): ?>
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/40 border-t border-slate-100 dark:border-slate-700/80 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Menampilkan halaman <?php echo $page; ?> dari <?php echo $total_pages; ?></span>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                            <a href="riwayat.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 transition">Sebelumnya</a>
                        <?php endif; ?>
                        <?php if ($page < $total_pages): ?>
                            <a href="riwayat.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 transition">Selanjutnya</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php include_once '../components/footer.php'; ?>
</body>
</html>
