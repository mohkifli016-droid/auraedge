<?php
session_start();
// Pastikan file auth_check ada, atau sesuaikan path-nya jika perlu
require_once '../../config/auth_check.php';
checkRole(['super_admin']); 

// KHUSUS ANALITIK: Kita konek langsung ke Data Warehouse (Gudang Data)
$db_dwh = new mysqli('localhost', 'root', '', 'auraedge_dwh');

if ($db_dwh->connect_error) {
    die("Gagal terkoneksi ke Data Warehouse: " . $db_dwh->connect_error);
}

// ==========================================================
// 1. QUERY KPI (Key Performance Indicators)
// ==========================================================
$q_kpi = "SELECT SUM(total_pendapatan) as total_rp, SUM(total_durasi_hari) as total_hari, COUNT(fact_id) as total_trx FROM fact_rentals";
$kpi_result = $db_dwh->query($q_kpi)->fetch_assoc();

$total_rp = $kpi_result['total_rp'] ?? 0;
$total_hari = $kpi_result['total_hari'] ?? 0;
$total_trx = $kpi_result['total_trx'] ?? 0;

// ==========================================================
// 2. QUERY CHART 1: Pendapatan per Generasi PS
// ==========================================================
$q_gen = "SELECT d.generasi, SUM(f.total_pendapatan) as pendapatan 
          FROM fact_rentals f 
          JOIN dim_console d ON f.console_id = d.console_id 
          GROUP BY d.generasi";
$res_gen = $db_dwh->query($q_gen);
$gen_labels = [];
$gen_data = [];
while ($row = $res_gen->fetch_assoc()) {
    $gen_labels[] = $row['generasi'];
    $gen_data[] = $row['pendapatan'];
}

// ==========================================================
// 3. QUERY CHART 2: Perbandingan Akhir Pekan vs Hari Biasa
// ==========================================================
$q_weekend = "SELECT t.is_weekend, SUM(f.total_pendapatan) as pendapatan 
              FROM fact_rentals f 
              JOIN dim_time t ON f.time_id = t.time_id 
              GROUP BY t.is_weekend";
$res_weekend = $db_dwh->query($q_weekend);
$weekend_labels = ['Hari Biasa (Senin-Jum)', 'Akhir Pekan (Sab-Min)'];
$weekend_data = [0, 0]; // Default
while ($row = $res_weekend->fetch_assoc()) {
    if ($row['is_weekend'] == 1) {
        $weekend_data[1] = $row['pendapatan'];
    } else {
        $weekend_data[0] = $row['pendapatan'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BI Dashboard - AuraEdge Super Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 font-sans">

    <nav class="bg-slate-900 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-chart-pie text-2xl text-teal-400"></i>
                    <span class="font-bold text-xl tracking-wider">AuraEdge Data Center</span>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm bg-slate-800 px-3 py-1 rounded-full border border-slate-700">
                        <i class="fa-solid fa-crown mr-1 text-yellow-400"></i> Super Admin
                    </span>
                    <a href="../../logic/auth_process.php?action=logout" class="text-sm text-slate-300 hover:text-white transition">
                        Logout <i class="fa-solid fa-sign-out-alt ml-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="flex justify-between items-center mb-8">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Executive Dashboard</h2>
                <p class="text-sm text-slate-500">Data analitik ditarik langsung dari Data Warehouse.</p>
            </div>
            <a href="../../run_etl.php" target="_blank" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg shadow transition text-sm font-semibold flex items-center gap-2">
                <i class="fa-solid fa-rotate"></i> Sinkronisasi Data Baru (ETL)
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 border-l-4 border-l-teal-500">
                <p class="text-sm text-slate-500 font-semibold mb-1">Total Gross Merchandise Value (GMV)</p>
                <p class="text-3xl font-black text-slate-800">Rp <?= number_format($total_rp, 0, ',', '.') ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 border-l-4 border-l-indigo-500">
                <p class="text-sm text-slate-500 font-semibold mb-1">Total Durasi Disewa</p>
                <p class="text-3xl font-black text-slate-800"><?= $total_hari ?> <span class="text-lg font-medium text-slate-500">Hari</span></p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 border-l-4 border-l-amber-500">
                <p class="text-sm text-slate-500 font-semibold mb-1">Total Transaksi Sukses</p>
                <p class="text-3xl font-black text-slate-800"><?= $total_trx ?> <span class="text-lg font-medium text-slate-500">Order</span></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <h3 class="text-lg font-bold text-slate-800 mb-4 text-center">Pendapatan Berdasarkan Generasi PS</h3>
                <div class="relative h-64">
                    <canvas id="chartGenerasi"></canvas>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <h3 class="text-lg font-bold text-slate-800 mb-4 text-center">Tren Hari Sewa (Biasa vs Libur)</h3>
                <div class="relative h-64">
                    <canvas id="chartWeekend"></canvas>
                </div>
            </div>

        </div>
    </div>

    <script>
        // Data dari PHP dimasukkan ke dalam JavaScript menggunakan json_encode
        const genLabels = <?= json_encode($gen_labels) ?>;
        const genData = <?= json_encode($gen_data) ?>;
        
        const weekendLabels = <?= json_encode($weekend_labels) ?>;
        const weekendData = <?= json_encode($weekend_data) ?>;

        // Render Chart 1 (Pie Chart)
        const ctxGen = document.getElementById('chartGenerasi').getContext('2d');
        new Chart(ctxGen, {
            type: 'doughnut',
            data: {
                labels: genLabels,
                datasets: [{
                    data: genData,
                    backgroundColor: ['#6366f1', '#14b8a6', '#f59e0b', '#ef4444'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // Render Chart 2 (Bar Chart)
        const ctxWeekend = document.getElementById('chartWeekend').getContext('2d');
        new Chart(ctxWeekend, {
            type: 'bar',
            data: {
                labels: weekendLabels,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: weekendData,
                    backgroundColor: ['#94a3b8', '#14b8a6'],
                    borderRadius: 6
                }]
            },
            options: { 
                responsive: true, 
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    </script>
</body>
</html>