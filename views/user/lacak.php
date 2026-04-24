<?php
require_once '../../config/koneksi.php';

$trx_id = isset($_GET['id']) ? trim($_GET['id']) : '';
$trx = null;
$has_reviewed = false;
$review_data = null;

if (!empty($trx_id)) {
    // Bersihkan inputan ID (Misal dari #TRX-12 jadi 12)
    $clean_id = (int)str_replace(['#TRX-', 'TRX-', '#'], '', $trx_id);

    $stmt = $conn->prepare("SELECT t.*, c.model, u.username as nama_toko 
                            FROM transactions t 
                            JOIN consoles c ON t.unit_id = c.unit_id 
                            JOIN users u ON t.owner_id = u.id 
                            WHERE t.id = ?");
    $stmt->bind_param("i", $clean_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $trx = $result->fetch_assoc();
        
        // Cek apakah sudah pernah memberi ulasan
        $q_rev = $conn->query("SELECT * FROM reviews WHERE trx_id = " . $trx['id']);
        if ($q_rev->num_rows > 0) {
            $has_reviewed = true;
            $review_data = $q_rev->fetch_assoc();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Portal Pelanggan - AuraEdge</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen p-4 md:p-8">

    <div class="max-w-2xl mx-auto">
        <div class="bg-indigo-900 rounded-t-xl p-6 text-white text-center shadow-lg">
            <h1 class="text-2xl font-bold mb-2"><i class="fa-solid fa-satellite-dish"></i> Portal Pelanggan</h1>
            <p class="text-indigo-200 text-sm mb-6">Lacak status sewa dan berikan ulasan Anda</p>
            
            <form action="" method="GET" class="flex justify-center max-w-md mx-auto">
                <input type="text" name="id" value="<?= htmlspecialchars($trx_id) ?>" placeholder="Masukkan ID Order (Cth: 12)" required 
                    class="w-full px-4 py-3 rounded-l-lg text-gray-800 outline-none focus:ring-2 focus:ring-indigo-500 font-bold">
                <button type="submit" class="bg-teal-500 hover:bg-teal-600 px-6 py-3 rounded-r-lg font-bold transition">
                    Lacak
                </button>
            </form>
        </div>

        <?php if (!empty($trx_id)): ?>
            <div class="bg-white rounded-b-xl shadow-lg p-6 md:p-8 border-t border-gray-100">
                
                <?php if ($trx): ?>
                    <div class="flex justify-between items-start border-b pb-4 mb-6">
                        <div>
                            <p class="text-xs text-gray-500 font-bold tracking-widest uppercase">Detail Pesanan</p>
                            <h2 class="text-xl font-black text-gray-800">#TRX-<?= $trx['id'] ?></h2>
                            <p class="text-gray-600 font-medium mt-1"><?= htmlspecialchars($trx['customer_name']) ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-500 font-bold uppercase">Status Pembayaran</p>
                            <?php if($trx['payment_status'] == 'Paid'): ?>
                                <span class="inline-block mt-1 bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-bold"><i class="fa-solid fa-check-circle"></i> LUNAS</span>
                            <?php else: ?>
                                <span class="inline-block mt-1 bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-bold"><i class="fa-solid fa-clock"></i> BELUM LUNAS</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
                        <div class="bg-gray-50 p-3 rounded-lg border border-gray-100">
                            <span class="text-gray-500 block text-xs mb-1">Unit Disewa</span>
                            <span class="font-bold text-gray-800"><i class="fa-solid fa-gamepad text-indigo-500"></i> <?= $trx['model'] ?></span>
                        </div>
                        <div class="bg-gray-50 p-3 rounded-lg border border-gray-100">
                            <span class="text-gray-500 block text-xs mb-1">Lapak Mitra</span>
                            <span class="font-bold text-gray-800"><i class="fa-solid fa-store text-indigo-500"></i> <?= $trx['nama_toko'] ?></span>
                        </div>
                    </div>

                    <div class="mb-8 relative">
                        <h3 class="text-sm font-bold text-gray-800 mb-4 border-b pb-2">Status Sewa:</h3>
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center <?= ($trx['status_trx'] == 'Booking' || $trx['status_trx'] == 'Sedang Disewa' || $trx['status_trx'] == 'Selesai') ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-400' ?>">1</div>
                            <span class="font-bold <?= ($trx['status_trx'] == 'Booking') ? 'text-indigo-600' : 'text-gray-500' ?>">Pesanan Diterima</span>
                        </div>
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center <?= ($trx['status_trx'] == 'Sedang Disewa' || $trx['status_trx'] == 'Selesai') ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-400' ?>">2</div>
                            <span class="font-bold <?= ($trx['status_trx'] == 'Sedang Disewa') ? 'text-indigo-600' : 'text-gray-500' ?>">Unit Sedang Anda Sewa</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center <?= ($trx['status_trx'] == 'Selesai') ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-400' ?>"><i class="fa-solid fa-check"></i></div>
                            <span class="font-bold <?= ($trx['status_trx'] == 'Selesai') ? 'text-green-500' : 'text-gray-500' ?>">Sewa Selesai Dikembalikan</span>
                        </div>
                    </div>

                    <?php if ($trx['status_trx'] == 'Selesai' && !$has_reviewed): ?>
                        <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-6">
                            <h3 class="font-bold text-indigo-900 mb-1">Bagaimana pengalaman Anda?</h3>
                            <p class="text-xs text-indigo-700 mb-4">Berikan ulasan untuk lapak <b><?= $trx['nama_toko'] ?></b></p>
                            
                            <form action="../../logic/review_process.php" method="POST">
                                <input type="hidden" name="trx_id" value="<?= $trx['id'] ?>">
                                <input type="hidden" name="unit_id" value="<?= $trx['unit_id'] ?>">
                                
                                <select name="rating" required class="w-full p-3 rounded-lg border border-indigo-200 mb-3 outline-none focus:ring-2 focus:ring-indigo-500 font-bold text-gray-700">
                                    <option value="" disabled selected>-- Pilih Rating Bintang --</option>
                                    <option value="5">⭐⭐⭐⭐⭐ (5/5) - Sangat Puas!</option>
                                    <option value="4">⭐⭐⭐⭐ (4/5) - Bagus</option>
                                    <option value="3">⭐⭐⭐ (3/5) - Cukup</option>
                                    <option value="2">⭐⭐ (2/5) - Kurang</option>
                                    <option value="1">⭐ (1/5) - Mengecewakan</option>
                                </select>

                                <textarea name="ulasan" rows="3" placeholder="Tulis komentar Anda di sini..." required class="w-full p-3 rounded-lg border border-indigo-200 mb-3 outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                                
                                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-lg transition">Kirim Ulasan</button>
                            </form>
                        </div>
                    
                    <?php elseif ($has_reviewed): ?>
                        <div class="bg-green-50 border border-green-200 rounded-xl p-6 text-center">
                            <h3 class="font-bold text-green-800 mb-2">Terima Kasih atas Ulasan Anda!</h3>
                            <p class="text-2xl mb-2"><?= str_repeat('⭐', $review_data['rating']) ?></p>
                            <p class="text-sm text-gray-600 italic">"<?= htmlspecialchars($review_data['ulasan']) ?>"</p>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fa-solid fa-search text-4xl text-gray-300 mb-3 block"></i>
                        <h2 class="text-xl font-bold text-gray-700">Pesanan Tidak Ditemukan</h2>
                        <p class="text-gray-500 text-sm mt-1">Pastikan Anda memasukkan ID yang benar.</p>
                    </div>
                <?php endif; ?>

            </div>
        <?php endif; ?>
    </div>

</body>
</html>