<?php
// components/navbar.php
$root_path = (strpos($_SERVER['SCRIPT_NAME'], '/customer/') !== false || strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) ? '../' : './';
?>
<nav class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-md sticky top-0 z-50 border-b border-slate-100 dark:border-slate-800 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <a href="<?php echo $root_path; ?>index.php" class="flex items-center gap-2 font-bold text-xl text-blue-600 dark:text-blue-400">
                    <i class="fa-solid fa-soap text-2xl"></i>
                    <span>Laundry<span class="text-slate-800 dark:text-white">Cepat</span></span>
                </a>
            </div>
            
            <!-- Navigation Links -->
            <div class="hidden md:flex items-center space-x-6">
                <?php if (strpos($_SERVER['SCRIPT_NAME'], 'index.php') !== false): ?>
                    <a href="#tentang" class="text-sm font-medium text-slate-600 hover:text-blue-600 dark:text-slate-300 dark:hover:text-blue-400 transition">Tentang</a>
                    <a href="#layanan" class="text-sm font-medium text-slate-600 hover:text-blue-600 dark:text-slate-300 dark:hover:text-blue-400 transition">Layanan</a>
                    <a href="#harga" class="text-sm font-medium text-slate-600 hover:text-blue-600 dark:text-slate-300 dark:hover:text-blue-400 transition">Harga</a>
                    <a href="#testimoni" class="text-sm font-medium text-slate-600 hover:text-blue-600 dark:text-slate-300 dark:hover:text-blue-400 transition">Testimoni</a>
                    <a href="#kontak" class="text-sm font-medium text-slate-600 hover:text-blue-600 dark:text-slate-300 dark:hover:text-blue-400 transition">Kontak</a>
                <?php else: ?>
                    <a href="<?php echo $root_path; ?>index.php" class="text-sm font-medium text-slate-600 hover:text-blue-600 dark:text-slate-300 dark:hover:text-blue-400 transition">Home</a>
                <?php endif; ?>

                <!-- Theme Toggle Button -->
                <button type="button" class="theme-toggle p-2 text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 rounded-lg text-lg transition">
                    <i class="fa-solid fa-sun dark:hidden"></i>
                    <i class="fa-solid fa-moon hidden dark:block"></i>
                </button>

                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <a href="<?php echo $root_path; ?>admin/dashboard.php" class="text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 py-2 px-4 rounded-xl transition shadow-md shadow-blue-200 dark:shadow-none">Admin Panel</a>
                    <?php else: ?>
                        <a href="<?php echo $root_path; ?>customer/dashboard.php" class="text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 py-2 px-4 rounded-xl transition shadow-md shadow-blue-200 dark:shadow-none">Dashboard</a>
                    <?php endif; ?>
                    <a href="<?php echo $root_path; ?>logout.php" class="text-sm font-medium text-slate-600 hover:text-rose-600 dark:text-slate-300 dark:hover:text-rose-400 transition"><i class="fa-solid fa-right-from-bracket mr-1"></i>Keluar</a>
                <?php else: ?>
                    <a href="<?php echo $root_path; ?>login.php" class="text-sm font-medium text-slate-600 hover:text-blue-600 dark:text-slate-300 dark:hover:text-blue-400 transition">Masuk</a>
                    <a href="<?php echo $root_path; ?>register.php" class="text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 py-2.5 px-4 rounded-xl transition shadow-md shadow-blue-200 dark:shadow-none">Daftar</a>
                <?php endif; ?>
            </div>

            <!-- Mobile Hamburger Menu Button -->
            <div class="flex items-center md:hidden gap-3">
                <button type="button" class="theme-toggle p-2 text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 rounded-lg text-lg transition">
                    <i class="fa-solid fa-sun dark:hidden"></i>
                    <i class="fa-solid fa-moon hidden dark:block"></i>
                </button>
                <button type="button" id="mobile-menu-btn" class="p-2 rounded-lg text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800 transition">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile menu panel -->
    <div id="mobile-menu" class="hidden md:hidden border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 transition-all duration-300">
        <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3 flex flex-col gap-2">
            <?php if (strpos($_SERVER['SCRIPT_NAME'], 'index.php') !== false): ?>
                <a href="#tentang" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800 transition">Tentang</a>
                <a href="#layanan" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800 transition">Layanan</a>
                <a href="#harga" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800 transition">Harga</a>
                <a href="#testimoni" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800 transition">Testimoni</a>
                <a href="#kontak" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800 transition">Kontak</a>
            <?php else: ?>
                <a href="<?php echo $root_path; ?>index.php" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800 transition">Home</a>
            <?php endif; ?>

            <div class="border-t border-slate-100 dark:border-slate-800 my-2 pt-2">
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <a href="<?php echo $root_path; ?>admin/dashboard.php" class="block px-3 py-2 rounded-lg text-base font-semibold text-white bg-blue-600 hover:bg-blue-700 transition text-center shadow-md">Admin Panel</a>
                    <?php else: ?>
                        <a href="<?php echo $root_path; ?>customer/dashboard.php" class="block px-3 py-2 rounded-lg text-base font-semibold text-white bg-blue-600 hover:bg-blue-700 transition text-center shadow-md">Dashboard Customer</a>
                    <?php endif; ?>
                    <a href="<?php echo $root_path; ?>logout.php" class="block px-3 py-2 rounded-lg text-base font-medium text-center text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/20 transition mt-2"><i class="fa-solid fa-right-from-bracket mr-1"></i>Keluar</a>
                <?php else: ?>
                    <a href="<?php echo $root_path; ?>login.php" class="block px-3 py-2 rounded-lg text-base font-medium text-center text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">Masuk</a>
                    <a href="<?php echo $root_path; ?>register.php" class="block px-3 py-2 rounded-lg text-base font-semibold text-center text-white bg-blue-600 hover:bg-blue-700 transition shadow-md">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');
        if (btn && menu) {
            btn.addEventListener('click', () => {
                menu.classList.toggle('hidden');
            });
        }
    });
</script>
