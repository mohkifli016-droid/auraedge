<?php
require_once 'config/koneksi.php';
include 'views/layouts/header.php';

// 1. TANGKAP INPUT SEARCH & FILTER DARI URL (METODE GET)
$search = isset($_GET['q']) ? htmlspecialchars(trim($_GET['q'])) : '';
$filter_gen = isset($_GET['gen']) ? $_GET['gen'] : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'rating_desc';

// 2. BANGUN QUERY SQL DINAMIS
$query = "SELECT c.unit_id, c.model, c.list_game, u.username as nama_toko, 
          (SELECT IFNULL(ROUND(AVG(rating), 1), 0) FROM reviews r WHERE r.unit_id = c.unit_id) as rating,
          (SELECT COUNT(id) FROM reviews r WHERE r.unit_id = c.unit_id) as total_ulasan
          FROM consoles c 
          JOIN users u ON c.owner_id = u.id 
          WHERE c.status_sewa = 'Tersedia' AND u.status_account = 'active'";

// Tambahkan Logika Pencarian (Nama PS atau Judul Game)
if (!empty($search)) {
    $query .= " AND (c.model LIKE '%$search%' OR c.list_game LIKE '%$search%')";
}

// Tambahkan Logika Filter Generasi
if (!empty($filter_gen)) {
    if ($filter_gen == 'ps3') $query .= " AND c.model LIKE '%PlayStation 3%'";
    if ($filter_gen == 'ps4') $query .= " AND c.model LIKE '%PlayStation 4%'";
    if ($filter_gen == 'ps5') $query .= " AND c.model LIKE '%PlayStation 5%'";
}

// Tambahkan Logika Pengurutan (Sorting)
if ($sort_by == 'rating_desc') {
    $query .= " ORDER BY rating DESC";
} elseif ($sort_by == 'populer') {
    $query .= " ORDER BY total_ulasan DESC";
} elseif ($sort_by == 'terbaru') {
    $query .= " ORDER BY c.unit_id DESC";
}

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog AuraEdge - Sewa PS Palu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-slate-50 text-slate-800">

    <nav class="bg-indigo-950 text-white shadow-xl sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 h-16 flex justify-between items-center">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-bolt-lightning text-yellow-400"></i>
                <span class="font-black text-xl tracking-tighter uppercase italic">AuraEdge</span>
            </div>
            <div class="flex gap-6 items-center">
                <a href="views/user/lacak.php" class="text-sm font-bold hover:text-indigo-400 transition">Lacak Pesanan</a>
                <a href="views/auth/login.php" class="bg-indigo-600 px-4 py-2 rounded-lg text-sm font-bold hover:bg-indigo-500 transition shadow-lg">Login Mitra</a>
            </div>
        </div>
    </nav>

    <div class="bg-white border-b border-slate-200 sticky top-16 z-40">
        <div class="max-w-7xl mx-auto px-4 py-4">
            <form action="" method="GET" class="flex flex-col md:flex-row gap-4">
                <div class="relative flex-grow">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-3.5 text-slate-400"></i>
                    <input type="text" name="q" value="<?= $search ?>" placeholder="Cari PS atau Game (Cth: FC 24)..." 
                        class="w-full pl-12 pr-4 py-3 bg-slate-100 rounded-xl border-none focus:ring-2 focus:ring-indigo-500 outline-none font-medium">
                </div>

                <select name="gen" class="px-4 py-3 bg-slate-100 rounded-xl border-none focus:ring-2 focus:ring-indigo-500 outline-none font-semibold cursor-pointer">
                    <option value="">Semua Generasi</option>
                    <option value="ps3" <?= $filter_gen == 'ps3' ? 'selected' : '' ?>>PlayStation 3</option>
                    <option value="ps4" <?= $filter_gen == 'ps4' ? 'selected' : '' ?>>PlayStation 4</option>
                    <option value="ps5" <?= $filter_gen == 'ps5' ? 'selected' : '' ?>>PlayStation 5</option>
                </select>

                <select name="sort" class="px-4 py-3 bg-slate-100 rounded-xl border-none focus:ring-2 focus:ring-indigo-500 outline-none font-semibold cursor-pointer">
                    <option value="rating_desc" <?= $sort_by == 'rating_desc' ? 'selected' : '' ?>>Rating Tertinggi</option>
                    <option value="populer" <?= $sort_by == 'populer' ? 'selected' : '' ?>>Paling Populer</option>
                    <option value="terbaru" <?= $sort_by == 'terbaru' ? 'selected' : '' ?>>Unit Terbaru</option>
                </select>

                <button type="submit" class="bg-indigo-600 text-white px-8 py-3 rounded-xl font-bold hover:bg-indigo-700 transition shadow-md">
                    Terapkan
                </button>
                
                <?php if(!empty($search) || !empty($filter_gen)): ?>
                    <a href="index.php" class="bg-slate-200 text-slate-600 px-4 py-3 rounded-xl font-bold text-center hover:bg-slate-300 transition">
                        Reset
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 py-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-2xl transition duration-500 group">
                        
                        <div class="h-56 bg-slate-200 relative overflow-hidden">
                            <?php 
                                $img_url = "https://images.unsplash.com/photo-1606144042871-24eb745c3431?q=80&w=800&auto=format&fit=crop";
                                if (strpos(strtolower($row['model']), '5') !== false) $img_url = "https://images.unsplash.com/photo-1606813907291-d86efa9b94db?q=80&w=800&auto=format&fit=crop";
                            ?>
                            <img src="<?= $img_url ?>" class="w-full h-full object-cover group-hover:scale-110 transition duration-700">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                            <div class="absolute bottom-4 left-4">
                                <span class="bg-indigo-600 text-white text-[10px] font-black px-2 py-1 rounded uppercase tracking-tighter">Verified Lapak</span>
                                <p class="text-white font-bold text-sm mt-1"><i class="fa-solid fa-store mr-1 text-teal-400"></i> <?= htmlspecialchars($row['nama_toko']) ?></p>
                            </div>
                        </div>

                        <div class="p-6">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="text-xl font-black text-slate-800 leading-tight"><?= htmlspecialchars($row['model']) ?></h3>
                                <div class="flex items-center gap-1 bg-amber-50 px-2 py-1 rounded-lg">
                                    <i class="fa-solid fa-star text-amber-500 text-sm"></i>
                                    <span class="font-black text-sm text-amber-700"><?= $row['rating'] ?></span>
                                </div>
                            </div>
                            
                            <p class="text-slate-400 text-xs mb-4 font-medium"><i class="fa-solid fa-comment-dots mr-1"></i> <?= $row['total_ulasan'] ?> Ulasan Pelanggan</p>

                            <div class="bg-slate-50 rounded-xl p-3 mb-6">
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-1">Installed Games:</p>
                                <p class="text-sm text-slate-600 font-medium line-clamp-2 italic">"<?= htmlspecialchars($row['list_game']) ?>"</p>
                            </div>

                            <form action="views/user/order_form.php" method="POST">
                                <input type="hidden" name="auto_select_unit" value="<?= $row['unit_id'] ?>">
                                <button type="submit" class="w-full bg-slate-900 text-white font-black py-4 rounded-2xl hover:bg-indigo-600 transition duration-300 shadow-xl flex justify-center items-center gap-2">
                                    Sewa Sekarang <i class="fa-solid fa-arrow-right-long"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-full text-center py-20">
                    <i class="fa-solid fa-face-frown text-6xl text-slate-200 mb-4 block"></i>
                    <h3 class="text-2xl font-black text-slate-400">Unit tidak ditemukan...</h3>
                    <p class="text-slate-400 font-medium">Coba gunakan kata kunci pencarian atau filter yang berbeda.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php include 'views/layouts/footer.php'; ?>
</body>
</html>