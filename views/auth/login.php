<?php
// Mulai sesi
session_start();

// Keamanan UX: Jika pengguna sudah login, jangan biarkan mereka mengakses halaman login lagi.
// Langsung arahkan ke dashboard sesuai role mereka.
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'super_admin') {
        // Naik satu tingkat dari 'auth' ke 'views', lalu masuk ke 'super_admin'
        header("Location: ../super_admin/reports.php");
    } else {
        // Naik satu tingkat dari 'auth' ke 'views', lalu masuk ke 'admin'
        header("Location: ../admin/dashboard.php");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login - AuraEdge</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-900 text-white font-sans antialiased flex items-center justify-center min-h-screen relative">

    <div class="absolute inset-0 z-0 overflow-hidden">
        <div class="absolute w-96 h-96 bg-indigo-600 rounded-full blur-3xl opacity-20 -top-20 -left-20"></div>
        <div class="absolute w-96 h-96 bg-blue-600 rounded-full blur-3xl opacity-20 bottom-10 right-10"></div>
    </div>

    <div class="w-full max-w-md bg-gray-800 rounded-2xl shadow-2xl border border-gray-700 p-8 relative z-10">
        
        <div class="text-center mb-8">
            <div class="inline-block bg-gray-900 p-4 rounded-full border border-gray-700 mb-4 shadow-inner">
                <i class="fa-solid fa-user-shield text-3xl text-indigo-500"></i>
            </div>
            <h1 class="text-2xl font-bold tracking-wider">AuraEdge Staff</h1>
            <p class="text-gray-400 text-sm mt-1">Portal Manajemen O2O Internal</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-500/10 border border-red-500 text-red-500 px-4 py-3 rounded-lg text-sm mb-6 flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?php
                    if ($_GET['error'] == 'empty_fields') echo "Harap isi username dan password.";
                    elseif ($_GET['error'] == 'wrong_password') echo "Password yang Anda masukkan salah.";
                    elseif ($_GET['error'] == 'user_not_found') echo "Username tidak terdaftar di sistem.";
                    else echo "Terjadi kesalahan sistem.";
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'logged_out'): ?>
            <div class="bg-green-500/10 border border-green-500 text-green-500 px-4 py-3 rounded-lg text-sm mb-6 flex items-center gap-2">
                <i class="fa-solid fa-circle-check"></i> Anda telah berhasil logout.
            </div>
        <?php endif; ?>

        <form action="../../logic/auth_process.php" method="POST" class="space-y-6">
            
            <div>
                <label for="username" class="block text-sm font-medium text-gray-300 mb-2">Username</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-solid fa-user text-gray-500"></i>
                    </div>
                    <input type="text" id="username" name="username" required autocomplete="off"
                        class="bg-gray-900 border border-gray-700 text-white text-sm rounded-lg focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 p-3 transition" 
                        placeholder="Masukkan username staf">
                </div>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-2">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fa-solid fa-lock text-gray-500"></i>
                    </div>
                    <input type="password" id="password" name="password" required 
                        class="bg-gray-900 border border-gray-700 text-white text-sm rounded-lg focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 p-3 transition" 
                        placeholder="••••••••">
                </div>
            </div>

            <button type="submit" 
                class="w-full text-white bg-indigo-600 hover:bg-indigo-700 focus:ring-4 focus:outline-none focus:ring-indigo-800 font-medium rounded-lg text-sm px-5 py-3 text-center flex items-center justify-center gap-2 transition duration-200 shadow-lg shadow-indigo-600/30">
                <i class="fa-solid fa-right-to-bracket"></i> Masuk ke Sistem
            </button>
            
        </form>

        <div class="mt-6 pt-6 border-t border-gray-700 text-center">
            <p class="text-sm text-gray-400 mb-2">Punya PS nganggur di rumah?</p>
            <a href="register_mitra.php" class="text-sm font-bold text-indigo-400 hover:text-indigo-300 transition flex items-center justify-center gap-1">
                <i class="fa-solid fa-handshake"></i> Daftar Sebagai Mitra (Penjual)
            </a>
        </div>

        <div class="mt-6 text-center">
            <a href="../../index.php" class="text-sm text-gray-500 hover:text-gray-300 transition flex items-center justify-center gap-1">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Halaman Utama
            </a>
        </div>
    </div>

</body>
</html>