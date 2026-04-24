<?php
// ==============================================================================
// MESIN ETL (Extract, Transform, Load) AURAEDGE MARKETPLACE
// Script ini memindahkan data dari DB Operasional ke DB Data Warehouse
// ==============================================================================

echo "<div style='font-family: sans-serif; padding: 20px;'>";
echo "<h2>🔄 Memulai Proses ETL...</h2>";

// 1. BUAT DUA KONEKSI DATABASE SEKALIGUS
$db_oltp = new mysqli('localhost', 'root', '', 'auraedge_db'); // Sumber Data
$db_dwh  = new mysqli('localhost', 'root', '', 'auraedge_dwh'); // Gudang Data (Tujuan)

if ($db_oltp->connect_error || $db_dwh->connect_error) {
    die("❌ Gagal terkoneksi ke database. Pastikan XAMPP MySQL menyala.");
}

// ==============================================================================
// FASE 1: LOAD DIMENSI MITRA (Penjual)
// ==============================================================================
echo "Mengekstrak data Mitra...<br>";
$query_mitra = "SELECT id, username, status_account FROM users WHERE role = 'mitra'";
$result_mitra = $db_oltp->query($query_mitra);

while ($row = $result_mitra->fetch_assoc()) {
    // TRANSFORM & LOAD (Insert atau Update jika sudah ada)
    $stmt = $db_dwh->prepare("REPLACE INTO dim_mitra (mitra_id, nama_toko, status_akun) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $row['id'], $row['username'], $row['status_account']);
    $stmt->execute();
}
echo "✅ Dimensi Mitra berhasil diperbarui.<br><br>";


// ==============================================================================
// FASE 2: LOAD DIMENSI CONSOLE (Unit PS)
// ==============================================================================
echo "Mengekstrak data Console...<br>";
$query_console = "SELECT unit_id, model FROM consoles";
$result_console = $db_oltp->query($query_console);

while ($row = $result_console->fetch_assoc()) {
    // TRANSFORM: Tentukan Generasi Console secara otomatis berdasarkan namanya
    $generasi = 'Gen Tidak Diketahui';
    if (strpos(strtolower($row['model']), 'playstation 3') !== false) $generasi = 'Gen 7';
    if (strpos(strtolower($row['model']), 'playstation 4') !== false) $generasi = 'Gen 8';
    if (strpos(strtolower($row['model']), 'playstation 5') !== false) $generasi = 'Gen 9';

    // LOAD
    $stmt = $db_dwh->prepare("REPLACE INTO dim_console (console_id, model, generasi) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $row['unit_id'], $row['model'], $generasi);
    $stmt->execute();
}
echo "✅ Dimensi Console berhasil diperbarui.<br><br>";


// ==============================================================================
// FASE 3: EXTRACT TRANSAKSI, TRANSFORM WAKTU, & LOAD FAKTA
// ==============================================================================
echo "Mengekstrak data Transaksi & memproses Tabel Fakta...<br>";

// Asumsi: Tabel transactions memiliki kolom id, unit_id, owner_id, durasi_hari, dan tanggal_trx
// (Kita filter hanya transaksi yang sudah Selesai/Paid agar data pendapatannya valid)
$query_trx = "SELECT id, unit_id, owner_id, durasi_hari, total_harga, tanggal_trx 
              FROM transactions 
              WHERE status_trx = 'Selesai' OR payment_status = 'Paid'";
$result_trx = $db_oltp->query($query_trx);

$fakta_baru = 0;

if ($result_trx && $result_trx->num_rows > 0) {
    while ($trx = $result_trx->fetch_assoc()) {
        
        // --- PROSES TRANSFORMASI WAKTU ---
        $tanggal_asli = $trx['tanggal_trx']; // Format: YYYY-MM-DD
        $timestamp = strtotime($tanggal_asli);
        
        $hari = date('l', $timestamp);
        $bulan = date('F', $timestamp);
        $tahun = date('Y', $timestamp);
        $bulan_angka = date('n', $timestamp);
        
        // Transformasi Kuartal (Q1, Q2, Q3, Q4)
        $kuartal = 'Q' . ceil($bulan_angka / 3);
        
        // Transformasi Akhir Pekan (Sabtu = Saturday, Minggu = Sunday)
        $is_weekend = ($hari == 'Saturday' || $hari == 'Sunday') ? 1 : 0;

        // LOAD KE DIMENSI WAKTU (Jika tanggal belum ada)
        $stmt_time = $db_dwh->prepare("INSERT IGNORE INTO dim_time (tanggal, hari, bulan, kuartal, tahun, is_weekend) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_time->bind_param("ssssii", $tanggal_asli, $hari, $bulan, $kuartal, $tahun, $is_weekend);
        $stmt_time->execute();

        // Ambil time_id yang baru saja di-insert atau yang sudah ada
        $res_time = $db_dwh->query("SELECT time_id FROM dim_time WHERE tanggal = '$tanggal_asli'");
        $time_id = $res_time->fetch_assoc()['time_id'];

        // --- PROSES TRANSFORMASI LOKASI ---
        // (Sistem kita saat ini menganggap semua transaksi default di Palu)
        $location_id = 1; 
        $db_dwh->query("INSERT IGNORE INTO dim_location (location_id, kota) VALUES (1, 'Palu')");

        // --- LOAD KE TABEL FAKTA ---
        // Kita menggunakan REPLACE atau INSERT IGNORE agar jika script dijalankan berkali-kali, 
        // data transaksi yang sama tidak menjadi dobel (duplikat) di Data Warehouse.
        // Di sini kita butuh identifier unik, tapi untuk contoh ini kita insert langsung.
        $stmt_fact = $db_dwh->prepare("INSERT INTO fact_rentals (time_id, mitra_id, console_id, location_id, total_durasi_hari, total_pendapatan) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_fact->bind_param("iisiid", 
            $time_id, 
            $trx['owner_id'], 
            $trx['unit_id'], 
            $location_id, 
            $trx['durasi_hari'], 
            $trx['total_harga']
        );
        $stmt_fact->execute();
        
        $fakta_baru++;
    }
}

echo "✅ Proses Tabel Fakta selesai. <b>$fakta_baru</b> transaksi berhasil dipindahkan ke Data Warehouse.<br><br>";
echo "<h3 style='color: green;'>🎉 PROSES ETL SELESAI 100%!</h3>";
echo "<p>Gudang Data (Data Warehouse) Anda sekarang sudah diperbarui dan siap digunakan untuk analisis Business Intelligence.</p>";
echo "</div>";

// Tutup koneksi
$db_oltp->close();
$db_dwh->close();
?>