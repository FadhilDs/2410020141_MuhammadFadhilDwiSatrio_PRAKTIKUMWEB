<?php
// components/sidebar_admin.php
$current_page = basename($_SERVER['SCRIPT_NAME']);
$root_path = (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) ? '../' : './';
?>
<!-- Mobile Admin Sidebar Toggle Trigger -->
<div class="lg:hidden bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800 p-4 flex items-center justify-between no-print transition-colors duration-300">
    <button type="button" id="admin-sidebar-toggle" class="p-2 rounded-lg text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800 transition">
        <i class="fa-solid fa-bars-staggered text-xl"></i>
    </button>
    <span class="font-bold text-lg text-blue-600 dark:text-blue-400 flex items-center gap-1.5">
        <i class="fa-solid fa-soap text-xl"></i> Admin Panel
    </span>
    <button type="button" class="theme-toggle p-2 text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 rounded-lg transition">
        <i class="fa-solid fa-sun dark:hidden"></i>
        <i class="fa-solid fa-moon hidden dark:block"></i>
    </button>
</div>

<!-- Backdrop overlay for mobile menu -->
<div id="admin-sidebar-overlay" class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm z-40 hidden lg:hidden transition-opacity"></div>

<!-- Sidebar navigation container -->
<aside id="admin-sidebar" class="fixed top-0 left-0 bottom-0 w-64 bg-white dark:bg-slate-950 border-r border-slate-100 dark:border-slate-800/80 z-50 flex flex-col justify-between -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out no-print">
    <div>
        <!-- Sidebar Header / Logo -->
        <div class="h-16 flex items-center justify-between px-6 border-b border-slate-100 dark:border-slate-800/80">
            <a href="<?php echo $root_path; ?>index.php" class="flex items-center gap-2 font-bold text-lg text-blue-600 dark:text-blue-400">
                <i class="fa-solid fa-soap text-xl animate-pulse"></i>
                <span>Laundry<span class="text-slate-800 dark:text-white">Cepat</span></span>
            </a>
            <button type="button" id="admin-sidebar-close" class="lg:hidden p-2 rounded-lg text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-900 transition">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Sidebar Navigation List -->
        <nav class="p-4 space-y-1.5">
            <p class="px-3 text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-2">Main Menu</p>
            
            <a href="<?php echo $root_path; ?>admin/dashboard.php" class="flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm font-medium transition <?php echo ($current_page === 'dashboard.php') ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-chart-pie text-lg <?php echo ($current_page === 'dashboard.php') ? 'text-blue-500' : 'text-slate-400'; ?>"></i>
                <span>Dashboard</span>
            </a>

            <a href="<?php echo $root_path; ?>admin/pesanan.php" class="flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm font-medium transition <?php echo ($current_page === 'pesanan.php') ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-basket-shopping text-lg <?php echo ($current_page === 'pesanan.php') ? 'text-blue-500' : 'text-slate-400'; ?>"></i>
                <span>Kelola Pesanan</span>
            </a>

            <a href="<?php echo $root_path; ?>admin/proses_pesanan.php" class="flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm font-medium transition <?php echo ($current_page === 'proses_pesanan.php') ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-spinner text-lg <?php echo ($current_page === 'proses_pesanan.php') ? 'text-blue-500' : 'text-slate-400'; ?>"></i>
                <span>Proses Pesanan</span>
            </a>

            <a href="<?php echo $root_path; ?>admin/pembayaran.php" class="flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm font-medium transition <?php echo ($current_page === 'pembayaran.php') ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-credit-card text-lg <?php echo ($current_page === 'pembayaran.php') ? 'text-blue-500' : 'text-slate-400'; ?>"></i>
                <span>Kelola Pembayaran</span>
            </a>
            
            <p class="pt-4 px-3 text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-2">Master Data</p>

            <a href="<?php echo $root_path; ?>admin/pelanggan.php" class="flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm font-medium transition <?php echo ($current_page === 'pelanggan.php') ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-users text-lg <?php echo ($current_page === 'pelanggan.php') ? 'text-blue-500' : 'text-slate-400'; ?>"></i>
                <span>Data Pelanggan</span>
            </a>

            <a href="<?php echo $root_path; ?>admin/layanan.php" class="flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm font-medium transition <?php echo ($current_page === 'layanan.php') ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-tags text-lg <?php echo ($current_page === 'layanan.php') ? 'text-blue-500' : 'text-slate-400'; ?>"></i>
                <span>Data Layanan</span>
            </a>

            <p class="pt-4 px-3 text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-2">Laporan</p>

            <a href="<?php echo $root_path; ?>admin/laporan.php" class="flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm font-medium transition <?php echo ($current_page === 'laporan.php') ? 'bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-file-invoice-dollar text-lg <?php echo ($current_page === 'laporan.php') ? 'text-blue-500' : 'text-slate-400'; ?>"></i>
                <span>Laporan Sistem</span>
            </a>
        </nav>
    </div>

    <!-- Sidebar Footer (Theme toggle & Logout) -->
    <div class="p-4 border-t border-slate-100 dark:border-slate-800/80 space-y-2">
        <!-- Theme Toggle -->
        <button type="button" class="theme-toggle flex items-center justify-between w-full px-3 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-900 transition">
            <span class="flex items-center gap-3.5">
                <i class="fa-solid fa-circle-half-stroke text-lg text-slate-400"></i> Mode Tampilan
            </span>
            <span class="text-xs font-semibold px-2 py-0.5 bg-slate-100 dark:bg-slate-800 rounded">
                <span class="dark:hidden">Light</span><span class="hidden dark:inline">Dark</span>
            </span>
        </button>

        <a href="<?php echo $root_path; ?>logout.php" class="flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/20 transition">
            <i class="fa-solid fa-right-from-bracket text-lg text-rose-500"></i>
            <span>Keluar</span>
        </a>
    </div>
</aside>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.getElementById('admin-sidebar-toggle');
        const close = document.getElementById('admin-sidebar-close');
        const sidebar = document.getElementById('admin-sidebar');
        const overlay = document.getElementById('admin-sidebar-overlay');

        if (toggle && sidebar && overlay) {
            toggle.addEventListener('click', () => {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
            });
        }

        if (close && sidebar && overlay) {
            close.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            });
            overlay.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            });
        }
    });
</script>
