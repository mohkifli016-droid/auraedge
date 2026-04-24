<?php
// 1. Panggil Session & Middleware Keamanan
session_start();
require_once '../../config/auth_check.php';
// Akses diberikan kepada Mitra, Admin, dan Super Admin
checkRole(['mitra', 'super_admin', 'admin']); 

// 2. Panggil Koneksi Database
require_once '../../config/koneksi.php';

// 3. Ambil data user yang login
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// 4. Query Transaksi
// Jika 'mitra', hanya tampilkan transaksi untuk unit milik dia.
// Jika 'super_admin' atau 'admin', tampilkan semua transaksi.
if ($role == 'mitra') {
    $query = "SELECT t.*, c.model 
              FROM transactions t 
              JOIN consoles c ON t.unit_id = c.unit_id 
              WHERE c.owner_id = ? 
              ORDER BY t.id DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $query = "SELECT t.*, c.model 
              FROM transactions t 
              LEFT JOIN consoles c ON t.unit_id = c.unit_id 
              ORDER BY t.id DESC";
    $result = $conn->query($query);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - AuraEdge</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 font-sans">

    <nav class="bg-indigo-900 text-white shadow-lg mb-8">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-receipt text-xl text-blue-400"></i>
                <span class="font-bold text-lg tracking-widest uppercase">AuraEdge Log</span>
            </div>
            <a href="dashboard.php" class="text-sm bg-indigo-800 hover:bg-indigo-700 px-4 py-2 rounded-lg transition">
                <i class="fa-solid fa-house mr-1"></i> Dashboard
            </a>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 pb-12">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Semua Transaksi</h2>
                <p class="text-sm text-gray-500">Pantau semua penyewaan aktif dan riwayat masuk.</p>
            </div>
            
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                </span>
                <input type="text" placeholder="Cari nama pelanggan..." 
                    class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none w-full md:w-64">
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-800 text-white">
                        <tr>
                            <th class="px-6 py-4 font-semibold uppercase tracking-wider">ID TRX</th>
                            <th class="px-6 py-4 font-semibold uppercase tracking-wider">Pelanggan</th>
                            <th class="px-6 py-4 font-semibold uppercase tracking-wider">Unit & Model</th>
                            <th class="px-6 py-4 font-semibold uppercase tracking-wider text-center">Keamanan</th>
                            <th class="px-6 py-4 font-semibold uppercase tracking-wider">Pembayaran</th>
                            <th class="px-6 py-4 font-semibold uppercase tracking-wider">Status Sewa</th>
                            <th class="px-6 py-4 font-semibold uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr class="hover:bg-indigo-50 transition">
                                <td class="px-6 py-4 font-mono font-bold text-gray-600">
                                    #<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-bold text-gray-800 leading-none"><?= htmlspecialchars($row['customer_name']) ?></p>
                                    <a href="<?= htmlspecialchars($row['address_link']) ?>" target="_blank" class="text-[10px] text-blue-600 hover:underline flex items-center gap-1 mt-1">
                                        <i class="fa-solid fa-location-dot"></i> Lihat Lokasi (Share Loc)
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="block font-semibold text-indigo-700"><?= htmlspecialchars($row['model']) ?></span>
                                    <span class="text-[10px] bg-gray-100 px-1.5 py-0.5 rounded text-gray-500 font-mono"><?= htmlspecialchars($row['unit_id']) ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col gap-1 items-center">
                                        <?php if($row['ktp_dititipkan']): ?>
                                            <span class="text-[10px] font-bold text-green-600"><i class="fa-solid fa-id-card"></i> KTP TERTAHAN</span>
                                        <?php else: ?>
                                            <span class="text-[10px] font-bold text-red-500"><i class="fa-solid fa-triangle-exclamation"></i> KTP BELUM</span>
                                        <?php endif; ?>
                                        
                                        <span class="text-[10px] <?= $row['segel_fisik'] == 'Utuh' ? 'text-green-600' : 'text-red-600 font-black' ?>">
                                            <i class="fa-solid fa-shield-check"></i> Segel: <?= htmlspecialchars($row['segel_fisik']) ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <?php 
                                        $payClass = $row['payment_status'] == 'Paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700';
                                    ?>
                                    <span class="px-2 py-1 rounded-full text-[10px] font-bold <?= $payClass ?>">
                                        <?= strtoupper($row['payment_status']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <?php 
                                        $statusTrx = $row['status_trx'];
                                        $badgeColor = match($statusTrx) {
                                            'Booking' => 'bg-blue-100 text-blue-700',
                                            'Sedang Sewa' => 'bg-orange-100 text-orange-700',
                                            'Selesai' => 'bg-gray-100 text-gray-700',
                                            default => 'bg-gray-100 text-gray-700'
                                        };
                                    ?>
                                    <span class="px-2.5 py-1 rounded text-[10px] font-black <?= $badgeColor ?>">
                                        <?= strtoupper($statusTrx) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="transaction_detail.php?id=<?= $row['id'] ?>" 
                                       class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-md text-xs font-bold transition shadow-sm">
                                        <i class="fa-solid fa-pen-to-square"></i> Update
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500 italic">
                                    <i class="fa-solid fa-folder-open text-4xl block mb-2 text-gray-300"></i>
                                    Belum ada catatan transaksi yang ditemukan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>