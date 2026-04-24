<?php
session_start();
require_once '../../config/auth_check.php';
checkRole(['admin', 'super_admin']); 
require_once '../../config/koneksi.php';

// Ambil ID Transaksi dari URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Query detail transaksi lengkap dengan JOIN ke tabel consoles
$query = "SELECT t.*, c.model, c.list_game 
          FROM transactions t 
          LEFT JOIN consoles c ON t.unit_id = c.unit_id 
          WHERE t.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Transaksi tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi #<?= $id ?> - AuraEdge</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-800 font-sans pb-10">

    <div class="max-w-4xl mx-auto px-4 py-8">
        <a href="dashboard.php" class="text-indigo-600 font-semibold mb-4 inline-block hover:underline">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Dashboard
        </a>

        <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200">
            <div class="bg-gray-800 px-6 py-4 flex justify-between items-center">
                <h1 class="text-white font-bold text-lg">Update Transaksi #<?= str_pad($id, 4, '0', STR_PAD_LEFT) ?></h1>
                <span class="bg-indigo-500 text-white px-3 py-1 rounded-full text-xs font-bold uppercase">
                    <?= $data['status_trx'] ?>
                </span>
            </div>

            <form action="../../logic/transaction_process.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $id ?>">

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">
                    
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-sm font-bold text-gray-400 uppercase tracking-widest mb-3">Informasi Pelanggan</h3>
                            <p class="text-xl font-bold text-gray-900"><?= htmlspecialchars($data['customer_name']) ?></p>
                            <a href="<?= $data['address_link'] ?>" target="_blank" class="mt-2 inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 font-medium">
                                <i class="fa-solid fa-map-location-dot"></i> Buka Titik Share Loc
                            </a>
                        </div>

                        <div class="bg-indigo-50 p-4 rounded-xl border border-indigo-100">
                            <h3 class="text-sm font-bold text-indigo-900 mb-2">Unit PlayStation</h3>
                            <p class="font-bold text-gray-800"><?= $data['model'] ?> (<?= $data['unit_id'] ?>)</p>
                            <p class="text-xs text-indigo-600 mt-1">Games: <?= $data['list_game'] ?></p>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Upload Foto KTP/SIM (Verifikasi)</label>
                            <?php if($data['ktp_image']): ?>
                                <img src="../../uploads/ktp/<?= $data['ktp_image'] ?>" class="w-full h-40 object-cover rounded-lg mb-2 border">
                            <?php endif; ?>
                            <input type="file" name="ktp_image" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        </div>
                    </div>

                    <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200 space-y-6">
                        <h3 class="text-sm font-bold text-gray-400 uppercase tracking-widest">Kontrol Operasional O2O</h3>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Status Pembayaran</label>
                            <select name="payment_status" class="w-full p-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
                                <option value="Pending" <?= $data['payment_status'] == 'Pending' ? 'selected' : '' ?>>Pending (Belum Bayar)</option>
                                <option value="Paid" <?= $data['payment_status'] == 'Paid' ? 'selected' : '' ?>>Paid (Lunas QRIS)</option>
                            </select>
                        </div>

                        <div class="space-y-4">
                            <label class="flex items-center gap-3 cursor-pointer p-3 bg-white border border-gray-200 rounded-lg hover:border-indigo-300 transition">
                                <input type="checkbox" name="ktp_dititipkan" value="1" <?= $data['ktp_dititipkan'] ? 'checked' : '' ?> class="w-5 h-5 text-indigo-600">
                                <span class="text-sm font-medium">KTP Fisik Sudah Dititipkan</span>
                            </label>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Integritas Segel Fisik</label>
                                <div class="flex gap-4">
                                    <label class="flex items-center gap-2">
                                        <input type="radio" name="segel_fisik" value="Utuh" <?= $data['segel_fisik'] == 'Utuh' ? 'checked' : '' ?>> <span class="text-sm">Utuh</span>
                                    </label>
                                    <label class="flex items-center gap-2">
                                        <input type="radio" name="segel_fisik" value="Rusak" <?= $data['segel_fisik'] == 'Rusak' ? 'checked' : '' ?>> <span class="text-sm text-red-600 font-bold">Rusak!</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div>
                            <label class="block text-sm font-bold text-indigo-700 mb-2">Update Progress Sewa</label>
                            <select name="status_trx" class="w-full p-3 bg-indigo-600 text-white rounded-lg font-bold outline-none focus:ring-4 focus:ring-indigo-300">
                                <option value="Booking" <?= $data['status_trx'] == 'Booking' ? 'selected' : '' ?>>1. Booking</option>
                                <option value="Verifikasi" <?= $data['status_trx'] == 'Verifikasi' ? 'selected' : '' ?>>2. Verifikasi Data</option>
                                <option value="Diantar" <?= $data['status_trx'] == 'Diantar' ? 'selected' : '' ?>>3. Sedang Diantar Kurir</option>
                                <option value="Sedang Sewa" <?= $data['status_trx'] == 'Sedang Sewa' ? 'selected' : '' ?>>4. Sedang Disewa (Aktif)</option>
                                <option value="Selesai" <?= $data['status_trx'] == 'Selesai' ? 'selected' : '' ?>>5. Selesai (Unit Kembali)</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg shadow-lg transition duration-200">
                            Simpan Perubahan
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

</body>
</html>