<?php
// admin/pelanggan.php
$page_title = "Kelola Pelanggan";
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$error_msg = '';
$success_msg = '';

// 1. ADD CUSTOMER PROCESS
if (isset($_POST['add_customer'])) {
    $nama = sanitize($_POST['nama']);
    $email = sanitize($_POST['email']);
    $no_hp = sanitize($_POST['no_hp']);
    $alamat = sanitize($_POST['alamat']);
    
    if (empty($nama) || empty($email) || empty($no_hp) || empty($alamat)) {
        $error_msg = 'Semua field wajib diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = 'Format email tidak valid!';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Check email duplicate
            $stmt_check = $pdo->prepare("SELECT id_user FROM tabel_users WHERE email = ?");
            $stmt_check->execute([$email]);
            if ($stmt_check->fetch()) {
                $error_msg = 'Email sudah terdaftar!';
                $pdo->rollBack();
            } else {
                // Insert into tabel_users
                $pass_default = password_hash('customer123', PASSWORD_BCRYPT);
                $stmt_user = $pdo->prepare("INSERT INTO tabel_users (nama, email, password, role) VALUES (?, ?, ?, 'customer')");
                $stmt_user->execute([$nama, $email, $pass_default]);
                $id_user = $pdo->lastInsertId();
                
                // Insert into tabel_pelanggan
                $stmt_pel = $pdo->prepare("INSERT INTO tabel_pelanggan (id_user, nama, no_hp, alamat) VALUES (?, ?, ?, ?)");
                $stmt_pel->execute([$id_user, $nama, $no_hp, $alamat]);
                
                $pdo->commit();
                $success_msg = 'Pelanggan baru berhasil ditambahkan! (Password default: customer123)';
            }
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error_msg = 'Gagal menambah pelanggan: ' . $e->getMessage();
        }
    }
}

// 2. EDIT CUSTOMER PROCESS
if (isset($_POST['edit_customer'])) {
    $id_pelanggan = intval($_POST['id_pelanggan']);
    $id_user = intval($_POST['id_user']);
    $nama = sanitize($_POST['nama']);
    $email = sanitize($_POST['email']);
    $no_hp = sanitize($_POST['no_hp']);
    $alamat = sanitize($_POST['alamat']);
    
    if (empty($nama) || empty($email) || empty($no_hp) || empty($alamat)) {
        $error_msg = 'Semua field wajib diisi!';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Check email duplicate excluding current user
            $stmt_check = $pdo->prepare("SELECT id_user FROM tabel_users WHERE email = ? AND id_user != ?");
            $stmt_check->execute([$email, $id_user]);
            if ($stmt_check->fetch()) {
                $error_msg = 'Email sudah digunakan oleh user lain!';
                $pdo->rollBack();
            } else {
                // Update tabel_users
                $stmt_user = $pdo->prepare("UPDATE tabel_users SET nama = ?, email = ? WHERE id_user = ?");
                $stmt_user->execute([$nama, $email, $id_user]);
                
                // Update tabel_pelanggan
                $stmt_pel = $pdo->prepare("UPDATE tabel_pelanggan SET nama = ?, no_hp = ?, alamat = ? WHERE id_pelanggan = ?");
                $stmt_pel->execute([$nama, $no_hp, $alamat, $id_pelanggan]);
                
                $pdo->commit();
                $success_msg = 'Data pelanggan berhasil diperbarui!';
            }
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error_msg = 'Gagal mengedit pelanggan: ' . $e->getMessage();
        }
    }
}

// 3. DELETE CUSTOMER PROCESS
if (isset($_GET['delete'])) {
    $id_user_del = intval($_GET['delete']);
    try {
        // Deleting from tabel_users triggers foreign key cascade to delete from tabel_pelanggan
        $stmt_del = $pdo->prepare("DELETE FROM tabel_users WHERE id_user = ? AND role = 'customer'");
        $stmt_del->execute([$id_user_del]);
        $success_msg = 'Data pelanggan berhasil dihapus!';
    } catch (\PDOException $e) {
        $error_msg = 'Gagal menghapus data: ' . $e->getMessage();
    }
}

// 4. FETCH DATA LIST WITH SEARCH & PAGINATION
$limit = 5;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Count total
$count_query = "
    SELECT COUNT(*) 
    FROM tabel_pelanggan p
    LEFT JOIN tabel_users u ON p.id_user = u.id_user
    WHERE u.role = 'customer'
";
$params = [];

if (!empty($search)) {
    $count_query .= " AND (p.nama LIKE ? OR u.email LIKE ?)";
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
    SELECT p.*, u.email, u.id_user 
    FROM tabel_pelanggan p
    LEFT JOIN tabel_users u ON p.id_user = u.id_user
    WHERE u.role = 'customer'
";
$data_params = [];

if (!empty($search)) {
    $data_query .= " AND (p.nama LIKE ? OR u.email LIKE ?)";
    $data_params[] = "%$search%";
    $data_params[] = "%$search%";
}

$data_query .= " ORDER BY p.id_pelanggan DESC LIMIT $limit OFFSET $offset";

$stmt_data = $pdo->prepare($data_query);
$stmt_data->execute($data_params);
$pelanggan_list = $stmt_data->fetchAll();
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
        <h1 class="text-lg font-bold">Kelola Pelanggan</h1>
        <button onclick="toggleModal('add-modal')" class="py-2 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-md transition flex items-center gap-1.5">
            <i class="fa-solid fa-user-plus"></i> Tambah Pelanggan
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

        <!-- Search Bar and Count -->
        <div class="bg-white dark:bg-slate-950 p-4 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm flex flex-col sm:flex-row gap-4 justify-between items-center">
            <form method="GET" action="pelanggan.php" class="relative w-full sm:max-w-xs">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="search" placeholder="Cari nama atau email..." value="<?php echo sanitize($search); ?>" class="appearance-none rounded-xl relative block w-full pl-9 pr-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white bg-slate-50 dark:bg-slate-900/40 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-xs">
            </form>
            <?php if (!empty($search)): ?>
                <a href="pelanggan.php" class="text-xs text-rose-500 font-semibold hover:underline">Hapus Pencarian</a>
            <?php endif; ?>
        </div>

        <!-- Table Grid -->
        <div class="bg-white dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-900/30 text-[10px] uppercase font-bold text-slate-450 border-b border-slate-100 dark:border-slate-800/80">
                            <th class="px-6 py-4">ID Pelanggan</th>
                            <th class="px-6 py-4">Nama Pelanggan</th>
                            <th class="px-6 py-4">Email</th>
                            <th class="px-6 py-4">Nomor HP</th>
                            <th class="px-6 py-4">Alamat</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 text-sm">
                        <?php if (empty($pelanggan_list)): ?>
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-400">Tidak ada data pelanggan ditemukan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pelanggan_list as $pel): ?>
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/10 transition">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-500">PEL-<?php echo str_pad($pel['id_pelanggan'], 4, '0', STR_PAD_LEFT); ?></td>
                                    <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white"><?php echo sanitize($pel['nama']); ?></td>
                                    <td class="px-6 py-4 text-xs"><?php echo sanitize($pel['email']); ?></td>
                                    <td class="px-6 py-4"><?php echo sanitize($pel['no_hp']); ?></td>
                                    <td class="px-6 py-4 text-xs max-w-xs truncate" title="<?php echo sanitize($pel['alamat']); ?>"><?php echo sanitize($pel['alamat']); ?></td>
                                    <td class="px-6 py-4 text-center space-x-2.5 whitespace-nowrap">
                                        <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($pel)); ?>)" class="text-blue-600 dark:text-blue-400 hover:underline text-xs font-semibold"><i class="fa-solid fa-edit mr-0.5"></i> Edit</button>
                                        <a href="pelanggan.php?delete=<?php echo $pel['id_user']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus pelanggan ini? Semua data pesanan yang bersangkutan juga akan ikut terhapus.')" class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-semibold"><i class="fa-solid fa-trash mr-0.5"></i> Hapus</a>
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
                            <a href="pelanggan.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 transition">Sebelumnya</a>
                        <?php endif; ?>
                        <?php if ($page < $total_pages): ?>
                            <a href="pelanggan.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1.5 border border-slate-200 dark:border-slate-700 text-xs font-semibold rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 transition">Selanjutnya</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- ADD MODAL -->
<div id="add-modal" class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
    <div class="bg-white dark:bg-slate-950 max-w-md w-full rounded-2xl shadow-xl border border-slate-100 dark:border-slate-800 p-6 space-y-6 transform scale-95 transition-all">
        <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800/80 pb-3">
            <h3 class="text-base font-bold">Tambah Pelanggan Baru</h3>
            <button onclick="toggleModal('add-modal')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="pelanggan.php" class="space-y-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Nama Lengkap</label>
                <input type="text" name="nama" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Nama Pelanggan">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Email</label>
                <input type="email" name="email" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="nama@email.com">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Nomor HP</label>
                <input type="text" name="no_hp" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="08123456789">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Alamat Lengkap</label>
                <textarea name="alamat" required rows="3" class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Alamat..."></textarea>
            </div>
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800/80 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('add-modal')" class="py-2 px-4 border rounded-xl hover:bg-slate-50 text-xs font-semibold">Batal</button>
                <button type="submit" name="add_customer" class="py-2 px-5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div id="edit-modal" class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
    <div class="bg-white dark:bg-slate-950 max-w-md w-full rounded-2xl shadow-xl border border-slate-100 dark:border-slate-800 p-6 space-y-6 transform scale-95 transition-all">
        <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800/80 pb-3">
            <h3 class="text-base font-bold">Edit Data Pelanggan</h3>
            <button onclick="toggleModal('edit-modal')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="pelanggan.php" class="space-y-4 text-xs">
            <input type="hidden" name="id_pelanggan" id="edit-id-pel">
            <input type="hidden" name="id_user" id="edit-id-user">
            
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Nama Lengkap</label>
                <input type="text" name="nama" id="edit-nama" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Nama Pelanggan">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Email</label>
                <input type="email" name="email" id="edit-email" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="nama@email.com">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Nomor HP</label>
                <input type="text" name="no_hp" id="edit-no-hp" required class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="08123456789">
            </div>
            <div>
                <label class="block font-semibold text-slate-500 mb-1">Alamat Lengkap</label>
                <textarea name="alamat" id="edit-alamat" required rows="3" class="w-full px-4 py-2 border rounded-xl bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white text-sm" placeholder="Alamat..."></textarea>
            </div>
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800/80 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('edit-modal')" class="py-2 px-4 border rounded-xl hover:bg-slate-50 text-xs font-semibold">Batal</button>
                <button type="submit" name="edit_customer" class="py-2 px-5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold">Simpan Perubahan</button>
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
        document.getElementById('edit-id-pel').value = data.id_pelanggan;
        document.getElementById('edit-id-user').value = data.id_user;
        document.getElementById('edit-nama').value = data.nama;
        document.getElementById('edit-email').value = data.email;
        document.getElementById('edit-no-hp').value = data.no_hp;
        document.getElementById('edit-alamat').value = data.alamat;
        toggleModal('edit-modal');
    }
</script>
<script src="../assets/js/main.js"></script>
</body>
</html>
