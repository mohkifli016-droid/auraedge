<?php
require_once '../config/koneksi.php';

// Di dunia nyata, ini menerima data JSON dari Server Midtrans/Xendit
// Untuk simulasi ini, kita menangkapnya dari POST tombol di halaman invoice
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['trx_id'])) {
    
    $trx_id = (int)$_POST['trx_id'];
    $no_wa_mitra = $_POST['no_wa'];

    // 1. UBAH STATUS PAYMENT JADI 'PAID'
    $stmt = $conn->prepare("UPDATE transactions SET payment_status = 'Paid' WHERE id = ?");
    $stmt->bind_param("i", $trx_id);
    
    if ($stmt->execute()) {
        
        // 2. AMBIL DATA UNTUK NOTIF WA
        $q_data = $conn->query("SELECT customer_name, total_harga, unit_id FROM transactions WHERE id = $trx_id");
        $data = $q_data->fetch_assoc();

        // 3. SUSUN PESAN WHATSAPP & REDIRECT KE MITRA
        // Karena pembayaran sudah dikonfirmasi sistem, kita baru chat mitranya!
        $pesan = "✅ *PEMBAYARAN OTOMATIS BERHASIL* ✅\n\n";
        $pesan .= "Sistem AuraEdge telah menerima pembayaran via QRIS:\n\n";
        $pesan .= "👤 *Penyewa:* " . $data['customer_name'] . "\n";
        $pesan .= "🕹️ *Unit:* " . $data['unit_id'] . "\n";
        $pesan .= "💰 *Dana Masuk:* Rp " . number_format($data['total_harga'], 0, ',', '.') . "\n\n";
        $pesan .= "Silakan buka Dashboard Anda untuk melihat foto KTP dan memproses unit. Terima kasih!";

        $url_wa = "https://api.whatsapp.com/send?phone=" . $no_wa_mitra . "&text=" . urlencode($pesan);
        
        // Selesai! Lempar pelanggan ke WA Mitra untuk janjian pengantaran
        header("Location: " . $url_wa);
        exit();
    } else {
        die("Gagal memproses pembayaran.");
    }
} else {
    die("Akses ilegal.");
}
?>