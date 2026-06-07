<?php
session_start();

// --- DATABASE PRODUK BAWAAN (LENGKAP) ---
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        // Sembako
        1 => ["name" => "Minyak Goreng Bimoli 2L", "category" => "Sembako", "price" => 38000, "stock" => 45, "image" => "🍳"],
        2 => ["name" => "Beras Ramos Cianjur 5kg", "category" => "Sembako", "price" => 72000, "stock" => 20, "image" => "🌾"],
        3 => ["name" => "Gula Pasir Gulaku 1kg", "category" => "Sembako", "price" => 18000, "stock" => 50, "image" => "🍬"],
        4 => ["name" => "Telur Ayam Negeri 1kg", "category" => "Sembako", "price" => 28000, "stock" => 15, "image" => "🥚"],
        5 => ["name" => "Indomie Goreng Spasial (Per Dus)", "category" => "Sembako", "price" => 115000, "stock" => 10, "image" => "🍜"],
        
        // Makanan Ringan / Camilan
        6 => ["name" => "Chitato Sapi Panggang 68g", "category" => "Camilan", "price" => 11500, "stock" => 35, "image" => "🥔"],
        7 => ["name" => "Pringles Original 107g", "category" => "Camilan", "price" => 24000, "stock" => 25, "image" => "🍟"],
        8 => ["name" => "Silverqueen Almond 58g", "category" => "Camilan", "price" => 16500, "stock" => 40, "image" => "🍫"],
        9 => ["name" => "Oreo Vanilla 119g", "category" => "Camilan", "price" => 9800, "stock" => 60, "image" => "🍪"],
        
        // Kebutuhan Rumah Tangga & Instan
        10 => ["name" => "Susu UHT Ultra Milk Chocolate 1L", "category" => "Minuman", "price" => 19500, "stock" => 30, "image" => "🥛"],
        11 => ["name" => "Teh Botol Sosro 450ml", "category" => "Minuman", "price" => 6000, "stock" => 100, "image" => "🧃"],
        12 => ["name" => "Soklin Liquid Detergent 750ml", "category" => "Kebutuhan", "price" => 21000, "stock" => 18, "image" => "🧼"],
        13 => ["name" => "Pepsodent Pencegah Gigi Berlubang 190g", "category" => "Kebutuhan", "price" => 14500, "stock" => 22, "image" => "🪥"]
    ];
}

// --- LOGIKA SISTEM (KERANJANG, TRANSAKSI, ADMIN) ---
if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }
if (!isset($_SESSION['transactions'])) { $_SESSION['transactions'] = []; }
if (!isset($_SESSION['is_admin'])) { $_SESSION['is_admin'] = false; }

// Toggle Mode Admin/Pelanggan
if (isset($_GET['toggle_admin'])) {
    $_SESSION['is_admin'] = !$_SESSION['is_admin'];
    header("Location: index.php");
    exit();
}

// Tambah ke Keranjang
if (isset($_POST['add_to_cart'])) {
    $id = $_POST['product_id'];
    if ($_SESSION['products'][$id]['stock'] > 0) {
        if (isset($_SESSION['cart'][$id])) {
            if ($_SESSION['cart'][$id] < $_SESSION['products'][$id]['stock']) {
                $_SESSION['cart'][$id]++;
            }
        } else {
            $_SESSION['cart'][$id] = 1;
        }
    }
    header("Location: index.php");
    exit();
}

// Update Keranjang (Tambah/Kurang/Hapus)
if (isset($_POST['update_cart'])) {
    $id = $_POST['product_id'];
    $action = $_POST['action'];
    if ($action == 'plus' && $_SESSION['cart'][$id] < $_SESSION['products'][$id]['stock']) {
        $_SESSION['cart'][$id]++;
    } elseif ($action == 'minus') {
        $_SESSION['cart'][$id]--;
        if ($_SESSION['cart'][$id] <= 0) { unset($_SESSION['cart'][$id]); }
    } elseif ($action == 'delete') {
        unset($_SESSION['cart'][$id]);
    }
    header("Location: index.php");
    exit();
}

// Proses Checkout & Cetak Struk
$receipt = null;
if (isset($_POST['checkout']) && !empty($_SESSION['cart'])) {
    $receipt_items = [];
    $total_price = 0;
    foreach ($_SESSION['cart'] as $id => $qty) {
        if (isset($_SESSION['products'][$id])) {
            $prod = &$_SESSION['products'][$id];
            if ($prod['stock'] >= $qty) {
                $prod['stock'] -= $qty; // Kurangi Stok Utama
                $subtotal = $prod['price'] * $qty;
                $total_price += $subtotal;
                $receipt_items[] = [
                    "name" => $prod['name'],
                    "price" => $prod['price'],
                    "qty" => $qty,
                    "subtotal" => $subtotal
                ];
            }
        }
    }
    
    if (!empty($receipt_items)) {
        $receipt = [
            "nota" => "ZPY-" . time(),
            "date" => date("Y-m-d H:i:s"),
            "items" => $receipt_items,
            "total" => $total_price
        ];
        $_SESSION['transactions'][] = $receipt; // Simpan ke log admin
        $_SESSION['cart'] = []; // Kosongkan keranjang
    }
}

// Fitur Admin: Tambah Produk Baru
if (isset($_POST['admin_add_product']) && $_SESSION['is_admin']) {
    $new_id = max(array_keys($_SESSION['products'])) + 1;
    $_SESSION['products'][$new_id] = [
        "name" => $_POST['name'],
        "category" => $_POST['category'],
        "price" => (int)$_POST['price'],
        "stock" => (int)$_POST['stock'],
        "image" => $_POST['icon'] ? $_POST['icon'] : "📦"
    ];
    header("Location: index.php");
    exit();
}

// Fitur Admin: Update Stok Langsung
if (isset($_POST['admin_update_stock']) && $_SESSION['is_admin']) {
    $id = $_POST['product_id'];
    $_SESSION['products'][$id]['stock'] = (int)$_POST['new_stock'];
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zapy Store | Kawaii Retail Pop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300;400;600;700&family=Quicksand:wght@500;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Quicksand', sans-serif;
            background: linear-gradient(135deg, #FFDEE9 0%, #B5FFFC 100%);
            background-attachment: fixed;
        }
        h1, h2, h3, .font-cute {
            font-family: 'Fredoka', sans-serif;
        }
        .glass {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.4);
        }
        /* Animasi Menggemaskan */
        @keyframes float {
            0% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-10px) rotate(3deg); }
            100% { transform: translateY(0px) rotate(0deg); }
        }
        .bounce-hover:hover {
            animation: float 0.8s ease-in-out infinite;
        }
        .running-text {
            white-space: nowrap;
            animation: marquee 15s linear infinite;
        }
        @keyframes marquee {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
    </style>
</head>
<body class="min-h-screen text-slate-700">

    <div class="bg-gradient-to-r from-pink-400 to-blue-400 text-white font-cute py-1.5 overflow-hidden text-sm shadow-sm">
        <div class="running-text inline-block">
            ✨ Selamat Datang di <b>Zapy Store ✨ Toko Terlengkap & Terimut Se-Indonesia! 👑 Nikmati Diskon Sembako Gratis Senyuman Kasir! 🥰 Mode Operasional Saat Ini: <span class="underline"><?= $_SESSION['is_admin'] ? 'DASHBOARD ADMIN' : 'HALAMAN PELANGGAN' ?></span> 🎉
        </div>
    </div>

    <nav class="sticky top-0 z-50 glass shadow-md px-4 py-3 mb-6 flex justify-between items-center rounded-b-2xl">
        <div class="flex items-center gap-2">
            <span class="text-3xl animate-bounce">🛍️</span>
            <div>
                <h1 class="text-2xl font-bold bg-gradient-to-r from-pink-500 to-blue-600 bg-clip-text text-transparent">Zapy Store</h1>
                <p class="text-xs font-cute text-pink-500">Inspirasi Shopee & Alfagift Tergemas</p>
            </div>
        </div>
        
        <div class="flex items-center gap-3">
            <a href="?toggle_admin=1" class="px-4 py-2 rounded-full text-xs font-bold text-white shadow-md transition-all duration-300 bg-gradient-to-r <?= $_SESSION['is_admin'] ? 'from-purple-500 to-indigo-500 hover:from-purple-600' : 'from-pink-500 to-blue-500 hover:from-pink-600' ?>">
                <?= $_SESSION['is_admin'] ? '🔓 Keluar Admin' : '🔒 Masuk Admin' ?>
            </a>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 pb-12">

        <?php if ($receipt): ?>
        <div class="mb-8 p-6 max-w-md mx-auto bg-white border-2 border-dashed border-gray-400 rounded-xl shadow-xl font-mono text-xs text-gray-800 relative overflow-hidden animate-fade-in">
            <div class="absolute -top-3 -left-3 w-6 h-6 bg-pink-200 rounded-full"></div>
            <div class="absolute -top-3 -right-3 w-6 h-6 bg-blue-200 rounded-full"></div>
            <div class="text-center mb-4">
                <h3 class="text-lg font-bold font-cute tracking-wide">✨ ZAPY STORE RETAIL ✨</h3>
                <p>Kawasan Belanja Imut, Indonesia</p>
                <p class="text-gray-500">Nota: <?= $receipt['nota'] ?> | <?= $receipt['date'] ?></p>
            </div>
            <div class="border-b border-dashed border-gray-400 my-2"></div>
            <table class="w-full text-left">
                <thead>
                    <tr class="font-bold">
                        <th class="py-1">Menu</th>
                        <th class="text-center">Qty</th>
                        <th class="text-right">Harga</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($receipt['items'] as $item): ?>
                    <tr>
                        <td class="py-1"><?= $item['name'] ?></td>
                        <td class="text-center"><?= $item['qty'] ?></td>
                        <td class="text-right">Rp<?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="border-b border-dashed border-gray-400 my-2"></div>
            <div class="flex justify-between font-bold text-sm">
                <span>TOTAL BELANJA:</span>
                <span class="text-blue-600">Rp<?= number_format($receipt['total'], 0, ',', '.') ?></span>
            </div>
            <div class="text-center mt-4 text-gray-500 font-cute">
                <p>🎉 Terima kasih sudah borong di Zapy Store! 🎉</p>
                <p>Simpan struk ini sebagai tanda bukti belanja lucu kamu.</p>
            </div>
        </div>
        <?php endif; ?>


        <?php if ($_SESSION['is_admin']): ?>
        <div class="glass rounded-2xl p-6 shadow-xl border-l-8 border-purple-400 mb-10 animate-fade-in">
            <div class="flex items-center gap-3 mb-6">
                <span class="text-4xl">👑</span>
                <div>
                    <h2 class="text-2xl font-bold text-purple-700">Profil & Dashboard Kendali Admin</h2>
                    <p class="text-sm text-gray-600">Hak Akses Penuh Eksklusif Admin Zapy Store</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white/80 p-4 rounded-xl shadow-inner border border-purple-200">
                    <h3 class="font-cute text-lg text-purple-600 mb-3 flex items-center gap-1">➕ Tambah Varian Barang</h3>
                    <form method="POST" class="space-y-3 text-sm">
                        <div>
                            <label class="block font-bold mb-1 text-xs">Nama Barang</label>
                            <input type="text" name="name" required class="w-full p-2 border rounded-lg focus:ring-2 focus:ring-purple-400 outline-none" placeholder="Contoh: Chitato Keju 60g">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-bold mb-1 text-xs">Kategori</label>
                                <select name="category" class="w-full p-2 border rounded-lg">
                                    <option value="Sembako">Sembako</option>
                                    <option value="Camilan">Camilan</option>
                                    <option value="Minuman">Minuman</option>
                                    <option value="Kebutuhan">Kebutuhan</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold mb-1 text-xs">Emoji/Ikon</label>
                                <input type="text" name="icon" class="w-full p-2 border rounded-lg text-center" placeholder="🍬">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-bold mb-1 text-xs">Harga (Rp)</label>
                                <input type="number" name="price" required class="w-full p-2 border rounded-lg">
                            </div>
                            <div>
                                <label class="block font-bold mb-1 text-xs">Stok Awal</label>
                                <input type="number" name="stock" required class="w-full p-2 border rounded-lg">
                            </div>
                        </div>
                        <button type="submit" name="admin_add_product" class="w-full bg-purple-500 hover:bg-purple-600 text-white p-2 rounded-lg font-bold transition">Inject Barang Baru</button>
                    </form>
                </div>

                <div class="bg-white/80 p-4 rounded-xl shadow-inner border border-purple-200 lg:col-span-2">
                    <h3 class="font-cute text-lg text-purple-600 mb-3">📦 Manajemen Gudang & Stok</h3>
                    <div class="overflow-x-auto max-h-64">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-purple-100 sticky top-0">
                                <tr>
                                    <th class="p-2">Barang</th>
                                    <th class="p-2">Kategori</th>
                                    <th class="p-2">Harga</th>
                                    <th class="p-2" width="120">Sisa Stok</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-purple-100">
                                <?php foreach ($_SESSION['products'] as $id => $p): ?>
                                <tr>
                                    <td class="p-2 font-bold"><?= $p['image'] ?> <?= $p['name'] ?></td>
                                    <td class="p-2 text-gray-500"><?= $p['category'] ?></td>
                                    <td class="p-2">Rp<?= number_format($p['price'],0,',','.') ?></td>
                                    <td class="p-2">
                                        <form method="POST" class="flex gap-1 items-center">
                                            <input type="hidden" name="product_id" value="<?= $id ?>">
                                            <input type="number" name="new_stock" value="<?= $p['stock'] ?>" class="w-14 p-1 border text-center rounded bg-purple-50">
                                            <button type="submit" name="admin_update_stock" class="p-1 bg-blue-500 text-white rounded text-[10px] hover:bg-blue-600">Set</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-6 bg-white/90 p-4 rounded-xl shadow-inner border border-purple-200">
                <h3 class="font-cute text-lg text-indigo-600 mb-2">📊 Jurnal Log Pendapatan & Kas Keluar Masuk</h3>
                <?php if (empty($_SESSION['transactions'])): ?>
                    <p class="text-sm text-gray-400 italic">Belum ada transaksi terjadi hari ini.</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 max-h-48 overflow-y-auto">
                        <?php foreach ($_SESSION['transactions'] as $t): ?>
                        <div class="p-2 bg-indigo-50 border border-indigo-200 rounded-lg text-xs">
                            <div class="flex justify-between font-bold text-indigo-700">
                                <span><?= $t['nota'] ?></span>
                                <span>Rp<?= number_format($t['total'],0,',','.') ?></span>
                            </div>
                            <p class="text-[10px] text-gray-400"><?= $t['date'] ?></p>
                            <p class="text-gray-600 mt-1">Item: <?= count($t['items']) ?> Macam barang terjual.</p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>


        <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-gradient-to-r from-pink-300 via-purple-300 to-blue-300 rounded-2xl p-6 text-white shadow-md relative overflow-hidden flex justify-between items-center bounce-hover">
                    <div class="z-10 max-w-md">
                        <span class="bg-white text-pink-500 font-bold px-2.5 py-0.5 rounded-full text-xs uppercase tracking-wider">Super Kawaii Sale</span>
                        <h2 class="text-2xl font-black mt-2 font-cute drop-shadow">Promo Tanggal Tua Zapy!</h2>
                        <p class="text-sm opacity-90 mt-1">Beli Sembako & Camilan hits sekarang, dapatkan kebahagiaan instan berlimpah-limpah.</p>
                    </div>
                    <span class="text-6xl opacity-40 select-none absolute right-4 bottom-2 animate-bounce">🍦</span>
                </div>

                <div>
                    <h3 class="text-xl font-bold font-cute text-pink-600 mb-4 flex items-center gap-2">
                        <span>✨</span> Etalase Ragam Produk Indonesia
                    </h3>
                    
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        <?php foreach ($_SESSION['products'] as $id => $item): ?>
                        <div class="glass rounded-xl p-4 flex flex-col justify-between shadow-sm hover:shadow-xl transition-all duration-300 border-b-4 border-pink-300 relative group overflow-hidden">
                            <span class="absolute top-2 right-2 bg-blue-100 text-blue-600 text-[10px] px-2 py-0.5 rounded-full font-bold">
                                <?= $item['category'] ?>
                            </span>

                            <div class="text-center my-3 text-4xl group-hover:scale-125 transition-transform duration-300">
                                <?= $item['image'] ?>
                            </div>

                            <div>
                                <h4 class="font-bold text-sm text-gray-800 line-clamp-2 min-h-[40px]"><?= $item['name'] ?></h4>
                                <div class="mt-2 flex items-baseline justify-between">
                                    <span class="text-pink-600 font-black text-sm">Rp<?= number_format($item['price'], 0, ',', '.') ?></span>
                                </div>
                                <p class="text-[11px] text-gray-400 mt-0.5">Sisa stok: <span class="font-bold <?= $item['stock'] < 5 ? 'text-red-500 animate-pulse' : 'text-gray-600' ?>"><?= $item['stock'] ?></span></p>
                            </div>

                            <form method="POST" class="mt-3">
                                <input type="hidden" name="product_id" value="<?= $id ?>">
                                <button type="submit" name="add_to_cart" <?= $item['stock'] <= 0 ? 'disabled' : '' ?> class="w-full py-2 rounded-lg font-cute font-bold text-xs text-white shadow-md transition-all duration-300 bg-gradient-to-r from-pink-400 to-blue-400 hover:from-pink-500 hover:to-blue-500 disabled:from-gray-300 disabled:to-gray-400 disabled:cursor-not-allowed flex items-center justify-center gap-1">
                                    <?= $item['stock'] <= 0 ? '❌ Habis' : '🛒 Masukkan Keranjang' ?>
                                </button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="glass rounded-2xl p-4 shadow-xl border-t-8 border-blue-300 sticky top-24">
                <h3 class="text-lg font-bold font-cute text-blue-600 mb-3 flex items-center gap-2 border-b pb-2">
                    <span>🛒</span> Keranjang Belanjamu
                </h3>

                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="text-center py-12 text-gray-400">
                        <p class="text-4xl animate-bounce">🦄</p>
                        <p class="text-xs mt-2 font-cute">Keranjangmu masih kosong nih. Yuk, borong jajanannya!</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3 max-h-80 overflow-y-auto pr-1">
                        <?php 
                        $total_all = 0;
                        foreach ($_SESSION['cart'] as $id => $qty): 
                            if (!isset($_SESSION['products'][$id])) continue;
                            $p = $_SESSION['products'][$id];
                            $sub = $p['price'] * $qty;
                            $total_all += $sub;
                        ?>
                        <div class="bg-white/90 p-2.5 rounded-xl flex justify-between items-center text-xs shadow-sm border border-pink-100">
                            <div class="max-w-[150px]">
                                <p class="font-bold text-gray-800 truncate"><?= $p['image'] ?> <?= $p['name'] ?></p>
                                <p class="text-pink-500 font-bold mt-0.5">Rp<?= number_format($sub, 0, ',', '.') ?></p>
                            </div>
                            
                            <div class="flex items-center gap-1.5 bg-slate-50 p-1 rounded-full border border-gray-200">
                                <form method="POST">
                                    <input type="hidden" name="product_id" value="<?= $id ?>">
                                    <button type="submit" name="update_cart" value="1" class="w-5 h-5 bg-pink-200 hover:bg-pink-300 rounded-full font-bold text-center flex items-center justify-center text-pink-700">
                                        <input type="hidden" name="action" value="minus">-
                                    </button>
                                </form>
                                <span class="font-bold text-gray-700 px-1 text-center min-w-[12px]"><?= $qty ?></span>
                                <form method="POST">
                                    <input type="hidden" name="product_id" value="<?= $id ?>">
                                    <button type="submit" name="update_cart" value="1" class="w-5 h-5 bg-blue-200 hover:bg-blue-300 rounded-full font-bold text-center flex items-center justify-center text-blue-700">
                                        <input type="hidden" name="action" value="plus">+
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="border-t border-dashed border-gray-300 mt-4 pt-3 space-y-2">
                        <div class="flex justify-between font-bold text-sm text-gray-700">
                            <span>Subtotal Tagihan:</span>
                            <span class="text-pink-600">Rp<?= number_format($total_all, 0, ',', '.') ?></span>
                        </div>
                        <div class="bg-blue-50 text-[11px] text-blue-600 p-2 rounded-lg text-center font-medium">
                            🚚 Gratis Ongkir Ekstra Instan dengan voucher imut!
                        </div>
                        <form method="POST">
                            <button type="submit" name="checkout" class="w-full bg-gradient-to-r from-pink-500 to-blue-500 hover:from-pink-600 hover:to-blue-600 text-white font-cute font-bold p-3 rounded-xl shadow-lg transition transform active:scale-95 text-center block text-sm tracking-wide">
                                🛍️ CHECKOUT SEKARANG (Beli)
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <footer class="text-center py-6 text-xs text-gray-500/70 font-cute mt-12 border-t border-white/20">
        <p>© 2026 Zapy Store Premium App. Dibuat dengan segenap 💖 dan keimutan tiada tara.</p>
        <div class="mt-2 flex justify-center gap-4 text-lg">
            <span>✨</span><span>🍓</span><span>🌟</span><span>🐳</span><span>🥞</span>
        </div>
        <div class="mt-2">
            <a href="?toggle_admin=1" class="text-[10px] text-slate-400 hover:underline">
                [ Shortcut Toggle Hub Admin/Pelanggan ]
            </a>
        </div>
    </footer>

</body>
</html>