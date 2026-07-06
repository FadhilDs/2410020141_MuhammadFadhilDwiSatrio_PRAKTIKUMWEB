<?php
// index.php
$page_title = "Laundry Bersih, Cepat, dan Terpercaya";
require_once __DIR__ . '/config/database.php';

// Fetch services from database for pricing section
$layanan_list = [];
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT * FROM tabel_layanan");
        $layanan_list = $stmt->fetchAll();
    } catch (\Exception $e) {
        // Fallback array if DB error
    }
}

// Fallback services if database not connected
if (empty($layanan_list)) {
    $layanan_list = [
        ['nama_layanan' => 'Cuci Kering', 'harga' => 6000, 'estimasi' => '2 Hari'],
        ['nama_layanan' => 'Cuci Setrika', 'harga' => 8000, 'estimasi' => '2 Hari'],
        ['nama_layanan' => 'Express', 'harga' => 12000, 'estimasi' => '1 Hari (24 Jam)'],
        ['nama_layanan' => 'Laundry Sepatu', 'harga' => 25000, 'estimasi' => '3 Hari'],
        ['nama_layanan' => 'Laundry Karpet', 'harga' => 15000, 'estimasi' => '4 Hari'],
    ];
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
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
    <link rel="stylesheet" href="assets/css/style.css">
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

<?php include_once 'components/navbar.php'; ?>

<!-- Hero Section -->
<section class="relative overflow-hidden bg-gradient-to-br from-blue-50 via-white to-blue-100/50 dark:from-slate-950 dark:via-slate-900 dark:to-blue-950/20 py-20 lg:py-32 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <!-- Hero Text -->
            <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold text-blue-600 bg-blue-50 dark:bg-blue-950/40 dark:text-blue-400">
                    <i class="fa-solid fa-sparkles"></i> Solusi Laundry Terbaik Anda
                </span>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-slate-900 dark:text-white leading-tight">
                    Laundry Bersih, <span class="text-blue-600 dark:text-blue-400">Cepat</span>, dan Terpercaya
                </h1>
                <p class="text-base sm:text-lg text-slate-600 dark:text-slate-400 max-w-2xl mx-auto lg:mx-0">
                    Nikmati kemudahan mencuci pakaian dengan LaundryCepat. Kami menawarkan sistem pemesanan online, antar-jemput cucian, dan proses pembersihan profesional dengan teknologi mutakhir.
                </p>
                <div class="flex flex-col sm:flex-row justify-center lg:justify-start gap-4 pt-2">
                    <a href="<?php echo isLoggedIn() ? 'customer/pesan.php' : 'login.php'; ?>" class="inline-flex items-center justify-center px-6 py-3.5 rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 shadow-lg shadow-blue-200 dark:shadow-none transition transform hover:-translate-y-0.5">
                        Pesan Sekarang <i class="fa-solid fa-arrow-right ml-2 text-xs"></i>
                    </a>
                    <a href="#layanan" class="inline-flex items-center justify-center px-6 py-3.5 rounded-xl text-sm font-semibold text-slate-700 hover:text-blue-600 bg-white border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700 hover:bg-slate-50 transition transform hover:-translate-y-0.5">
                        Lihat Layanan
                    </a>
                </div>
            </div>
            <!-- Hero Image -->
            <div class="lg:col-span-5 relative flex justify-center">
                <div class="absolute -inset-4 bg-blue-400/20 rounded-full blur-3xl opacity-50 dark:opacity-20 animate-pulse"></div>
                <div class="relative bg-white dark:bg-slate-800 p-4 rounded-2xl shadow-2xl border border-slate-100 dark:border-slate-700 max-w-md w-full">
                    <img src="LaundryCepat.jpg" alt="Professional Laundry Service" class="rounded-xl w-full object-cover h-64 shadow-inner">
                    <div class="absolute -bottom-4 -left-4 bg-blue-600 text-white p-4 rounded-xl shadow-lg flex items-center gap-3">
                        <i class="fa-solid fa-clock-rotate-left text-2xl animate-spin" style="animation-duration: 6s;"></i>
                        <div>
                            <p class="text-xs text-blue-100 font-medium">Layanan Kilat</p>
                            <p class="text-sm font-bold">Express 24 Jam</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tentang Laundry -->
<section id="tentang" class="py-20 bg-white dark:bg-slate-900 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto space-y-4">
            <h2 class="text-sm font-bold text-blue-600 dark:text-blue-400 uppercase tracking-widest">Tentang Kami</h2>
            <p class="text-3xl font-bold text-slate-900 dark:text-white sm:text-4xl">Mengapa Memilih LaundryCepat?</p>
            <p class="text-slate-600 dark:text-slate-400">
                Kami berkomitmen memberikan pelayanan laundry terbaik untuk menjaga kualitas dan higienitas pakaian Anda dengan harga yang kompetitif.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mt-16">
            <!-- Card 1 -->
            <div class="bg-slate-50 dark:bg-slate-800 p-8 rounded-2xl border border-slate-100 dark:border-slate-700 transition hover:shadow-xl group">
                <div class="w-12 h-12 flex items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 mb-6 group-hover:scale-110 transition">
                    <i class="fa-solid fa-gauge-high text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold mb-2">Proses Kilat & Cepat</h3>
                <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                    Kami menghargai waktu Anda. Layanan Express kami memastikan pakaian Anda bersih dan rapi kembali hanya dalam waktu 24 jam.
                </p>
            </div>
            <!-- Card 2 -->
            <div class="bg-slate-50 dark:bg-slate-800 p-8 rounded-2xl border border-slate-100 dark:border-slate-700 transition hover:shadow-xl group">
                <div class="w-12 h-12 flex items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 mb-6 group-hover:scale-110 transition">
                    <i class="fa-solid fa-shield-halved text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold mb-2">Higienis & Terjamin</h3>
                <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                    Setiap pelanggan dicuci secara terpisah (satu mesin per pelanggan) menggunakan detergen berkualitas tinggi ramah serat kain.
                </p>
            </div>
            <!-- Card 3 -->
            <div class="bg-slate-50 dark:bg-slate-800 p-8 rounded-2xl border border-slate-100 dark:border-slate-700 transition hover:shadow-xl group">
                <div class="w-12 h-12 flex items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 mb-6 group-hover:scale-110 transition">
                    <i class="fa-solid fa-truck-ramp-box text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold mb-2">Layanan Antar Jemput</h3>
                <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                    Cukup pesan secara online, tim kurir kami akan mengambil pakaian kotor Anda dan mengantarkannya kembali setelah selesai diproses.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Layanan Section -->
<section id="layanan" class="py-20 bg-slate-50 dark:bg-slate-900/40 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto space-y-4">
            <h2 class="text-sm font-bold text-blue-600 dark:text-blue-400 uppercase tracking-widest">Layanan Kami</h2>
            <p class="text-3xl font-bold text-slate-900 dark:text-white sm:text-4xl">Jenis Layanan Laundry Profesional</p>
            <p class="text-slate-600 dark:text-slate-400">
                Kami menyediakan berbagai jenis layanan khusus untuk mencakup seluruh kebutuhan pencucian pakaian dan barang rumah tangga Anda.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 mt-16">
            <!-- Layanan 1 -->
            <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 text-center hover:-translate-y-1 transition duration-300">
                <div class="w-16 h-16 mx-auto flex items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 mb-4">
                    <i class="fa-solid fa-wind text-2xl"></i>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Cuci Kering</h3>
                <p class="text-xs text-slate-500 mt-2">Dicuci bersih dan dikeringkan secara profesional.</p>
            </div>
            <!-- Layanan 2 -->
            <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 text-center hover:-translate-y-1 transition duration-300">
                <div class="w-16 h-16 mx-auto flex items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 mb-4">
                    <i class="fa-solid fa-shirt text-2xl"></i>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Cuci Setrika</h3>
                <p class="text-xs text-slate-500 mt-2">Dicuci wangi lalu disetrika rapi bebas kusut.</p>
            </div>
            <!-- Layanan 3 -->
            <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 text-center hover:-translate-y-1 transition duration-300">
                <div class="w-16 h-16 mx-auto flex items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 mb-4">
                    <i class="fa-solid fa-bolt text-2xl"></i>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Express 24 Jam</h3>
                <p class="text-xs text-slate-500 mt-2">Selesai kilat dalam satu hari untuk yang terburu-buru.</p>
            </div>
            <!-- Layanan 4 -->
            <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 text-center hover:-translate-y-1 transition duration-300">
                <div class="w-16 h-16 mx-auto flex items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 mb-4">
                    <i class="fa-solid fa-shoe-prints text-2xl"></i>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Laundry Sepatu</h3>
                <p class="text-xs text-slate-500 mt-2">Pembersihan khusus sepatu kesayangan Anda.</p>
            </div>
            <!-- Layanan 5 -->
            <div class="bg-white dark:bg-slate-800 p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 text-center hover:-translate-y-1 transition duration-300">
                <div class="w-16 h-16 mx-auto flex items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 mb-4">
                    <i class="fa-solid fa-rug text-2xl"></i>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Laundry Karpet</h3>
                <p class="text-xs text-slate-500 mt-2">Dicuci bersih dari tungau dan noda membandel.</p>
            </div>
        </div>
    </div>
</section>

<!-- Harga Section -->
<section id="harga" class="py-20 bg-white dark:bg-slate-900 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto space-y-4">
            <h2 class="text-sm font-bold text-blue-600 dark:text-blue-400 uppercase tracking-widest">Daftar Harga</h2>
            <p class="text-3xl font-bold text-slate-900 dark:text-white sm:text-4xl">Tarif Hemat Kualitas Premium</p>
            <p class="text-slate-600 dark:text-slate-400">
                Kami menawarkan tarif laundry yang sangat terjangkau dengan hasil maksimal yang memuaskan.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-6 mt-16">
            <?php foreach ($layanan_list as $lay): ?>
                <div class="bg-slate-50 dark:bg-slate-800 p-6 rounded-2xl border border-slate-150 dark:border-slate-700 text-center flex flex-col justify-between hover:shadow-lg transition">
                    <div>
                        <h3 class="font-bold text-slate-800 dark:text-white text-base mb-2"><?php echo sanitize($lay['nama_layanan']); ?></h3>
                        <p class="text-xs text-slate-400">Estimasi Selesai: <?php echo sanitize($lay['estimasi']); ?></p>
                    </div>
                    <div class="my-6">
                        <span class="text-2xl font-extrabold text-blue-600 dark:text-blue-400"><?php echo formatRupiah($lay['harga']); ?></span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">/kg</span>
                    </div>
                    <a href="<?php echo isLoggedIn() ? 'customer/pesan.php' : 'login.php'; ?>" class="py-2 px-4 rounded-xl text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 transition">Pesan Layanan</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Testimoni Section -->
<section id="testimoni" class="py-20 bg-slate-50 dark:bg-slate-900/40 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto space-y-4">
            <h2 class="text-sm font-bold text-blue-600 dark:text-blue-400 uppercase tracking-widest">Testimoni</h2>
            <p class="text-3xl font-bold text-slate-900 dark:text-white sm:text-4xl">Apa Kata Pelanggan Kami?</p>
            <p class="text-slate-600 dark:text-slate-400">
                Kepuasan pelanggan adalah prioritas utama kami. Berikut adalah tanggapan jujur dari pelanggan setia kami.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mt-16">
            <!-- Testi 1 -->
            <div class="bg-white dark:bg-slate-800 p-8 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 space-y-4">
                <div class="flex text-amber-400 gap-1 text-sm">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p class="text-sm text-slate-600 dark:text-slate-400 italic leading-relaxed">
                    "LaundryCepat sangat membantu saya yang sibuk bekerja. Hasil cucian wangi, setrikaannya rapi banget, dan layanan antar jemputnya tepat waktu!"
                </p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-sm">
                        R
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-slate-800 dark:text-white">Rina Wijaya</h4>
                        <p class="text-xs text-slate-400">Ibu Rumah Tangga</p>
                    </div>
                </div>
            </div>
            <!-- Testi 2 -->
            <div class="bg-white dark:bg-slate-800 p-8 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 space-y-4">
                <div class="flex text-amber-400 gap-1 text-sm">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p class="text-sm text-slate-600 dark:text-slate-400 italic leading-relaxed">
                    "Express-nya beneran cepat! Baju dinas yang harus dipakai besok pagi langsung selesai bersih dalam 12 jam aja. Rekomendasi banget buat anak kos."
                </p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-sm">
                        A
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-slate-800 dark:text-white">Andi Saputra</h4>
                        <p class="text-xs text-slate-400">Pegawai Kantor</p>
                    </div>
                </div>
            </div>
            <!-- Testi 3 -->
            <div class="bg-white dark:bg-slate-800 p-8 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 space-y-4">
                <div class="flex text-amber-400 gap-1 text-sm">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star-5"></i>
                </div>
                <p class="text-sm text-slate-600 dark:text-slate-400 italic leading-relaxed">
                    "Pertama kali nyoba laundry sepatu di sini, hasilnya luar biasa bersih seperti baru kembali. Harganya juga bersahabat banget dibanding tempat khusus cuci sepatu lainnya."
                </p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-sm">
                        S
                    </div>
                    <div>
                        <h4 class="font-bold text-sm text-slate-800 dark:text-white">Siti Aminah</h4>
                        <p class="text-xs text-slate-400">Mahasiswi</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Kontak & Peta Section -->
<section id="kontak" class="py-20 bg-white dark:bg-slate-900 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
            <!-- Kontak Detail -->
            <div class="lg:col-span-5 space-y-6">
                <h2 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Hubungi Kami</h2>
                <p class="text-slate-600 dark:text-slate-400">
                    Punya pertanyaan seputar layanan kami atau ingin bekerja sama? Jangan ragu hubungi customer service kami atau kunjungi outlet terdekat kami.
                </p>
                <div class="space-y-4 pt-4">
                    <div class="flex items-center gap-4">
                        <span class="w-10 h-10 flex items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 text-lg flex-shrink-0">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </span>
                        <div>
                            <p class="text-xs text-slate-450 dark:text-slate-500 font-semibold uppercase">Alamat Outlet</p>
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-200">Landasan Ulin Utara, Kec. Liang Anggang, Kota Banjar Baru, Kalimantan Selatan</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="w-10 h-10 flex items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 text-lg flex-shrink-0">
                            <i class="fa-solid fa-phone"></i>
                        </span>
                        <div>
                            <p class="text-xs text-slate-450 dark:text-slate-500 font-semibold uppercase">No Telepon</p>
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-200">+6287843157641</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="w-10 h-10 flex items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/30 dark:text-blue-400 text-lg flex-shrink-0">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <div>
                            <p class="text-xs text-slate-450 dark:text-slate-500 font-semibold uppercase">Email</p>
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-200">Laundry Fa-Riz@laundrycepat.com</p>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Google Maps Iframe -->
            <div class="lg:col-span-7">
                <div class="w-full h-[500px] rounded-2xl overflow-hidden shadow-lg border border-slate-100 dark:border-slate-700">
                    <!-- Embedded Styled Map (Standard Google Maps iframe placeholder customized) -->
                    <iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d7965.307612518566!2d114.7473419!3d-3.4341515!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2de682fcccaaf291%3A0xe807ffc41043cfe6!2sLaundry%20Fa%20-%20Riz!5e0!3m2!1sid!2sid!4v1782195462964!5m2!1sid!2sid" class="w-full h-full border-0 grayscale dark:invert dark:opacity-80" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="bg-slate-900 text-slate-400 py-12 border-t border-slate-800 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-6">
        <div class="flex justify-center items-center gap-2 font-bold text-xl text-blue-400">
            <i class="fa-solid fa-soap text-2xl"></i>
            <span>Laundry<span class="text-white">Cepat</span></span>
        </div>
        <p class="text-sm max-w-md mx-auto">
            Smart Laundry Management System untuk kemudahan hidup Anda. Bersih wangi bergaransi.
        </p>
        <div class="flex justify-center gap-6 text-lg text-slate-400">
            <a href="#" class="hover:text-blue-400 transition"><i class="fa-brands fa-facebook"></i></a>
            <a href="#" class="hover:text-blue-400 transition"><i class="fa-brands fa-instagram"></i></a>
            <a href="#" class="hover:text-blue-400 transition"><i class="fa-brands fa-x-twitter"></i></a>
            <a href="#" class="hover:text-blue-400 transition"><i class="fa-solid fa-globe"></i></a>
        </div>
        <p class="text-xs border-t border-slate-800 pt-6">
            &copy; <?php echo date('Y'); ?> LaundryCepat. All rights reserved. Made for Professional SI Final Project.
        </p>
    </div>
</footer>

<!-- WhatsApp Floating Button -->
<a href="https://wa.me/6287843157641?text=Halo%20LaundryCepat%2C%20saya%20ingin%20tanya%20mengenai%20layanan%20laundry." target="_blank" rel="noopener" class="wa-float fixed bottom-6 right-6 z-40 w-14 h-14 bg-[#25D366] text-white rounded-full flex items-center justify-center text-3xl shadow-xl hover:bg-[#20ba5a] transition duration-300">
    <i class="fa-brands fa-whatsapp"></i>
</a>

<!-- Global scripts -->
<script src="assets/js/main.js"></script>
</body>
</html>
