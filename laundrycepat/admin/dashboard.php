<?php
// admin/dashboard.php
$page_title = "Admin Dashboard";
require_once __DIR__ . '/../config/database.php';

// Authentication Safeguard
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// 1. Calculate Stats
// A. Total Pelanggan
$total_pelanggan = $pdo->query("SELECT COUNT(*) FROM tabel_pelanggan")->fetchColumn();

// B. Pesanan Masuk (diterima, dicuci, diproses)
$pesanan_masuk = $pdo->query("SELECT COUNT(*) FROM tabel_pesanan WHERE status != 'selesai'")->fetchColumn();

// C. Laundry Selesai
$laundry_selesai = $pdo->query("SELECT COUNT(*) FROM tabel_pesanan WHERE status = 'selesai'")->fetchColumn();

// D. Pendapatan (Sum of paid payments)
$total_pendapatan = $pdo->query("SELECT SUM(jumlah) FROM tabel_pembayaran WHERE status = 'sudah bayar'")->fetchColumn();
$total_pendapatan = $total_pendapatan ? $total_pendapatan : 0;

// 2. Fetch Chart Data (Monthly Transactions & Income for the current year)
$current_year = date('Y');
$monthly_stats = array_fill(1, 12, ['transaksi' => 0, 'pendapatan' => 0]);

try {
    $stmt_chart = $pdo->prepare("
        SELECT 
            MONTH(p.tanggal) as bulan, 
            COUNT(p.id_pesanan) as total_transaksi, 
            SUM(CASE WHEN py.status = 'sudah bayar' THEN py.jumlah ELSE 0 END) as total_pendapatan
        FROM tabel_pesanan p
        LEFT JOIN tabel_pembayaran py ON p.id_pesanan = py.id_pesanan
        WHERE YEAR(p.tanggal) = ?
        GROUP BY MONTH(p.tanggal)
    ");
    $stmt_chart->execute([$current_year]);
    $results = $stmt_chart->fetchAll();
    
    foreach ($results as $row) {
        $monthly_stats[$row['bulan']] = [
            'transaksi' => intval($row['total_transaksi']),
            'pendapatan' => floatval($row['total_pendapatan'])
        ];
    }
} catch (\PDOException $e) {
    // Graceful fallback
}

// Prepare arrays for Chart.js
$labels = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"];
$transaksi_data = [];
$pendapatan_data = [];

for ($m = 1; $m <= 12; $m++) {
    $transaksi_data[] = $monthly_stats[$m]['transaksi'];
    $pendapatan_data[] = $monthly_stats[$m]['pendapatan'];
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
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-slate-100 min-h-screen flex transition-colors duration-300">

<!-- Include Admin Sidebar -->
<?php include_once '../components/sidebar_admin.php'; ?>

<!-- Main Wrapper -->
<div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
    
    <!-- Top Header -->
    <header class="h-16 bg-white dark:bg-slate-950 border-b border-slate-100 dark:border-slate-800/80 px-6 flex items-center justify-between no-print transition-colors duration-300">
        <div>
            <h1 class="text-lg font-bold">Ringkasan Operasional</h1>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-450 uppercase">
                <i class="fa-solid fa-user-shield mr-1"></i> Admin: <?php echo sanitize($_SESSION['nama']); ?>
            </span>
        </div>
    </header>

    <!-- Content -->
    <main class="p-6 flex-grow space-y-6">
        <!-- Stats Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Card 1 -->
            <div class="bg-white dark:bg-slate-950 p-6 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Pelanggan</p>
                    <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white mt-1"><?php echo $total_pelanggan; ?></h3>
                </div>
                <span class="w-12 h-12 flex items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 text-xl"><i class="fa-solid fa-users"></i></span>
            </div>

            <!-- Card 2 -->
            <div class="bg-white dark:bg-slate-950 p-6 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pesanan Masuk</p>
                    <h3 class="text-3xl font-extrabold text-amber-500 mt-1"><?php echo $pesanan_masuk; ?></h3>
                </div>
                <span class="w-12 h-12 flex items-center justify-center rounded-xl bg-amber-50 text-amber-500 dark:bg-amber-900/30 dark:text-amber-400 text-xl animate-pulse"><i class="fa-solid fa-basket-shopping"></i></span>
            </div>

            <!-- Card 3 -->
            <div class="bg-white dark:bg-slate-950 p-6 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Laundry Selesai</p>
                    <h3 class="text-3xl font-extrabold text-emerald-500 mt-1"><?php echo $laundry_selesai; ?></h3>
                </div>
                <span class="w-12 h-12 flex items-center justify-center rounded-xl bg-emerald-50 text-emerald-500 dark:bg-emerald-900/30 dark:text-emerald-400 text-xl"><i class="fa-solid fa-circle-check"></i></span>
            </div>

            <!-- Card 4 -->
            <div class="bg-white dark:bg-slate-950 p-6 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pendapatan Lunas</p>
                    <h3 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white mt-1.5"><?php echo formatRupiah($total_pendapatan); ?></h3>
                </div>
                <span class="w-12 h-12 flex items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 text-xl"><i class="fa-solid fa-wallet"></i></span>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Chart 1: Transactions -->
            <div class="bg-white dark:bg-slate-950 p-6 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm">
                <h3 class="text-sm font-bold text-slate-850 dark:text-white mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-chart-line text-blue-500"></i> Grafik Transaksi Bulanan (<?php echo $current_year; ?>)
                </h3>
                <div class="h-64">
                    <canvas id="chart-transaksi"></canvas>
                </div>
            </div>

            <!-- Chart 2: Revenue -->
            <div class="bg-white dark:bg-slate-950 p-6 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm">
                <h3 class="text-sm font-bold text-slate-850 dark:text-white mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-chart-bar text-emerald-500"></i> Grafik Pendapatan Bulanan (<?php echo $current_year; ?>)
                </h3>
                <div class="h-64">
                    <canvas id="chart-pendapatan"></canvas>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- ChartJS Configuration scripts -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const labels = <?php echo json_encode($labels); ?>;
        
        // 1. Transaction Chart
        const ctxTx = document.getElementById('chart-transaksi').getContext('2d');
        new Chart(ctxTx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Jumlah Transaksi',
                    data: <?php echo json_encode($transaksi_data); ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(156, 163, 175, 0.1)' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // 2. Revenue Chart
        const ctxRev = document.getElementById('chart-pendapatan').getContext('2d');
        new Chart(ctxRev, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: <?php echo json_encode($pendapatan_data); ?>,
                    backgroundColor: '#10b981',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(156, 163, 175, 0.1)' } },
                    x: { grid: { display: false } }
                }
            }
        });
    });
</script>
<script src="../assets/js/main.js"></script>
</body>
</html>
