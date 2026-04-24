<?php
require_once '../../config/koneksi.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = htmlspecialchars(trim($_POST['username']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone    = htmlspecialchars(trim($_POST['phone'])); // Wajib format 62...

    // Pastikan nomor WA dimulai dengan 62
    if (substr($phone, 0, 2) != '62') {
        $msg = "<div class='text-red-500 mb-4 font-bold'>Nomor WA harus diawali dengan 62!</div>";
    } else {
        // Cek username kembar
        $cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $cek->bind_param("s", $username);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            $msg = "<div class='text-red-500 mb-4 font-bold'>Username sudah dipakai!</div>";
        } else {
            // Insert data mitra baru (status default: pending, menunggu approval Super Admin)
            $stmt = $conn->prepare("INSERT INTO users (username, phone_number, password, role, status_account) VALUES (?, ?, ?, 'mitra', 'pending')");
            $stmt->bind_param("sss", $username, $phone, $password);
            if ($stmt->execute()) {
                $msg = "<div class='text-green-600 mb-4 font-bold'>Pendaftaran Berhasil! Silakan tunggu verifikasi admin pusat sebelum login.</div>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Daftar Mitra AuraEdge</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-md border-t-4 border-indigo-600">
        <h2 class="text-2xl font-bold mb-2 text-gray-800">Gabung Jadi Mitra</h2>
        <p class="text-sm text-gray-500 mb-6">Sewakan PS Anda dan hasilkan uang!</p>
        
        <?= $msg ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Nama Toko / Username</label>
                <input type="text" name="username" required class="w-full border rounded p-2 focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">No. WhatsApp Aktif</label>
                <input type="number" name="phone" placeholder="Contoh: 6282291156525" required class="w-full border rounded p-2 focus:ring-2 focus:ring-indigo-500 outline-none">
                <span class="text-xs text-red-500">*Wajib gunakan awalan 62</span>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Password</label>
                <input type="password" name="password" required class="w-full border rounded p-2 focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>
            <button type="submit" class="w-full bg-indigo-600 text-white font-bold py-2 rounded hover:bg-indigo-700 transition">Daftar Sekarang</button>
        </form>
        <div class="mt-4 text-center text-sm">
            <a href="login.php" class="text-indigo-600 hover:underline">Sudah punya akun? Login di sini</a>
        </div>
    </div>
</body>
</html>