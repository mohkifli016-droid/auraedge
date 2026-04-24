<?php
// 1. Panggil Session & Middleware Keamanan (STRICT SUPER ADMIN)
session_start();
require_once '../../config/auth_check.php';
// Keamanan: HANYA role super_admin yang bisa mengelola akun staf
checkRole(['super_admin']); 

require_once '../../config/koneksi.php';

$success_msg = '';
$error_msg = '';

// ==============================================================================
// BLOK PROSES: TAMBAH ADMIN BARU
// ==============================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_admin') {
    // Bersihkan input untuk mencegah XSS
    $new_username = htmlspecialchars(trim($_POST['username']));
    $new_password = trim($_POST['password']);

    if (empty($new_username) || empty($new_password)) {
        $error_msg = "Username dan Password tidak boleh kosong.";
    } else {
        // Cek apakah username sudah dipakai di database
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_stmt->bind_param("s", $new_username);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $error_msg = "Gagal! Username '$new_username' sudah terdaftar. Gunakan yang lain.";
        } else {
            // SECURITY: Hash password sebelum disimpan!
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Insert sebagai 'admin'
            $insert_stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
            $insert_stmt->bind_param("ss", $new_username, $hashed_password);
            
            if ($insert_stmt->execute()) {
                $success_msg = "Akun Admin '$new_username' berhasil dibuat!";
            } else {
                $error_msg = "Terjadi kesalahan sistem saat menyimpan data.";
            }
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
}

// ==============================================================================
// BLOK PROSES: HAPUS ADMIN
// ==============================================================================
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_to_delete = (int)$_GET['id'];
    
    // SECURITY: Pastikan yang dihapus HANYA role 'admin'. 
    // Ini mencegah Super Admin terhapus oleh manipulasi URL.
    $del_stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'admin'");
    $del_stmt->bind_param("i", $id_to_delete);
    
    if ($del_stmt->execute()) {
        $success_msg = "Akun Admin berhasil dihapus (Akses dicabut).";
    } else {
        $error_msg = "Gagal menghapus akun.";
    }
    $del_stmt->close();
}

// ==============================================================================
// BLOK BACA: AMBIL DAFTAR ADMIN
// ==============================================================================
$query_admins = "SELECT id, username FROM users WHERE role = 'admin' ORDER BY id DESC";
$admins_result = $conn->query($query_admins);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Admin - AuraEdge Director</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-800 font-sans antialiased">

    <nav class="bg-gray-900 text-white shadow-lg border-b-4 border-red-600">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-user-secret text-2xl text-red-500"></i>
                    <span class="font-bold text-xl tracking-wider">AuraEdge Director</span>
                </div>
                <div class="flex items-center gap-6">
                    <a href="reports.php" class="text-sm text-gray-300 hover:text-white transition">
                        <i class="fa-solid fa-chart-line mr-1"></i> Kembali ke Reports
                    </a>
                    <span class="text-sm bg-gray-800 px-3 py-1 rounded-full border border-gray-700 text-red-400 font-semibold">
                        Super Admin: <?= htmlspecialchars($_SESSION['username'] ?? 'Owner') ?>
                    </span>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="mb-8 flex justify-between items-end">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Manajemen Akun Staf</h1>
                <p class="text-gray-600 text-sm mt-1">Tambah atau cabut akses staf (Admin) ke sistem operasional.</p>
            </div>
        </div>

        <?php if ($success_msg): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm" role="alert">
                <p class="font-bold"><i class="fa-solid fa-check-circle mr-2"></i>Berhasil</p>
                <p><?= $success_msg ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm" role="alert">
                <p class="font-bold"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Peringatan</p>
                <p><?= $error_msg ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            
            <div class="md:col-span-1">
                <div class="bg-white rounded-xl shadow-md border border-gray-100 p-6">
                    <h3 class="text-lg font-bold text-gray-800 border-b pb-3 mb-4"><i class="fa-solid fa-user-plus text-indigo-600 mr-2"></i> Tambah Admin Baru</h3>
                    
                    <form action="" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add_admin">
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1" for="username">Username Staf</label>
                            <input type="text" id="username" name="username" required autocomplete="off" placeholder="contoh: admin_palu"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition">
                            <p class="text-xs text-gray-500 mt-1">Digunakan untuk login staf.</p>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1" for="password">Password Sementara</label>
                            <input type="password" id="password" name="password" required placeholder="••••••••"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition">
                        </div>

                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg shadow transition duration-200">
                            Buat Akun
                        </button>
                    </form>
                </div>
            </div>

            <div class="md:col-span-2">
                <div class="bg-white rounded-xl shadow-md overflow-hidden border border-gray-100">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                        <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-users-gear text-indigo-600 mr-2"></i> Daftar Admin Aktif</h3>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-800 text-white">
                                <tr>
                                    <th class="px-6 py-3 font-semibold">ID</th>
                                    <th class="px-6 py-3 font-semibold">Username</th>
                                    <th class="px-6 py-3 font-semibold">Role / Hak Akses</th>
                                    <th class="px-6 py-3 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if($admins_result->num_rows > 0): ?>
                                    <?php while($row = $admins_result->fetch_assoc()): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 font-mono text-gray-500 text-xs">#<?= $row['id'] ?></td>
                                        <td class="px-6 py-4 font-bold text-gray-800">
                                            <i class="fa-solid fa-user-tie text-gray-400 mr-2"></i><?= htmlspecialchars($row['username']) ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-bold uppercase tracking-wider">
                                                Operasional (Admin)
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <a href="?action=delete&id=<?= $row['id'] ?>" 
                                               onclick="return confirm('APAKAH ANDA YAKIN?\nAkses staf ini ke dasbor operasional akan diputus permanen.');"
                                               class="bg-red-50 text-red-600 hover:bg-red-600 hover:text-white border border-red-200 px-3 py-1.5 rounded text-xs font-semibold transition">
                                                <i class="fa-solid fa-trash-can mr-1"></i> Cabut Akses
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                                            Belum ada akun Admin. Silakan buat di form sebelah kiri.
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