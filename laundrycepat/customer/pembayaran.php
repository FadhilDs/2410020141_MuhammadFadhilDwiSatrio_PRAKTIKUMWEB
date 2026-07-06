<?php
// customer/pembayaran.php
$page_title = "Rincian Pembayaran";
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('../login.php');
}

$customer_id = $_SESSION['customer_id'];

// Get list of unpaid orders for dropdown selector
$stmt_list = $pdo->prepare("
    SELECT p.id_pesanan, p.no_transaksi, p.total_harga 
    FROM tabel_pesanan p
    LEFT JOIN tabel_pembayaran py ON p.id_pesanan = py.id_pesanan
    WHERE p.id_pelanggan = ? AND py.status = 'belum bayar'
    ORDER BY p.id_pesanan DESC
");
$stmt_list->execute([$customer_id]);
$unpaid_orders = $stmt_list->fetchAll();

// Get list of paid orders for tracking reference
$stmt_list_paid = $pdo->prepare("
    SELECT p.id_pesanan, p.no_transaksi, p.total_harga 
    FROM tabel_pesanan p
    LEFT JOIN tabel_pembayaran py ON p.id_pesanan = py.id_pesanan
    WHERE p.id_pelanggan = ? AND py.status = 'sudah bayar'
    ORDER BY p.id_pesanan DESC
");
$stmt_list_paid->execute([$customer_id]);
$paid_orders = $stmt_list_paid->fetchAll();

// Select order to view payment details
$selected_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($selected_id === 0) {
    if (!empty($unpaid_orders)) {
        $selected_id = $unpaid_orders[0]['id_pesanan'];
    } elseif (!empty($paid_orders)) {
        $selected_id = $paid_orders[0]['id_pesanan'];
    }
}

$order = null;
$payment = null;

if ($selected_id > 0) {
    $stmt_order = $pdo->prepare("
        SELECT p.*, l.nama_layanan 
        FROM tabel_pesanan p 
        LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan 
        WHERE p.id_pesanan = ? AND p.id_pelanggan = ?
    ");
    $stmt_order->execute([$selected_id, $customer_id]);
    $order = $stmt_order->fetch();
    
    if ($order) {
        $stmt_pay = $pdo->prepare("SELECT * FROM tabel_pembayaran WHERE id_pesanan = ?");
        $stmt_pay->execute([$selected_id]);
        $payment = $stmt_pay->fetch();
    }
}

$success_msg = '';
$error_msg = '';

if (isset($_POST['pay_confirm'])) {
    $metode = sanitize($_POST['metode']);
    
    if (empty($metode)) {
        $error_msg = 'Pilih metode pembayaran!';
    } elseif (!$payment) {
        $error_msg = 'Transaksi pembayaran tidak ditemukan.';
    } else {
        try {
            // Update payment record in database
            // Note: For demo/classroom presentations, we can let customer toggle mock payment or wait for admin. 
            // We update payment method. Let's make it auto-confirm pay (set status='sudah bayar') when they click pay for demo convenience, or let them set the status directly!
            // Let's set the status to 'sudah bayar' directly to simulate payment completion, which updates their status immediately!
            $stmt_update = $pdo->prepare("UPDATE tabel_pembayaran SET metode = ?, status = 'sudah bayar' WHERE id_pembayaran = ?");
            $stmt_update->execute([$metode, $payment['id_pembayaran']]);
            
            $success_msg = 'Konfirmasi pembayaran berhasil diproses! Status tagihan Anda lunas.';
            
            // Reload page data
            $stmt_pay->execute([$selected_id]);
            $payment = $stmt_pay->fetch();
        } catch (\PDOException $e) {
            $error_msg = 'Gagal memproses konfirmasi: ' . $e->getMessage();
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
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight mt-2 font-poppins">Rincian Pembayaran</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Pilih metode dan selesaikan tagihan pemesanan laundry Anda.</p>
    </div>

    <!-- Selector Box -->
    <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm flex flex-col sm:flex-row gap-4 items-center justify-between mb-8">
        <div class="w-full sm:max-w-xs">
            <label for="order_selector" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Pilih Invoice Tagihan</label>
            <select id="order_selector" class="appearance-none rounded-xl relative block w-full px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-xs">
                <?php if (empty($unpaid_orders) && empty($paid_orders)): ?>
                    <option value="">Tidak ada tagihan</option>
                <?php else: ?>
                    <optgroup label="Belum Lunas">
                        <?php foreach ($unpaid_orders as $ord): ?>
                            <option value="<?php echo $ord['id_pesanan']; ?>" <?php echo ($selected_id === $ord['id_pesanan']) ? 'selected' : ''; ?>>
                                <?php echo sanitize($ord['no_transaksi']); ?> (<?php echo formatRupiah($ord['total_harga']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Sudah Lunas">
                        <?php foreach ($paid_orders as $ord): ?>
                            <option value="<?php echo $ord['id_pesanan']; ?>" <?php echo ($selected_id === $ord['id_pesanan']) ? 'selected' : ''; ?>>
                                <?php echo sanitize($ord['no_transaksi']); ?> (<?php echo formatRupiah($ord['total_harga']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endif; ?>
            </select>
        </div>
    </div>

    <?php if ($success_msg): ?>
        <div class="mb-6 rounded-xl bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-250/30 p-4 text-sm text-emerald-800 dark:text-emerald-400 flex gap-3">
            <i class="fa-solid fa-circle-check text-lg flex-shrink-0 text-emerald-500"></i>
            <p><?php echo $success_msg; ?></p>
        </div>
    <?php endif; ?>

    <?php if ($error_msg): ?>
        <div class="mb-6 rounded-xl bg-rose-50 dark:bg-rose-950/20 border border-rose-200 p-4 text-sm text-rose-700 flex gap-3">
            <i class="fa-solid fa-circle-xmark text-lg flex-shrink-0 text-rose-500"></i>
            <p><?php echo $error_msg; ?></p>
        </div>
    <?php endif; ?>

    <?php if (!$order): ?>
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm p-12 text-center text-slate-550 dark:text-slate-400">
            <i class="fa-solid fa-wallet text-5xl mb-4 text-slate-350"></i>
            <p class="text-sm font-medium">Tidak ada tagihan yang dapat ditampilkan.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
            <!-- Billing Details (Left) -->
            <div class="md:col-span-5 bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-700/80 pb-3 flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-blue-500"></i> Ringkasan Tagihan
                </h2>
                <div class="space-y-4 text-xs">
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">No. Transaksi</p>
                        <p class="text-sm font-bold text-slate-900 dark:text-white mt-0.5"><?php echo sanitize($order['no_transaksi']); ?></p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">Layanan</p>
                        <p class="text-sm font-medium text-slate-900 dark:text-white mt-0.5"><?php echo sanitize($order['nama_layanan']); ?> (<?php echo number_format($order['berat'], 1); ?> kg)</p>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase font-semibold text-slate-400">Tanggal Transaksi</p>
                        <p class="text-sm font-medium text-slate-900 dark:text-white mt-0.5"><?php echo date('d F Y', strtotime($order['tanggal'])); ?></p>
                    </div>
                    <div class="border-t border-slate-100 dark:border-slate-700/80 pt-4 flex items-center justify-between">
                        <div>
                            <p class="text-[10px] uppercase font-semibold text-slate-400">Total Pembayaran</p>
                            <p class="text-lg font-bold text-blue-600 dark:text-blue-400 mt-0.5"><?php echo formatRupiah($order['total_harga']); ?></p>
                        </div>
                        <div>
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold capitalize <?php echo $payment['status'] === 'sudah bayar' ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-450' : 'bg-rose-50 text-rose-600 dark:bg-rose-900/20 dark:text-rose-455'; ?>">
                                <?php echo $payment['status'] === 'sudah bayar' ? 'Lunas' : 'Belum Bayar'; ?>
                            </span>
                        </div>
                    </div>
                    <?php if ($payment['status'] === 'sudah bayar'): ?>
                        <div>
                            <p class="text-[10px] uppercase font-semibold text-slate-400">Metode Digunakan</p>
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-200 mt-0.5 uppercase"><i class="fa-solid fa-circle-check text-emerald-500 mr-1"></i> <?php echo sanitize($payment['metode']); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payment Action Panel (Right) -->
            <div class="md:col-span-7 bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm space-y-6">
                <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-700/80 pb-3 flex items-center gap-2">
                    <i class="fa-solid fa-wallet text-blue-500"></i> Pilihan Metode Pembayaran
                </h2>

                <?php if ($payment['status'] === 'sudah bayar'): ?>
                    <div class="p-8 text-center text-slate-550 dark:text-slate-400">
                        <i class="fa-solid fa-circle-check text-5xl mb-4 text-emerald-500 animate-bounce"></i>
                        <h3 class="text-base font-bold text-slate-800 dark:text-white mb-1">Tagihan Ini Sudah Lunas</h3>
                        <p class="text-xs">Terima kasih atas pembayaran Anda! Cucian Anda akan segera dikerjakan sesuai status timeline.</p>
                        <a href="tracking.php?id=<?php echo $order['id_pesanan']; ?>" class="inline-block mt-4 text-xs font-semibold text-blue-600 hover:underline">Pantau Timeline Cucian &rarr;</a>
                    </div>
                <?php else: ?>
                    <form method="POST" class="space-y-6">
                        <!-- Selectable cards for payment methods -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Cash Card -->
                            <label class="border-2 border-slate-100 dark:border-slate-700/80 hover:border-blue-500 dark:hover:border-blue-500 rounded-xl p-4 flex flex-col items-center justify-between text-center cursor-pointer transition relative group">
                                <input type="radio" name="metode" value="cash" class="sr-only peer" checked>
                                <div class="absolute inset-0 border-2 border-transparent peer-checked:border-blue-600 rounded-xl transition"></div>
                                <span class="w-10 h-10 rounded-full bg-slate-50 text-slate-500 dark:bg-slate-900/60 dark:text-slate-400 flex items-center justify-center text-lg mb-2 peer-checked:bg-blue-50 peer-checked:text-blue-600"><i class="fa-solid fa-money-bill-wave"></i></span>
                                <div>
                                    <h4 class="font-bold text-xs">Cash / Tunai</h4>
                                    <p class="text-[9px] text-slate-400 mt-1">Bayar langsung di kasir / via kurir</p>
                                </div>
                            </label>
                            
                            <!-- Transfer Card -->
                            <label class="border-2 border-slate-100 dark:border-slate-700/80 hover:border-blue-500 dark:hover:border-blue-500 rounded-xl p-4 flex flex-col items-center justify-between text-center cursor-pointer transition relative group">
                                <input type="radio" name="metode" value="transfer" class="sr-only peer">
                                <div class="absolute inset-0 border-2 border-transparent peer-checked:border-blue-600 rounded-xl transition"></div>
                                <span class="w-10 h-10 rounded-full bg-slate-50 text-slate-500 dark:bg-slate-900/60 dark:text-slate-400 flex items-center justify-center text-lg mb-2 peer-checked:bg-blue-50 peer-checked:text-blue-600"><i class="fa-solid fa-building-columns"></i></span>
                                <div>
                                    <h4 class="font-bold text-xs">Transfer Bank</h4>
                                    <p class="text-[9px] text-slate-400 mt-1">Transfer Rekening Mandiri / BCA</p>
                                </div>
                            </label>

                            <!-- E-wallet Card -->
                            <label class="border-2 border-slate-100 dark:border-slate-700/80 hover:border-blue-500 dark:hover:border-blue-500 rounded-xl p-4 flex flex-col items-center justify-between text-center cursor-pointer transition relative group">
                                <input type="radio" name="metode" value="e-wallet" class="sr-only peer">
                                <div class="absolute inset-0 border-2 border-transparent peer-checked:border-blue-600 rounded-xl transition"></div>
                                <span class="w-10 h-10 rounded-full bg-slate-50 text-slate-500 dark:bg-slate-900/60 dark:text-slate-400 flex items-center justify-center text-lg mb-2 peer-checked:bg-blue-50 peer-checked:text-blue-600"><i class="fa-solid fa-qrcode"></i></span>
                                <div>
                                    <h4 class="font-bold text-xs">E-Wallet QRIS</h4>
                                    <p class="text-[9px] text-slate-400 mt-1">Pembayaran GoPay, OVO, ShopeePay</p>
                                </div>
                            </label>
                        </div>

                        <!-- Instructions subpanels -->
                        <div class="bg-slate-50 dark:bg-slate-900/40 p-4 rounded-xl text-xs space-y-3">
                            <div id="method-cash-desc" class="method-desc text-slate-655 dark:text-slate-400">
                                <p class="font-semibold text-slate-800 dark:text-slate-200 mb-1">Petunjuk Pembayaran Cash:</p>
                                Silakan serahkan uang tunai sebesar <strong><?php echo formatRupiah($order['total_harga']); ?></strong> kepada kurir pengambil pakaian atau langsung di kasir outlet terdekat kami saat mengantarkan pakaian.
                            </div>
                            
                            <div id="method-transfer-desc" class="method-desc hidden text-slate-655 dark:text-slate-400">
                                <p class="font-semibold text-slate-800 dark:text-slate-200 mb-1">Petunjuk Bank Transfer:</p>
                                Silakan lakukan transfer sebesar <strong><?php echo formatRupiah($order['total_harga']); ?></strong> ke rekening:
                                <ul class="list-disc list-inside space-y-1 mt-1 font-mono font-medium text-slate-700 dark:text-slate-350">
                                    <li>Bank Mandiri: 123-45678-9012 (a.n LaundryCepat)</li>
                                    <li>Bank BCA: 987-65432-10 (a.n LaundryCepat)</li>
                                </ul>
                            </div>

                            <div id="method-ewallet-desc" class="method-desc hidden text-slate-655 dark:text-slate-400">
                                <p class="font-semibold text-slate-800 dark:text-slate-200 mb-1">Petunjuk QRIS E-Wallet:</p>
                                Silakan lakukan pembayaran dengan memindai kode QRIS outlet LaundryCepat di kasir atau memindai e-wallet QR code yang dikirimkan oleh kurir kami.
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100 dark:border-slate-700/80">
                            <button type="submit" name="pay_confirm" class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl transition shadow-lg shadow-blue-200 dark:shadow-none flex items-center justify-center gap-2">
                                <i class="fa-solid fa-circle-check"></i> Konfirmasi & Bayar Sekarang
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include_once '../components/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Dropdown selector redirect
        const orderSelector = document.getElementById('order_selector');
        if (orderSelector) {
            orderSelector.addEventListener('change', () => {
                const val = orderSelector.value;
                if (val) {
                    window.location.href = 'pembayaran.php?id=' + val;
                }
            });
        }

        // Method selection change description switch
        const radios = document.querySelectorAll('input[name="metode"]');
        const descCash = document.getElementById('method-cash-desc');
        const descTransfer = document.getElementById('method-transfer-desc');
        const descEwallet = document.getElementById('method-ewallet-desc');

        radios.forEach(radio => {
            radio.addEventListener('change', () => {
                // Hide all
                descCash.classList.add('hidden');
                descTransfer.classList.add('hidden');
                descEwallet.classList.add('hidden');

                // Show active
                if (radio.value === 'cash') {
                    descCash.classList.remove('hidden');
                } else if (radio.value === 'transfer') {
                    descTransfer.classList.remove('hidden');
                } else if (radio.value === 'e-wallet') {
                    descEwallet.classList.remove('hidden');
                }
            });
        });
    });
</script>
</body>
</html>
