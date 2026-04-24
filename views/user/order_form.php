<?php
require_once '../../config/koneksi.php';
date_default_timezone_set('Asia/Makassar');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nama'])) {
    $nama   = htmlspecialchars(trim($_POST['nama']));
    $unit_id_selected = htmlspecialchars(trim($_POST['unit']));
    $durasi = (int)$_POST['durasi'];
    $lokasi = htmlspecialchars(trim($_POST['lokasi']));

    // --- LOGIKA UPLOAD GAMBAR SECURE (KYC) ---
    $upload_dir = '../../uploads/'; 
    
    // Ekstensi yang diizinkan (Whitelist)
    $allowed_extensions = ['jpg', 'jpeg', 'png'];
    
    $file_ktp_ext = strtolower(pathinfo($_FILES['ktp']['name'], PATHINFO_EXTENSION));
    $file_selfie_ext = strtolower(pathinfo($_FILES['selfie']['name'], PATHINFO_EXTENSION));

    // Validasi Ekstensi File
    if (!in_array($file_ktp_ext, $allowed_extensions) || !in_array($file_selfie_ext, $allowed_extensions)) {
        die("KEAMANAN SISTEM: Format file tidak diizinkan! Harap upload file berformat JPG, JPEG, atau PNG saja.");
    }

    // Validasi Ukuran File (Maksimal 2MB per gambar untuk menghemat server)
    if ($_FILES['ktp']['size'] > 2000000 || $_FILES['selfie']['size'] > 2000000) {
        die("KEAMANAN SISTEM: Ukuran gambar terlalu besar! Maksimal 2MB per foto.");
    }

    $foto_ktp = time() . '_' . bin2hex(random_bytes(5)) . '_ktp.' . $file_ktp_ext;
    $foto_selfie = time() . '_' . bin2hex(random_bytes(5)) . '_selfie.' . $file_selfie_ext;

    $target_ktp = $upload_dir . $foto_ktp;
    $target_selfie = $upload_dir . $foto_selfie;

    if (!move_uploaded_file($_FILES['ktp']['tmp_name'], $target_ktp) || 
        !move_uploaded_file($_FILES['selfie']['tmp_name'], $target_selfie)) {
        die("Gagal mengupload foto karena kesalahan server.");
    }
    // ----------------------------------

    // CARI DATA UNIT & MITRA
    $query_owner = "SELECT c.model, c.owner_id, u.phone_number, u.username as nama_toko 
                    FROM consoles c 
                    JOIN users u ON c.owner_id = u.id 
                    WHERE c.unit_id = ?";
    $stmt_owner = $conn->prepare($query_owner);
    $stmt_owner->bind_param("s", $unit_id_selected);
    $stmt_owner->execute();
    $result_owner = $stmt_owner->get_result();
    
    if ($row_owner = $result_owner->fetch_assoc()) {
        $no_wa_mitra = $row_owner['phone_number'];
        $nama_toko = $row_owner['nama_toko'];
        $model_ps = $row_owner['model'];
        $owner_id = $row_owner['owner_id'];

        // KALKULATOR HARGA
        $harga_per_hari = 100000; 
        if (strpos(strtolower($model_ps), 'playstation 3') !== false) $harga_per_hari = 50000;
        if (strpos(strtolower($model_ps), 'playstation 4') !== false) $harga_per_hari = 100000;
        if (strpos(strtolower($model_ps), 'playstation 5') !== false) $harga_per_hari = 150000;
        
        $total_harga = $durasi * $harga_per_hari;
        $tanggal_trx = date('Y-m-d'); 
        $status_trx = 'Booking';
        $payment_status = 'Pending';

        // SIMPAN KE DATABASE TERMASUK NAMA FILE FOTO
        $insert_query = "INSERT INTO transactions 
                        (unit_id, owner_id, customer_name, address_link, durasi_hari, total_harga, tanggal_trx, status_trx, payment_status, foto_ktp, foto_selfie) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt_insert = $conn->prepare($insert_query);
        $stmt_insert->bind_param("sisssdsssss", 
            $unit_id_selected, $owner_id, $nama, $lokasi, $durasi, $total_harga, $tanggal_trx, $status_trx, $payment_status, $foto_ktp, $foto_selfie
        );
        $stmt_insert->execute();
        
        // TANGKAP ID TRANSAKSI YANG BARU SAJA DIBUAT
        $trx_id = $conn->insert_id; 
        $stmt_insert->close();

        // REDIRECT KE HALAMAN INVOICE PEMBAYARAN (Bukan WA)
        header("Location: invoice.php?id=" . $trx_id);
        exit();
    }
}

$query_available = "SELECT c.unit_id, c.model, u.username as nama_toko 
                    FROM consoles c JOIN users u ON c.owner_id = u.id 
                    WHERE c.status_sewa = 'Tersedia' AND u.status_account = 'active'";
$available_consoles = $conn->query($query_available);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Booking AuraEdge Marketplace</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4 py-8">

    <div class="w-full max-w-md bg-white rounded-xl shadow-xl overflow-hidden">
        <div class="bg-indigo-900 px-6 py-6 text-center text-white relative">
            <h1 class="text-2xl font-bold tracking-wider uppercase">AuraEdge</h1>
            <p class="text-indigo-200 text-sm mt-1">Sewa PS Aman & Terpercaya</p>
        </div>

        <div class="p-8">
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
                
                <div>
                    <label class="block text-sm font-semibold mb-1">Nama Lengkap Sesuai KTP</label>
                    <input type="text" name="nama" required class="w-full border rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1">Pilih Unit & Lapak Toko</label>
                    <?php $auto_select = $_POST['auto_select_unit'] ?? ''; ?>
                    <select name="unit" required class="w-full border rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                        <option value="" disabled <?= empty($auto_select) ? 'selected' : '' ?>>-- Silakan Pilih --</option>
                        <?php while ($row = $available_consoles->fetch_assoc()): ?>
                            <option value="<?= $row['unit_id'] ?>" <?= ($auto_select == $row['unit_id']) ? 'selected' : '' ?>>
                                <?= $row['model'] ?> (Lapak: <?= $row['nama_toko'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                        <?php while ($row = $available_consoles->fetch_assoc()): ?>
                            <option value="<?= $row['unit_id'] ?>"><?= $row['model'] ?> (Lapak: <?= $row['nama_toko'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold mb-1">Durasi (Hari)</label>
                        <input type="number" name="durasi" min="1" value="1" required class="w-full border rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold mb-1">Link Gmaps</label>
                        <input type="url" name="lokasi" required class="w-full border rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div class="border border-dashed border-gray-400 p-4 rounded-lg bg-gray-50 mt-4">
                    <h3 class="text-sm font-bold text-gray-700 mb-3 border-b pb-2"><i class="fa-solid fa-shield-halved text-indigo-600"></i> Verifikasi Keamanan (KYC)</h3>
                    
                    <div class="mb-3">
                        <label class="block text-xs font-semibold mb-1">1. Foto KTP Asli</label>
                        <input type="file" name="ktp" accept="image/*" required class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    </div>
                    
                    <div>
                        <label class="block text-xs font-semibold mb-1">2. Foto Selfie Anda</label>
                        <input type="file" name="selfie" accept="image/*" capture="user" required class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    </div>
                </div>

                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-lg shadow-lg mt-4 flex justify-center items-center gap-2">
                    Kirim & Hubungi Mitra <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>

</body>
</html>