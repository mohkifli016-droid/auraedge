<?php
session_start();
require_once '../../config/auth_check.php';
checkRole(['mitra', 'super_admin']); 
require_once '../../config/koneksi.php';

$owner_id = $_SESSION['user_id'];

// Ambil data transaksi khusus milik Mitra yang sedang login
$query = "SELECT t.*, c.model 
          FROM transactions t 
          JOIN consoles c ON t.unit_id = c.unit_id 
          WHERE t.owner_id = ? 
          ORDER BY t.tanggal_trx DESC, t.id DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan - AuraEdge</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-8">

<div class="max-w-7xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="dashboard.php" class="text-indigo-600 font-semibold inline-block hover:underline mb-2">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Dashboard
            </a>
            <h2 class="text-2xl font-bold text-gray-800">Manajemen Pesanan Pelanggan</h2>
        </div>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <p class="font-bold"><i class="fa-solid fa-check-circle mr-2"></i>Sukses!</p>
            <p>Status pesanan berhasil diperbarui.</p>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-indigo-900 text-white">
                    <tr>
                        <th class="p-4 font-semibold">Tanggal</th>
                        <th class="p-4 font-semibold">Pelanggan</th>
                        <th class="p-4 font-semibold">Unit & Durasi</th>
                        <th class="p-4 font-semibold">Total Harga</th>
                        <th class="p-4 font-semibold">Status</th>
                        <th class="p-4 font-semibold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="p-4 text-gray-600"><?= date('d M Y', strtotime($row['tanggal_trx'])) ?></td>
                            <td class="p-4 font-bold text-gray-800">
                                <?= htmlspecialchars($row['customer_name']) ?>
                                <div class="mt-1 flex flex-col gap-1">
                                    <a href="<?= htmlspecialchars($row['address_link']) ?>" target="_blank" class="text-xs text-blue-500 hover:underline font-normal"><i class="fa-solid fa-map-marker-alt w-3"></i> Maps Lokasi</a>
                                    
                                    <?php if (!empty($row['foto_ktp'])): ?>
                                        <a href="../../uploads/<?= htmlspecialchars($row['foto_ktp']) ?>" target="_blank" class="text-xs text-orange-600 hover:underline font-normal"><i class="fa-solid fa-id-card w-3"></i> Cek KTP</a>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($row['foto_selfie'])): ?>
                                        <a href="../../uploads/<?= htmlspecialchars($row['foto_selfie']) ?>" target="_blank" class="text-xs text-purple-600 hover:underline font-normal"><i class="fa-solid fa-camera w-3"></i> Cek Selfie</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="p-4 text-gray-700">
                                <span class="font-semibold"><?= htmlspecialchars($row['model']) ?></span> (<?= htmlspecialchars($row['unit_id']) ?>)<br>
                                <span class="text-xs bg-gray-200 px-2 py-1 rounded">Durasi: <?= $row['durasi_hari'] ?> Hari</span>
                            </td>
                            <td class="p-4 font-bold text-green-600">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                            <td class="p-4">
                                <?php 
                                    if ($row['status_trx'] == 'Booking') {
                                        echo '<span class="bg-yellow-100 text-yellow-700 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider">Booking Baru</span>';
                                    } elseif ($row['status_trx'] == 'Sedang Disewa') {
                                        echo '<span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Sedang Disewa</span>';
                                    } else {
                                        echo '<span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider"><i class="fa-solid fa-check mr-1"></i> Selesai</span>';
                                    }
                                ?>
                            </td>
                            <td class="p-4 text-center space-x-2">
                                <?php if ($row['status_trx'] == 'Booking'): ?>
                                    <a href="../../logic/order_process.php?action=process&id=<?= $row['id'] ?>&unit_id=<?= $row['unit_id'] ?>" 
                                       onclick="return confirm('Tandai PS ini sedang disewa oleh pelanggan?');"
                                       class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1.5 rounded text-xs font-bold shadow transition">
                                       <i class="fa-solid fa-play"></i> Proses
                                    </a>
                                <?php elseif ($row['status_trx'] == 'Sedang Disewa'): ?>
                                    <a href="../../logic/order_process.php?action=complete&id=<?= $row['id'] ?>&unit_id=<?= $row['unit_id'] ?>" 
                                       onclick="return confirm('Pelanggan sudah mengembalikan PS dan membayar lunas?');"
                                       class="bg-green-500 hover:bg-green-600 text-white px-3 py-1.5 rounded text-xs font-bold shadow transition">
                                       <i class="fa-solid fa-check-double"></i> Selesaikan
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-400 text-xs italic">Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500">
                                <i class="fa-solid fa-inbox text-4xl mb-3 text-gray-300 block"></i>
                                Belum ada pesanan masuk.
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