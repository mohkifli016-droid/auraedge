<?php
// 1. Panggil Session & Middleware Keamanan
session_start();
require_once '../../config/auth_check.php';

// 2. Kunci halaman ini HANYA untuk Mitra dan Super Admin
checkRole(['mitra', 'super_admin']); 
require_once '../../config/koneksi.php';

// 3. Ambil ID Mitra yang sedang login
$user_id = $_SESSION['user_id'];

// 4. Query AMAN: Hanya ambil unit PS milik Mitra ini saja (owner_id = user_id)
$stmt = $conn->prepare("SELECT * FROM consoles WHERE owner_id = ? ORDER BY unit_id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Unit AuraEdge</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-8">

<div class="max-w-7xl mx-auto">
    <a href="dashboard.php" class="text-indigo-600 font-semibold mb-6 inline-block hover:underline">
        <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Dashboard
    </a>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'added'): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <p class="font-bold"><i class="fa-solid fa-check-circle mr-2"></i>Berhasil!</p>
            <p>Unit PlayStation baru berhasil ditambahkan ke lapak Anda.</p>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-md border border-gray-200 p-6">
                <h3 class="text-lg font-bold text-gray-800 border-b pb-3 mb-4">
                    <i class="fa-solid fa-plus-circle text-indigo-600 mr-2"></i> Tambah Unit Baru
                </h3>
                
                <form action="../../logic/console_process.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add">
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Kode Unit (ID)</label>
                        <input type="text" name="unit_id" required placeholder="Cth: PS4-01" 
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none uppercase">
                        <p class="text-xs text-gray-500 mt-1">Harus unik, tempel stiker ini di PS Anda.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Model PS</label>
                        <select name="model" required class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                            <option value="PlayStation 3">PlayStation 3</option>
                            <option value="PlayStation 4 Fat">PlayStation 4 Fat</option>
                            <option value="PlayStation 4 Slim">PlayStation 4 Slim</option>
                            <option value="PlayStation 4 Pro">PlayStation 4 Pro</option>
                            <option value="PlayStation 5 Disc">PlayStation 5 Disc</option>
                            <option value="PlayStation 5 Digital">PlayStation 5 Digital</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Daftar Game Terinstall</label>
                        <textarea name="list_game" rows="3" required placeholder="Cth: FC 24, GTA V, Tekken 7..." 
                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-indigo-500 outline-none"></textarea>
                    </div>

                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-lg shadow transition">
                        Simpan Unit
                    </button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-800">
                        <i class="fa-solid fa-playstation text-indigo-600 mr-2"></i> Inventaris Lapak Anda
                    </h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-800 text-white">
                            <tr>
                                <th class="p-4 font-semibold">ID Unit</th>
                                <th class="p-4 font-semibold">Model</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold">Game Terinstall</th>
                                <th class="p-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if($result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="p-4 font-mono font-bold text-gray-700"><?= htmlspecialchars($row['unit_id']) ?></td>
                                    <td class="p-4 font-medium text-indigo-700"><?= htmlspecialchars($row['model']) ?></td>
                                    <td class="p-4">
                                        <?php 
                                            $statusColor = $row['status_sewa'] == 'Tersedia' ? 'bg-green-100 text-green-700' : 
                                                           ($row['status_sewa'] == 'Disewa' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700');
                                        ?>
                                        <span class="px-2.5 py-1 rounded text-xs font-bold uppercase tracking-wider <?= $statusColor ?>">
                                            <?= htmlspecialchars($row['status_sewa']) ?>
                                        </span>
                                    </td>
                                    <td class="p-4 text-xs text-gray-600 truncate max-w-[150px]" title="<?= htmlspecialchars($row['list_game']) ?>">
                                        <?= htmlspecialchars($row['list_game']) ?>
                                    </td>
                                    <td class="p-4 text-right space-x-3">
                                        <a href="../../logic/console_process.php?action=delete&unit_id=<?= urlencode($row['unit_id']) ?>" 
                                           onclick="return confirm('Yakin ingin menghapus unit ini dari lapak Anda?');" 
                                           class="text-red-500 hover:text-red-700 font-semibold transition" title="Hapus Unit">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-gray-500">
                                        <i class="fa-solid fa-box-open text-4xl mb-3 text-gray-300 block"></i>
                                        Belum ada unit PlayStation di lapak Anda. Silakan tambah unit baru.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

</body>
</html>