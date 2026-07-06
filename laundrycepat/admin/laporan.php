<?php
// admin/laporan.php
$page_title = "Laporan Sistem";
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Defaults
$report_type = isset($_GET['type']) ? sanitize($_GET['type']) : 'transaksi'; // transaksi, pelanggan, pendapatan
$tgl_mulai = isset($_GET['tgl_mulai']) ? sanitize($_GET['tgl_mulai']) : date('Y-m-01');
$tgl_selesai = isset($_GET['tgl_selesai']) ? sanitize($_GET['tgl_selesai']) : date('Y-m-d');

$report_data = [];
$total_berat = 0;
$total_jumlah = 0;

try {
    if ($report_type === 'transaksi') {
        $stmt = $pdo->prepare("
            SELECT p.*, pl.nama AS nama_pelanggan, l.nama_layanan, py.status AS status_pembayaran 
            FROM tabel_pesanan p
            LEFT JOIN tabel_pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
            LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan
            LEFT JOIN tabel_pembayaran py ON p.id_pesanan = py.id_pesanan
            WHERE p.tanggal BETWEEN ? AND ?
            ORDER BY p.tanggal ASC
        ");
        $stmt->execute([$tgl_mulai, $tgl_selesai]);
        $report_data = $stmt->fetchAll();
        
        foreach ($report_data as $row) {
            $total_berat += $row['berat'];
            $total_jumlah += $row['total_harga'];
        }
    } elseif ($report_type === 'pendapatan') {
        $stmt = $pdo->prepare("
            SELECT py.*, p.no_transaksi, p.tanggal, pl.nama AS nama_pelanggan 
            FROM tabel_pembayaran py
            LEFT JOIN tabel_pesanan p ON py.id_pesanan = p.id_pesanan
            LEFT JOIN tabel_pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
            WHERE py.status = 'sudah bayar' AND p.tanggal BETWEEN ? AND ?
            ORDER BY p.tanggal ASC
        ");
        $stmt->execute([$tgl_mulai, $tgl_selesai]);
        $report_data = $stmt->fetchAll();
        
        foreach ($report_data as $row) {
            $total_jumlah += $row['jumlah'];
        }
    } elseif ($report_type === 'pelanggan') {
        // Customer Report lists all registered customers and their total orders
        $stmt = $pdo->query("
            SELECT pl.*, u.email, COUNT(p.id_pesanan) AS total_order, SUM(IFNULL(p.total_harga, 0)) AS total_transaksi
            FROM tabel_pelanggan pl
            LEFT JOIN tabel_users u ON pl.id_user = u.id_user
            LEFT JOIN tabel_pesanan p ON pl.id_pelanggan = p.id_pelanggan
            GROUP BY pl.id_pelanggan
            ORDER BY pl.nama ASC
        ");
        $report_data = $stmt->fetchAll();
    }
} catch (\PDOException $e) {
    $error_msg = "Gagal mengambil data laporan: " . $e->getMessage();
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
    <!-- html2pdf library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-slate-100 min-h-screen flex transition-colors duration-300">

<?php include_once '../components/sidebar_admin.php'; ?>

<!-- Content Wrapper -->
<div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
    <!-- Header -->
    <header class="h-16 bg-white dark:bg-slate-950 border-b border-slate-100 dark:border-slate-800/80 px-6 flex items-center justify-between no-print transition-colors duration-300">
        <h1 class="text-lg font-bold">Laporan Sistem</h1>
        <div class="flex gap-2">
            <button onclick="window.print()" class="py-2 px-4 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-white font-semibold text-xs rounded-xl shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-print"></i> Cetak Laporan (Print)
            </button>
            <button onclick="exportReportPDF()" class="py-2 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-md transition flex items-center gap-1.5">
                <i class="fa-solid fa-file-pdf"></i> Ekspor PDF
            </button>
        </div>
    </header>

    <!-- Main Content -->
    <main class="p-6 flex-grow space-y-6">
        <!-- Filter Controls (no-print) -->
        <div class="bg-white dark:bg-slate-950 p-6 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm no-print space-y-4">
            <h2 class="text-sm font-bold flex items-center gap-2"><i class="fa-solid fa-filter text-blue-500"></i> Filter Laporan</h2>
            
            <form method="GET" action="laporan.php" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end text-xs">
                <div>
                    <label class="block font-semibold text-slate-500 mb-1.5">Jenis Laporan</label>
                    <select name="type" class="w-full px-3 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="transaksi" <?php echo ($report_type === 'transaksi') ? 'selected' : ''; ?>>Laporan Transaksi</option>
                        <option value="pelanggan" <?php echo ($report_type === 'pelanggan') ? 'selected' : ''; ?>>Laporan Pelanggan</option>
                        <option value="pendapatan" <?php echo ($report_type === 'pendapatan') ? 'selected' : ''; ?>>Laporan Pendapatan</option>
                    </select>
                </div>
                
                <?php if ($report_type !== 'pelanggan'): ?>
                    <div>
                        <label class="block font-semibold text-slate-500 mb-1.5">Tanggal Mulai</label>
                        <input type="date" name="tgl_mulai" value="<?php echo $tgl_mulai; ?>" class="w-full px-3 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-500 mb-1.5">Tanggal Selesai</label>
                        <input type="date" name="tgl_selesai" value="<?php echo $tgl_selesai; ?>" class="w-full px-3 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:outline-none">
                    </div>
                <?php endif; ?>
                
                <div>
                    <button type="submit" class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-rotate-right"></i> Tampilkan
                    </button>
                </div>
            </form>
        </div>

        <!-- Printable Document Area -->
        <div id="report-print-area" class="bg-white dark:bg-slate-950 p-8 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm print-card text-slate-800 dark:text-slate-100 transition-colors duration-300">
            <!-- Header for print -->
            <div class="border-b border-slate-200 dark:border-slate-800 pb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-blue-600 dark:text-blue-400 flex items-center gap-2">
                        <i class="fa-solid fa-soap text-3xl"></i> LaundryCepat
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Smart Laundry Management System</p>
                </div>
                <div class="text-left sm:text-right text-xs space-y-1">
                    <h3 class="font-bold text-sm text-slate-800 dark:text-white">LAPORAN OPERASIONAL</h3>
                    <p class="capitalize">Jenis: Laporan <?php echo $report_type; ?></p>
                    <?php if ($report_type !== 'pelanggan'): ?>
                        <p>Periode: <?php echo date('d/m/Y', strtotime($tgl_mulai)); ?> - <?php echo date('d/m/Y', strtotime($tgl_selesai)); ?></p>
                    <?php endif; ?>
                    <p class="text-[10px] text-slate-400">Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?></p>
                </div>
            </div>

            <!-- Report Tables -->
            <div class="mt-8 overflow-x-auto">
                <?php if ($report_type === 'transaksi'): ?>
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-900/30 text-[10px] uppercase font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800/80">
                                <th class="px-4 py-3">No. Transaksi</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Pelanggan</th>
                                <th class="px-4 py-3">Layanan</th>
                                <th class="px-4 py-3">Berat (kg)</th>
                                <th class="px-4 py-3">Total Harga</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Pembayaran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            <?php if (empty($report_data)): ?>
                                <tr>
                                    <td colspan="8" class="p-8 text-center text-slate-400">Tidak ada transaksi dalam periode ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($report_data as $row): ?>
                                    <tr>
                                        <td class="px-4 py-3 font-semibold font-mono"><?php echo sanitize($row['no_transaksi']); ?></td>
                                        <td class="px-4 py-3"><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                        <td class="px-4 py-3 font-medium"><?php echo sanitize($row['nama_pelanggan']); ?></td>
                                        <td class="px-4 py-3"><?php echo sanitize($row['nama_layanan']); ?></td>
                                        <td class="px-4 py-3"><?php echo number_format($row['berat'], 1); ?> kg</td>
                                        <td class="px-4 py-3 font-bold"><?php echo formatRupiah($row['total_harga']); ?></td>
                                        <td class="px-4 py-3 capitalize"><?php echo sanitize($row['status']); ?></td>
                                        <td class="px-4 py-3 capitalize"><?php echo $row['status_pembayaran'] === 'sudah bayar' ? 'Lunas' : 'Belum Lunas'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="bg-slate-50 dark:bg-slate-900/30 font-bold border-t border-slate-200 dark:border-slate-800/80">
                                    <td colspan="4" class="px-4 py-3 text-right">TOTAL SUMMARY:</td>
                                    <td class="px-4 py-3"><?php echo number_format($total_berat, 1); ?> kg</td>
                                    <td class="px-4 py-3"><?php echo formatRupiah($total_jumlah); ?></td>
                                    <td colspan="2" class="px-4 py-3"></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                
                <?php elseif ($report_type === 'pendapatan'): ?>
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-900/30 text-[10px] uppercase font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800/80">
                                <th class="px-4 py-3">No. Transaksi</th>
                                <th class="px-4 py-3">Tanggal Lunas</th>
                                <th class="px-4 py-3">Pelanggan</th>
                                <th class="px-4 py-3">Metode Pembayaran</th>
                                <th class="px-4 py-3">Jumlah (Lunas)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            <?php if (empty($report_data)): ?>
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-slate-400">Tidak ada pendapatan tercatat lunas dalam periode ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($report_data as $row): ?>
                                    <tr>
                                        <td class="px-4 py-3 font-semibold font-mono"><?php echo sanitize($row['no_transaksi']); ?></td>
                                        <td class="px-4 py-3"><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                        <td class="px-4 py-3 font-medium"><?php echo sanitize($row['nama_pelanggan']); ?></td>
                                        <td class="px-4 py-3 uppercase font-semibold"><?php echo sanitize($row['metode']); ?></td>
                                        <td class="px-4 py-3 font-bold"><?php echo formatRupiah($row['jumlah']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="bg-slate-50 dark:bg-slate-900/30 font-bold border-t border-slate-200 dark:border-slate-800/80">
                                    <td colspan="4" class="px-4 py-3 text-right">TOTAL PENDAPATAN BERSIH:</td>
                                    <td class="px-4 py-3 text-emerald-600 dark:text-emerald-450"><?php echo formatRupiah($total_jumlah); ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                <?php elseif ($report_type === 'pelanggan'): ?>
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-900/30 text-[10px] uppercase font-bold text-slate-500 border-b border-slate-200 dark:border-slate-800/80">
                                <th class="px-4 py-3">ID Pelanggan</th>
                                <th class="px-4 py-3">Nama Pelanggan</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">Nomor HP</th>
                                <th class="px-4 py-3">Alamat</th>
                                <th class="px-4 py-3">Total Order</th>
                                <th class="px-4 py-3">Total Transaksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            <?php if (empty($report_data)): ?>
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-slate-400">Tidak ada pelanggan terdaftar.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($report_data as $row): ?>
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-semibold">PEL-<?php echo str_pad($row['id_pelanggan'], 4, '0', STR_PAD_LEFT); ?></td>
                                        <td class="px-4 py-3 font-semibold"><?php echo sanitize($row['nama']); ?></td>
                                        <td class="px-4 py-3"><?php echo sanitize($row['email']); ?></td>
                                        <td class="px-4 py-3"><?php echo sanitize($row['no_hp']); ?></td>
                                        <td class="px-4 py-3 text-[10px] max-w-xs truncate" title="<?php echo sanitize($row['alamat']); ?>"><?php echo sanitize($row['alamat']); ?></td>
                                        <td class="px-4 py-3 font-bold"><?php echo $row['total_order']; ?> x</td>
                                        <td class="px-4 py-3 font-bold text-blue-650 dark:text-blue-400"><?php echo formatRupiah($row['total_transaksi']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- PDF Export logic -->
<script>
    function exportReportPDF() {
        const element = document.getElementById('report-print-area');
        const opt = {
            margin:       10,
            filename:     'Laporan_LaundryCepat_' + '<?php echo $report_type; ?>' + '.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2, useCORS: true },
            jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' }
        };
        html2pdf().set(opt).from(element).save();
    }
</script>
<script src="../assets/js/main.js"></script>
</body>
</html>
