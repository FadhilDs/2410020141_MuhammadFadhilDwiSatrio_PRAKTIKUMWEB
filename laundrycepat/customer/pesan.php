<?php
// customer/pesan.php
$page_title = "Pesan Laundry";
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || !isCustomer()) {
    redirect('../login.php');
}

$id_user = $_SESSION['user_id'];
$customer_id = $_SESSION['customer_id'];

// Get profile
$stmt_pel = $pdo->prepare("SELECT * FROM tabel_pelanggan WHERE id_user = ?");
$stmt_pel->execute([$id_user]);
$profile = $stmt_pel->fetch();

// Get active services from database
$stmt_layanan = $pdo->query("SELECT * FROM tabel_layanan ORDER BY nama_layanan ASC");
$layanan_list = $stmt_layanan->fetchAll();

$error = '';
$success = [];

if (isset($_POST['order'])) {
    $nama = sanitize($_POST['nama']);
    $no_hp = sanitize($_POST['no_hp']);
    $alamat = sanitize($_POST['alamat']);
    $id_layanan = intval($_POST['id_layanan']);
    $berat = floatval($_POST['berat']);
    $catatan = sanitize($_POST['catatan']);
    $jadwal_pickup = sanitize($_POST['jadwal_pickup']);
    $antar_jemput = isset($_POST['antar_jemput']) ? 1 : 0;
    
    if (empty($nama) || empty($no_hp) || empty($alamat) || empty($id_layanan) || $berat <= 0 || empty($jadwal_pickup)) {
        $error = 'Semua field wajib diisi dengan benar!';
    } else {
        // Update user profile fields if edited in order form
        if ($profile['nama'] !== $nama || $profile['no_hp'] !== $no_hp || $profile['alamat'] !== $alamat) {
            $stmt_up_profile = $pdo->prepare("UPDATE tabel_pelanggan SET nama = ?, no_hp = ?, alamat = ? WHERE id_pelanggan = ?");
            $stmt_up_profile->execute([$nama, $no_hp, $alamat, $customer_id]);
        }
        
        // Retrieve service price
        $stmt_price = $pdo->prepare("SELECT harga FROM tabel_layanan WHERE id_layanan = ?");
        $stmt_price->execute([$id_layanan]);
        $service_price = $stmt_price->fetchColumn();
        
        if ($service_price !== false) {
            $total_harga = $berat * $service_price;
            $tanggal = date('Y-m-d');
            $no_transaksi = 'LC-' . date('Ymd') . '-' . rand(1000, 9999);
            
            try {
                $pdo->beginTransaction();
                
                // 1. Insert order
                $stmt_insert = $pdo->prepare("
                    INSERT INTO tabel_pesanan 
                    (id_pelanggan, id_layanan, berat, total_harga, tanggal, status, no_transaksi, antar_jemput, catatan, jadwal_pickup) 
                    VALUES (?, ?, ?, ?, ?, 'diterima', ?, ?, ?, ?)
                ");
                $stmt_insert->execute([$customer_id, $id_layanan, $berat, $total_harga, $tanggal, $no_transaksi, $antar_jemput, $catatan, $jadwal_pickup]);
                $id_pesanan = $pdo->lastInsertId();
                
                // 2. Insert default payment (metode cash, status belum bayar)
                $stmt_pay = $pdo->prepare("
                    INSERT INTO tabel_pembayaran 
                    (id_pesanan, metode, jumlah, status) 
                    VALUES (?, 'cash', ?, 'belum bayar')
                ");
                $stmt_pay->execute([$id_pesanan, $total_harga]);
                
                $pdo->commit();
                
                $success = [
                    'no_transaksi' => $no_transaksi,
                    'total_pembayaran' => $total_harga,
                    'status' => 'Diterima',
                    'id_pesanan' => $id_pesanan
                ];
            } catch (\PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Gagal memproses pesanan: ' . $e->getMessage();
            }
        } else {
            $error = 'Layanan tidak valid.';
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
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight mt-2">Buat Pemesanan Laundry</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Silakan isi detail pakaian dan kebutuhan pencucian Anda.</p>
    </div>

    <?php if ($error): ?>
        <div class="mb-6 rounded-xl bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/40 p-4 text-sm text-rose-700 dark:text-rose-450 flex gap-3">
            <i class="fa-solid fa-circle-exclamation text-lg flex-shrink-0 text-rose-500"></i>
            <p><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="mb-8 rounded-2xl bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/40 p-6 space-y-4">
            <div class="flex gap-3">
                <i class="fa-solid fa-circle-check text-2xl text-emerald-500 flex-shrink-0"></i>
                <div>
                    <h3 class="text-lg font-bold text-emerald-800 dark:text-emerald-450">Pesanan Berhasil Dibuat!</h3>
                    <p class="text-sm text-emerald-700 dark:text-emerald-400">Pemesanan laundry online Anda telah terdaftar dalam sistem.</p>
                </div>
            </div>
            
            <div class="border-t border-emerald-250/30 pt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-[10px] uppercase font-semibold text-slate-400">Nomor Transaksi</p>
                    <p class="font-bold text-slate-800 dark:text-slate-200"><?php echo $success['no_transaksi']; ?></p>
                </div>
                <div>
                    <p class="text-[10px] uppercase font-semibold text-slate-400">Total Pembayaran</p>
                    <p class="font-bold text-blue-600 dark:text-blue-400"><?php echo formatRupiah($success['total_pembayaran']); ?></p>
                </div>
                <div>
                    <p class="text-[10px] uppercase font-semibold text-slate-400">Status Awal</p>
                    <p class="font-bold text-slate-800 dark:text-slate-200"><span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 capitalize"><?php echo $success['status']; ?></span></p>
                </div>
            </div>

            <div class="pt-2 flex flex-col sm:flex-row gap-3">
                <a href="tracking.php?id=<?php echo $success['id_pesanan']; ?>" class="inline-flex justify-center items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow-md shadow-blue-200 transition">
                    <i class="fa-solid fa-location-crosshairs mr-1.5"></i> Lacak Status Laundry
                </a>
                <a href="pembayaran.php?id=<?php echo $success['id_pesanan']; ?>" class="inline-flex justify-center items-center px-4 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 font-semibold text-xs rounded-lg transition">
                    <i class="fa-solid fa-wallet mr-1.5"></i> Pilih Pembayaran
                </a>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="pesan.php" class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Input Form (Left) -->
        <div class="lg:col-span-8 bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm space-y-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-700/80 pb-3 flex items-center gap-2">
                <i class="fa-solid fa-clipboard-list text-blue-500"></i> Informasi Formulir
            </h2>
            
            <div class="space-y-4">
                <!-- Customer Details Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Nama Penerima</label>
                        <input id="nama" name="nama" type="text" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-400 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Nama Lengkap" value="<?php echo sanitize($profile['nama']); ?>">
                    </div>
                    <div>
                        <label for="no_hp" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Nomor HP</label>
                        <input id="no_hp" name="no_hp" type="text" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-400 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Nomor Telepon" value="<?php echo sanitize($profile['no_hp']); ?>">
                    </div>
                </div>

                <div>
                    <label for="alamat" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Alamat Penjemputan / Pengantaran</label>
                    <textarea id="alamat" name="alamat" required rows="2" class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-400 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Tuliskan alamat lengkap..."><?php echo sanitize($profile['alamat']); ?></textarea>
                </div>

                <div class="border-t border-slate-100 dark:border-slate-700/80 pt-4"></div>

                <!-- Services selection -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="id_layanan" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Jenis Layanan</label>
                        <select id="id_layanan" name="id_layanan" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm">
                            <option value="">-- Pilih Layanan --</option>
                            <?php foreach ($layanan_list as $lay): ?>
                                <option value="<?php echo $lay['id_layanan']; ?>" data-price="<?php echo $lay['harga']; ?>">
                                    <?php echo sanitize($lay['nama_layanan']); ?> (<?php echo formatRupiah($lay['harga']); ?>/kg)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="berat" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Berat Cucian (kg)</label>
                        <input id="berat" name="berat" type="number" step="0.1" min="0.1" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-400 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Contoh: 3.5" value="1.0">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="jadwal_pickup" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Jadwal Pickup</label>
                        <input id="jadwal_pickup" name="jadwal_pickup" type="date" required class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="flex items-center pt-6">
                        <label class="inline-flex items-center cursor-pointer select-none">
                            <input type="checkbox" name="antar_jemput" id="antar_jemput" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-350 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600 relative"></div>
                            <span class="ml-3 text-xs font-semibold uppercase text-slate-550 dark:text-slate-400">Antar Jemput Laundry</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="catatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-550 dark:text-slate-400 mb-1.5">Catatan Khusus (Opsional)</label>
                    <textarea id="catatan" name="catatan" rows="2" class="appearance-none rounded-xl relative block w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 placeholder-slate-400 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Contoh: Pisahkan pakaian putih, kerah kemeja disetrika kencang..."></textarea>
                </div>
            </div>
        </div>

        <!-- Price Calculator Summary Card (Right) -->
        <div class="lg:col-span-4 bg-white dark:bg-slate-800 p-6 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-sm flex flex-col justify-between h-fit space-y-6">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-700/80 pb-3 flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-blue-500"></i> Rincian Harga
                </h2>
                
                <div class="py-4 space-y-3.5 text-xs text-slate-600 dark:text-slate-400">
                    <div class="flex justify-between">
                        <span>Layanan terpilih:</span>
                        <span id="summary-service" class="font-semibold text-slate-800 dark:text-slate-200">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Harga per kg:</span>
                        <span id="summary-price" class="font-semibold text-slate-800 dark:text-slate-200">Rp 0</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Estimasi berat:</span>
                        <span id="summary-weight" class="font-semibold text-slate-800 dark:text-slate-200">1.0 kg</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Layanan Antar-Jemput:</span>
                        <span id="summary-delivery" class="font-semibold text-slate-800 dark:text-slate-200">Tidak</span>
                    </div>
                </div>

                <div class="border-t border-slate-100 dark:border-slate-700/80 pt-4">
                    <div class="flex justify-between items-baseline">
                        <span class="text-sm font-semibold">Total Pembayaran:</span>
                        <span id="summary-total" class="text-xl font-bold text-blue-600 dark:text-blue-400">Rp 0</span>
                    </div>
                </div>
            </div>

            <div class="pt-6">
                <button type="submit" name="order" class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-lg shadow-blue-200 dark:shadow-none transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-circle-check"></i> Proses Pemesanan
                </button>
            </div>
        </div>
    </form>
</main>

<?php include_once '../components/footer.php'; ?>

<!-- Calculator Logic -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const selectService = document.getElementById('id_layanan');
        const inputWeight = document.getElementById('berat');
        const checkDelivery = document.getElementById('antar_jemput');

        const summaryService = document.getElementById('summary-service');
        const summaryPrice = document.getElementById('summary-price');
        const summaryWeight = document.getElementById('summary-weight');
        const summaryDelivery = document.getElementById('summary-delivery');
        const summaryTotal = document.getElementById('summary-total');

        function formatRupiahJS(number) {
            return "Rp " + number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        function calculate() {
            const selectedOption = selectService.options[selectService.selectedIndex];
            const price = selectedOption && selectedOption.value ? parseFloat(selectedOption.getAttribute('data-price')) : 0;
            const weight = parseFloat(inputWeight.value) || 0;
            const isDelivery = checkDelivery.checked;

            // Update UI
            if(selectedOption && selectedOption.value) {
                summaryService.textContent = selectedOption.text.split(' (')[0];
                summaryPrice.textContent = formatRupiahJS(price) + '/kg';
            } else {
                summaryService.textContent = '-';
                summaryPrice.textContent = 'Rp 0';
            }

            summaryWeight.textContent = weight.toFixed(1) + ' kg';
            summaryDelivery.textContent = isDelivery ? 'Ya (Gratis)' : 'Tidak';

            const total = price * weight;
            summaryTotal.textContent = formatRupiahJS(total);
        }

        // Attach listeners
        selectService.addEventListener('change', calculate);
        inputWeight.addEventListener('input', calculate);
        checkDelivery.addEventListener('change', calculate);

        // Initial run
        calculate();
    });
</script>
</body>
</html>
