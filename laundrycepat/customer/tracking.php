<?php
// customer/tracking.php
$page_title = "Tracking Laundry";
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('../login.php');
}

$customer_id = $_SESSION['customer_id'];

// Get list of all customer orders for selector dropdown
$stmt_list = $pdo->prepare("SELECT id_pesanan, no_transaksi, tanggal FROM tabel_pesanan WHERE id_pelanggan = ? ORDER BY id_pesanan DESC");
$stmt_list->execute([$customer_id]);
$all_orders = $stmt_list->fetchAll();

// Select order to track
$selected_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($selected_id === 0 && !empty($all_orders)) {
    // Default to latest order
    $selected_id = $all_orders[0]['id_pesanan'];
}

$order = null;
if ($selected_id > 0) {
    $stmt_order = $pdo->prepare("
        SELECT p.*, l.nama_layanan, py.status AS status_pembayaran 
        FROM tabel_pesanan p 
        LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan 
        LEFT JOIN tabel_pembayaran py ON p.id_pesanan = py.id_pesanan 
        WHERE p.id_pesanan = ? AND p.id_pelanggan = ?
    ");
    $stmt_order->execute([$selected_id, $customer_id]);
    $order = $stmt_order->fetch();
}

// Map database status to 7-step timeline states (completed=true/false)
$steps = [
    ['label' => 'Pesanan Dibuat', 'desc' => 'Order laundry online Anda telah terdaftar.', 'completed' => false, 'active' => false],
    ['label' => 'Cucian Diterima', 'desc' => 'Pakaian kotor telah dijemput / diterima outlet.', 'completed' => false, 'active' => false],
    ['label' => 'Proses Pencucian', 'desc' => 'Pakaian sedang dibersihkan di mesin cuci.', 'completed' => false, 'active' => false],
    ['label' => 'Pengeringan', 'desc' => 'Proses pengeringan pakaian agar bebas bakteri.', 'completed' => false, 'active' => false],
    ['label' => 'Penyetrikaan', 'desc' => 'Penyetrikaan rapi menggunakan setrika uap.', 'completed' => false, 'active' => false],
    ['label' => 'Siap Diambil / Diantar', 'desc' => 'Proses packing rapi dan wangi telah selesai.', 'completed' => false, 'active' => false],
    ['label' => 'Selesai', 'desc' => 'Pakaian telah diserahkan kembali ke pelanggan.', 'completed' => false, 'active' => false]
];

if ($order) {
    $status = $order['status'];
    
    // Status mappings
    if ($status === 'diterima') {
        $steps[0]['completed'] = true;
        $steps[0]['active'] = true;
    } elseif ($status === 'dicuci') {
        $steps[0]['completed'] = true;
        $steps[1]['completed'] = true;
        $steps[2]['completed'] = true;
        $steps[2]['active'] = true;
    } elseif ($status === 'diproses') {
        $steps[0]['completed'] = true;
        $steps[1]['completed'] = true;
        $steps[2]['completed'] = true;
        $steps[3]['completed'] = true;
        $steps[4]['completed'] = true;
        $steps[5]['completed'] = true;
        $steps[5]['active'] = true;
    } elseif ($status === 'selesai') {
        $steps[0]['completed'] = true;
        $steps[1]['completed'] = true;
        $steps[2]['completed'] = true;
        $steps[3]['completed'] = true;
        $steps[4]['completed'] = true;
        $steps[5]['completed'] = true;
        $steps[6]['completed'] = true;
        $steps[6]['active'] = true;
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

<main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-grow w-full">
    <div class="mb-8">
        <a href="dashboard.php" class="text-xs font-semibold text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 flex items-center gap-1.5 transition">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight mt-2">Lacak Cucian Anda</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Pantau proses pengerjaan cucian Anda secara real-time.</p>
    </div>

    <!-- Order Selection Dropdown -->
    <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm flex flex-col sm:flex-row gap-4 items-center justify-between mb-8">
        <div class="w-full sm:max-w-xs">
            <label for="track_selector" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Pilih Pesanan untuk Dilacak</label>
            <select id="track_selector" class="appearance-none rounded-xl relative block w-full px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-xs">
                <?php if (empty($all_orders)): ?>
                    <option value="">Belum ada pesanan</option>
                <?php else: ?>
                    <?php foreach ($all_orders as $ord): ?>
                        <option value="<?php echo $ord['id_pesanan']; ?>" <?php echo ($selected_id === $ord['id_pesanan']) ? 'selected' : ''; ?>>
                            <?php echo sanitize($ord['no_transaksi']); ?> (<?php echo date('d/m/Y', strtotime($ord['tanggal'])); ?>)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
        <div class="text-right">
            <span class="text-xs text-slate-450">Butuh bantuan? CS WhatsApp</span>
            <a href="https://wa.me/6281234567890?text=Halo%20LaundryCepat%20saya%20ingin%20tanya%20mengenai%20lacak%20pesanan%20saya." target="_blank" class="block text-sm font-semibold text-emerald-600 dark:text-emerald-450 hover:underline"><i class="fa-brands fa-whatsapp text-lg mr-1 align-middle"></i> Chat WhatsApp</a>
        </div>
    </div>

    <?php if (!$order): ?>
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm p-12 text-center text-slate-550 dark:text-slate-400">
            <i class="fa-solid fa-route text-5xl mb-4 text-slate-300"></i>
            <p class="text-sm font-medium">Belum ada data pelacakan. Silakan lakukan pemesanan terlebih dahulu.</p>
            <a href="pesan.php" class="inline-block mt-4 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 py-2.5 px-6 rounded-xl transition shadow-md">Pesan Sekarang</a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
            <!-- Order Details (Left) -->
            <div class="md:col-span-5 bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-700/80 pb-3 flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-blue-500"></i> Detail Transaksi
                </h2>
                <div class="space-y-4 text-xs">
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">No. Transaksi</p>
                        <p class="text-sm font-bold text-slate-900 dark:text-white mt-0.5"><?php echo sanitize($order['no_transaksi']); ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">Jenis Layanan</p>
                        <p class="text-sm font-medium text-slate-900 dark:text-white mt-0.5"><?php echo sanitize($order['nama_layanan']); ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">Berat Cucian</p>
                        <p class="text-sm font-medium text-slate-900 dark:text-white mt-0.5"><?php echo number_format($order['berat'], 1); ?> kg</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-[10px] uppercase font-semibold text-slate-400">Antar Jemput</p>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white mt-0.5"><?php echo $order['antar_jemput'] ? 'Ya (Kurir)' : 'Tidak (Mandiri)'; ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase font-semibold text-slate-400">Jadwal Pickup</p>
                            <p class="text-sm font-semibold text-slate-900 dark:text-white mt-0.5"><?php echo date('d M Y', strtotime($order['jadwal_pickup'])); ?></p>
                        </div>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">Catatan Pelanggan</p>
                        <p class="text-sm text-slate-600 dark:text-slate-300 mt-0.5 italic leading-relaxed">
                            <?php echo empty($order['catatan']) ? '-' : sanitize($order['catatan']); ?>
                        </p>
                    </div>
                    <div class="border-t border-slate-100 dark:border-slate-700/80 pt-4 flex items-center justify-between">
                        <div>
                            <p class="text-[10px] uppercase font-semibold text-slate-400">Total Tagihan</p>
                            <p class="text-base font-bold text-blue-600 dark:text-blue-400 mt-0.5"><?php echo formatRupiah($order['total_harga']); ?></p>
                        </div>
                        <div>
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold capitalize <?php echo $order['status_pembayaran'] === 'sudah bayar' ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-450' : 'bg-rose-50 text-rose-600 dark:bg-rose-900/20 dark:text-rose-455'; ?>">
                                <?php echo $order['status_pembayaran'] === 'sudah bayar' ? 'Lunas' : 'Belum Lunas'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Timeline tracking (Right) -->
            <div class="md:col-span-7 bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-700/80 pb-3 flex items-center gap-2 mb-6">
                    <i class="fa-solid fa-timeline text-blue-500"></i> Timeline Status
                </h2>
                
                <div class="relative pl-8 space-y-8 before:content-[''] before:absolute before:left-[11px] before:top-2 before:bottom-2 before:w-[2px] before:bg-slate-200 dark:before:bg-slate-700">
                    <?php foreach ($steps as $idx => $st): ?>
                        <div class="relative">
                            <!-- Dot indicators -->
                            <?php if ($st['completed']): ?>
                                <span class="absolute -left-[31px] top-1.5 w-6 h-6 rounded-full bg-emerald-500 text-white text-xs flex items-center justify-center border-4 border-white dark:border-slate-800 shadow-md">
                                    <i class="fa-solid fa-check text-[10px]"></i>
                                </span>
                            <?php else: ?>
                                <span class="absolute -left-[31px] top-1.5 w-6 h-6 rounded-full bg-slate-200 dark:bg-slate-700 border-4 border-white dark:border-slate-800 shadow-sm"></span>
                            <?php endif; ?>
                            
                            <!-- Glowing pulse for currently active node -->
                            <?php if ($st['active']): ?>
                                <span class="absolute -left-[31px] top-1.5 w-6 h-6 rounded-full bg-blue-500 animate-ping opacity-60"></span>
                                <span class="absolute -left-[31px] top-1.5 w-6 h-6 rounded-full bg-blue-500 text-white text-xs flex items-center justify-center border-4 border-white dark:border-slate-800 shadow-md">
                                    <i class="fa-solid fa-spinner animate-spin text-[10px]"></i>
                                </span>
                            <?php endif; ?>

                            <!-- Step label details -->
                            <div class="pl-2">
                                <h3 class="font-bold text-sm <?php echo $st['completed'] || $st['active'] ? 'text-slate-900 dark:text-white' : 'text-slate-400 dark:text-slate-600'; ?>">
                                    <?php echo $st['label']; ?>
                                </h3>
                                <p class="text-xs mt-1 text-slate-500 dark:text-slate-400">
                                    <?php echo $st['desc']; ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include_once '../components/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const selector = document.getElementById('track_selector');
        if (selector) {
            selector.addEventListener('change', () => {
                const val = selector.value;
                if(val) {
                    window.location.href = 'tracking.php?id=' + val;
                }
            });
        }
    });
</script>
</body>
</html>
