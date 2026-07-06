<?php
// admin/proses_pesanan.php
$page_title = "Kelola Proses Pesanan";
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$error_msg = '';
$success_msg = '';

/* ================= UPDATE LOKASI ANTAR/JEMPUT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_lokasi') {
    $update_id     = $_POST['id_pesanan'] ?? '';
    $lokasi_baru   = trim($_POST['lokasi_antar'] ?? '');

    if ($update_id !== '') {
        $stmt = $pdo->prepare("UPDATE tabel_pesanan SET lokasi_antar = ? WHERE id_pesanan = ?");
        $stmt->execute([$lokasi_baru, $update_id]);
    }

    header("Location: ?id=" . urlencode($update_id) . "&updated=1");
    exit;
}

/* ================= AMBIL SEMUA PESANAN ================= */
$stmt = $pdo->prepare("
    SELECT p.*, pl.nama AS nama_pelanggan, l.nama_layanan
    FROM tabel_pesanan p
    LEFT JOIN tabel_pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan
    ORDER BY p.id_pesanan DESC
");
$stmt->execute();
$pesanan = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$pesanan) {
    die("Belum ada pesanan");
}

/* ================= PESANAN YANG DIPILIH ================= */
$id = $_GET['id'] ?? $pesanan[0]['id_pesanan'];

$stmt = $pdo->prepare("
    SELECT p.*, pl.nama AS nama_pelanggan, l.nama_layanan
    FROM tabel_pesanan p
    LEFT JOIN tabel_pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    LEFT JOIN tabel_layanan l ON p.id_layanan = l.id_layanan
    WHERE p.id_pesanan = ?
");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Data tidak ditemukan");
}

/* ================= DATA AMAN ================= */
$no_transaksi = $data['no_transaksi'] ?? "-";
$nama         = $data['nama_pelanggan'] ?? "-";
$layanan      = $data['nama_layanan'] ?? "-";
$berat        = $data['berat'] ?? 0;
$antar_raw    = $data['antar_jemput'] ?? "Ya";
$antar        = in_array($antar_raw, ['1', 'Ya', 'ya', true], true) ? 'Ya' : (in_array($antar_raw, ['0', 'Tidak', 'tidak', false], true) ? 'Tidak' : $antar_raw);

$total = $data['total']
    ?? $data['total_harga']
    ?? $data['harga']
    ?? $data['biaya']
    ?? 0;

$status_bayar = $data['status_pembayaran'] ?? $data['status_bayar'] ?? 'Lunas';
$is_lunas     = strtolower((string)$status_bayar) === 'lunas';

// Lokasi antar/jemput — dapat diubah sewaktu-waktu lewat form di bawah
$lokasi_antar = $data['lokasi_antar'] ?? $data['alamat_antar'] ?? $data['alamat'] ?? '';

$updated = isset($_GET['updated']) && $_GET['updated'] == '1';
if ($updated) {
    $success_msg = 'Lokasi antar/jemput berhasil diperbarui.';
}

/* ================= TIMELINE ================= */
$timeline = [
    "Dibuat"                 => ["Pesanan Dibuat", "Pesanan laundry online Anda telah terdaftar.", "bi-clipboard-check"],
    "Dicuci"                 => ["Cucian Diterima", "Pakaian kotor telah diterima outlet.", "bi-box-seam"],
    "Proses Pencucian"       => ["Proses Pencucian", "Pakaian sedang dicuci.", "bi-droplet-half"],
    "Pengeringan"            => ["Pengeringan", "Proses pengeringan pakaian.", "bi-wind"],
    "Penyetrikaan"           => ["Penyetrikaan", "Pakaian disetrika rapi.", "bi-lightning-charge"],
    "Siap Diambil / Diantar" => ["Siap Diambil / Diantar", "Pesanan siap dikirim.", "bi-bag-check"],
    "Selesai"                => ["Selesai", "Pakaian telah diterima.", "bi-check-circle"],
];

$status = $data['proses'] ?? "Dibuat";
$keys   = array_keys($timeline);
$aktif  = array_search($status, $keys);
if ($aktif === false) {
    $aktif = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --canvas: #eef5f3;
            --canvas-soft: #f6faf9;
            --surface: #ffffff;
            --ink: #12332e;
            --ink-soft: #5f7b76;
            --border: #d9e8e3;
            --primary: #157a8a;
            --primary-dark: #0e5c69;
            --accent: #e08a3f;
            --success: #2f9e6e;
            --success-bg: #e5f6ee;
            --warn: #b4791f;
            --warn-bg: #fbf1de;
            --shadow: 0 18px 40px -22px rgba(18, 51, 46, 0.28);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background:
                radial-gradient(circle at 8% 8%, rgba(21, 122, 138, 0.07) 0, transparent 45%),
                radial-gradient(circle at 92% 18%, rgba(224, 138, 63, 0.08) 0, transparent 40%),
                var(--canvas);
            color: var(--ink);
            min-height: 100vh;
        }

        .container {
            max-width: 1060px;
            margin: auto;
            padding: 40px 20px 60px;
        }

        .back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--primary-dark);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .back:hover {
            color: var(--accent);
        }

        .header {
            margin: 18px 0 28px;
        }

        .eyebrow {
            font-family: 'IBM Plex Mono', monospace;
            font-size: 11px;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--primary);
            font-weight: 600;
        }

        .header h1 {
            font-family: 'Fraunces', serif;
            font-weight: 600;
            font-size: 34px;
            margin-top: 6px;
            color: var(--ink);
        }

        .header p {
            color: var(--ink-soft);
            margin-top: 6px;
            font-size: 14.5px;
        }

        .select-box {
            background: var(--surface);
            padding: 16px 20px;
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 26px;
            flex-wrap: wrap;
        }

        .select-box label {
            font-size: 11px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--ink-soft);
            font-weight: 600;
        }

        select {
            background: var(--canvas-soft);
            color: var(--ink);
            border: 1px solid var(--border);
            padding: 10px 14px;
            border-radius: 10px;
            width: 300px;
            font-family: 'IBM Plex Mono', monospace;
            font-size: 13.5px;
            margin-top: 6px;
            appearance: none;
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='12' height='8'><path d='M1 1l5 5 5-5' stroke='%23157a8a' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/></svg>");
            background-repeat: no-repeat;
            background-position: right 14px center;
            padding-right: 34px;
        }

        select:focus-visible,
        a:focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }

        .alert-success {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--success-bg);
            color: var(--success);
            border: 1px solid rgba(47, 158, 110, 0.3);
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .lokasi-form {
            margin-top: 4px;
        }

        .lokasi-field {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--canvas-soft);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 8px 10px;
            transition: border-color 0.15s ease;
        }

        .lokasi-field:focus-within {
            border-color: var(--primary);
        }

        .lokasi-field i.bi-geo-alt {
            color: var(--primary);
            font-size: 14px;
        }

        .lokasi-field input[type="text"] {
            flex: 1;
            border: none;
            background: transparent;
            font-family: 'Inter', sans-serif;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--ink);
            outline: none;
            min-width: 0;
        }

        .lokasi-field input[type="text"]::placeholder {
            color: var(--ink-soft);
            font-weight: 400;
        }

        .lokasi-field button {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border: none;
            border-radius: 50%;
            background: var(--primary);
            color: #fff;
            font-size: 13px;
            cursor: pointer;
            flex: none;
            transition: background 0.15s ease;
        }

        .lokasi-field button:hover {
            background: var(--primary-dark);
        }

        .lokasi-field button:focus-visible {
            outline: 2px solid var(--primary-dark);
            outline-offset: 2px;
        }

        .content {
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 22px;
            align-items: start;
        }

        /* ---------- Ticket-style detail card ---------- */
        .ticket {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .ticket-top {
            padding: 22px 22px 18px;
        }

        .card-title {
            font-family: 'Fraunces', serif;
            font-size: 17px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 9px;
            color: var(--ink);
        }

        .card-title i {
            color: var(--primary);
        }

        .ticket-perforation {
            position: relative;
            height: 0;
            border-top: 1.5px dashed var(--border);
            margin: 4px 0 0;
        }

        .ticket-perforation::before,
        .ticket-perforation::after {
            content: "";
            position: absolute;
            top: -11px;
            width: 22px;
            height: 22px;
            background: var(--canvas);
            border-radius: 50%;
        }

        .ticket-perforation::before { left: -11px; }
        .ticket-perforation::after { right: -11px; }

        .ticket-body {
            padding: 18px 22px 22px;
        }

        .row {
            margin-bottom: 15px;
        }

        .label {
            font-family: 'IBM Plex Mono', monospace;
            font-size: 10.5px;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: var(--ink-soft);
        }

        .value {
            font-size: 15px;
            font-weight: 600;
            margin-top: 4px;
            color: var(--ink);
        }

        .total-block {
            margin-top: 6px;
            padding-top: 14px;
            border-top: 1px solid var(--border);
        }

        .price {
            font-family: 'IBM Plex Mono', monospace;
            font-size: 24px;
            font-weight: 600;
            color: var(--primary-dark);
            margin: 4px 0 10px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge.paid {
            background: var(--success-bg);
            color: var(--success);
        }

        .badge.unpaid {
            background: var(--warn-bg);
            color: var(--warn);
        }

        /* ---------- Timeline / wash-cycle stepper ---------- */
        .timeline-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: var(--shadow);
            padding: 22px;
        }

        .timeline-item {
            display: flex;
            gap: 14px;
        }

        .track {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .circle {
            width: 34px;
            height: 34px;
            min-width: 34px;
            border-radius: 50%;
            background: var(--canvas-soft);
            border: 1.5px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            color: var(--ink-soft);
        }

        .circle.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
            box-shadow: 0 0 0 5px rgba(21, 122, 138, 0.16);
            animation: pulse 2.2s ease-in-out infinite;
        }

        .circle.done {
            background: var(--success);
            border-color: var(--success);
            color: #fff;
        }

        @media (prefers-reduced-motion: reduce) {
            .circle.active { animation: none; }
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 5px rgba(21, 122, 138, 0.16); }
            50% { box-shadow: 0 0 0 9px rgba(21, 122, 138, 0.08); }
        }

        .line {
            flex: 1;
            width: 2px;
            min-height: 30px;
            background-image: linear-gradient(var(--border) 60%, transparent 0%);
            background-size: 2px 8px;
            background-repeat: repeat-y;
            margin: 4px 0;
        }

        .line.done {
            background-image: linear-gradient(var(--success) 60%, transparent 0%);
        }

        .timeline-text {
            padding-bottom: 22px;
        }

        .timeline-text h4 {
            font-size: 14.5px;
            font-weight: 600;
            color: var(--ink);
        }

        .timeline-text.muted h4,
        .timeline-text.muted p {
            color: var(--ink-soft);
            font-weight: 500;
        }

        .timeline-text p {
            font-size: 12.5px;
            color: var(--ink-soft);
            margin-top: 3px;
        }

        .timeline-item:last-child .timeline-text {
            padding-bottom: 0;
        }

        @media (max-width: 800px) {
            .content {
                grid-template-columns: 1fr;
            }

            .select-box {
                flex-direction: column;
                align-items: stretch;
            }

            select {
                width: 100%;
            }

            .header h1 {
                font-size: 27px;
            }
        }
    </style>
</head>
<body>
    <div class="container">

        <a href="dashboard.php" class="back"><i class="bi bi-arrow-left"></i> Kembali</a>

        <div class="header">
            <div class="eyebrow">Status Pesanan &middot; <?= htmlspecialchars($no_transaksi) ?></div>
            <h1>Proses Pesanan</h1>
            <p>Kelola dan pantau proses pengerjaan cucian secara real-time.</p>
        </div>

        <?php if ($success_msg): ?>
            <div class="alert-success">
                <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success_msg) ?>
            </div>
        <?php endif; ?>

        <div class="select-box">
            <div>
                <label>Pilih Pesanan Untuk Dilacak</label>
                <br>
                <select onchange="location='?id='+this.value">
                    <?php foreach ($pesanan as $p): ?>
                        <option value="<?= htmlspecialchars($p['id_pesanan']) ?>"
                            <?= ($p['id_pesanan'] == $id) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['no_transaksi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="content">

            <div class="ticket">
                <div class="ticket-top">
                    <div class="card-title"><i class="bi bi-receipt"></i> Detail Transaksi</div>
                </div>
                <div class="ticket-perforation"></div>
                <div class="ticket-body">

                    <div class="row">
                        <div class="label">No Transaksi</div>
                        <div class="value"><?= htmlspecialchars($no_transaksi) ?></div>
                    </div>

                    <div class="row">
                        <div class="label">Pelanggan</div>
                        <div class="value"><?= htmlspecialchars($nama) ?></div>
                    </div>

                    <div class="row">
                        <div class="label">Jenis Layanan</div>
                        <div class="value"><?= htmlspecialchars($layanan) ?></div>
                    </div>

                    <div class="row">
                        <div class="label">Berat Cucian</div>
                        <div class="value"><?= htmlspecialchars($berat) ?> Kg</div>
                    </div>

                    <div class="row">
                        <div class="label">Antar Jemput</div>
                        <div class="value"><?= htmlspecialchars($antar) ?></div>
                    </div>

                    <div class="row">
                        <div class="label">Lokasi Antar Jemput</div>
                        <form class="lokasi-form" method="POST" action="?id=<?= urlencode($id) ?>">
                            <input type="hidden" name="action" value="update_lokasi">
                            <input type="hidden" name="id_pesanan" value="<?= htmlspecialchars($id) ?>">
                            <div class="lokasi-field">
                                <i class="bi bi-geo-alt"></i>
                                <input
                                    type="text"
                                    name="lokasi_antar"
                                    value="<?= htmlspecialchars($lokasi_antar) ?>"
                                    placeholder="Masukkan alamat antar/jemput"
                                >
                                <button type="submit" title="Simpan lokasi">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="total-block">
                        <div class="label">Total Tagihan</div>
                        <div class="price">Rp <?= number_format((float)$total, 0, ",", ".") ?></div>
                        <span class="badge <?= $is_lunas ? 'paid' : 'unpaid' ?>">
                            <i class="bi <?= $is_lunas ? 'bi-check-circle-fill' : 'bi-clock-fill' ?>"></i>
                            <?= htmlspecialchars($status_bayar) ?>
                        </span>
                    </div>

                </div>
            </div>

            <div class="timeline-card">
                <div class="card-title" style="margin-bottom: 20px;">
                    <i class="bi bi-diagram-3"></i> Timeline Status
                </div>

                <?php foreach ($timeline as $key => $item):
                    $index = array_search($key, $keys);
                    $class = "";
                    $text_class = "";

                    if ($index < $aktif) {
                        $class = "done";
                    } elseif ($index == $aktif) {
                        $class = "active";
                    } else {
                        $text_class = "muted";
                    }
                ?>
                    <div class="timeline-item">
                        <div class="track">
                            <div class="circle <?= $class ?>">
                                <?php if ($class === 'done'): ?>
                                    <i class="bi bi-check-lg"></i>
                                <?php else: ?>
                                    <i class="bi <?= $item[2] ?>"></i>
                                <?php endif; ?>
                            </div>

                            <?php if ($key !== "Selesai"): ?>
                                <div class="line <?= $index < $aktif ? 'done' : '' ?>"></div>
                            <?php endif; ?>
                        </div>

                        <div class="timeline-text <?= $text_class ?>">
                            <h4><?= htmlspecialchars($item[0]) ?></h4>
                            <p><?= htmlspecialchars($item[1]) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</body>
</html>