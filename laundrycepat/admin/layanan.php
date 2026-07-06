<?php
// admin/layanan.php
$page_title = "Kelola Layanan";
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$error_msg = '';
$success_msg = '';

// 1. ADD SERVICE PROCESS
if (isset($_POST['add_service'])) {
    $nama_layanan = sanitize($_POST['nama_layanan']);
    $harga = floatval($_POST['harga']);
    $estimasi = sanitize($_POST['estimasi']);
    
    if (empty($nama_layanan) || $harga <= 0 || empty($estimasi)) {
        $error_msg = 'Semua field wajib diisi dengan benar!';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO tabel_layanan (nama_layanan, harga, estimasi) VALUES (?, ?, ?)");
            $stmt->execute([$nama_layanan, $harga, $estimasi]);
            $success_msg = 'Layanan baru berhasil ditambahkan!';
        } catch (\PDOException $e) {
            $error_msg = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}

// 2. EDIT SERVICE PROCESS
if (isset($_POST['edit_service'])) {
    $id_layanan = intval($_POST['id_layanan']);
    $nama_layanan = sanitize($_POST['nama_layanan']);
    $harga = floatval($_POST['harga']);
    $estimasi = sanitize($_POST['estimasi']);
    
    if (empty($nama_layanan) || $harga <= 0 || empty($estimasi) || $id_layanan <= 0) {
        $error_msg = 'Semua field wajib diisi dengan benar!';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE tabel_layanan SET nama_layanan = ?, harga = ?, estimasi = ? WHERE id_layanan = ?");
            $stmt->execute([$nama_layanan, $harga, $estimasi, $id_layanan]);
            $success_msg = 'Data layanan berhasil diperbarui!';
        } catch (\PDOException $e) {
            $error_msg = 'Gagal memperbarui data: ' . $e->getMessage();
        }
    }
}

// 3. DELETE SERVICE PROCESS
if (isset($_GET['delete'])) {
    $id_layanan_del = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM tabel_layanan WHERE id_layanan = ?");
        $stmt->execute([$id_layanan_del]);
        $success_msg = 'Layanan berhasil dihapus!';
    } catch (\PDOException $e) {
        $error_msg = 'Gagal menghapus layanan: ' . $e->getMessage();
    }
}

// 4. FETCH SERVICES
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$params = [];
$query = "SELECT * FROM tabel_layanan";

if (!empty($search)) {
    $query .= " WHERE nama_layanan LIKE ?";
    $params[] = "%$search%";
}
$query .= " ORDER BY nama_layanan ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$layanan_list = $stmt->fetchAll();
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
        <h1 class="text-lg font-bold font-poppins">Kelola Layanan Laundry</h1>
        <button onclick="toggleModal('add-modal')" class="py-2 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-md transition flex items-center gap-1.5">
            <i class="fa-solid fa-plus-circle"></i> Tambah Layanan
        </button>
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

        <!-- Search Bar -->
        <div class="bg-white dark:bg-slate-950 p-4 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm flex flex-col sm:flex-row gap-4 justify-between items-center">
            <form method="GET" action="layanan.php" class="relative w-full sm:max-w-xs">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="search" placeholder="Cari nama layanan..." value="<?php echo sanitize($search); ?>" class="appearance-none rounded-xl relative block w-full pl-9 pr-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-xs">
            </form>
            <?php if (!empty($search)): ?>
                <a href="layanan.php" class="text-xs text-rose-500 font-semibold hover:underline">Hapus Pencarian</a>
            <?php endif; ?>
        </div>

        <!-- Table Grid -->
        <div class="bg-white dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/30 text-[10px] uppercase font-bold text-slate-450 border-b border-slate-100 dark:border-slate-800/80">
                            <th class="px-6 py-4">ID Layanan</th>
                            <th class="px-6 py-4">Nama Layanan</th>
                            <th class="px-6 py-4">Harga / kg</th>
                            <th class="px-6 py-4">Estimasi Selesai</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 text-sm">
                        <?php if (empty($layanan_list)): ?>
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-400">Tidak ada data layanan ditemukan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($layanan_list as $lay): ?>
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/10 transition">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-500">SRV-<?php echo str_pad($lay['id_layanan'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white"><?php echo sanitize($lay['nama_layanan']); ?></td>
                                    <td class="px-6 py-4 font-bold text-blue-600 dark:text-blue-400"><?php echo formatRupiah($lay['harga']); ?></td>
                                    <td class="px-6 py-4"><?php echo sanitize($lay['estimasi']); ?></td>
                                    <td class="px-6 py-4 text-center space-x-2.5 whitespace-nowrap">
                                        <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($lay)); ?>)" class="text-blue-600 dark:text-blue-400 hover:underline text-xs font-semibold"><i class="fa-solid fa-edit mr-0.5"></i> Edit</button>
                                        <a href="layanan.php?delete=<?php echo $lay['id_layanan']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus layanan ini?')" class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-semibold"><i class="fa-solid fa-trash mr-0.5"></i> Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- ADD MODAL -->
<div id="add-modal" class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
    <div class="bg-white dark:bg-slate-950 max-w-md w-full rounded-2xl shadow-xl border border-slate-100 dark:border-slate-800 p-6 space-y-6 transform scale-95 transition-all">
        <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800/80 pb-3">
            <h3 class="text-base font-bold">Tambah Layanan Baru</h3>
            <button onclick="toggleModal('add-modal')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="layanan.php" class="space-y-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Nama Layanan</label>
                <input type="text" name="nama_layanan" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Contoh: Setrika Uap Premium">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Harga / kg (Rp)</label>
                <input type="number" name="harga" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Contoh: 7500">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Estimasi Selesai</label>
                <input type="text" name="estimasi" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Contoh: 2 Hari atau 24 Jam">
            </div>
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800/80 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('add-modal')" class="py-2 px-4 border rounded-xl hover:bg-slate-50 text-xs font-semibold">Batal</button>
                <button type="submit" name="add_service" class="py-2 px-5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div id="edit-modal" class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
    <div class="bg-white dark:bg-slate-950 max-w-md w-full rounded-2xl shadow-xl border border-slate-100 dark:border-slate-800 p-6 space-y-6 transform scale-95 transition-all">
        <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800/80 pb-3">
            <h3 class="text-base font-bold">Edit Layanan</h3>
            <button onclick="toggleModal('edit-modal')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="layanan.php" class="space-y-4 text-xs">
            <input type="hidden" name="id_layanan" id="edit-id-layanan">
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Nama Layanan</label>
                <input type="text" name="nama_layanan" id="edit-nama-layanan" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Contoh: Setrika Uap Premium">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Harga / kg (Rp)</label>
                <input type="number" name="harga" id="edit-harga" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Contoh: 7500">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Estimasi Selesai</label>
                <input type="text" name="estimasi" id="edit-estimasi" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Contoh: 2 Hari atau 24 Jam">
            </div>
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800/80 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('edit-modal')" class="py-2 px-4 border rounded-xl hover:bg-slate-50 text-xs font-semibold">Batal</button>
                <button type="submit" name="edit_service" class="py-2 px-5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.toggle('hidden');
        }
    }
    
    function openEditModal(data) {
        document.getElementById('edit-id-layanan').value = data.id_layanan;
        document.getElementById('edit-nama-layanan').value = data.nama_layanan;
        document.getElementById('edit-harga').value = parseInt(data.harga);
        document.getElementById('edit-estimasi').value = data.estimasi;
        toggleModal('edit-modal');
    }
</script>
<script src="../assets/js/main.js"></script>
</body>
</html>
