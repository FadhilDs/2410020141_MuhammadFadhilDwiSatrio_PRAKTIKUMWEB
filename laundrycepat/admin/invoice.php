<?php
// admin/invoice.php
$page_title = "Invoice Laundry";
require_once __DIR__ . '/../config/database.php';

// Authentication Safeguard (allow admin and the specific customer of this invoice to view)
if (!isLoggedIn()) {
    redirect('../login.php');
}

$id_pesanan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_pesanan <= 0) {
    echo "ID Transaksi tidak valid.";
    exit();
}

// Fetch Order Details
$stmt = $pdo->prepare("
    SELECT p.*, pl.nama AS nama_pelanggan, pl.no_hp, pl.alamat, l.nama_layanan, l.harga AS harga_layanan, py.metode, py.status AS status_pembayaran 
    FROM tabel_pesanan p
    LEFT JOIN tabel_pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan
    LEFT JOIN tabel_pembayaran py ON p.id_pesanan = py.id_pesanan
    WHERE p.id_pesanan = ?
");
$stmt->execute([$id_pesanan]);
$invoice = $stmt->fetch();

if (!$invoice) {
    echo "Invoice tidak ditemukan.";
    exit();
}

// Security: If logged in as customer, ensure they only access their own invoices
if (isCustomer() && $invoice['id_pelanggan'] != $_SESSION['customer_id']) {
    echo "Akses ditolak. Anda tidak memiliki izin untuk melihat invoice ini.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - <?php echo sanitize($invoice['no_transaksi']); ?></title>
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
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; color: black !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 py-12 px-4 flex justify-center min-h-screen">

    <div class="max-w-3xl w-full bg-white p-8 rounded-2xl shadow-md border border-slate-200/80 flex flex-col justify-between" id="invoice-card">
        
        <!-- Header -->
        <div>
            <div class="flex justify-between items-start border-b border-slate-200 pb-6">
                <div>
                    <h1 class="text-2xl font-bold text-blue-600 flex items-center gap-2">
                        <i class="fa-solid fa-soap text-3xl"></i> LaundryCepat
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">Laundry Bersih, Cepat, dan Terpercaya</p>
                    <p class="text-[10px] text-slate-400 mt-2">Jl. Merdeka No. 12, Senayan, Jakarta Selatan</p>
                    <p class="text-[10px] text-slate-400">Telp: +62 21 5550 123 | support@laundrycepat.com</p>
                </div>
                <div class="text-right">
                    <h2 class="text-lg font-bold text-slate-700">INVOICE</h2>
                    <p class="text-xs font-mono font-semibold text-slate-500 mt-1">#<?php echo sanitize($invoice['no_transaksi']); ?></p>
                    
                    <div class="mt-4 text-[10px] text-slate-400 space-y-0.5">
                        <p>Tanggal Masuk: <?php echo date('d/m/Y', strtotime($invoice['tanggal'])); ?></p>
                        <p>Jadwal Pickup: <?php echo date('d/m/Y', strtotime($invoice['jadwal_pickup'])); ?></p>
                    </div>
                </div>
            </div>

            <!-- Client Info Grid -->
            <div class="grid grid-cols-2 gap-8 py-6 text-xs border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-550 uppercase tracking-wider text-[10px] mb-2">Ditagihkan Kepada:</h3>
                    <p class="font-semibold text-slate-800 text-sm"><?php echo sanitize($invoice['nama_pelanggan']); ?></p>
                    <p class="text-slate-500 mt-1"><?php echo sanitize($invoice['no_hp']); ?></p>
                    <p class="text-slate-500 leading-relaxed mt-1"><?php echo sanitize($invoice['alamat']); ?></p>
                </div>
                <div>
                    <h3 class="font-bold text-slate-550 uppercase tracking-wider text-[10px] mb-2">Informasi Status:</h3>
                    <div class="space-y-2 mt-1">
                        <div>
                            <span class="font-semibold text-slate-500">Status Laundry:</span>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 capitalize border border-blue-200"><?php echo sanitize($invoice['status']); ?></span>
                        </div>
                        <div>
                            <span class="font-semibold text-slate-500">Pembayaran:</span>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold <?php echo $invoice['status_pembayaran'] === 'sudah bayar' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'; ?> capitalize border"><?php echo $invoice['status_pembayaran'] === 'sudah bayar' ? 'Lunas' : 'Belum Lunas'; ?></span>
                        </div>
                        <div>
                            <span class="font-semibold text-slate-500">Metode:</span>
                            <span class="font-bold uppercase text-slate-700"><?php echo sanitize($invoice['metode']); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Details Table -->
            <div class="py-6">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <th class="px-4 py-3">Layanan Laundry</th>
                            <th class="px-4 py-3 text-right">Tarif / kg</th>
                            <th class="px-4 py-3 text-center">Berat (kg)</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="px-4 py-4 font-semibold text-slate-800 text-sm">
                                <?php echo sanitize($invoice['nama_layanan']); ?>
                                <?php if ($invoice['antar_jemput']): ?>
                                    <span class="block text-[10px] text-blue-500 font-medium mt-0.5"><i class="fa-solid fa-truck"></i> Antar Jemput Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-4 text-right"><?php echo formatRupiah($invoice['harga_layanan']); ?></td>
                            <td class="px-4 py-4 text-center font-semibold"><?php echo number_format($invoice['berat'], 1); ?> kg</td>
                            <td class="px-4 py-4 text-right font-bold text-slate-900"><?php echo formatRupiah($invoice['total_harga']); ?></td>
                        </tr>
                        
                        <!-- Totals -->
                        <tr class="font-bold border-t-2 border-slate-200 bg-slate-50/50">
                            <td colspan="3" class="px-4 py-3 text-right text-slate-500">TOTAL TAGIHAN:</td>
                            <td class="px-4 py-3 text-right text-lg text-blue-600"><?php echo formatRupiah($invoice['total_harga']); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Catatan footer invoice -->
            <?php if (!empty($invoice['catatan'])): ?>
                <div class="bg-slate-50 p-4 rounded-xl text-[11px] text-slate-500 leading-relaxed border border-slate-100 mt-2">
                    <p class="font-bold text-slate-700 mb-1">Catatan Pesanan:</p>
                    "<?php echo sanitize($invoice['catatan']); ?>"
                </div>
            <?php endif; ?>
        </div>

        <!-- Print controls and note -->
        <div class="mt-12 border-t border-slate-100 pt-6">
            <div class="flex justify-between items-center text-[10px] text-slate-450">
                <p>Terima kasih telah mencuci di LaundryCepat. Kepuasan Anda adalah prioritas kami.</p>
                <div class="flex gap-2 no-print">
                    <button onclick="window.print()" class="py-2 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-xs shadow-sm transition"><i class="fa-solid fa-print mr-1"></i> Cetak Struk</button>
                    <button onclick="window.close()" class="py-2 px-4 border border-slate-350 bg-white hover:bg-slate-50 rounded-lg text-xs transition">Tutup</button>
                </div>
            </div>
        </div>

    </div>

</body>
</html>
