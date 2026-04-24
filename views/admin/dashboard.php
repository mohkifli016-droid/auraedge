<?php
// 1. Panggil Session & Middleware Keamanan
session_start();
require_once '../../config/auth_check.php';
include '../layouts/header.php';

checkRole(['mitra', 'super_admin', 'admin']);

// 2. Panggil Koneksi Database
require_once '../../config/koneksi.php';

// 3. Query Statistik Cepat
$query_stats = "SELECT 
    (SELECT COUNT(*) FROM consoles WHERE status_sewa = 'Tersedia') as unit_ready,
    (SELECT COUNT(*) FROM transactions WHERE status_trx = 'Booking' OR payment_status = 'Pending') as pending_trx,
    (SELECT COUNT(*) FROM transactions WHERE status_trx = 'Sedang Sewa') as active_rentals
";
$stats_result = $conn->query($query_stats);
$stats = $stats_result->fetch_assoc();

// 4. Query Data Transaksi Terbaru
$query_trx = "SELECT t.id, t.customer_name, t.address_link, t.payment_status, 
              t.ktp_dititipkan, t.segel_fisik, t.status_trx, c.model, t.unit_id 
              FROM transactions t 
              LEFT JOIN consoles c ON t.unit_id = c.unit_id 
              ORDER BY t.id DESC LIMIT 10";
$trx_result = $conn->query($query_trx);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - AuraEdge Palu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <nav class="bg-indigo-900 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-gamepad text-2xl text-blue-400"></i>
                    <span class="font-bold text-xl tracking-wider uppercase">AuraEdge</span>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm bg-indigo-800 px-3 py-1 rounded-full border border-indigo-700">
                        <i class="fa-solid fa-user-shield mr-1"></i> <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?>
                    </span>
                    <a href="../../logic/auth_process.php?action=logout" class="text-sm bg-red-600 hover:bg-red-700 px-4 py-2 rounded transition shadow-sm">
                        Logout <i class="fa-solid fa-sign-out-alt ml-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center gap-4">
                <div class="bg-blue-100 p-4 rounded-lg text-blue-600">
                    <i class="fa-solid fa-playstation text-2xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 font-semibold">Unit Tersedia</p>
                    <p class="text-2xl font-bold text-gray-800"><?= $stats['unit_ready'] ?? 0 ?></p>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center gap-4">
                <div class="bg-yellow-100 p-4 rounded-lg text-yellow-600">
                    <i class="fa-solid fa-clock text-2xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 font-semibold">Menunggu Verifikasi</p>
                    <p class="text-2xl font-bold text-gray-800"><?= $stats['pending_trx'] ?? 0 ?></p>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center gap-4">
                <div class="bg-green-100 p-4 rounded-lg text-green-600">
                    <i class="fa-solid fa-truck-fast text-2xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 font-semibold">Sedang Disewa</p>
                    <p class="text-2xl font-bold text-gray-800"><?= $stats['active_rentals'] ?? 0 ?></p>
                </div>
            </div>
        </div>

        <div class="mb-8">
            <h3 class="text-lg font-bold text-gray-700 mb-4 px-1">Menu Utama</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                
                <a href="consoles.php" class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 hover:border-indigo-400 hover:shadow-md transition group text-center md:text-left">
                    <div class="bg-indigo-50 w-12 h-12 rounded-lg flex items-center justify-center text-indigo-600 mb-4 group-hover:bg-indigo-600 group-hover:text-white transition mx-auto md:mx-0">
                        <i class="fa-solid fa-boxes-stacked text-xl"></i>
                    </div>
                    <h4 class="font-bold text-gray-800">Manajemen Unit</h4>
                    <p class="text-xs text-gray-500 mt-1">Kelola stok PS4/PS5 & daftar game.</p>
                </a>

                <a href="transactions.php" class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 hover:border-indigo-400 hover:shadow-md transition group text-center md:text-left">
                    <div class="bg-indigo-50 w-12 h-12 rounded-lg flex items-center justify-center text-indigo-600 mb-4 group-hover:bg-indigo-600 group-hover:text-white transition mx-auto md:mx-0">
                        <i class="fa-solid fa-receipt text-xl"></i>
                    </div>
                    <h4 class="font-bold text-gray-800">Semua Transaksi</h4>
                    <p class="text-xs text-gray-500 mt-1">Cek riwayat sewa & status lunas.</p>
                </a>

                <?php if ($_SESSION['role'] == 'super_admin'): ?>
                <a href="reports.php" class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 hover:border-indigo-400 hover:shadow-md transition group text-center md:text-left">
                    <div class="bg-indigo-50 w-12 h-12 rounded-lg flex items-center justify-center text-indigo-600 mb-4 group-hover:bg-indigo-600 group-hover:text-white transition mx-auto md:mx-0">
                        <i class="fa-solid fa-chart-line text-xl"></i>
                    </div>
                    <h4 class="font-bold text-gray-800">Laporan Keuangan</h4>
                    <p class="text-xs text-gray-500 mt-1">Analisis laba rugi bulanan.</p>
                </a>
                <?php endif; ?>

            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-list-check mr-2 text-indigo-600"></i> Pantauan Transaksi O2O</h3>
                <a href="transactions.php" class="text-sm text-indigo-600 hover:text-indigo-800 font-semibold">Lihat Semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-6 py-3 font-semibold">#TRX</th>
                            <th class="px-6 py-3 font-semibold">Pelanggan & Lokasi</th>
                            <th class="px-6 py-3 font-semibold">Unit</th>
                            <th class="px-6 py-3 font-semibold text-center">Security Check</th>
                            <th class="px-6 py-3 font-semibold">Status Sewa</th>
                            <th class="px-6 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if($trx_result->num_rows > 0): ?>
                            <?php while($row = $trx_result->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 font-mono text-gray-500">#<?= str_pad($row['id'], 4, '0', STR_PAD_LEFT) ?></td>
                                <td class="px-6 py-4">
                                    <p class="font-bold text-gray-800"><?= htmlspecialchars($row['customer_name']) ?></p>
                                    <a href="<?= htmlspecialchars($row['address_link']) ?>" target="_blank" class="text-xs text-blue-500 hover:underline flex items-center gap-1 mt-1">
                                        <i class="fa-solid fa-map-location-dot"></i> Buka Gmaps
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-semibold text-indigo-700"><?= htmlspecialchars($row['model']) ?></span>
                                    <br><span class="text-xs text-gray-500"><?= htmlspecialchars($row['unit_id']) ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col gap-1 items-center md:items-start">
                                        <span class="text-xs font-bold <?= $row['ktp_dititipkan'] ? 'text-green-600' : 'text-red-500' ?>">
                                            <i class="fa-solid <?= $row['ktp_dititipkan'] ? 'fa-id-card' : 'fa-id-card-clip' ?> mr-1"></i> 
                                            <?= $row['ktp_dititipkan'] ? 'KTP OK' : 'KTP BELUM' ?>
                                        </span>
                                        <span class="text-xs <?= $row['segel_fisik'] == 'Utuh' ? 'text-green-600' : 'text-red-600 font-extrabold' ?>">
                                            <i class="fa-solid fa-shield-halved mr-1"></i> Segel: <?= htmlspecialchars($row['segel_fisik']) ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-3 py-1 rounded bg-gray-200 text-gray-700 text-xs font-bold uppercase tracking-wider">
                                        <?= htmlspecialchars($row['status_trx']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="transaction_detail.php?id=<?= $row['id'] ?>" class="bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white border border-indigo-200 px-3 py-1.5 rounded text-xs font-semibold transition inline-block">
                                        Update / Proses
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">Belum ada data transaksi hari ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php include '../layouts/footer.php'; ?>
</body>
</html>