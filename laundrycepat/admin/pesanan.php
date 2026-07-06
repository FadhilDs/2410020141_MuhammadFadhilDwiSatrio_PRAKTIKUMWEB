<?php
// admin/pesanan.php
$page_title = "Kelola Pesanan";
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$error_msg = '';
$success_msg = '';

// 1. UPDATE ORDER STATUS PROCESS
if (isset($_POST['update_status'])) {
    $id_pesanan = intval($_POST['id_pesanan']);
    $new_status = sanitize($_POST['status']);
    
    $valid_statuses = ['diterima', 'dicuci', 'diproses', 'selesai'];
    
    if (in_array($new_status, $valid_statuses) && $id_pesanan > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE tabel_pesanan SET status = ? WHERE id_pesanan = ?");
            $stmt->execute([$new_status, $id_pesanan]);
            $success_msg = 'Status pesanan berhasil diperbarui!';
        } catch (\PDOException $e) {
            $error_msg = 'Gagal memperbarui status: ' . $e->getMessage();
        }
    } else {
        $error_msg = 'Pilihan status tidak valid.';
    }
}

// 2. SEARCH & PAGINATION
$limit = 5;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Count total
$count_query = "
    SELECT COUNT(*) 
    FROM tabel_pesanan p
    LEFT JOIN tabel_pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan
";
$params = [];

if (!empty($search)) {
    $count_query .= " WHERE pl.nama LIKE ? OR p.no_transaksi LIKE ? OR l.nama_layanan LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt_count = $pdo->prepare($count_query);
$stmt_count->execute($params);
$total_rows = $stmt_count->fetchColumn();
$total_pages = ceil($total_rows / $limit);
if ($total_pages < 1) $total_pages = 1;

// Fetch list
$data_query = "
    SELECT p.*, pl.nama AS nama_pelanggan, pl.no_hp, l.nama_layanan, py.status AS status_pembayaran 
    FROM tabel_pesanan p
    LEFT JOIN tabel_pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan
    LEFT JOIN tabel_pembayaran py ON p.id_pesanan = py.id_pesanan
";
$data_params = [];

if (!empty($search)) {
    $data_query .= " WHERE pl.nama LIKE ? OR p.no_transaksi LIKE ? OR l.nama_layanan LIKE ?";
    $data_params[] = "%$search%";
    $data_params[] = "%$search%";
    $data_params[] = "%$search%";
}

$data_query .= " ORDER BY p.id_pesanan DESC LIMIT $limit OFFSET $offset";

$stmt_data = $pdo->prepare($data_query);
$stmt_data->execute($data_params);
$orders_list = $stmt_data->fetchAll();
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
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-slate-100 min-h-screen flex transition-colors duration-300">

<?php include_once '../components/sidebar_admin.php'; ?>

<!-- Content Wrapper -->
<div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
    <!-- Header -->
    <header class="h-16 bg-white dark:bg-slate-950 border-b border-slate-100 dark:border-slate-800/80 px-6 flex items-center justify-between no-print transition-colors duration-300">
        <h1 class="text-lg font-bold">Kelola Pesanan Laundry</h1>
        <div class="flex gap-2">
            <!-- Quick Link -->
            <a href="laporan.php" class="py-2 px-4 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-850 dark:text-white font-semibold text-xs rounded-xl shadow-sm transition"><i class="fa-solid fa-file-invoice-dollar mr-1"></i> Cetak Laporan</a>
        </div>
    </header>

    <!-- Main -->
    <main class="p-6 flex-grow space-y-6">
        
        <?php if ($success_msg): ?>
            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-250/30 p-4 text-xs font-medium text-emerald-800 dark:text-emerald-400 flex gap-2">
                <i class="fa-solid fa-circle-check text-base"></i> <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/20 border border-rose-200 p-4 text-xs font-medium text-rose-700 flex gap-2">
                <i class="fa-solid fa-circle-xmark text-base"></i> <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <!-- Search and count -->
        <div class="bg-white dark:bg-slate-950 p-4 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm flex flex-col sm:flex-row gap-4 justify-between items-center">
            <form method="GET" action="pesanan.php" class="relative w-full sm:max-w-xs">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="search" placeholder="Cari transaksi, pelanggan, layanan..." value="<?php echo sanitize($search); ?>" class="appearance-none rounded-xl relative block w-full pl-9 pr-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-xs">
            </form>
            <?php if (!empty($search)): ?>
                <a href="pesanan.php" class="text-xs text-rose-500 font-semibold hover:underline">Hapus Pencarian</a>
            <?php endif; ?>
        </div>

        <!-- Table Grid -->
        <div class="bg-white dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/30 text-[10px] uppercase font-bold text-slate-450 border-b border-slate-100 dark:border-slate-800/80">
                            <th class="px-6 py-4">No. Transaksi</th>
                            <th class="px-6 py-4">Pelanggan</th>
                            <th class="px-6 py-4">Layanan</th>
                            <th class="px-6 py-4">Berat</th>
                            <th class="px-6 py-4">Total Harga</th>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-center">Ubah Status</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 text-sm">
                        <?php if (empty($orders_list)): ?>
                            <tr>
                                <td colspan="9" class="p-8 text-center text-slate-400">Tidak ada data pesanan ditemukan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders_list as $ord): ?>
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/10 transition">
                                    <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white"><?php echo sanitize($ord['no_transaksi']); ?></td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-slate-900 dark:text-white"><?php echo sanitize($ord['nama_pelanggan']); ?></div>
                                        <div class="text-[10px] text-slate-450"><?php echo sanitize($ord['no_hp']); ?></div>
                                    </td>
                                    <td class="px-6 py-4"><?php echo sanitize($ord['nama_layanan']); ?></td>
                                    <td class="px-6 py-4"><?php echo number_format($ord['berat'], 1); ?> kg</td>
                                    <td class="px-6 py-4 font-bold text-blue-650 dark:text-blue-400"><?php echo formatRupiah($ord['total_harga']); ?></td>
                                    <td class="px-6 py-4 text-xs"><?php echo date('d/m/Y', strtotime($ord['tanggal'])); ?></td>
                                    <td class="px-6 py-4">
                                        <?php 
                                        $badge_class = 'bg-blue-50 text-blue-600 dark:bg-blue-900/20';
                                        if ($ord['status'] === 'dicuci') $badge_class = 'bg-amber-50 text-amber-600 dark:bg-amber-900/20';
                                        elseif ($ord['status'] === 'diproses') $badge_class = 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/20';
                                        elseif ($ord['status'] === 'selesai') $badge_class = 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20';
                                        ?>
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold capitalize <?php echo $badge_class; ?>">
                                            <?php echo sanitize($ord['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <form method="POST" action="pesanan.php" class="flex items-center justify-center gap-1.5">
                                            <input type="hidden" name="id_pesanan" value="<?php echo $ord['id_pesanan']; ?>">
                                            <select name="status" class="py-1 px-2 border rounded-lg text-xs bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                                                <option value="diterima" <?php echo ($ord['status'] === 'diterima') ? 'selected' : ''; ?>>Diterima</option>
                                                <option value="dicuci" <?php echo ($ord['status'] === 'dicuci') ? 'selected' : ''; ?>>Dicuci</option>
                                                <option value="diproses" <?php echo ($ord['status'] === 'diproses') ? 'selected' : ''; ?>>Diproses</option>
                                                <option value="selesai" <?php echo ($ord['status'] === 'selesai') ? 'selected' : ''; ?>>Selesai</option>
                                            </select>
                                            <button type="submit" name="update_status" class="py-1 px-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-[10px] font-semibold" title="Simpan Perubahan"><i class="fa-solid fa-save"></i></button>
                                        </form>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <a href="invoice.php?id=<?php echo $ord['id_pesanan']; ?>" target="_blank" class="py-1.5 px-3 bg-slate-100 dark:bg-slate-850 hover:bg-slate-200 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-semibold"><i class="fa-solid fa-receipt mr-0.5"></i> Struk / Invoice</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/30 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?></span>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                            <a href="pesanan.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 transition">Sebelumnya</a>
                        <?php endif; ?>
                        <?php if ($page < $total_pages): ?>
                            <a href="pesanan.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 transition">Selanjutnya</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
